<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;

final class UserRepository
{
    public const ROLES = ['applicant', 'consultant', 'admin', 'finance'];

    public function findById(int $id): ?array
    {
        return $this->one('SELECT * FROM users WHERE id = ?', [$id]);
    }

    public function findByEmail(string $email): ?array
    {
        return $this->one('SELECT * FROM users WHERE email = ?', [strtolower($email)]);
    }

    public function findByGoogleId(string $googleId): ?array
    {
        return $this->one('SELECT * FROM users WHERE google_id = ?', [$googleId]);
    }

    public function create(array $d): int
    {
        $stmt = Database::pdo()->prepare(
            'INSERT INTO users (role, email, password_hash, google_id, first_name, last_name, status, email_verified_at, consent_at)
             VALUES (:role, :email, :password_hash, :google_id, :first_name, :last_name, "active", :email_verified_at, :consent_at)'
        );
        $stmt->execute([
            'role' => $d['role'],
            'email' => strtolower($d['email']),
            'password_hash' => $d['password_hash'] ?? null,
            'google_id' => $d['google_id'] ?? null,
            'first_name' => $d['first_name'],
            'last_name' => $d['last_name'],
            'email_verified_at' => $d['email_verified_at'] ?? null,
            'consent_at' => $d['consent_at'] ?? null,
        ]);
        return (int) Database::pdo()->lastInsertId();
    }

    /**
     * Attach a Google identity. If the existing email was never verified, the password is
     * removed so that whoever pre-registered the address cannot keep access.
     */
    public function linkGoogle(int $id, string $googleId, bool $wasVerified): void
    {
        $sql = $wasVerified
            ? 'UPDATE users SET google_id = ? WHERE id = ?'
            : 'UPDATE users SET google_id = ?, password_hash = NULL, email_verified_at = NOW() WHERE id = ?';
        Database::pdo()->prepare($sql)->execute([$googleId, $id]);
    }

    public function touchLogin(int $id): void
    {
        Database::pdo()->prepare('UPDATE users SET last_login_at = NOW() WHERE id = ?')->execute([$id]);
    }

    public function rehash(int $id, string $hash): void
    {
        Database::pdo()->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([$hash, $id]);
    }

    private function one(string $sql, array $params): ?array
    {
        $stmt = Database::pdo()->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }
}
