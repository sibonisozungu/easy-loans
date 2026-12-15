<?php
declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\Db;
use App\Core\Request;
use App\Core\Response;
use App\Services\ApplicationService;
use App\Services\ProfileService;
use App\Services\RepaymentService;

/** Read-only API for a signed-in applicant. Every query is limited to the caller's own records. */
final class ApplicantApiController
{
    public function profile(Request $r): Response
    {
        $u = \App\Services\AuthService::currentUser();
        $p = ProfileService::get((int) $u['id']);
        return Response::json(['data' => [
            'first_name' => $u['first_name'], 'last_name' => $u['last_name'], 'email' => $u['email'], 'email_verified' => $u['email_verified_at'] !== null,
            'phone' => $p['phone'] ?? null, 'id_number_last4' => $p['id_number_last4'] ?? null, 'profile_complete' => ProfileService::missing((int) $u['id']) === [],
        ]]);
    }

    public function applications(Request $r): Response
    {
        $u = \App\Services\AuthService::currentUser();
        $rows = Db::all(
            'SELECT a.id, a.reference, p.name AS product, a.amount_requested, a.term_months, a.status, a.submitted_at
             FROM applications a JOIN loan_products p ON p.id = a.product_id WHERE a.applicant_id = ? ORDER BY a.id DESC',
            [$u['id']]
        );
        return Response::json(['data' => $rows]);
    }

    public function application(Request $r, string $id): Response
    {
        $u = \App\Services\AuthService::currentUser();
        $app = ApplicationService::find((int) $id);
        if (!$app || (int) $app['applicant_id'] !== (int) $u['id']) {
            return Response::json(['error' => ['code' => 'not_found', 'message' => 'Application not found.']], 404);
        }
        $docs = Db::all('SELECT id, doc_type, original_name, status, created_at FROM documents WHERE application_id = ? ORDER BY id', [$app['id']]);
        $offer = Db::one('SELECT amount, term_months, installment, total_repayable, expires_at, status FROM offers WHERE application_id = ? ORDER BY id DESC LIMIT 1', [$app['id']]);
        return Response::json(['data' => [
            'id' => (int) $app['id'], 'reference' => $app['reference'], 'product' => $app['product_name'], 'status' => $app['status'],
            'amount_requested' => $app['amount_requested'], 'term_months' => (int) $app['term_months'], 'purpose' => $app['purpose'],
            'documents' => $docs, 'offer' => $offer,
        ]]);
    }

    public function loan(Request $r, string $id): Response
    {
        $u = \App\Services\AuthService::currentUser();
        $loan = Db::one('SELECT id, loan_number, principal, term_months, installment, total_repayable, status, disbursed_on FROM loans WHERE id = ? AND applicant_id = ?', [(int) $id, $u['id']]);
        if (!$loan) {
            return Response::json(['error' => ['code' => 'not_found', 'message' => 'Loan not found.']], 404);
        }
        return Response::json(['data' => $loan + ['summary' => RepaymentService::summary((int) $loan['id']), 'schedule' => RepaymentService::schedule((int) $loan['id'])]]);
    }
}
