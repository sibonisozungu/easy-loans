<?php
declare(strict_types=1);

namespace App\Controllers\Staff;

use App\Core\Controller;
use App\Core\Db;
use App\Core\Request;
use App\Core\Response;
use App\Services\AffordabilityService;
use App\Services\ApplicationService;
use App\Services\ApprovalService;
use App\Services\AuditLogger;
use App\Services\DocumentService;
use App\Services\DocumentTypes;
use App\Services\LoanCalculator;
use App\Services\NotificationService;
use App\Services\OfferService;
use App\Services\ProfileService;

/** The application workspace shared by consultants and administrators. */
final class WorkspaceController extends Controller
{
    public function show(Request $r, string $id): Response
    {
        $u = $this->user();
        $app = $this->load($id, $u);
        $profile = ProfileService::get((int) $app['applicant_id']);
        $business = $app['business_id'] ? Db::one('SELECT * FROM businesses WHERE id = ?', [$app['business_id']]) : null;
        $docs = DocumentService::forApplication((int) $app['id']);
        $product = Db::one('SELECT * FROM loan_products WHERE id = ?', [$app['product_id']]);
        $canDecide = true;
        try {
            ApprovalService::assertCanDecide($app, $u);
        } catch (\DomainException $e) {
            $canDecide = false;
        }
        $quote = ApplicationService::productAvailable($product)
            ? LoanCalculator::quoteFrom($product, (float) $app['amount_requested'], (int) $app['term_months'])
            : null;
        return $this->view('staff/application', [
            'title' => $app['reference'], 'app' => $app, 'user' => $u, 'profile' => $profile, 'business' => $business, 'docs' => $docs,
            'requests' => Db::all('SELECT * FROM document_requests WHERE application_id = ? ORDER BY id DESC', [$app['id']]),
            'assessment' => Db::one('SELECT a.*, u.first_name, u.last_name FROM assessments a JOIN users u ON u.id = a.assessed_by WHERE a.application_id = ? ORDER BY a.id DESC LIMIT 1', [$app['id']]),
            'recommendation' => Db::one('SELECT r.*, u.first_name, u.last_name FROM recommendations r JOIN users u ON u.id = r.consultant_id WHERE r.application_id = ? ORDER BY r.id DESC LIMIT 1', [$app['id']]),
            'notes' => Db::all('SELECT n.*, u.first_name, u.last_name FROM application_notes n JOIN users u ON u.id = n.user_id WHERE n.application_id = ? ORDER BY n.id DESC', [$app['id']]),
            'messages' => Db::all('SELECT m.*, u.first_name, u.last_name, u.role FROM messages m JOIN users u ON u.id = m.sender_id WHERE m.application_id = ? ORDER BY m.id', [$app['id']]),
            'history' => ApplicationService::history((int) $app['id']),
            'offer' => OfferService::current((int) $app['id']),
            'consultants' => $u['role'] === 'admin' ? Db::all('SELECT id, first_name, last_name FROM users WHERE role = "consultant" AND status = "active" ORDER BY first_name') : [],
            'isHandler' => ApplicationService::isHandler($u, $app),
            'canDecide' => $canDecide,
            'canAllocate' => $u['role'] === 'admin' && in_array($app['status'], ['submitted', 'in_review', 'documents_pending'], true),
            'docTypes' => DocumentTypes::applicantTypes($app['category']),
            'required' => DocumentTypes::required($app['category'], $profile['employment_status'] ?? null),
            'quote' => $quote, 'product' => $product, 'maxRatio' => AffordabilityService::maxRatio(),
            'base' => '/' . $u['role'] . '/applications/' . $app['id'],
        ]);
    }

    public function verifyDocument(Request $r, string $id, string $docId): Response
    {
        [$u, $app, $to] = $this->handler($id);
        $doc = $this->document($app, $docId);
        Db::exec('UPDATE documents SET status = "verified", reject_reason = NULL, verified_by = ?, verified_at = NOW() WHERE id = ?', [$u['id'], $doc['id']]);
        AuditLogger::log((int) $u['id'], 'document.verified', 'document', (int) $doc['id']);
        $this->flash('success', DocumentTypes::label($doc['doc_type']) . ' verified.');
        return $this->redirect($to);
    }

