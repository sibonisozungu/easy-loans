<?php
declare(strict_types=1);

namespace App\Controllers\Applicant;

use App\Core\Controller;
use App\Core\Db;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Services\ApplicationService;
use App\Services\AuditLogger;
use App\Services\DocumentService;
use App\Services\DocumentTypes;
use App\Services\LoanCalculator;
use App\Services\NotificationService;
use App\Services\OfferService;
use App\Services\ProfileService;

final class ApplicationController extends Controller
{
    public function dashboard(Request $r): Response
    {
        $u = $this->user();
        $apps = Db::all(
            'SELECT a.id, a.reference, a.amount_requested, a.term_months, a.status, a.created_at, p.name AS product_name,
                    (SELECT COUNT(*) FROM document_requests d WHERE d.application_id = a.id AND d.status = "open") AS open_requests
             FROM applications a JOIN loan_products p ON p.id = a.product_id WHERE a.applicant_id = ? ORDER BY a.id DESC',
            [$u['id']]
        );
        $loans = Db::all('SELECT id, loan_number, principal, status FROM loans WHERE applicant_id = ? ORDER BY id DESC', [$u['id']]);
        return $this->view('applicant/dashboard', [
            'title' => 'Applicant dashboard', 'user' => $u, 'apps' => $apps, 'loans' => $loans,
            'missing' => ProfileService::missing((int) $u['id']),
        ]);
    }

    public function create(Request $r): Response
    {
        $u = $this->user();
        $products = Db::all('SELECT * FROM loan_products ORDER BY id');
        return $this->view('applicant/application_new', [
            'title' => 'New application', 'products' => $products, 'old' => Session::pullOld(),
            'business' => Db::one('SELECT id FROM businesses WHERE user_id = ? LIMIT 1', [$u['id']]),
        ]);
    }

    public function store(Request $r): Response
    {
        $u = $this->user();
        $product = Db::one('SELECT * FROM loan_products WHERE id = ?', [(int) $r->input('product_id')]);
        $amount = ProfileService::money($r->post['amount'] ?? '');
        $term = (int) $r->input('term_months');
        Session::old($r->post);
        if (!$product || !ApplicationService::productAvailable($product)) {
            return $this->fail('/applicant/applications/new', 'Choose a loan product that is open for applications.');
        }
        $errors = $amount === null ? ['Enter the amount you need.'] : ApplicationService::termProblems($product, $amount, $term);
        $businessId = null;
        if ($product['category'] === 'business') {
            $biz = Db::one('SELECT id FROM businesses WHERE user_id = ? ORDER BY id LIMIT 1', [$u['id']]);
            if (!$biz) {
                $errors[] = 'Add your business details before applying for a business loan.';
            } else {
                $businessId = (int) $biz['id'];
            }
        }
        if ($errors) {
            return $this->fail('/applicant/applications/new', $errors);
        }
        Session::pullOld();
        $id = ApplicationService::createDraft((int) $u['id'], $product, $businessId, $amount, $term, $r->input('purpose'));
        $this->flash('success', 'Your draft application has been saved. Complete it and submit when you are ready.');
        return $this->redirect('/applicant/applications/' . $id);
    }

    public function show(Request $r, string $id): Response
    {
        [$u, $app] = $this->mine($id);
        $offer = OfferService::current((int) $app['id']);
        if ($offer && $offer['status'] === 'issued' && strtotime($offer['expires_at']) < time()) {
            OfferService::expire($offer, $app);
            return $this->redirect('/applicant/applications/' . $app['id']);
        }
        $product = Db::one('SELECT * FROM loan_products WHERE id = ?', [$app['product_id']]);
        $estimate = null;
        if ($app['status'] === 'draft' && ApplicationService::productAvailable($product)) {
            $estimate = LoanCalculator::quoteFrom($product, (float) $app['amount_requested'], (int) $app['term_months']);
        }
        return $this->view('applicant/application_show', [
            'title' => $app['reference'] ?: 'Application', 'app' => $app, 'user' => $u,
            'docs' => DocumentService::forApplication((int) $app['id']),
            'requests' => Db::all('SELECT * FROM document_requests WHERE application_id = ? ORDER BY id DESC', [$app['id']]),
            'history' => ApplicationService::history((int) $app['id']),
            'messages' => $this->messages((int) $app['id']),
            'offer' => $offer,
            'agreement' => $offer ? Db::one('SELECT id, reference, accepted_at FROM agreements WHERE offer_id = ?', [$offer['id']]) : null,
            'loan' => Db::one('SELECT id, loan_number FROM loans WHERE application_id = ?', [$app['id']]),
            'problems' => $app['status'] === 'draft' ? ApplicationService::submissionProblems($app) : [],
            'docTypes' => DocumentTypes::applicantTypes($app['category']),
            'required' => DocumentTypes::required($app['category'], ProfileService::get((int) $u['id'])['employment_status'] ?? null),
            'estimate' => $estimate,
        ]);
    }

