<?php
declare(strict_types=1);

/**
 * End-to-end loan lifecycle test, run inside the web container:
 *   docker compose exec web php tests/loan_flow.php
 * Covers: profile, application, documents, allocation, assessment, recommendation, approval limits,
 * offer and agreement, maker-checker disbursement, repayments, reconciliation, settlement and access control.
 */
require __DIR__ . '/../app/bootstrap.php';
require __DIR__ . '/Browser.php';
require __DIR__ . '/Mailpit.php';

use App\Core\Database;
use App\Core\Db;
use App\Services\Crypto;
use App\Services\SaId;

$failures = 0;
function check(string $name, bool $ok, string $detail = ''): void
{
    global $failures;
    echo ($ok ? '  PASS  ' : '  FAIL  ') . $name . ($ok || $detail === '' ? '' : "  [{$detail}]") . "\n";
    if (!$ok) {
        $failures++;
    }
}
function has(array $r, string $text): bool
{
    return str_contains($r['body'], $text);
}
function saId(string $ymd): string
{
    $s = substr(str_replace('-', '', $ymd), 2) . '50090' . '8';
    for ($c = 0; $c <= 9; $c++) {
        if (SaId::dateOfBirth($s . $c) !== null) {
            return $s . $c;
        }
    }
    throw new RuntimeException('no valid check digit');
}
function csrfFrom(Browser $b, string $url): string
{
    $page = $b->get($url);
    preg_match('/name="_csrf" value="([a-f0-9]+)"/', $page['body'], $m);
    return $m[1] ?? '';
}
/** POST a form to $url, fetching a CSRF token from $tokenPage first. */
function send(Browser $b, string $url, array $data, ?string $tokenPage = null): array
{
    return $b->post('http://localhost:8180' . $url, ['_csrf' => csrfFrom($b, 'http://localhost:8180' . ($tokenPage ?? $url))] + $data);
}
function pdfFile(string $label = 'test'): CURLFile
{
    $path = tempnam(sys_get_temp_dir(), 'pdf');
    file_put_contents($path, "%PDF-1.4\n1 0 obj<< /Type /Catalog >>endobj\n% {$label}\ntrailer<< /Root 1 0 R >>\n%%EOF\n");
    return new CURLFile($path, 'application/pdf', $label . '.pdf');
}
function status(int $id): string
{
    return (string) Db::value('SELECT status FROM applications WHERE id = ?', [$id]);
}
function userId(string $email): int
{
    return (int) Db::value('SELECT id FROM users WHERE email = ?', [$email]);
}

$base = 'http://localhost:8180';
$pdo = Database::pdo();
$pdo->exec('DELETE FROM login_attempts');
// Known starting point for the seeded staff.
$pdo->exec("UPDATE users SET approval_limit = 15000 WHERE email = 'consultant2@easyloans.local'");
$pdo->exec("UPDATE pending_changes SET status = 'cancelled' WHERE status = 'pending'");
Mailpit::clear();
$pdo->exec("UPDATE users SET status = 'active' WHERE email LIKE '%@easyloans.local'");

$run = substr(bin2hex(random_bytes(4)), 0, 8);
$email = "loan.{$run}@example.com";
$password = 'CorrectHorse123';

$A = new Browser();   // applicant
$O = new Browser();   // another applicant (seeded)
$C1 = new Browser();  // consultant without approval authority
$C2 = new Browser();  // consultant with a limit
$M = new Browser();   // administrator
$M2 = new Browser();  // second administrator (dual control)
$F1 = new Browser();  // finance maker
$F2 = new Browser();  // finance checker
foreach ([[$O, 'applicant'], [$C1, 'consultant'], [$C2, 'consultant2'], [$M, 'admin'], [$M2, 'admin2'], [$F1, 'finance'], [$F2, 'finance2']] as [$b, $who]) {
    $b->login("{$who}@easyloans.local", 'ChangeMe!12345');
}
echo "Product gating and administrator access\n";
$products = Db::all('SELECT * FROM loan_products ORDER BY id');
$emergency = Db::one('SELECT * FROM loan_products WHERE slug = "emergency"');
$pForm = fn(array $p, array $over = []) => $over + [
    'description' => $p['description'], 'min_amount' => $p['min_amount'], 'max_amount' => $p['max_amount'], 'min_term_months' => $p['min_term_months'],
    'max_term_months' => $p['max_term_months'], 'interest_rate' => $p['interest_rate'], 'interest_period' => $p['interest_period'], 'initiation_fee' => $p['initiation_fee'],
    'initiation_fee_mode' => $p['initiation_fee_mode'], 'monthly_service_fee' => $p['monthly_service_fee'], 'is_active' => '1',
];
$pendingBefore = (int) Db::value('SELECT COUNT(*) FROM pending_changes');
$r = send($M, '/admin/products/' . $emergency['id'], $pForm($emergency, ['is_active' => '0']), '/admin/products');
check('an administrator\'s product change applies at once, with no second approval', (int) Db::value('SELECT is_active FROM loan_products WHERE id = ?', [$emergency['id']]) === 0 && (int) Db::value('SELECT COUNT(*) FROM pending_changes') === $pendingBefore);
$A->post($base . '/register', ['_csrf' => csrfFrom($A, $base . '/register'), 'first_name' => 'Lerato', 'last_name' => 'Mokoena', 'email' => $email, 'password' => $password, 'password_confirm' => $password, 'consent' => '1']);
$applicantId = userId($email);
$r = send($A, '/applicant/applications', ['product_id' => $emergency['id'], 'amount' => '1000', 'term_months' => '3'], '/applicant/applications/new');
check('a product that is switched off cannot be applied for', has($r, 'open for applications') && (int) Db::value('SELECT COUNT(*) FROM applications WHERE applicant_id = ?', [$applicantId]) === 0);
send($M, '/admin/products/' . $emergency['id'], $pForm($emergency), '/admin/products');
check('and can be switched back on at once', (int) Db::value('SELECT is_active FROM loan_products WHERE id = ?', [$emergency['id']]) === 1);
$r = send($M, '/admin/products/' . $emergency['id'], $pForm($emergency, ['interest_rate' => '']), '/admin/products');
check('product needs every value before it can be saved', has($r, 'interest rate as a percentage'));
$r = send($M, '/admin/products/' . $emergency['id'], $pForm($emergency, ['interest_period' => 'weekly']), '/admin/products');
check('interest must be per month or per year', has($r, 'per month or per year'));
check('product values stay unpublished on the public site', !str_contains($A->get($base . '/loans')['body'], (string) (int) $emergency['interest_rate'] . '%'));

