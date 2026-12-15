<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;

/** Applies database/migrations/*.sql in filename order and records each one in the `migrations` table. */
final class Migrator
{
    /** @return string[] names of the migrations applied by this run */
    public static function run(?callable $log = null): array
    {
        $pdo = Database::connect(true);
        $pdo->exec('CREATE TABLE IF NOT EXISTS migrations (
            filename VARCHAR(190) NOT NULL PRIMARY KEY,
            applied_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');

        $done = $pdo->query('SELECT filename FROM migrations')->fetchAll(\PDO::FETCH_COLUMN);
        $files = glob(BASE_PATH . '/database/migrations/*.sql') ?: [];
        sort($files);
        $applied = [];
        foreach ($files as $file) {
            $name = basename($file);
            if (in_array($name, $done, true)) {
                continue;
            }
            if ($log) {
                $log("Applying {$name}");
            }
            $pdo->exec((string) file_get_contents($file));
            $pdo->prepare('INSERT INTO migrations (filename) VALUES (?)')->execute([$name]);
            $applied[] = $name;
        }
        return $applied;
    }
}
