<?php
declare(strict_types=1);

// Usage: php bin/create-admin.php email first_name last_name [role]
// The password is read from the ADMIN_PASSWORD environment variable so it never appears in shell history.
require __DIR__ . '/../app/bootstrap.php';

use App\Repositories\UserRepository;

[$script, $email, $first, $last] = array_pad($argv, 4, null);
$role = $argv[4] ?? 'admin';
$password = getenv('ADMIN_PASSWORD') ?: '';

if (!$email || !$first || !$last || !in_array($role, UserRepository::ROLES, true) || strlen($password) < 12 || strlen($password) > 72) {
    fwrite(STDERR, "Usage: ADMIN_PASSWORD=... php bin/create-admin.php email first last [role]\nPassword must be 12 to 72 characters.\n");
    exit(1);
}
$repo = new UserRepository();
if ($repo->findByEmail($email)) {
    fwrite(STDERR, "A user with that email already exists.\n");
    exit(1);
}
$id = $repo->create([
    'role' => $role,
    'email' => $email,
    'password_hash' => password_hash($password, PASSWORD_DEFAULT),
    'first_name' => $first,
    'last_name' => $last,
    'email_verified_at' => date('Y-m-d H:i:s'),
]);
echo "Created {$role} #{$id}\n";