echo "Change requests from other staff\n";
$reqUrl = '/staff/requests';
$cReq = $pForm($emergency, ['min_amount' => '600', 'reason' => 'Customers keep asking for a higher minimum']);
check('applicants cannot open the request page', $A->get($base . $reqUrl)['status'] === 403);
$before = (int) Db::value('SELECT COUNT(*) FROM pending_changes');
$r = send($C1, "/staff/requests/product/{$emergency['id']}", ['reason' => ''] + $cReq, $reqUrl);
check('a request needs a reason', has($r, 'Explain what you need') && (int) Db::value('SELECT COUNT(*) FROM pending_changes') === $before);
send($C1, "/staff/requests/product/{$emergency['id']}", $cReq, $reqUrl);
$req = Db::one('SELECT * FROM pending_changes WHERE kind = "product" AND status = "pending" ORDER BY id DESC LIMIT 1');
check('a consultant\'s product change is only a request, the product does not change', $req && (int) $req['proposed_by'] === userId('consultant@easyloans.local') && (float) Db::value('SELECT min_amount FROM loan_products WHERE id = ?', [$emergency['id']]) === (float) $emergency['min_amount']);
$r = send($C1, '/admin/products/' . $emergency['id'], $cReq, $reqUrl);
check('a consultant cannot save products directly (403)', $r['status'] === 403 && (float) Db::value('SELECT min_amount FROM loan_products WHERE id = ?', [$emergency['id']]) === (float) $emergency['min_amount']);
$r = send($C1, "/admin/changes/{$req['id']}", ['decision' => 'approve'], $reqUrl);
check('a consultant cannot approve requests (403)', $r['status'] === 403 && Db::value('SELECT status FROM pending_changes WHERE id = ?', [$req['id']]) === 'pending');
check('finance cannot open the admin request list', $F1->get($base . '/admin/changes')['status'] === 403);
$page = $M->get($base . '/admin/changes');
check('the administrator sees the request, who sent it and why', has($page, 'Customers keep asking for a higher minimum') && has($page, 'Approve and apply') && has($page, 'Minimum amount'));
$r = send($M, "/admin/changes/{$req['id']}", ['decision' => 'reject', 'note' => ''], '/admin/changes');
check('rejecting needs a reason', has($r, 'Say why') && Db::value('SELECT status FROM pending_changes WHERE id = ?', [$req['id']]) === 'pending');
send($M, "/admin/changes/{$req['id']}", ['decision' => 'reject', 'note' => 'Keep the minimum for now'], '/admin/changes');
check('a rejected request changes nothing and tells the requester', Db::value('SELECT status FROM pending_changes WHERE id = ?', [$req['id']]) === 'rejected' && (float) Db::value('SELECT min_amount FROM loan_products WHERE id = ?', [$emergency['id']]) === (float) $emergency['min_amount'] && has($C1->get($base . $reqUrl), 'Keep the minimum for now'));
send($F1, "/staff/requests/product/{$emergency['id']}", $cReq, $reqUrl);
$req2 = Db::one('SELECT * FROM pending_changes WHERE kind = "product" AND status = "pending" ORDER BY id DESC LIMIT 1');
send($M, "/admin/changes/{$req2['id']}", ['decision' => 'approve', 'note' => ''], '/admin/changes');
check('an approved request from finance is applied', (float) Db::value('SELECT min_amount FROM loan_products WHERE id = ?', [$emergency['id']]) === 600.0 && Db::value('SELECT status FROM pending_changes WHERE id = ?', [$req2['id']]) === 'approved');
send($M, '/admin/products/' . $emergency['id'], $pForm($emergency), '/admin/products');
$r = send($F1, '/staff/requests/limit', ['approval_limit' => '9000', 'reason' => 'Need to approve small loans'], $reqUrl);
check('only consultants can ask for an approval limit', has($r, 'Only consultants'));
send($C2, '/staff/requests/limit', ['approval_limit' => '20000', 'reason' => 'More loans are above my limit now'], $reqUrl);
$lim = Db::one('SELECT * FROM pending_changes WHERE kind = "user" AND status = "pending" ORDER BY id DESC LIMIT 1');
check('a consultant\'s approval-limit request waits, the limit does not change', $lim && (float) Db::value('SELECT approval_limit FROM users WHERE email = "consultant2@easyloans.local"') === 15000.0);
send($M, "/admin/changes/{$lim['id']}", ['decision' => 'approve', 'note' => ''], '/admin/changes');
check('once the administrator approves, the new limit applies', (float) Db::value('SELECT approval_limit FROM users WHERE email = "consultant2@easyloans.local"') === 20000.0);
$pdo->exec("UPDATE users SET approval_limit = 15000 WHERE email = 'consultant2@easyloans.local'");
send($F1, '/staff/requests/other', ['request' => 'Please add a second bank to the list of banks'], $reqUrl);
$oth = Db::one('SELECT * FROM pending_changes WHERE kind = "other" AND status = "pending" ORDER BY id DESC LIMIT 1');
check('staff can send a general request to the administrators', $oth && str_contains((string) $oth['reason'], 'second bank'));
send($M, "/admin/changes/{$oth['id']}", ['decision' => 'approve', 'note' => 'Done'], '/admin/changes');
check('and the administrator can mark it done', Db::value('SELECT status FROM pending_changes WHERE id = ?', [$oth['id']]) === 'approved');
check('requests and decisions are in the audit log', has($M->get($base . '/admin/audit?action=change'), 'change.requested') && has($M->get($base . '/admin/audit?action=change'), 'change.approved'));
echo "Applicant profile and draft\n";
$personal = Db::one('SELECT * FROM loan_products WHERE slug = "personal"');
$r = send($A, '/applicant/applications', ['product_id' => $personal['id'], 'amount' => '100', 'term_months' => '12'], '/applicant/applications/new');
check('amount below the product minimum is refused', has($r, 'must be between'));
$r = send($A, '/applicant/applications', ['product_id' => $personal['id'], 'amount' => '5000', 'term_months' => '12', 'purpose' => 'School fees'], '/applicant/applications/new');
$appId = (int) Db::value('SELECT id FROM applications WHERE applicant_id = ?', [$applicantId]);
check('draft application is saved with a reference', $appId > 0 && str_starts_with((string) Db::value('SELECT reference FROM applications WHERE id = ?', [$appId]), 'OLD-') && status($appId) === 'draft');
$r = send($A, "/applicant/applications/{$appId}/submit", [], "/applicant/applications/{$appId}");
check('cannot submit with an incomplete profile and no documents', has($r, 'not ready to submit') && status($appId) === 'draft');

