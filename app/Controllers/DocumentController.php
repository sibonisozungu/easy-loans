<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Db;
use App\Core\Request;
use App\Core\Response;
use App\Services\ApplicationService;
use App\Services\AgreementPdf;
use App\Services\AuditLogger;
use App\Services\DocumentService;
use App\Services\ProfileService;

/** The only way to read an uploaded document. Files are outside the web root. */
final class DocumentController extends Controller
{
    /** Signed agreement as a PDF, for the applicant and for staff who may open the application. */
    public function agreementPdf(Request $r, string $id): Response
    {
        $u = $this->user();
        $ag = Db::one('SELECT * FROM agreements WHERE id = ?', [(int) $id]);
        $app = $ag ? ApplicationService::find((int) $ag['application_id']) : null;
        if (!$ag || !$app || !ApplicationService::canView($u, $app)) {
            $this->abort(404);
        }
        if (!AgreementPdf::available()) {
            $this->abort(503, 'PDF generation is not installed on this server. Use the printable agreement instead.');
        }
        // The PDF is locked with the applicant's ID number, so a forwarded or lost file cannot be opened.
        $idNumber = ProfileService::idNumber(ProfileService::get((int) $app['applicant_id']));
        if (!$idNumber) {
            $this->abort(409, 'The applicant ID number is missing, so the agreement PDF cannot be protected.');
        }
        AuditLogger::log((int) $u['id'], 'agreement.pdf', 'agreement', (int) $ag['id']);
        $pdf = AgreementPdf::render($ag, $idNumber);
        return new Response(200, $pdf, ['Content-Type' => 'application/pdf', 'Content-Disposition' => 'inline; filename="' . $ag['reference'] . '.pdf"', 'Content-Security-Policy' => "default-src 'none'; sandbox", 'Cache-Control' => 'private, no-store']);
    }

    /** Proof of bank account, for the owner and the staff who handle their loans. */
    public function bankProof(Request $r, string $id): Response
    {
        $u = $this->user();
        $proof = \App\Services\BankProofService::find((int) $id);
        if (!$proof || !\App\Services\BankProofService::canView($u, $proof)) {
            $this->abort(404);
        }
        $path = \App\Services\BankProofService::path($proof);
        if (!is_file($path)) {
            $this->abort(404, 'The file is missing from storage.');
        }
        AuditLogger::log((int) $u['id'], 'bank_proof.viewed', 'bank_proof', (int) $proof['id']);
        return Response::file($path, $proof['mime_type'], $proof['original_name'], true);
    }

    public function download(Request $r, string $id): Response
    {
        $u = $this->user();
        $doc = Db::one('SELECT * FROM documents WHERE id = ?', [(int) $id]);
        $app = $doc ? ApplicationService::find((int) $doc['application_id']) : null;
        if (!$doc || !$app || !ApplicationService::canView($u, $app)) {
            $this->abort(404);
        }
        $path = DocumentService::path($doc);
        if (!is_file($path)) {
            $this->abort(404, 'The file is missing from storage.');
        }
        AuditLogger::log((int) $u['id'], 'document.viewed', 'document', (int) $doc['id']);
        return Response::file($path, $doc['mime_type'], $doc['original_name'], true);
    }
}
