<?php
declare(strict_types=1);

// Run daily from cron: expires loan offers that were not accepted in time.
require __DIR__ . '/../app/bootstrap.php';

use App\Core\Db;
use App\Services\ApplicationService;
use App\Services\OfferService;

$n = 0;
foreach (Db::all('SELECT * FROM offers WHERE status = "issued" AND expires_at < NOW()') as $offer) {
    $app = ApplicationService::find((int) $offer['application_id']);
    if ($app) {
        OfferService::expire($offer, $app);
        $n++;
    }
}
echo "Expired {$n} offer(s).\n";