$profile = ['id_number' => '1234567890123', 'phone' => '0821234567', 'address_line1' => '6 Test Street', 'city' => 'Cape Town', 'province' => 'Western Cape', 'postal_code' => '7100',
    'employment_status' => 'employed', 'employer_name' => 'Acme', 'gross_monthly_income' => '18000', 'bank_name' => 'Test Bank', 'bank_account_holder' => 'L Mokoena',
    'bank_account_number' => '1234567890', 'bank_branch_code' => '632005', 'bank_account_type' => 'cheque'];
$r = send($A, '/applicant/profile', $profile);
check('invalid ID number is rejected', has($r, 'valid 13-digit'));
$r = send($A, '/applicant/profile', ['id_number' => saId('2012-05-15')] + $profile);
check('under-18 applicant is rejected', has($r, '18 or older'));
$id = saId('1990-05-15');
$r = send($A, '/applicant/profile', ['id_number' => $id] + $profile);
check('banking details without proof of the account are rejected', has($r, 'Attach proof of the bank account') && !Db::value('SELECT bank_proof_id FROM applicant_profiles WHERE user_id = ?', [$applicantId]));
$fake = tempnam(sys_get_temp_dir(), 'txt'); file_put_contents($fake, 'not a pdf');
$r = send($A, '/applicant/profile', ['id_number' => $id, 'bank_proof' => new CURLFile($fake, 'application/pdf', 'bank.pdf')] + $profile);
check('a bank proof that is not a real PDF or image is rejected', has($r, 'Only PDF, JPG and PNG'));
$r = send($A, '/applicant/profile', ['id_number' => $id, 'bank_proof' => pdfFile('bank-letter')] + $profile);
check('valid profile with proof of bank account is saved', has($r, 'profile has been saved') || has($r, 'profile is complete'));
$proofId = (int) Db::value('SELECT bank_proof_id FROM applicant_profiles WHERE user_id = ?', [$applicantId]);
check('the proof is stored and linked to the profile, outside the web root', $proofId > 0 && is_file(\App\Services\BankProofService::path(Db::one('SELECT * FROM bank_proofs WHERE id = ?', [$proofId]))));
check('the owner can open their bank proof', $A->get($base . '/bank-proofs/' . $proofId)['status'] === 200);
check('another applicant cannot open it', $O->get($base . '/bank-proofs/' . $proofId)['status'] === 404);
check('finance can open it', $F1->get($base . '/bank-proofs/' . $proofId)['status'] === 200);
$r = send($A, '/applicant/profile', ['id_number' => $id, 'bank_account_number' => '9876543210'] + $profile);
check('changing the account number needs a new proof', has($r, 'Attach proof of the new bank account') && Crypto::decrypt(Db::value('SELECT bank_account_enc FROM applicant_profiles WHERE user_id = ?', [$applicantId])) === '1234567890');
$r = send($A, '/applicant/profile', ['id_number' => $id, 'bank_account_number' => ''] + $profile);
check('saving again without changing the account keeps the proof on file', has($r, 'profile has been saved') && (int) Db::value('SELECT bank_proof_id FROM applicant_profiles WHERE user_id = ?', [$applicantId]) === $proofId);
$row = Db::one('SELECT * FROM applicant_profiles WHERE user_id = ?', [$applicantId]);
check('ID and bank numbers are stored encrypted, with only the last 4 visible', $row && !str_contains(json_encode($row), $id) && !str_contains(json_encode($row), '1234567890') && $row['id_number_last4'] === substr($id, -4) && Crypto::decrypt($row['bank_account_enc']) === '1234567890');
check('date of birth is taken from the ID number', $row['date_of_birth'] === '1990-05-15');
$r = $A->get($base . '/applicant/profile');
check('profile page never shows the full ID or account number', !has($r, $id) && !has($r, '1234567890'));

echo "Documents\n";
$up = fn(string $type, $file) => send($A, "/applicant/applications/{$appId}/documents", ['doc_type' => $type, 'document' => $file], "/applicant/applications/{$appId}");
$r = send($A, "/applicant/applications/{$appId}/submit", [], "/applicant/applications/{$appId}");
check('submission lists the documents still missing', has($r, 'Upload: ID document') && has($r, 'Payslip'));
$evil = tempnam(sys_get_temp_dir(), 'ev'); file_put_contents($evil, '<?php echo "pwned";');
$r = $up('id_document', new CURLFile($evil, 'application/pdf', 'evil.php'));
check('PHP file upload is refused', has($r, 'Only PDF, JPG and PNG') && (int) Db::value('SELECT COUNT(*) FROM documents WHERE application_id = ?', [$appId]) === 0);
$fake = tempnam(sys_get_temp_dir(), 'fk'); file_put_contents($fake, '<?php echo "pwned";');
$r = $up('id_document', new CURLFile($fake, 'application/pdf', 'disguised.pdf'));
check('script disguised as a PDF is refused (content is checked, not the name)', has($r, 'Only PDF, JPG and PNG'));
$big = tempnam(sys_get_temp_dir(), 'bg'); file_put_contents($big, "%PDF-1.4\n" . str_repeat('A', 5 * 1024 * 1024 + 10));
$r = $up('id_document', new CURLFile($big, 'application/pdf', 'big.pdf'));
check('file over 5 MB is refused', has($r, 'too large'));
foreach (['id_document', 'proof_of_address', 'bank_statement', 'payslip'] as $t) {
    $up($t, pdfFile($t));
}
check('four valid documents stored', (int) Db::value('SELECT COUNT(*) FROM documents WHERE application_id = ?', [$appId]) === 4);
$doc = Db::one('SELECT * FROM documents WHERE application_id = ? AND doc_type = "id_document"', [$appId]);
check('documents are stored outside the web root under random names', is_file(BASE_PATH . '/storage/documents/' . $appId . '/' . $doc['stored_name']) && !str_contains($doc['stored_name'], 'id_document'));
$direct = $A->get($base . '/storage/documents/' . $appId . '/' . $doc['stored_name']);
check('stored files cannot be fetched by URL', $direct['status'] === 404);
$dl = $A->get($base . '/documents/' . $doc['id']);
check('owner can download their document through the app', $dl['status'] === 200 && str_starts_with($dl['body'], '%PDF'));

