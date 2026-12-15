<?php
declare(strict_types=1);

// Development seed: staff and applicant test users, plus SAMPLE loan product settings.
// The product values below are made-up test numbers, not company rates. Refuses to run in production.
require __DIR__ . '/../app/bootstrap.php';

use App\Core\Db;
use App\Core\Env;
use App\Repositories\UserRepository;

if (Env::isProduction()) {
    fwrite(STDERR, "Refusing to seed development data when APP_ENV=production. Use bin/create-admin.php and the admin screens.\n");
    exit(1);
}

const DEV_PASSWORD = 'ChangeMe!12345';
$repo = new UserRepository();
$users = [
    // email => [role, first, last, approval limit]
    'applicant@easyloans.local' => ['applicant', 'Applicant', 'Test', null],
    'consultant@easyloans.local' => ['consultant', 'Consultant', 'Test', null],
    'consultant2@easyloans.local' => ['consultant', 'Second', 'Consultant', 15000],
    'admin@easyloans.local' => ['admin', 'Admin', 'Test', 500000],
    'admin2@easyloans.local' => ['admin', 'Second', 'Admin', 100000],
    'finance@easyloans.local' => ['finance', 'Finance', 'Test', null],
    'finance2@easyloans.local' => ['finance', 'Second', 'Finance', null],
];
foreach ($users as $email => [$role, $first, $last, $limit]) {
    if ($existing = $repo->findByEmail($email)) {
        if ($limit !== null && $existing['approval_limit'] === null) {
            Db::exec('UPDATE users SET approval_limit = ? WHERE id = ?', [$limit, $existing['id']]);
            echo "Set approval limit for {$email}\n";
        }
        continue;
    }
    $id = $repo->create([
        'role' => $role, 'email' => $email, 'password_hash' => password_hash(DEV_PASSWORD, PASSWORD_DEFAULT),
        'first_name' => $first, 'last_name' => $last, 'email_verified_at' => date('Y-m-d H:i:s'), 'consent_at' => date('Y-m-d H:i:s'),
    ]);
    if ($limit !== null) {
        Db::exec('UPDATE users SET approval_limit = ? WHERE id = ?', [$limit, $id]);
    }
    echo "Seeded {$email}\n";
}

$products = [
    // slug => [min, max, min term, max term, rate %, rate period, initiation fee, fee mode, monthly service fee]
    'personal' => [500, 50000, 3, 36, 24.0, 'year', 150, 'capitalised', 40],
    'emergency' => [500, 10000, 1, 12, 28.0, 'year', 100, 'capitalised', 30],
    'business' => [5000, 250000, 6, 60, 20.0, 'year', 500, 'capitalised', 60],
];
foreach ($products as $slug => [$min, $max, $minT, $maxT, $rate, $period, $init, $mode, $svc]) {
    $changed = Db::exec(
        'UPDATE loan_products SET min_amount = ?, max_amount = ?, min_term_months = ?, max_term_months = ?, interest_rate = ?, interest_period = ?, initiation_fee = ?, initiation_fee_mode = ?, monthly_service_fee = ?, is_active = 1
         WHERE slug = ? AND min_amount IS NULL',
        [$min, $max, $minT, $maxT, $rate, $period, $init, $mode, $svc, $slug]
    );
    if ($changed) {
        echo "Configured sample product {$slug}\n";
    }
}