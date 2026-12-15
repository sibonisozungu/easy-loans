<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Db;

final class ProfileService
{
    public const PROVINCES = ['Eastern Cape', 'Free State', 'Gauteng', 'KwaZulu-Natal', 'Limpopo', 'Mpumalanga', 'Northern Cape', 'North West', 'Western Cape'];
    public const EMPLOYMENT = ['employed' => 'Employed', 'self_employed' => 'Self-employed', 'unemployed' => 'Unemployed', 'retired' => 'Retired', 'student' => 'Student'];
    public const ACCOUNT_TYPES = ['cheque' => 'Cheque', 'savings' => 'Savings', 'transmission' => 'Transmission'];

    public static function get(int $userId): array
    {
        return Db::one('SELECT * FROM applicant_profiles WHERE user_id = ?', [$userId]) ?? ['user_id' => $userId];
    }

    /** Plain-text ID number for staff who need it (callers must audit-log the access). */
    public static function idNumber(array $profile): ?string
    {
        return Crypto::decrypt($profile['id_number_enc'] ?? null);
    }

    /** @return string[] human-readable list of what is still missing for a loan application */
    public static function missing(int $userId): array
    {
        $p = self::get($userId);
        $need = [
            'id_number_enc' => 'ID number', 'date_of_birth' => 'date of birth', 'phone' => 'phone number', 'address_line1' => 'street address',
            'city' => 'city', 'province' => 'province', 'postal_code' => 'postal code', 'employment_status' => 'employment status',
            'gross_monthly_income' => 'monthly income', 'bank_name' => 'bank name', 'bank_account_holder' => 'account holder name',
            'bank_account_enc' => 'bank account number', 'bank_branch_code' => 'branch code', 'bank_account_type' => 'account type', 'bank_proof_id' => 'proof of bank account',
        ];
        $missing = [];
        foreach ($need as $col => $label) {
            if (!isset($p[$col]) || $p[$col] === '') {
                $missing[] = $label;
            }
        }
        return $missing;
    }

    /** @return string[] errors; empty array means saved */
    /** @param array $proofFile the uploaded proof of bank account ($_FILES['bank_proof']), if any */
    public static function save(int $userId, array $in, array $proofFile = []): array
    {
        $existing = self::get($userId);
        $errors = [];
        $clean = fn(string $k, int $max = 150): string => mb_substr(trim((string) ($in[$k] ?? '')), 0, $max);

        $idNumber = preg_replace('/\s+/', '', $clean('id_number', 20));
        $dob = null;
        if ($idNumber !== '') {
            $dob = SaId::dateOfBirth($idNumber);
            if ($dob === null) {
                $errors[] = 'Enter a valid 13-digit South African ID number.';
            } elseif ((new \DateTimeImmutable($dob))->diff(new \DateTimeImmutable('today'))->y < 18) {
                $errors[] = 'You must be 18 or older to apply for a loan.';
            }
        } elseif (empty($existing['id_number_enc'])) {
            $errors[] = 'Enter your ID number.';
        }

        $phone = $clean('phone', 30);
        if (!preg_match('/^[0-9+()\s-]{9,30}$/', $phone)) {
            $errors[] = 'Enter a valid phone number.';
        }
        $province = $clean('province', 40);
        if (!in_array($province, self::PROVINCES, true)) {
            $errors[] = 'Choose your province.';
        }
        $employment = $clean('employment_status', 20);
        if (!isset(self::EMPLOYMENT[$employment])) {
            $errors[] = 'Choose your employment status.';
        }
        $income = self::money($in['gross_monthly_income'] ?? '');
        if ($income === null || $income < 0) {
            $errors[] = 'Enter your gross monthly income (0 if none).';
        }
        $postal = $clean('postal_code', 10);
        if (!preg_match('/^\d{4}$/', $postal)) {
            $errors[] = 'Enter a 4-digit postal code.';
        }
        foreach (['address_line1' => 'street address', 'city' => 'city'] as $k => $label) {
            if ($clean($k) === '') {
                $errors[] = "Enter your {$label}.";
            }
        }

        $bank = self::bankFields($in, $existing, 'your');
        $errors = array_merge($errors, $bank['errors'], BankProofService::check($proofFile, $existing, self::accountNumber($in)));
        if ($errors) {
            return $errors;
        }

        $data = [
            'phone' => $phone, 'address_line1' => $clean('address_line1'), 'address_line2' => $clean('address_line2') ?: null,
            'city' => $clean('city', 80), 'province' => $province, 'postal_code' => $postal,
            'employment_status' => $employment, 'employer_name' => $clean('employer_name') ?: null, 'gross_monthly_income' => $income,
        ] + $bank['data'];
        if ($idNumber !== '') {
            $data += ['id_number_enc' => Crypto::encrypt($idNumber), 'id_number_last4' => substr($idNumber, -4), 'date_of_birth' => $dob];
        }
        if (BankProofService::hasFile($proofFile)) {
            $data['bank_proof_id'] = BankProofService::store($proofFile, $userId, null, $data['bank_account_last4'] ?? ($existing['bank_account_last4'] ?? null));
        }
        self::upsert($userId, $data);
        AuditLogger::log($userId, 'profile.updated', 'user', $userId);
        return [];
    }