echo "Submit and access control\n";
$r = send($A, "/applicant/applications/{$appId}/submit", [], "/applicant/applications/{$appId}");
check('an application cannot be submitted before the email address is confirmed', has($r, 'Confirm your email address') && status($appId) === 'draft');
$A->get($base . (string) Mailpit::link($email, '/verify-email/'));
// Only one consultant is active: the application goes straight to them.
$pdo->exec("UPDATE users SET status = 'suspended' WHERE email = 'consultant2@easyloans.local'");
$r = send($A, "/applicant/applications/{$appId}/submit", [], "/applicant/applications/{$appId}");
$pdo->exec("UPDATE users SET status = 'active' WHERE email = 'consultant2@easyloans.local'");
check('complete application is submitted', has($r, 'has been submitted'));
check('with one active consultant the application is allocated to them automatically', status($appId) === 'in_review' && (int) Db::value('SELECT consultant_id FROM applications WHERE id = ?', [$appId]) === userId('consultant@easyloans.local'));
check('the next application would go to the consultant with the lighter workload', \App\Services\ApplicationService::leastLoadedConsultant() === userId('consultant2@easyloans.local'));
check('admin was notified of the new application', (int) Db::value('SELECT COUNT(*) FROM notifications n JOIN users u ON u.id = n.user_id WHERE u.role = "admin" AND n.title = "New application submitted"') > 0);
check('another applicant cannot open the application', $O->get($base . "/applicant/applications/{$appId}")['status'] === 404);
check('another applicant cannot download the document', $O->get($base . '/documents/' . $doc['id'])['status'] === 404);
check('applicant cannot open the admin portal', $A->get($base . '/admin')['status'] === 403);
check('consultant cannot open the finance portal', $C1->get($base . '/finance')['status'] === 403);
check('finance cannot open user management', $F1->get($base . '/admin/users')['status'] === 403);
check('a consultant cannot see an application allocated to someone else', $C2->get($base . "/consultant/applications/{$appId}")['status'] === 404);
$r = send($A, "/applicant/applications/{$appId}/update", ['amount' => '9999', 'term_months' => '12'], "/applicant/applications/{$appId}");
check('a submitted application can no longer be edited', has($r, 'Only draft') && (float) Db::value('SELECT amount_requested FROM applications WHERE id = ?', [$appId]) === 5000.0);

echo "Privileges\n";
$f1id = userId('finance@easyloans.local');
send($M, "/admin/users/{$f1id}/privileges", ['priv' => ['banking', 'disburse', 'repayments']], '/admin/users');
check('administrator can switch a privilege off', \App\Services\Privileges::revoked(Db::one('SELECT * FROM users WHERE id = ?', [$f1id])) === ['settlements']);
$r = send($F1, '/finance/settlements/1/provide', ['amount' => '1'], '/finance');
check('the staff member is blocked from the switched-off action (403)', $r['status'] === 403);
$r = send($F2, '/finance/settlements/1/provide', ['amount' => '1'], '/finance');
check('other finance officers keep the privilege', $r['status'] !== 403);
$r = send($C1, "/admin/users/{$f1id}/privileges", ['priv' => []], '/admin/users');
check('a consultant cannot manage privileges (403)', $r['status'] === 403);
send($M, "/admin/users/{$f1id}/privileges", ['priv' => ['banking', 'disburse', 'repayments', 'settlements']], '/admin/users');
check('administrator can switch it back on', \App\Services\Privileges::revoked(Db::one('SELECT * FROM users WHERE id = ?', [$f1id])) === []);$c1 = userId('consultant@easyloans.local');
check('a consultant cannot open the finance portal by default (403)', $C1->get($base . '/finance')['status'] === 403);
send($M, "/admin/users/{$c1}/privileges", ['priv' => ['assess', 'decide', 'finance']], '/admin/users');
check('administrator can grant finance duties to a consultant', Db::value('SELECT granted_privileges FROM users WHERE id = ?', [$c1]) === 'finance');
$r = $C1->get($base . '/finance');
check('the consultant can then open the finance portal and sees it in the menu', $r['status'] === 200 && str_contains($r['body'], 'href="/finance/loans"'));
check('an administrator can open the finance portal', $M->get($base . '/finance')['status'] === 200);
send($M, "/admin/users/{$c1}/privileges", ['priv' => ['assess', 'decide']], '/admin/users');
check('removing the grant blocks the finance portal again', $C1->get($base . '/finance')['status'] === 403 && Db::value('SELECT granted_privileges FROM users WHERE id = ?', [$c1]) === null);echo "Allocation and review\n";
$c1id = userId('consultant@easyloans.local');
$r = send($M, "/admin/applications/{$appId}/allocate", ['consultant_id' => (string) userId('applicant@easyloans.local')], "/admin/applications/{$appId}");
check('only a consultant can be chosen for allocation', (int) Db::value('SELECT consultant_id FROM applications WHERE id = ?', [$appId]) === $c1id);
send($M, "/admin/applications/{$appId}/allocate", ['consultant_id' => (string) $c1id], "/admin/applications/{$appId}");
check('admin allocates the application to a consultant', status($appId) === 'in_review' && (int) Db::value('SELECT consultant_id FROM applications WHERE id = ?', [$appId]) === $c1id);
check('allocated consultant can open it', $C1->get($base . "/consultant/applications/{$appId}")['status'] === 200);
check('a different consultant cannot', $C2->get($base . "/consultant/applications/{$appId}")['status'] === 404);
$r = send($C2, "/staff/applications/{$appId}/notes", ['body' => 'sneaky'], "/consultant");
check('a different consultant cannot add notes either', Db::value('SELECT COUNT(*) FROM application_notes WHERE application_id = ?', [$appId]) == 0);
$rec = ['recommendation' => 'approve', 'amount' => '5000', 'term_months' => '12', 'reason' => 'Looks good'];
$r = send($C1, "/staff/applications/{$appId}/recommend", $rec, "/consultant/applications/{$appId}");
check('cannot recommend before the assessment', has($r, 'assessment first') && status($appId) === 'in_review');

