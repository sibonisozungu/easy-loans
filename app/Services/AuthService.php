<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\Session;
use App\Repositories\UserRepository;

final class AuthService
{
    private const MAX_EMAIL_ATTEMPTS = 5;
    private const MAX_IP_ATTEMPTS = 30;
    private const WINDOW_MINUTES = 15;

    public function __construct(private UserRepository $users = new UserRepository())
    {
    }

    public static function currentUser(): ?array
    {
        static $cache = [];
        $id = $_SESSION['user_id'] ?? null;
        if (!$id) {
            return null;
        }
        if (!array_key_exists($id, $cache)) {
            $user = (new UserRepository())->findById((int) $id);
            $cache[$id] = ($user && $user['status'] === 'active') ? $user : null;
        }
        return $cache[$id];
    }

    /** @return array{errors: string[], user_id: ?int} */
    public function register(array $in): array
    {
        $errors = [];
        $first = trim($in['first_name'] ?? '');
        $last = trim($in['last_name'] ?? '');
        $email = strtolower(trim($in['email'] ?? ''));
        $password = (string) ($in['password'] ?? '');

        if ($first === '' || mb_strlen($first) > 100) {
            $errors[] = 'Enter your first name.';
        }
        if ($last === '' || mb_strlen($last) > 100) {
            $errors[] = 'Enter your last name.';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) {
            $errors[] = 'Enter a valid email address.';
        }
        if (strlen($password) < 10) {
            $errors[] = 'Your password must be at least 10 characters.';
        } elseif (strlen($password) > 72) {
            $errors[] = 'Your password must be 72 characters or fewer.';
        } elseif ($password !== (string) ($in['password_confirm'] ?? '')) {
            $errors[] = 'The passwords do not match.';
        }
        if (empty($in['consent'])) {
            $errors[] = 'You must accept the Privacy Policy and Terms and Conditions to register.';
        }
        if ($errors) {
            return ['errors' => $errors, 'user_id' => null];
        }

        if ($this->users->findByEmail($email)) {
            // Same response shape as success would leak less, but a clear message is needed for usability.
            return ['errors' => ['An account with this email already exists. Try signing in instead.'], 'user_id' => null];
        }

        $id = $this->users->create([
            'role' => 'applicant',
            'email' => $email,
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            'first_name' => $first,
            'last_name' => $last,
            'consent_at' => date('Y-m-d H:i:s'),
        ]);
        AuditLogger::log($id, 'user.registered', 'user', $id);
        TokenService::sendVerification(['id' => $id, 'email' => $email, 'first_name' => $first]);
        return ['errors' => [], 'user_id' => $id];
    }

    /** @return array{user: ?array, error: ?string} */
    public function attempt(string $email, string $password): array
    {
        $email = strtolower(trim($email));
        if ($this->throttled($email)) {
            AuditLogger::log(null, 'auth.login_throttled', null, null, ['email' => $email]);
            return ['user' => null, 'error' => 'Too many failed attempts. Please wait 15 minutes and try again.'];
        }

        $user = $this->users->findByEmail($email);
        $hash = $user['password_hash'] ?? null;
        if ($hash) {
            $ok = password_verify($password, $hash);
        } else {
            password_hash($password, PASSWORD_DEFAULT); // burn comparable time for unknown or Google-only accounts
            $ok = false;
        }

        if (!$ok || $user === null || $user['status'] !== 'active') {
            $this->recordFailure($email);
            AuditLogger::log($user['id'] ?? null, 'auth.login_failed', null, null, ['email' => $email]);
            return ['user' => null, 'error' => 'Incorrect email or password.'];
        }

        if (password_needs_rehash($hash, PASSWORD_DEFAULT)) {
            $this->users->rehash((int) $user['id'], password_hash($password, PASSWORD_DEFAULT));
        }
        $this->clearFailures($email);
        $this->completeLogin($user, 'password');
        return ['user' => $user, 'error' => null];
    }

