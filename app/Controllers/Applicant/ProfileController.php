<?php
declare(strict_types=1);

namespace App\Controllers\Applicant;

use App\Core\Controller;
use App\Core\Db;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Services\AuditLogger;
use App\Services\Crypto;
use App\Services\ProfileService;

final class ProfileController extends Controller
{
    public function show(Request $r): Response
    {
        $u = $this->user();
        $profile = ProfileService::get((int) $u['id']);
        return $this->view('applicant/profile', [
            'title' => 'My profile', 'user' => $u, 'profile' => $profile,
            'old' => Session::pullOld(), 'missing' => ProfileService::missing((int) $u['id']),
        ]);
    }

    public function save(Request $r): Response
    {
        $u = $this->user();
        $errors = ProfileService::save((int) $u['id'], $r->post, $_FILES['bank_proof'] ?? []);
        if ($errors) {
            Session::old($r->post);
            return $this->fail('/applicant/profile', $errors);
        }
        $this->flash('success', 'Your profile has been saved.');
        return $this->redirect('/applicant/profile');
    }

    public function business(Request $r): Response
    {
        $u = $this->user();
        return $this->view('applicant/business', [
            'title' => 'My business', 'business' => $this->business1((int) $u['id']) ?? [], 'old' => Session::pullOld(),
        ]);
    }

    public function saveBusiness(Request $r): Response
    {
        $u = $this->user();
        $existing = $this->business1((int) $u['id']) ?? [];
        $v = fn(string $k, int $max = 150): string => mb_substr(trim((string) ($r->post[$k] ?? '')), 0, $max);
        $errors = [];
        if ($v('name') === '') {
            $errors[] = 'Enter the business name.';
        }
        if (!preg_match('#^[0-9/\- ]{6,40}$#', $v('registration_number', 40))) {
            $errors[] = 'Enter the business registration number.';
        }
        $turnover = ProfileService::money($r->post['monthly_turnover'] ?? '');
        if ($turnover === null || $turnover < 0) {
            $errors[] = 'Enter the average monthly turnover.';
        }
        $since = $v('trading_since', 10);
        if ($since !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $since)) {
            $errors[] = 'Enter a valid trading start date.';
        }
        $bank = ProfileService::bankFields($r->post, $existing, 'the business');
        $proofFile = $_FILES['bank_proof'] ?? [];
        $errors = array_merge($errors, $bank['errors'], \App\Services\BankProofService::check($proofFile, $existing, ProfileService::accountNumber($r->post)));
        if ($errors) {
            Session::old($r->post);
            return $this->fail('/applicant/business', $errors);
        }
        $data = [
            'name' => $v('name'), 'registration_number' => $v('registration_number', 40), 'vat_number' => $v('vat_number', 20) ?: null,
            'industry' => $v('industry', 100) ?: null, 'trading_since' => $since ?: null, 'address' => $v('address', 255) ?: null,
            'monthly_turnover' => $turnover,
        ] + $bank['data'];
        if ($existing) {
            $set = implode(', ', array_map(fn($c) => "{$c} = :{$c}", array_keys($data)));
            Db::exec("UPDATE businesses SET {$set} WHERE id = :id AND user_id = :uid", $data + ['id' => $existing['id'], 'uid' => $u['id']]);
            $id = (int) $existing['id'];
        } else {
            $cols = implode(', ', array_keys($data));
            $vals = implode(', ', array_map(fn($c) => ":{$c}", array_keys($data)));
            $id = Db::insert("INSERT INTO businesses (user_id, {$cols}) VALUES (:uid, {$vals})", $data + ['uid' => $u['id']]);
        }
        if (\App\Services\BankProofService::hasFile($proofFile)) {
            $proofId = \App\Services\BankProofService::store($proofFile, (int) $u['id'], $id, $data['bank_account_last4'] ?? ($existing['bank_account_last4'] ?? null));
            Db::exec('UPDATE businesses SET bank_proof_id = ? WHERE id = ?', [$proofId, $id]);
        }
        AuditLogger::log((int) $u['id'], 'business.saved', 'business', $id);
        $this->flash('success', 'Your business details have been saved.');
        return $this->redirect('/applicant/business');
    }

    private function business1(int $userId): ?array
    {
        return Db::one('SELECT * FROM businesses WHERE user_id = ? ORDER BY id LIMIT 1', [$userId]);
    }
}
