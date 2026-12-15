<?php
declare(strict_types=1);

namespace App\Controllers\Applicant;

use App\Controllers\Staff\FinanceController;
use App\Core\Controller;
use App\Core\Db;
use App\Core\Request;
use App\Core\Response;
use App\Services\AuditLogger;
use App\Services\NotificationService;

final class LoanController extends Controller
{
    public function show(Request $r, string $id): Response
    {
        $u = $this->user();
        $loan = $this->mine($id, $u);
        return $this->view('shared/loan', FinanceController::loanData($loan) + ['title' => $loan['loan_number'], 'staff' => false, 'user' => $u, 'back' => '/applicant']);
    }

    public function requestSettlement(Request $r, string $id): Response
    {
        $u = $this->user();
        $loan = $this->mine($id, $u);
        $to = '/applicant/loans/' . $loan['id'];
        if ($loan['status'] !== 'active') {
            return $this->fail($to, 'Settlement figures are only available for active loans.');
        }
        if ((int) Db::value('SELECT COUNT(*) FROM settlement_requests WHERE loan_id = ? AND status = "requested"', [$loan['id']]) > 0) {
            return $this->fail($to, 'You already have a settlement request waiting for a reply.');
        }
        $sid = Db::insert('INSERT INTO settlement_requests (loan_id, requested_by) VALUES (?, ?)', [$loan['id'], $u['id']]);
        AuditLogger::log((int) $u['id'], 'settlement.requested', 'loan', (int) $loan['id']);
        NotificationService::notifyRole('finance', 'Settlement figure requested', $loan['loan_number'], '/finance');
        $this->flash('success', 'We have received your request and will send your settlement figure.');
        return $this->redirect($to);
    }

    private function mine(string $id, array $u): array
    {
        $loan = Db::one('SELECT * FROM loans WHERE id = ? AND applicant_id = ?', [(int) $id, $u['id']]);
        return $loan ?? $this->abort(404);
    }
}
