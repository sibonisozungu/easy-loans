<?php
declare(strict_types=1);

// Applies pending database migrations. Waits briefly for the database to come up (useful in Docker).
require __DIR__ . '/../app/bootstrap.php';

use App\Core\Database;
use App\Services\Migrator;

$ready = false;
for ($i = 0; $i < 30 && !$ready; $i++) {
    try {
        Database::connect(true);
        $ready = true;
    } catch (PDOException $e) {
        fwrite(STDERR, "Waiting for database...\n");
        sleep(2);
    }
}
if (!$ready) {
    fwrite(STDERR, "Could not connect to the database.\n");
    exit(1);
}
Migrator::run(static function (string $m): void {
    echo $m . "\n";
});
echo "Migrations up to date.\n";
