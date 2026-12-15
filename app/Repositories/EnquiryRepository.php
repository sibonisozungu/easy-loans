<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;

final class EnquiryRepository
{
    public function create(array $d, string $ip, string $userAgent): int
    {
        Database::pdo()->prepare(
            'INSERT INTO enquiries (name, email, phone, subject, message, ip_address, user_agent) VALUES (?, ?, ?, ?, ?, ?, ?)'
        )->execute([$d['name'], strtolower($d['email']), $d['phone'] ?: null, $d['subject'], $d['message'], $ip, $userAgent]);
        return (int) Database::pdo()->lastInsertId();
    }

    public function countRecentByIp(string $ip, int $minutes = 60): int
    {
        $stmt = Database::pdo()->prepare("SELECT COUNT(*) FROM enquiries WHERE ip_address = ? AND created_at > (NOW() - INTERVAL {$minutes} MINUTE)");
        $stmt->execute([$ip]);
        return (int) $stmt->fetchColumn();
    }
}