    public function rejectDocument(Request $r, string $id, string $docId): Response
    {
        [$u, $app, $to] = $this->handler($id);
        $doc = $this->document($app, $docId);
        $reason = mb_substr($r->input('reason'), 0, 255);
        if ($reason === '') {
            return $this->fail($to, 'Say why the document is rejected so the applicant can fix it.');
        }
        Db::tx(function () use ($u, $app, $doc, $reason) {
            Db::exec('UPDATE documents SET status = "rejected", reject_reason = ?, verified_by = ?, verified_at = NOW() WHERE id = ?', [$reason, $u['id'], $doc['id']]);
            Db::exec('INSERT INTO document_requests (application_id, requested_by, doc_type, message) VALUES (?, ?, ?, ?)', [$app['id'], $u['id'], $doc['doc_type'], 'Please upload a new ' . strtolower(DocumentTypes::label($doc['doc_type'])) . ': ' . $reason]);
            if ($app['status'] === 'in_review') {
                ApplicationService::transition((int) $app['id'], 'documents_pending', (int) $u['id'], 'Document rejected');
            }
        });
        AuditLogger::log((int) $u['id'], 'document.rejected', 'document', (int) $doc['id'], ['reason' => $reason]);
        NotificationService::notify((int) $app['applicant_id'], 'A document needs replacing', DocumentTypes::label($doc['doc_type']) . ': ' . $reason, '/applicant/applications/' . $app['id']);
        $this->flash('success', 'Document rejected and a replacement requested.');
        return $this->redirect($to);
    }

    public function requestDocuments(Request $r, string $id): Response
    {
        [$u, $app, $to] = $this->handler($id);
        $type = $r->input('doc_type');
        if (!in_array($type, DocumentTypes::applicantTypes($app['category']), true)) {
            return $this->fail($to, 'Choose the document you need.');
        }
        if (!in_array($app['status'], ['in_review', 'documents_pending'], true)) {
            return $this->fail($to, 'Documents can only be requested while the application is in review.');
        }
        $message = mb_substr($r->input('message'), 0, 500) ?: 'Please upload ' . strtolower(DocumentTypes::label($type)) . '.';
        Db::tx(function () use ($u, $app, $type, $message) {
            Db::exec('INSERT INTO document_requests (application_id, requested_by, doc_type, message) VALUES (?, ?, ?, ?)', [$app['id'], $u['id'], $type, $message]);
            if ($app['status'] === 'in_review') {
                ApplicationService::transition((int) $app['id'], 'documents_pending', (int) $u['id'], 'Additional document requested');
            }
        });
        NotificationService::notify((int) $app['applicant_id'], 'We need another document', $message, '/applicant/applications/' . $app['id']);
        $this->flash('success', 'Request sent to the applicant.');
        return $this->redirect($to);
    }

    public function assess(Request $r, string $id): Response
    {
        [$u, $app, $to] = $this->handler($id);
        if ($app['status'] !== 'in_review') {
            return $this->fail($to, 'The assessment can only be completed while the application is in review.');
        }
        $n = fn(string $k) => ProfileService::money($r->post[$k] ?? '');
        $vals = ['gross' => $n('gross_income'), 'net' => $n('net_income'), 'rent' => $n('exp_rent'), 'transport' => $n('exp_transport'), 'food' => $n('exp_food'), 'debt' => $n('exp_debt'), 'other' => $n('exp_other')];
        foreach ($vals as $v) {
            if ($v === null || $v < 0) {
                return $this->fail($to, 'Enter every income and expense figure (use 0 where there is none).');
            }
        }
        if ($vals['net'] > $vals['gross']) {
            return $this->fail($to, 'Net income cannot be more than gross income.');
        }
        $product = Db::one('SELECT * FROM loan_products WHERE id = ?', [$app['product_id']]);
        if (!ApplicationService::productAvailable($product)) {
            return $this->fail($to, 'The product is not configured, so an instalment cannot be calculated.');
        }
        $q = LoanCalculator::quoteFrom($product, (float) $app['amount_requested'], (int) $app['term_months']);
        $calc = AffordabilityService::calculate($vals['net'], [$vals['rent'], $vals['transport'], $vals['food'], $vals['debt'], $vals['other']], $q['installment']);
        Db::exec(
            'INSERT INTO assessments (application_id, assessed_by, gross_income, net_income, exp_rent, exp_transport, exp_food, exp_debt, exp_other, proposed_installment, disposable_income, max_ratio, affordable, notes)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [$app['id'], $u['id'], $vals['gross'], $vals['net'], $vals['rent'], $vals['transport'], $vals['food'], $vals['debt'], $vals['other'], $q['installment'], $calc['disposable'], $calc['max_ratio'], $calc['affordable'] ? 1 : 0, mb_substr($r->input('notes'), 0, 1000) ?: null]
        );
        AuditLogger::log((int) $u['id'], 'assessment.saved', 'application', (int) $app['id'], ['affordable' => $calc['affordable']]);
        $this->flash($calc['affordable'] ? 'success' : 'warning', 'Assessment saved. The instalment is ' . ($calc['affordable'] ? 'within' : 'above') . ' the affordability limit.');
        return $this->redirect($to);
    }