    /**
     * @param array{sub: string, email: string, email_verified: bool, given_name?: string, family_name?: string, name?: string} $profile
     * @return array{user: ?array, error: ?string}
     */
    public function loginWithGoogle(array $profile): array
    {
        if (empty($profile['sub']) || empty($profile['email']) || empty($profile['email_verified'])) {
            return ['user' => null, 'error' => 'Your Google account does not have a verified email address.'];
        }
        $email = strtolower($profile['email']);
        $user = $this->users->findByGoogleId($profile['sub']);

        if (!$user) {
            $user = $this->users->findByEmail($email);
            if ($user) {
                if ($user['status'] !== 'active') {
                    return ['user' => null, 'error' => 'This account is not active. Please contact us.'];
                }
                $this->users->linkGoogle((int) $user['id'], $profile['sub'], $user['email_verified_at'] !== null);
                AuditLogger::log((int) $user['id'], 'auth.google_linked', 'user', (int) $user['id']);
            } else {
                [$first, $last] = $this->splitName($profile);
                $id = $this->users->create([
                    'role' => 'applicant',
                    'email' => $email,
                    'google_id' => $profile['sub'],
                    'first_name' => $first,
                    'last_name' => $last,
                    'email_verified_at' => date('Y-m-d H:i:s'),
                    'consent_at' => null,
                ]);
                AuditLogger::log($id, 'user.registered', 'user', $id, ['method' => 'google']);
            }
            $user = $this->users->findByGoogleId($profile['sub']);
        }

        if (!$user || $user['status'] !== 'active') {
            return ['user' => null, 'error' => 'This account is not active. Please contact us.'];
        }
        $this->completeLogin($user, 'google');
        return ['user' => $user, 'error' => null];
    }

    public function logout(): void
    {
        $id = $_SESSION['user_id'] ?? null;
        if ($id) {
            AuditLogger::log((int) $id, 'auth.logout');
        }
        Session::destroy();
    }

    private function completeLogin(array $user, string $method): void
    {
        Session::login((int) $user['id']);
        $this->users->touchLogin((int) $user['id']);
        AuditLogger::log((int) $user['id'], 'auth.login', 'user', (int) $user['id'], ['method' => $method]);
    }

    private function splitName(array $p): array
    {
        $first = trim($p['given_name'] ?? '');
        $last = trim($p['family_name'] ?? '');
        if ($first === '') {
            $parts = preg_split('/\s+/', trim($p['name'] ?? ''), 2) ?: [];
            $first = $parts[0] ?? '';
            $last = $last !== '' ? $last : ($parts[1] ?? '');
        }
        return [mb_substr($first !== '' ? $first : 'Applicant', 0, 100), mb_substr($last !== '' ? $last : '-', 0, 100)];
    }

    private function throttled(string $email): bool
    {
        $pdo = Database::pdo();
        $window = self::WINDOW_MINUTES;
        $byEmail = $pdo->prepare("SELECT COUNT(*) FROM login_attempts WHERE email = ? AND attempted_at > (NOW() - INTERVAL {$window} MINUTE)");
        $byEmail->execute([$email]);
        if ((int) $byEmail->fetchColumn() >= self::MAX_EMAIL_ATTEMPTS) {
            return true;
        }
        $byIp = $pdo->prepare("SELECT COUNT(*) FROM login_attempts WHERE ip_address = ? AND attempted_at > (NOW() - INTERVAL {$window} MINUTE)");
        $byIp->execute([$_SERVER['REMOTE_ADDR'] ?? '']);
        return (int) $byIp->fetchColumn() >= self::MAX_IP_ATTEMPTS;
    }

    private function recordFailure(string $email): void
    {
        Database::pdo()->prepare('INSERT INTO login_attempts (email, ip_address) VALUES (?, ?)')
            ->execute([$email, $_SERVER['REMOTE_ADDR'] ?? '']);
    }

    private function clearFailures(string $email): void
    {
        Database::pdo()->prepare('DELETE FROM login_attempts WHERE email = ?')->execute([$email]);
    }
}
