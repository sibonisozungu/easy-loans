<?php
declare(strict_types=1);

namespace App\Controllers\Staff;

use App\Core\Controller;
use App\Core\Db;
use App\Core\Request;
use App\Core\Response;
use App\Services\ApplicationService;
use App\Services\AuditLogger;
use App\Services\DisbursementService;
use App\Services\NotificationService;
use App\Services\OfferService;
use App\Services\ProfileService;
use App\Services\RepaymentService;

final class FinanceController extends Controller
{
    public function dashboard(Request $r): Response
    {
        $u = $this->user();
        $awaiting = Db::all(
            'SELECT a.id, a.reference, a.amount_requested, a.status, u.first_name, u.last_name, p.name AS product_name,
                    (SELECT d.status FROM disbursements d WHERE d.application_id = a.id ORDER BY d.id DESC LIMIT 1) AS disb_status,
                    (SELECT d.maker_id FROM disbursements d WHERE d.application_id = a.id ORDER BY d.id DESC LIMIT 1) AS maker_id
             FROM applications a JOIN users u ON u.id = a.applicant_id JOIN loan_products p ON p.id = a.product_id
             WHERE a.status = "awaiting_disbursement" ORDER BY a.id'
        );
        $unreconciled = Db::all(
            'SELECT r.*, l.loan_number FROM repayments r JOIN loans l ON l.id = r.loan_id WHERE r.reconciled_at IS NULL ORDER BY r.id DESC LIMIT 50'
        );
        $arrears = Db::all(
            'SELECT l.id, l.loan_number, u.first_name, u.last_name, COUNT(*) AS missed, SUM(s.total_due - s.paid_amount) AS amount, MIN(s.due_date) AS since
             FROM repayment_schedule s JOIN loans l ON l.id = s.loan_id JOIN users u ON u.id = l.applicant_id
             WHERE l.status = "active" AND s.status <> "paid" AND s.due_date < CURDATE() GROUP BY l.id ORDER BY since'
        );
        $settlements = Db::all(
            'SELECT s.*, l.loan_number, u.first_name, u.last_name FROM settlement_requests s JOIN loans l ON l.id = s.loan_id JOIN users u ON u.id = l.applicant_id WHERE s.status = "requested" ORDER BY s.id'
        );
        return $this->view('finance/dashboard', ['title' => 'Finance dashboard', 'user' => $u, 'awaiting' => $awaiting, 'unreconciled' => $unreconciled, 'arrears' => $arrears, 'settlements' => $settlements]);
    }

    public function application(Request $r, string $id): Response
    {
        $u = $this->user();
        $app = $this->app($id, $u);
        $disb = DisbursementService::current((int) $app['id']);
        $beneficiary = null;
        if ($disb && in_array($disb['status'], ['banking_verified', 'pending_verification'], true)) {
            $beneficiary = DisbursementService::beneficiary($disb);
            AuditLogger::log((int) $u['id'], 'bank_details.viewed', 'application', (int) $app['id']);
        }
        $src = $app['category'] === 'business' && $app['business_id']
            ? Db::one('SELECT bank_name, bank_account_holder, bank_account_last4, bank_branch_code, bank_account_type, bank_proof_id FROM businesses WHERE id = ?', [$app['business_id']])
            : ProfileService::get((int) $app['applicant_id']);
        return $this->view('finance/application', [
            'title' => $app['reference'], 'app' => $app, 'user' => $u, 'disb' => $disb, 'beneficiary' => $beneficiary,
            'bankSummary' => $src, 'offer' => OfferService::current((int) $app['id']),
            'proof' => $disb && $disb['proof_document_id'] ? Db::one('SELECT id, original_name FROM documents WHERE id = ?', [$disb['proof_document_id']]) : null,
            'loan' => Db::one('SELECT id, loan_number FROM loans WHERE application_id = ?', [$app['id']]),
            'history' => Db::all('SELECT d.*, m.first_name AS m_first, m.last_name AS m_last, c.first_name AS c_first, c.last_name AS c_last FROM disbursements d LEFT JOIN users m ON m.id = d.maker_id LEFT JOIN users c ON c.id = d.checker_id WHERE d.application_id = ? ORDER BY d.id DESC', [$app['id']]),
        ]);
    }

    public function verifyBanking(Request $r, string $id): Response
    {
        $u = $this->user();
        $app = $this->app($id, $u);
        try {
            DisbursementService::verifyBanking($app, $u);
        } catch (\DomainException $e) {
            return $this->fail('/finance/applications/' . $app['id'], $e->getMessage());
        }
        $this->flash('success', 'Beneficiary banking details verified. Now record the transfer.');
        return $this->redirect('/finance/applications/' . $app['id']);
    }

    public function record(Request $r, string $id): Response
    {
        $u = $this->user();
        $app = $this->app($id, $u);
        try {
            DisbursementService::record($app, $u, $r->input('paid_date'), $r->input('bank_reference'), $_FILES['proof'] ?? []);
        } catch (\DomainException $e) {
            return $this->fail('/finance/applications/' . $app['id'], $e->getMessage());
        }
        $this->flash('success', 'Transfer recorded. A second finance officer must now verify it.');
        return $this->redirect('/finance/applications/' . $app['id']);
    }