    public function note(Request $r, string $id): Response
    {
        $u = $this->user();
        $app = $this->load($id, $u);
        $body = mb_substr($r->input('body'), 0, 2000);
        if ($body === '') {
            return $this->fail($this->base($u, $app), 'Write the note first.');
        }
        Db::exec('INSERT INTO application_notes (application_id, user_id, body) VALUES (?, ?, ?)', [$app['id'], $u['id'], $body]);
        $this->flash('success', 'Internal note added. The applicant cannot see it.');
        return $this->redirect($this->base($u, $app));
    }

    public function message(Request $r, string $id): Response
    {
        [$u, $app, $to] = $this->handler($id);
        $body = mb_substr($r->input('body'), 0, 2000);
        if ($body === '' || $app['status'] === 'draft') {
            return $this->fail($to, 'Write a message first.');
        }
        Db::exec('INSERT INTO messages (application_id, sender_id, body) VALUES (?, ?, ?)', [$app['id'], $u['id'], $body]);
        NotificationService::notify((int) $app['applicant_id'], 'New message from your consultant', $app['reference'], '/applicant/applications/' . $app['id']);
        $this->flash('success', 'Message sent to the applicant.');
        return $this->redirect($to);
    }

    public function recommend(Request $r, string $id): Response
    {
        [$u, $app, $to] = $this->handler($id);
        $amount = ProfileService::money($r->post['amount'] ?? '');
        try {
            ApprovalService::recommend($app, $u, $r->input('recommendation'), $amount, (int) $r->input('term_months') ?: null, $r->input('reason'));
        } catch (\DomainException $e) {
            return $this->fail($to, $e->getMessage());
        }
        $this->flash('success', 'Recommendation submitted for a decision.');
        return $this->redirect($to);
    }

    public function approve(Request $r, string $id): Response
    {
        $u = $this->user();
        $app = $this->load($id, $u);
        $amount = ProfileService::money($r->post['amount'] ?? '');
        try {
            if ($amount === null) {
                throw new \DomainException('Enter the approved amount.');
            }
            ApprovalService::approve($app, $u, $amount, (int) $r->input('term_months'), $r->input('reason'));
        } catch (\DomainException $e) {
            return $this->fail($this->base($u, $app), $e->getMessage());
        }
        $this->flash('success', 'Approved. The offer has been sent to the applicant.');
        return $this->redirect($this->base($u, $app));
    }

    public function decline(Request $r, string $id): Response
    {
        $u = $this->user();
        $app = $this->load($id, $u);
        try {
            ApprovalService::decline($app, $u, $r->input('reason'));
        } catch (\DomainException $e) {
            return $this->fail($this->base($u, $app), $e->getMessage());
        }
        $this->flash('success', 'The application has been declined.');
        return $this->redirect($this->base($u, $app));
    }

    public function returnToReview(Request $r, string $id): Response
    {
        $u = $this->user();
        $app = $this->load($id, $u);
        try {
            ApprovalService::returnToReview($app, $u, $r->input('reason'));
        } catch (\DomainException $e) {
            return $this->fail($this->base($u, $app), $e->getMessage());
        }
        $this->flash('success', 'Returned to the consultant for review.');
        return $this->redirect($this->base($u, $app));
    }

    /** @return array the application, 404 when the user may not see it */
    private function load(string $id, array $u): array
    {
        $app = ApplicationService::find((int) $id);
        if (!$app || !ApplicationService::canView($u, $app)) {
            $this->abort(404);
        }
        return $app;
    }

    /** @return array{0: array, 1: array, 2: string} user, application and redirect target for handler-only actions */
    private function handler(string $id): array
    {
        $u = $this->user();
        $app = $this->load($id, $u);
        if (!ApplicationService::isHandler($u, $app)) {
            $this->abort(403, 'This application is allocated to another consultant.');
        }
        return [$u, $app, $this->base($u, $app)];
    }

    private function base(array $u, array $app): string
    {
        return '/' . $u['role'] . '/applications/' . $app['id'];
    }

    private function document(array $app, string $docId): array
    {
        $doc = Db::one('SELECT * FROM documents WHERE id = ? AND application_id = ?', [(int) $docId, $app['id']]);
        return $doc ?? $this->abort(404);
    }
}
