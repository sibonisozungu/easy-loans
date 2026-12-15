<?php
declare(strict_types=1);

/**
 * Password hashing helper. Run it on your own computer, never on the server.
 *
 *   php bin/hash-password.php
 *       Asks for a password and prints its hash.
 *
 *   php bin/hash-password.php --admin you@example.com First Last [approval limit]
 *       Asks for a password and prints the SQL that creates the first administrator.
 *       Paste it into phpMyAdmin (database > SQL) after the tables exist.
 *
 * The password can also come from the ADMIN_PASSWORD environment variable (used by the tests).
 */
$args = array_slice($argv, 1);
$adminMode = ($args[0] ?? '') === '--admin';
if ($adminMode) {
    [$email, $first, $last] = array_pad(array_slice($args, 1, 3), 3, '');
    $limit = $args[4] ?? '500000';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $first === '' || $last === '' || !is_numeric($limit) || (float) $limit < 0) {
        fwrite(STDERR, "Usage: php bin/hash-password.php --admin you@example.com First Last [approval limit]\n");
        exit(1);
    }
}

$pw = getenv('ADMIN_PASSWORD') ?: ($adminMode ? null : ($args[0] ?? null));
if ($pw === null) {
    fwrite(STDERR, 'Password (12 to 72 characters): ');
    if (DIRECTORY_SEPARATOR === '/') {
        system('stty -echo');
    }
    $pw = rtrim((string) fgets(STDIN), "\r\n");
    if (DIRECTORY_SEPARATOR === '/') {
        system('stty echo');
    }
    fwrite(STDERR, "\n");
}
if (strlen($pw) < 12 || strlen($pw) > 72) {
    fwrite(STDERR, "The password must be 12 to 72 characters.\n");
    exit(1);
}
$hash = password_hash($pw, PASSWORD_DEFAULT);

if (!$adminMode) {
    echo $hash . PHP_EOL;
    exit(0);
}

$q = static fn(string $v): string => "'" . str_replace(["\\", "'"], ["\\\\", "''"], $v) . "'";
echo "-- First administrator for OLUDNAM. Run once, after all the migration files have been applied.\n";
echo "INSERT INTO users (role, email, password_hash, first_name, last_name, email_verified_at, approval_limit)\n";
echo 'SELECT ' . implode(', ', ["'admin'", $q(strtolower($email)), $q($hash), $q($first), $q($last), 'NOW()', (string) (float) $limit]) . "\n";
echo "WHERE NOT EXISTS (SELECT 1 FROM users WHERE role = 'admin');\n";