    public function update(Request $r, string $id): Response
    {
        [$u, $app] = $this->mine($id);
        $to = '/applicant/applications/' . $app['id'];
        if ($app['status'] !== 'draft') {
            return $this->fail($to, 'Only draft applications can be changed.');
        }
        $product = Db::one('SELECT * FROM loan_products WHERE id = ?', [$app['product_id']]);
        $amount = ProfileService::money($r->post['amount'] ?? '');
        $term = (int) $r->input('term_months');
        $errors = $amount === null ? ['Enter the amount you need.'] : ApplicationService::termProblems($product, $amount, $term);
        if ($errors) {
            return $this->fail($to, $errors);
        }
        Db::exec('UPDATE applications SET amount_requested = ?, term_months = ?, purpose = ? WHERE id = ? AND status = "draft"', [$amount, $term, mb_substr($r->input('purpose'), 0, 255) ?: null, $app['id']]);
        $this->flash('success', 'Draft saved.');
        return $this->redirect($to);
    }

    public function submit(Request $r, string $id): Response
    {
        [$u, $app] = $this->mine($id);
        $to = '/applicant/applications/' . $app['id'];
        if ($app['status'] !== 'draft') {
            return $this->fail($to, 'This application has already been submitted.');
        }
        $problems = ApplicationService::submissionProblems($app);
        if ($problems) {
            return $this->fail($to, 'Your application is not ready to submit. ' . implode(' ', $problems));
        }
        try {
            ApplicationService::transition((int) $app['id'], 'submitted', (int) $u['id'], null, ['submitted_at' => date('Y-m-d H:i:s')]);
        } catch (\DomainException $e) {
            return $this->fail($to, $e->getMessage());
        }
        $allocated = null;
        try {
            $allocated = ApplicationService::autoAllocate((int) $app['id'], (int) $u['id']);
        } catch (\Throwable $e) {
            error_log('Auto-allocation failed: ' . $e->getMessage());
        }
        NotificationService::notifyRole('admin', 'New application submitted', $app['reference'] . ($allocated ? ' was allocated to a consultant by workload.' : ' is waiting to be allocated.'), '/admin/applications/' . $app['id']);
        NotificationService::notify((int) $u['id'], 'Application submitted', 'We received ' . $app['reference'] . '.', $to);
        $this->flash('success', 'Your application has been submitted. A consultant will be allocated shortly.');
        return $this->redirect($to);
    }

    public function withdraw(Request $r, string $id): Response
    {
        [$u, $app] = $this->mine($id);
        try {
            ApplicationService::transition((int) $app['id'], 'withdrawn', (int) $u['id'], 'Withdrawn by applicant');
        } catch (\DomainException $e) {
            return $this->fail('/applicant/applications/' . $app['id'], $e->getMessage());
        }
        if ($app['consultant_id']) {
            NotificationService::notify((int) $app['consultant_id'], 'Application withdrawn', $app['reference'] . ' was withdrawn by the applicant.', '/consultant/applications/' . $app['id']);
        }
        $this->flash('success', 'The application has been withdrawn.');
        return $this->redirect('/applicant');
    }