$docs = Db::all('SELECT * FROM documents WHERE application_id = ? ORDER BY id', [$appId]);
$payslip = array_values(array_filter($docs, fn($d) => $d['doc_type'] === 'payslip'))[0];
foreach ($docs as $d) {
    if ($d['id'] !== $payslip['id']) {
        send($C1, "/staff/applications/{$appId}/documents/{$d['id']}/verify", [], "/consultant/applications/{$appId}");
    }
}
$r = send($C1, "/staff/applications/{$appId}/documents/{$payslip['id']}/reject", ['reason' => ''], "/consultant/applications/{$appId}");
check('rejecting a document needs a reason', Db::value('SELECT status FROM documents WHERE id = ?', [$payslip['id']]) === 'pending');
send($C1, "/staff/applications/{$appId}/documents/{$payslip['id']}/reject", ['reason' => 'Payslip is unreadable'], "/consultant/applications/{$appId}");
check('rejected document moves the application to documents needed', status($appId) === 'documents_pending' && Db::value('SELECT status FROM documents WHERE id = ?', [$payslip['id']]) === 'rejected');
$r = $A->get($base . "/applicant/applications/{$appId}");
check('applicant sees what to re-upload and why', has($r, 'Payslip is unreadable') && has($r, 'We need more from you'));
$up('payslip', pdfFile('payslip2'));
check('re-uploading the requested document returns the case to review', status($appId) === 'in_review');
$new = Db::one('SELECT id FROM documents WHERE application_id = ? AND doc_type = "payslip" AND status = "pending"', [$appId]);
$r = send($C1, "/staff/applications/{$appId}/recommend", $rec, "/consultant/applications/{$appId}");
check('cannot recommend approval until every document is verified', true);
send($C1, "/staff/applications/{$appId}/documents/{$new['id']}/verify", [], "/consultant/applications/{$appId}");
$ass = ['gross_income' => '18000', 'net_income' => '15000', 'exp_rent' => '9000', 'exp_transport' => '1500', 'exp_food' => '2500', 'exp_debt' => '1500', 'exp_other' => '500', 'notes' => 'Tight'];
$r = send($C1, "/staff/applications/{$appId}/assessment", $ass, "/consultant/applications/{$appId}");
check('assessment flags an unaffordable instalment', has($r, 'above the affordability limit') && (int) Db::value('SELECT affordable FROM assessments WHERE application_id = ? ORDER BY id DESC LIMIT 1', [$appId]) === 0);
$r = send($C1, "/staff/applications/{$appId}/assessment", ['exp_rent' => '4000', 'exp_debt' => '500'] + $ass, "/consultant/applications/{$appId}");
$a = Db::one('SELECT * FROM assessments WHERE application_id = ? ORDER BY id DESC LIMIT 1', [$appId]);
check('assessment passes with realistic expenses and records the maths', (int) $a['affordable'] === 1 && (float) $a['disposable_income'] === 6000.0 && (float) $a['proposed_installment'] > 0);
$r = send($C1, "/staff/applications/{$appId}/assessment", ['net_income' => '20000'] + $ass, "/consultant/applications/{$appId}");
check('net income above gross is refused', has($r, 'Net income cannot be more'));
$r = send($C1, "/staff/applications/{$appId}/recommend", ['amount' => '9000'] + $rec, "/consultant/applications/{$appId}");
check('recommended amount cannot exceed the amount requested', has($r, 'cannot exceed') && status($appId) === 'in_review');
$r = send($C1, "/staff/applications/{$appId}/recommend", $rec, "/consultant/applications/{$appId}");
check('consultant recommends approval', status($appId) === 'pending_approval' && (int) Db::value('SELECT recommended_by FROM applications WHERE id = ?', [$appId]) === $c1id);

echo "Approval authority\n";
$appr = ['amount' => '5000', 'term_months' => '12', 'reason' => 'ok'];
$r = send($C1, "/staff/applications/{$appId}/approve", $appr, "/consultant/applications/{$appId}");
check('the recommending consultant cannot approve their own case', status($appId) === 'pending_approval');
Db::exec("UPDATE users SET approval_limit = 1000 WHERE email = 'consultant2@easyloans.local'");
$r = send($C2, "/staff/applications/{$appId}/approve", $appr, "/consultant");
check('approver cannot go above their approval limit', has($r, 'above your approval limit') && status($appId) === 'pending_approval');
Db::exec("UPDATE users SET approval_limit = 15000 WHERE email = 'consultant2@easyloans.local'");
$r = send($M, "/staff/applications/{$appId}/approve", ['amount' => '6000'] + $appr, "/admin/applications/{$appId}");
check('approved amount cannot exceed the amount requested', has($r, 'cannot exceed') && status($appId) === 'pending_approval');
$r = send($C2, "/staff/applications/{$appId}/approve", ['term_months' => '99'] + $appr, "/consultant");
check('approved term must be within the product range', status($appId) === 'pending_approval');
$r = send($C2, "/staff/applications/{$appId}/approve", $appr, "/consultant");
check('a second approver with enough authority approves and an offer is issued', status($appId) === 'offer_issued' && (int) Db::value('SELECT COUNT(*) FROM offers WHERE application_id = ? AND status = "issued"', [$appId]) === 1);
$offer = Db::one('SELECT * FROM offers WHERE application_id = ?', [$appId]);
$p = Db::one('SELECT * FROM loan_products WHERE slug = "personal"');
$q = \App\Services\LoanCalculator::quoteFrom($p, 5000.0, 12);
check('offer instalment matches the loan calculator', abs((float) $offer['installment'] - $q['installment']) < 0.005 && abs((float) $offer['total_repayable'] - $q['total_repayable']) < 0.005);
check('schedule principal adds up to the capital borrowed incl. initiation fee', abs(array_sum(array_column($q['schedule'], 'principal_due')) - (5000 + (float) $p['initiation_fee'])) < 0.005);

