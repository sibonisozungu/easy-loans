<?php
declare(strict_types=1);
namespace App\Services;

use App\Core\Db;

/**
 * Proof of bank account: a bank confirmation letter or a stamped statement, uploaded together with the
 * banking details. A new proof is needed whenever the account number changes. Files are stored outside
 * the web root and read only through DocumentController::bankProof.
 */
final class BankProofService
{
    public const HINT = 'A bank confirmation letter or a bank-stamped statement, not older than 3 months, showing the account holder and account number. PDF, JPG or PNG, up to 5 MB.';

    public static function dir(int $userId): string
    {
        return BASE_PATH . '/storage/documents/bank-proofs/' . $userId;
    }

    public static function path(array $proof): string
    {
        return self::dir((int) $proof['user_id']) . '/' . $proof['stored_name'];
    }

    public static function find(?int $id): ?array
    {
        return $id ? Db::one('SELECT * FROM bank_proofs WHERE id = ?', [$id]) : null;
    }

    public static function hasFile(array $file): bool
    {
        return (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
    }

    /**
     * Errors for the bank-proof part of a banking form, before anything is saved.
     * A proof is required when there is none yet, or when a new account number is entered.
     *
     * @return string[]
     */
    public static function check(array $file, array $existing, string $newAccount): array
    {
        if (self::hasFile($file)) {
            return DocumentService::checkUpload($file);
        }
        if ($newAccount !== '' && !empty($existing['bank_account_enc'])) {
            return ['You changed the account number. Attach proof of the new bank account.'];
        }
        if (empty($existing['bank_proof_id'])) {
            return ['Attach proof of the bank account (a bank letter or stamped statement).'];
        }
        return [];
    }

    /** Store an uploaded proof (already checked). Returns the new bank_proofs id. */
    public static function store(array $file, int $userId, ?int $businessId, ?string $last4): int
    {
        $saved = DocumentService::moveUpload($file, self::dir($userId));
        $id = Db::insert(
            'INSERT INTO bank_proofs (user_id, business_id, account_last4, original_name, stored_name, mime_type, size_bytes, sha256) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
            [$userId, $businessId, $last4, $saved['name'], $saved['stored'], $saved['mime'], $saved['size'], $saved['sha256']]
        );
        AuditLogger::log($userId, 'bank_proof.uploaded', 'bank_proof', $id, ['business_id' => $businessId]);
        return $id;
    }

    /** Owner, administrators, finance staff, and a consultant handling one of the owner's applications. */
    public static function canView(array $user, array $proof): bool
    {
        if ((int) $proof['user_id'] === (int) $user['id'] || $user['role'] === 'admin' || Privileges::doesFinance($user)) {
            return true;
        }
        return $user['role'] === 'consultant'
            && (int) Db::value('SELECT COUNT(*) FROM applications WHERE applicant_id = ? AND consultant_id = ?', [$proof['user_id'], $user['id']]) > 0;
    }
}
