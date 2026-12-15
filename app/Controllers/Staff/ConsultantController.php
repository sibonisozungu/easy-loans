<?php
declare(strict_types=1);

namespace App\Controllers\Staff;

use App\Core\Controller;
use App\Core\Db;
use App\Core\Request;
use App\Core\Response;

final class ConsultantController extends Controller
{
    private const OPEN = ['in_review', 'documents_pending', 'pending_approval', 'submitted'];

    public function dashboard(Request $r): Response
    {
        $u = $this->user();
        $queue = Db::all(
            'SELECT a.id, a.reference, a.amount_requested, a.term_months, a.status, a.submitted_at, p.name AS product_name, u.first_name, u.last_name,
                    (SELECT COUNT(*) FROM document_requests d WHERE d.application_id = a.id AND d.status = "open") AS open_requests,
                    (SELECT COUNT(*) FROM documents d WHERE d.application_id = a.id AND d.status = "pending") AS docs_to_check,
                    (SELECT COUNT(*) FROM assessments s WHERE s.application_id = a.id) AS assessed,
                    (SELECT MAX(h.created_at) FROM application_status_history h WHERE h.application_id = a.id) AS last_change
             FROM applications a JOIN loan_products p ON p.id = a.product_id JOIN users u ON u.id = a.applicant_id
             WHERE a.consultant_id = ? AND a.status IN ("in_review", "documents_pending", "pending_approval") ORDER BY a.submitted_at',
            [$u['id']]
        );
        $approvals = $u['approval_limit'] !== null ? Db::all(
            'SELECT a.id, a.reference, a.amount_requested, a.escalated, p.name AS product_name, u.first_name, u.last_name
             FROM applications a JOIN loan_products p ON p.id = a.product_id JOIN users u ON u.id = a.applicant_id
             WHERE a.status = "pending_approval" AND a.consultant_id <> ? AND (a.recommended_by IS NULL OR a.recommended_by <> ?) AND a.escalated = 0 ORDER BY a.submitted_at',
            [$u['id'], $u['id']]
        ) : [];
        foreach ($queue as &$q) {
            $q += self::nextAction($q);
        }
        unset($q);
        usort($queue, fn($a, $b) => [$a['bucket_order'], $a['submitted_at']] <=> [$b['bucket_order'], $b['submitted_at']]);
        return $this->view('consultant/dashboard', ['title' => 'Consultant dashboard', 'user' => $u, 'queue' => $queue, 'approvals' => $approvals]);
    }

    /** What the consultant should do next with an allocated application, and which queue group it belongs to. */
    private static function nextAction(array $q): array
    {
        if ($q['status'] === 'pending_approval') {
            return ['bucket' => 'approver', 'bucket_order' => 3, 'action' => 'With an approver'];
        }
        if ((int) $q['docs_to_check'] > 0) {
            return ['bucket' => 'mine', 'bucket_order' => 1, 'action' => 'Verify ' . (int) $q['docs_to_check'] . ' document' . ((int) $q['docs_to_check'] === 1 ? '' : 's')];
        }
        if ($q['status'] === 'documents_pending' || (int) $q['open_requests'] > 0) {
            return ['bucket' => 'applicant', 'bucket_order' => 2, 'action' => 'Waiting for the applicant'];
        }
        if ((int) $q['assessed'] === 0) {
            return ['bucket' => 'mine', 'bucket_order' => 1, 'action' => 'Complete the assessment'];
        }
        return ['bucket' => 'mine', 'bucket_order' => 1, 'action' => 'Submit a recommendation'];
    }

    public function reports(Request $r): Response
    {
        $u = $this->user();
        $stats = Db::one(
            'SELECT COUNT(*) AS total,
                    SUM(status IN ("in_review","documents_pending","pending_approval")) AS open_count,
                    SUM(status IN ("offer_issued","awaiting_disbursement","active","settled")) AS approved_count,
                    SUM(status = "declined") AS declined_count,
                    AVG(CASE WHEN decided_at IS NOT NULL THEN TIMESTAMPDIFF(HOUR, submitted_at, decided_at) END) AS avg_hours
             FROM applications WHERE consultant_id = ?',
            [$u['id']]
        );
        $history = Db::all(
            'SELECT a.id, a.reference, a.status, a.amount_requested, a.submitted_at, a.decided_at, p.name AS product_name,
                    TIMESTAMPDIFF(HOUR, a.submitted_at, a.decided_at) AS hours
             FROM applications a JOIN loan_products p ON p.id = a.product_id WHERE a.consultant_id = ? ORDER BY a.id DESC LIMIT 100',
            [$u['id']]
        );
        return $this->view('consultant/reports', ['title' => 'My reports', 'stats' => $stats, 'history' => $history]);
    }
}