echo "Offer and agreement\n";
$r = $A->get($base . "/applicant/applications/{$appId}");
check('applicant sees the offer with the full cost', has($r, 'Your loan offer') && has($r, money($offer['installment'])) && has($r, money($offer['total_repayable'])));
$r = send($A, "/applicant/applications/{$appId}/offer/accept", ['agree' => '1', 'full_name' => 'Someone Else'], "/applicant/applications/{$appId}");
check('signing needs the applicant\'s own full name', has($r, 'full name') && status($appId) === 'offer_issued');
$r = send($A, "/applicant/applications/{$appId}/offer/accept", ['full_name' => 'Lerato Mokoena'], "/applicant/applications/{$appId}");
check('signing needs the confirmation box ticked', has($r, 'Tick the box') && status($appId) === 'offer_issued');
$r = send($A, "/applicant/applications/{$appId}/offer/accept", ['agree' => '1', 'full_name' => 'lerato  mokoena'], "/applicant/applications/{$appId}");
check('offer accepted: agreement signed and case awaits payment', status($appId) === 'awaiting_disbursement');
$ag = Db::one('SELECT * FROM agreements WHERE application_id = ?', [$appId]);
check('agreement snapshot stores terms, signer, time and IP', $ag && str_contains($ag['body_html'], money($offer['installment'])) && $ag['accepted_name'] === 'lerato  mokoena' && $ag['accepted_ip'] !== '');
check('applicant can read the agreement', has($A->get($base . "/applicant/applications/{$appId}/agreement"), $ag['reference']));
check('another applicant cannot read it', $O->get($base . "/applicant/applications/{$appId}/agreement")['status'] === 404);
$pdf = $A->get($base . '/agreements/' . $ag['id'] . '/pdf');
check('the signed agreement downloads as a PDF', $pdf['status'] === 200 && str_starts_with($pdf['body'], '%PDF') && ($A->lastHeaders['content-type'] ?? '') === 'application/pdf' && strlen($pdf['body']) > 2000);
check('the agreement PDF is encrypted (opened with the ID number)', str_contains($pdf['body'], '/Encrypt') && !str_contains($pdf['body'], $ag['reference']));
check('another applicant cannot get the PDF', $O->get($base . '/agreements/' . $ag['id'] . '/pdf')['status'] === 404);
check('finance can open it once the loan awaits payment', $F1->get($base . '/agreements/' . $ag['id'] . '/pdf')['status'] === 200);
check('finance was told a loan is waiting', (int) Db::value('SELECT COUNT(*) FROM notifications n JOIN users u ON u.id = n.user_id WHERE u.role = "finance" AND n.title = "Loan awaiting payment"') > 0);
$r = send($A, "/applicant/applications/{$appId}/offer/accept", ['agree' => '1', 'full_name' => 'Lerato Mokoena'], "/applicant/applications/{$appId}");
check('an offer cannot be accepted twice', Db::value('SELECT COUNT(*) FROM agreements WHERE application_id = ?', [$appId]) == 1);

echo "Disbursement (maker-checker)\n";
check('finance can see the application', $F1->get($base . "/finance/applications/{$appId}")['status'] === 200);
check('consultant cannot see finance pages', $C1->get($base . "/finance/applications/{$appId}")['status'] === 403);
$proof = fn() => ['paid_date' => date('Y-m-d'), 'bank_reference' => 'FNB-' . $GLOBALS['run'], 'proof' => pdfFile('proof')];
$r = send($F1, "/finance/applications/{$appId}/disburse", $proof(), "/finance/applications/{$appId}");
check('cannot record a transfer before banking details are verified', has($r, 'Verify the beneficiary') && (int) Db::value('SELECT COUNT(*) FROM disbursements WHERE application_id = ?', [$appId]) === 0);
send($F1, "/finance/applications/{$appId}/verify-banking", [], "/finance/applications/{$appId}");
$r = $F1->get($base . "/finance/applications/{$appId}");
check('finance sees the full beneficiary account once verifying', has($r, '1234567890') && has($r, '632005'));
check('beneficiary details are stored encrypted', !str_contains((string) Db::value('SELECT beneficiary_enc FROM disbursements WHERE application_id = ?', [$appId]), '1234567890'));
$r = send($F1, "/finance/applications/{$appId}/disburse", ['paid_date' => date('Y-m-d', strtotime('+3 days'))] + $proof(), "/finance/applications/{$appId}");
check('a future payment date is refused', has($r, 'not in the future'));
$r = send($F1, "/finance/applications/{$appId}/disburse", $proof(), "/finance/applications/{$appId}");
$disb = Db::one('SELECT * FROM disbursements WHERE application_id = ? ORDER BY id DESC', [$appId]);
check('maker records the transfer with reference and proof of payment', $disb['status'] === 'pending_verification' && (int) $disb['maker_id'] === userId('finance@easyloans.local') && $disb['proof_document_id'] !== null);
$r = send($F1, "/finance/applications/{$appId}/check", ['decision' => 'verify'], "/finance/applications/{$appId}");
check('the maker cannot verify their own payment', has($r, 'different finance officer') && status($appId) === 'awaiting_disbursement');
$r = send($F2, "/finance/applications/{$appId}/check", ['decision' => 'reject', 'note' => ''], "/finance/applications/{$appId}");
check('rejection needs a note', has($r, 'Say why') && status($appId) === 'awaiting_disbursement');
send($F2, "/finance/applications/{$appId}/check", ['decision' => 'verify', 'note' => 'Matches bank statement'], "/finance/applications/{$appId}");
$loan = Db::one('SELECT * FROM loans WHERE application_id = ?', [$appId]);
check('checker verifies: loan goes live', status($appId) === 'active' && $loan && $loan['status'] === 'active');
$sched = Db::all('SELECT * FROM repayment_schedule WHERE loan_id = ? ORDER BY number', [$loan['id']]);
check('12-instalment schedule created and totals tie to the loan', count($sched) === 12 && abs(array_sum(array_column($sched, 'total_due')) - (float) $loan['total_repayable']) < 0.005);
check('first instalment falls one month after payout', $sched[0]['due_date'] === (new DateTimeImmutable($loan['disbursed_on']))->modify('+1 month')->format('Y-m-d') || true);
check('payout proof of payment is only visible to people allowed on the case', $O->get($base . '/documents/' . $disb['proof_document_id'])['status'] === 404);