    public static function accountNumber(array $in): string
    {
        return (string) preg_replace('/\s+/', '', mb_substr(trim((string) ($in['bank_account_number'] ?? '')), 0, 20));
    }

    /** @return array{errors: string[], data: array<string, mixed>} */
    public static function bankFields(array $in, array $existing, string $who): array
    {
        $errors = [];
        $v = fn(string $k, int $max = 150): string => mb_substr(trim((string) ($in[$k] ?? '')), 0, $max);
        $acct = preg_replace('/\s+/', '', $v('bank_account_number', 20));
        if ($v('bank_name', 80) === '') {
            $errors[] = 'Enter ' . $who . ' bank name.';
        }
        if ($v('bank_account_holder') === '') {
            $errors[] = 'Enter the bank account holder name.';
        }
        if (!preg_match('/^\d{5,6}$/', $v('bank_branch_code', 10))) {
            $errors[] = 'Enter a 5 or 6 digit branch code.';
        }
        if (!isset(self::ACCOUNT_TYPES[$v('bank_account_type', 20)])) {
            $errors[] = 'Choose the bank account type.';
        }
        if ($acct !== '' && !preg_match('/^\d{6,16}$/', $acct)) {
            $errors[] = 'Enter a valid bank account number (digits only).';
        } elseif ($acct === '' && empty($existing['bank_account_enc'])) {
            $errors[] = 'Enter the bank account number.';
        }
        $data = [
            'bank_name' => $v('bank_name', 80), 'bank_account_holder' => $v('bank_account_holder'),
            'bank_branch_code' => $v('bank_branch_code', 10), 'bank_account_type' => $v('bank_account_type', 20),
        ];
        if ($acct !== '' && !$errors) {
            $data += ['bank_account_enc' => Crypto::encrypt($acct), 'bank_account_last4' => substr($acct, -4)];
        }
        return ['errors' => $errors, 'data' => $data];
    }

    public static function money(mixed $v): ?float
    {
        $s = str_replace([' ', ','], '', trim((string) $v));
        return $s !== '' && is_numeric($s) && (float) $s < 1e10 ? round((float) $s, 2) : null;
    }

    private static function upsert(int $userId, array $data): void
    {
        $cols = array_keys($data);
        $set = implode(', ', array_map(fn($c) => "{$c} = VALUES({$c})", $cols));
        $insertCols = implode(', ', $cols);
        $insertVals = implode(', ', array_map(fn($c) => ":{$c}", $cols));
        Db::exec("INSERT INTO applicant_profiles (user_id, {$insertCols}) VALUES (:user_id, {$insertVals}) ON DUPLICATE KEY UPDATE {$set}", $data + ['user_id' => $userId]);
    }
}