    public function upload(Request $r, string $id): Response
    {
        [$u, $app] = $this->mine($id);
        $to = '/applicant/applications/' . $app['id'];
        if (!in_array($app['status'], ['draft', 'documents_pending', 'in_review', 'submitted'], true)) {
            return $this->fail($to, 'Documents can no longer be added to this application.');
        }
        $type = $r->input('doc_type');
        if (!in_array($type, DocumentTypes::applicantTypes($app['category']), true)) {
            return $this->fail($to, 'Choose the document type.');
        }
        $result = DocumentService::store($_FILES['document'] ?? [], (int) $app['id'], $type, (int) $u['id']);
        if ($result['errors']) {
            return $this->fail($to, $result['errors']);
        }
        DocumentService::afterApplicantUpload($app, $type, (int) $u['id']);
        $this->flash('success', 'Document uploaded.');
        return $this->redirect($to);
    }

    public function deleteDocument(Request $r, string $id, string $docId): Response
    {
        [$u, $app] = $this->mine($id);
        $to = '/applicant/applications/' . $app['id'];
        $doc = Db::one('SELECT * FROM documents WHERE id = ? AND application_id = ?', [(int) $docId, $app['id']]);
        if (!$doc || $app['status'] !== 'draft' || (int) $doc['uploaded_by'] !== (int) $u['id']) {
            return $this->fail($to, 'This document cannot be removed.');
        }
        Db::exec('DELETE FROM documents WHERE id = ?', [$doc['id']]);
        @unlink(DocumentService::path($doc));
        AuditLogger::log((int) $u['id'], 'document.deleted', 'document', (int) $doc['id']);
        $this->flash('success', 'Document removed.');
        return $this->redirect($to);
    }

    public function message(Request $r, string $id): Response
    {
        [$u, $app] = $this->mine($id);
        $to = '/applicant/applications/' . $app['id'] . '#messages';
        $body = mb_substr($r->input('body'), 0, 2000);
        if ($app['status'] === 'draft' || $body === '') {
            return $this->fail($to, 'Write a message first. Messages open once you submit your application.');
        }
        Db::exec('INSERT INTO messages (application_id, sender_id, body) VALUES (?, ?, ?)', [$app['id'], $u['id'], $body]);
        if ($app['consultant_id']) {
            NotificationService::notify((int) $app['consultant_id'], 'New message from applicant', $app['reference'], '/consultant/applications/' . $app['id']);
        }
        $this->flash('success', 'Message sent.');
        return $this->redirect($to);
    }

    public function acceptOffer(Request $r, string $id): Response
    {
        [$u, $app] = $this->mine($id);
        $to = '/applicant/applications/' . $app['id'];
        try {
            OfferService::accept($app, $u, $r->input('full_name'), $r->input('agree') === '1', $r->ip);
        } catch (\DomainException $e) {
            return $this->fail($to, $e->getMessage());
        }
        $this->flash('success', 'Thank you. You have accepted the offer and signed the agreement. We will now arrange payment.');
        return $this->redirect($to);
    }

    public function declineOffer(Request $r, string $id): Response
    {
        [$u, $app] = $this->mine($id);
        try {
            OfferService::decline($app, $u);
        } catch (\DomainException $e) {
            return $this->fail('/applicant/applications/' . $app['id'], $e->getMessage());
        }
        $this->flash('success', 'You have declined the offer.');
        return $this->redirect('/applicant');
    }

    public function agreement(Request $r, string $id): Response
    {
        [$u, $app] = $this->mine($id);
        $ag = Db::one('SELECT * FROM agreements WHERE application_id = ?', [$app['id']]);
        if (!$ag) {
            $this->abort(404);
        }
        return $this->view('shared/agreement', ['title' => 'Loan agreement ' . $ag['reference'], 'ag' => $ag, 'app' => $app, 'back' => '/applicant/applications/' . $app['id']]);
    }

    /** @return array{0: array, 1: array} the signed-in user and an application they own (404 otherwise) */
    private function mine(string $id): array
    {
        $u = $this->user();
        $app = ApplicationService::find((int) $id);
        if (!$app || (int) $app['applicant_id'] !== (int) $u['id']) {
            $this->abort(404);
        }
        return [$u, $app];
    }

    private function messages(int $appId): array
    {
        return Db::all('SELECT m.*, u.first_name, u.last_name, u.role FROM messages m JOIN users u ON u.id = m.sender_id WHERE m.application_id = ? ORDER BY m.id', [$appId]);
    }
}