    public function check(Request $r, string $id): Response
    {
        $u = $this->user();
        $app = $this->app($id, $u);
        $approve = $r->input('decision') === 'verify';
        try {
            DisbursementService::check($app, $u, $approve, $r->input('note'));
        } catch (\DomainException $e) {
            return $this->fail('/finance/applications/' . $app['id'], $e->getMessage());
        }
        $this->flash('success', $approve ? 'Payment verified. The loan is now active and the repayment schedule has been created.' : 'Payment rejected and sent back to the maker.');
        return $this->redirect('/finance/applications/' . $app['id']);
    }

    public function loans(Request $r): Response
    {
        $rows = Db::all(
            'SELECT l.id, l.loan_number, l.principal, l.status, l.installment, l.disbursed_on, u.first_name, u.last_name,
                    (SELECT COALESCE(SUM(s.total_due - s.paid_amount), 0) FROM repayment_schedule s WHERE s.loan_id = l.id) AS outstanding,
                    (SELECT COUNT(*) FROM repayment_schedule s WHERE s.loan_id = l.id AND s.status <> "paid" AND s.due_date < CURDATE()) AS overdue
             FROM loans l JOIN users u ON u.id = l.applicant_id ORDER BY l.id DESC LIMIT 200'
        );
        return $this->view('finance/loans', ['title' => 'Loans', 'rows' => $rows]);
    }

    public function loan(Request $r, string $id): Response
    {
        $u = $this->user();
        $loan = $this->loanRow($id);
        return $this->view('shared/loan', $this->loanData($loan) + ['title' => $loan['loan_number'], 'staff' => true, 'user' => $u, 'back' => '/finance/loans']);
    }

    public function recordRepayment(Request $r, string $id): Response
    {
        $u = $this->user();
        $loan = $this->loanRow($id);
        try {
            RepaymentService::record($loan, $u, ProfileService::money($r->post['amount'] ?? ''), $r->input('paid_date'), $r->input('method'), $r->input('bank_reference'), $r->input('note'));
        } catch (\DomainException $e) {
            return $this->fail('/finance/loans/' . $loan['id'], $e->getMessage());
        }
        $this->flash('success', 'Repayment recorded and allocated to the oldest instalments. A second officer must reconcile it.');
        return $this->redirect('/finance/loans/' . $loan['id']);
    }

    public function reconcile(Request $r, string $repaymentId): Response
    {
        $u = $this->user();
        $rep = Db::one('SELECT loan_id FROM repayments WHERE id = ?', [(int) $repaymentId]) ?? $this->abort(404);
        try {
            RepaymentService::reconcile((int) $repaymentId, $u);
        } catch (\DomainException $e) {
            return $this->fail('/finance/loans/' . $rep['loan_id'], $e->getMessage());
        }
        $this->flash('success', 'Payment reconciled.');
        return $this->redirect('/finance/loans/' . $rep['loan_id']);
    }

    public function provideSettlement(Request $r, string $settlementId): Response
    {
        $u = $this->user();
        $req = Db::one('SELECT s.*, l.applicant_id FROM settlement_requests s JOIN loans l ON l.id = s.loan_id WHERE s.id = ? AND s.status = "requested"', [(int) $settlementId]) ?? $this->abort(404);
        $amount = RepaymentService::settlementFigure((int) $req['loan_id']);
        Db::exec('UPDATE settlement_requests SET status = "provided", settlement_amount = ?, valid_until = DATE_ADD(CURDATE(), INTERVAL 7 DAY), provided_by = ?, provided_at = NOW() WHERE id = ?', [$amount, $u['id'], $req['id']]);
        AuditLogger::log((int) $u['id'], 'settlement.provided', 'loan', (int) $req['loan_id'], ['amount' => $amount]);
        NotificationService::notify((int) $req['applicant_id'], 'Your settlement figure is ready', 'See it on your loan page.', '/applicant/loans/' . $req['loan_id']);
        $this->flash('success', 'Settlement figure of ' . money($amount) . ' sent to the applicant, valid for 7 days.');
        return $this->redirect('/finance');
    }

    public static function loanData(array $loan): array
    {
        return [
            'loan' => $loan,
            'schedule' => RepaymentService::schedule((int) $loan['id']),
            'summary' => RepaymentService::summary((int) $loan['id']),
            'repayments' => Db::all('SELECT r.*, u.first_name, u.last_name, c.first_name AS c_first, c.last_name AS c_last FROM repayments r JOIN users u ON u.id = r.recorded_by LEFT JOIN users c ON c.id = r.reconciled_by WHERE r.loan_id = ? ORDER BY r.paid_date DESC, r.id DESC', [$loan['id']]),
            'settlements' => Db::all('SELECT * FROM settlement_requests WHERE loan_id = ? ORDER BY id DESC', [$loan['id']]),
            'borrower' => Db::one('SELECT first_name, last_name, email FROM users WHERE id = ?', [$loan['applicant_id']]),
        ];
    }

    private function app(string $id, array $u): array
    {
        $app = ApplicationService::find((int) $id);
        if (!$app || !ApplicationService::canView($u, $app)) {
            $this->abort(404);
        }
        return $app;
    }

    private function loanRow(string $id): array
    {
        return Db::one('SELECT * FROM loans WHERE id = ?', [(int) $id]) ?? $this->abort(404);
    }
}