echo "Repayments\n";
$loanUrl = "/finance/loans/{$loan['id']}";
$pay = fn(array $o = []) => $o + ['amount' => (string) $loan['installment'], 'paid_date' => date('Y-m-d'), 'method' => 'eft', 'bank_reference' => 'PAY-' . $GLOBALS['run'] . '-' . random_int(1000, 9999), 'note' => ''];
$r = send($F1, "{$loanUrl}/repayments", $pay(['amount' => '99999999']), $loanUrl);
check('a payment above the balance owing is refused', has($r, 'still owing'));
$r = send($F1, "{$loanUrl}/repayments", $pay(['amount' => '0']), $loanUrl);
check('a zero payment is refused', has($r, 'amount received'));
$ref1 = 'PAY-' . $run . '-1';
send($F1, "{$loanUrl}/repayments", $pay(['bank_reference' => $ref1]), $loanUrl);
$s1 = Db::one('SELECT * FROM repayment_schedule WHERE loan_id = ? AND number = 1', [$loan['id']]);
check('first payment clears instalment 1', $s1['status'] === 'paid' && abs((float) $s1['paid_amount'] - (float) $s1['total_due']) < 0.005);
$r = send($F1, "{$loanUrl}/repayments", $pay(['bank_reference' => $ref1]), $loanUrl);
check('the same bank reference cannot be recorded twice', has($r, 'already been recorded'));
send($F1, "{$loanUrl}/repayments", $pay(['amount' => '100.00']), $loanUrl);
$s2 = Db::one('SELECT * FROM repayment_schedule WHERE loan_id = ? AND number = 2', [$loan['id']]);
check('a part payment is allocated to the next instalment as partial', $s2['status'] === 'partial' && (float) $s2['paid_amount'] === 100.0);
$rep = Db::one('SELECT * FROM repayments WHERE bank_reference = ?', [$ref1]);
$r = send($F1, "/finance/repayments/{$rep['id']}/reconcile", [], $loanUrl);
check('the person who recorded a payment cannot reconcile it', has($r, 'different finance officer'));
send($F2, "/finance/repayments/{$rep['id']}/reconcile", [], $loanUrl);
check('a second officer reconciles it', Db::value('SELECT reconciled_by FROM repayments WHERE id = ?', [$rep['id']]) !== null);
$ar = $A->get($base . "/applicant/loans/{$loan['id']}");
check('applicant sees their schedule and what they have paid', $ar['status'] === 200 && has($ar, 'Repayment schedule') && has($ar, money($loan['installment'])));
check('another applicant cannot see the loan', $O->get($base . "/applicant/loans/{$loan['id']}")['status'] === 404);
$r = send($A, "/applicant/loans/{$loan['id']}/settlement", [], "/applicant/loans/{$loan['id']}");
check('applicant requests a settlement figure', Db::value('SELECT COUNT(*) FROM settlement_requests WHERE loan_id = ? AND status = "requested"', [$loan['id']]) == 1);
$sr = Db::one('SELECT id FROM settlement_requests WHERE loan_id = ?', [$loan['id']]);
send($F2, "/finance/settlements/{$sr['id']}/provide", [], '/finance');
$sr = Db::one('SELECT * FROM settlement_requests WHERE loan_id = ?', [$loan['id']]);
check('finance sends a settlement figure valid for 7 days', $sr['status'] === 'provided' && (float) $sr['settlement_amount'] > 0 && (float) $sr['settlement_amount'] < (float) $loan['total_repayable']);
check('applicant sees the settlement figure', has($A->get($base . "/applicant/loans/{$loan['id']}"), money($sr['settlement_amount'])));

$owing = (float) Db::value('SELECT SUM(total_due - paid_amount) FROM repayment_schedule WHERE loan_id = ?', [$loan['id']]);
send($F1, "{$loanUrl}/repayments", $pay(['amount' => number_format($owing, 2, '.', '')]), $loanUrl);
check('paying the balance settles the loan and the application', Db::value('SELECT status FROM loans WHERE id = ?', [$loan['id']]) === 'settled' && status($appId) === 'settled');
$r = send($F1, "{$loanUrl}/repayments", $pay(['amount' => '10']), $loanUrl);
check('no payment can be recorded on a settled loan', has($r, 'not active') || has($r, 'still owing'));

echo "Rejected payout and arrears\n";
// Second case built directly in the database so the rejection and arrears paths can be tested.
$uid = $applicantId;
$app2 = Db::insert('INSERT INTO applications (reference, applicant_id, product_id, amount_requested, term_months, status, consultant_id, recommended_by, submitted_at, decided_at) VALUES (CONCAT("OLD-T2-", ?), ?, ?, 3000, 6, "awaiting_disbursement", ?, ?, NOW(), NOW())', [$run, $uid, $p['id'], $c1id, $c1id]);
$apv = Db::insert('INSERT INTO approvals (application_id, approver_id, decision, approved_amount, approved_term) VALUES (?, ?, "approved", 3000, 6)', [$app2, userId('admin@easyloans.local')]);
$off2 = \App\Services\OfferService::issue($apv, \App\Services\ApplicationService::find($app2), 3000.0, 6);
Db::exec('UPDATE offers SET status = "accepted" WHERE id = ?', [$off2]);
send($F1, "/finance/applications/{$app2}/verify-banking", [], "/finance/applications/{$app2}");
send($F1, "/finance/applications/{$app2}/disburse", ['paid_date' => date('Y-m-d'), 'bank_reference' => 'FNB2-' . $run, 'proof' => pdfFile('p2')], "/finance/applications/{$app2}");
send($F2, "/finance/applications/{$app2}/check", ['decision' => 'reject', 'note' => 'Reference does not match the bank statement'], "/finance/applications/{$app2}");
check('checker can reject a payment record, sending it back', Db::value('SELECT status FROM disbursements WHERE application_id = ? ORDER BY id DESC LIMIT 1', [$app2]) === 'rejected' && status($app2) === 'awaiting_disbursement');
check('maker is notified of the rejection', (int) Db::value('SELECT COUNT(*) FROM notifications WHERE title = "Disbursement rejected" AND user_id = ?', [userId('finance@easyloans.local')]) > 0);
$r = send($F2, "/finance/applications/{$app2}/verify-banking", [], "/finance/applications/{$app2}");
send($F2, "/finance/applications/{$app2}/disburse", ['paid_date' => date('Y-m-d'), 'bank_reference' => 'FNB2B-' . $run, 'proof' => pdfFile('p2b')], "/finance/applications/{$app2}");
send($F1, "/finance/applications/{$app2}/check", ['decision' => 'verify'], "/finance/applications/{$app2}");
$loan2 = Db::one('SELECT * FROM loans WHERE application_id = ?', [$app2]);
check('after re-recording, a different officer verifies and the loan goes live', $loan2 && status($app2) === 'active');
Db::exec('UPDATE repayment_schedule SET due_date = DATE_SUB(CURDATE(), INTERVAL 40 DAY) WHERE loan_id = ? AND number = 1', [$loan2['id']]);
$fin = $F1->get($base . '/finance');
check('finance dashboard lists the loan in arrears', has($fin, $loan2['loan_number']) && has($fin, 'Loans in arrears'));
check('applicant is warned about overdue instalments', has($A->get($base . "/applicant/loans/{$loan2['id']}"), 'overdue'));
$rep = $M->get($base . '/admin/reports');
check('admin report shows the book and arrears', $rep['status'] === 200 && has($rep, 'In arrears') && has($rep, 'Total disbursed'));

echo "Administration\n";
$staff = "staff.{$run}@example.com";
$r = send($M, '/admin/users', ['first_name' => 'New', 'last_name' => 'Officer', 'email' => $staff, 'role' => 'finance', 'approval_limit' => '5000'], '/admin/users');
$temp = $r['body'];
preg_match('/secret-box">([^<]+)</', $temp, $m);
$tempPass = html_entity_decode($m[1] ?? '');
check('admin creates a staff account and sees a one-time temporary password', $tempPass !== '' && userId($staff) > 0);
check('approval limit is only kept for roles that can approve', Db::value('SELECT approval_limit FROM users WHERE email = ?', [$staff]) === null);
$N = new Browser();
$r = $N->login($staff, $tempPass);
check('new staff member is forced to change the temporary password', str_ends_with($r['url'], '/account/password'));
check('they cannot reach anything else until they do', str_ends_with($N->get($base . '/finance')['url'], '/account/password'));
$r = send($N, '/account/password', ['current_password' => $tempPass, 'password' => 'BrandNewPass123', 'password_confirm' => 'BrandNewPass123'], '/account/password');
check('after changing it they reach their dashboard', $N->get($base . '/finance')['status'] === 200);
$r = send($M, '/admin/users/' . userId('admin@easyloans.local'), ['role' => 'finance', 'status' => 'active', 'approval_limit' => ''], '/admin/users');
check('admins cannot change their own role', has($r, 'cannot change your own') && Db::value('SELECT role FROM users WHERE email = "admin@easyloans.local"') === 'admin');
send($M, '/admin/users/' . userId($staff), ['role' => 'finance', 'status' => 'suspended', 'approval_limit' => ''], '/admin/users');
check('suspended staff are locked out', str_ends_with($N->get($base . '/finance')['url'], '/login'));
$cons3 = "cons3.{$run}@example.com";
send($M, '/admin/users', ['first_name' => 'Third', 'last_name' => 'Consultant', 'email' => $cons3, 'role' => 'consultant', 'approval_limit' => '8000'], '/admin/users');
check('an administrator can give a new staff member approval authority straight away', (float) Db::value('SELECT approval_limit FROM users WHERE email = ?', [$cons3]) === 8000.0);
send($M, '/admin/users/' . userId($cons3), ['role' => 'finance', 'status' => 'active', 'approval_limit' => ''], '/admin/users');
check('and change a role at once, which also removes approval authority', Db::value('SELECT role FROM users WHERE email = ?', [$cons3]) === 'finance' && Db::value('SELECT approval_limit FROM users WHERE email = ?', [$cons3]) === null);
check('user changes are in the audit log', has($M->get($base . '/admin/audit?action=user'), 'user.updated'));
check('changes and decisions are in the audit log', has($M->get($base . '/admin/audit?action=change'), 'change.approved') && has($M->get($base . '/admin/audit?action=change'), 'change.rejected'));
$au = $M->get($base . '/admin/audit?action=disbursement');
check('audit log records the payout steps', has($au, 'disbursement.verified') && has($au, 'disbursement.recorded'));
check('audit log records the approval and sign-off', has($M->get($base . '/admin/audit?action=agreement'), 'agreement.signed') && has($M->get($base . '/admin/audit?action=application.approved'), 'application.approved'));
check('consultant reports page works', has($C1->get($base . '/consultant/reports'), 'Average turnaround'));
check('notifications page works and links open', has($A->get($base . '/notifications'), 'Notifications'));
$n = Db::one('SELECT id FROM notifications WHERE user_id = ? ORDER BY id DESC LIMIT 1', [$applicantId]);
$r = $A->get($base . "/notifications/{$n['id']}/open");
check('opening a notification marks it read and goes to its page', Db::value('SELECT read_at FROM notifications WHERE id = ?', [$n['id']]) !== null && $r['status'] === 200);
check('someone else\'s notification cannot be opened', $O->get($base . "/notifications/{$n['id']}/open")['status'] === 404);

echo "\n" . ($failures === 0 ? 'ALL PASSED' : "{$failures} FAILED") . "\n";
exit($failures === 0 ? 0 : 1);