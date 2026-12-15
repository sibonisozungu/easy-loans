<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Env;

/**
 * Google OAuth 2.0 / OpenID Connect authorization-code flow.
 * Endpoints can be overridden through env so a local mock server can stand in for Google.
 */
final class GoogleOAuth
{
    public function isConfigured(): bool
    {
        return Env::get('GOOGLE_CLIENT_ID') !== null && Env::get('GOOGLE_CLIENT_SECRET') !== null;
    }

    public function redirectUri(): string
    {
        return Env::get('GOOGLE_REDIRECT_URI') ?? rtrim((string) Env::get('APP_URL', ''), '/') . '/auth/google/callback';
    }

    public function authorizationUrl(string $state): string
    {
        return $this->endpoint('GOOGLE_AUTH_URL', 'https://accounts.google.com/o/oauth2/v2/auth') . '?' . http_build_query([
            'client_id' => Env::get('GOOGLE_CLIENT_ID'),
            'redirect_uri' => $this->redirectUri(),
            'response_type' => 'code',
            'scope' => 'openid email profile',
            'state' => $state,
            'prompt' => 'select_account',
        ]);
    }

    /** @return array<string, mixed>|null Verified profile (sub, email, email_verified, names) or null on failure. */
    public function fetchProfile(string $code): ?array
    {
        $token = $this->request($this->endpoint('GOOGLE_TOKEN_URL', 'https://oauth2.googleapis.com/token'), [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => http_build_query([
                'code' => $code,
                'client_id' => Env::get('GOOGLE_CLIENT_ID'),
                'client_secret' => Env::get('GOOGLE_CLIENT_SECRET'),
                'redirect_uri' => $this->redirectUri(),
                'grant_type' => 'authorization_code',
            ]),
        ]);
        if (empty($token['access_token'])) {
            return null;
        }
        $profile = $this->request($this->endpoint('GOOGLE_USERINFO_URL', 'https://openidconnect.googleapis.com/v1/userinfo'), [
            CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $token['access_token']],
        ]);
        if (empty($profile['sub']) || empty($profile['email'])) {
            return null;
        }
        // Google returns a real boolean; some providers return the string "true".
        $profile['email_verified'] = filter_var($profile['email_verified'] ?? false, FILTER_VALIDATE_BOOLEAN);
        return $profile;
    }

    /** Plain-HTTP endpoints are only allowed in the local environment (for the mock server). */
    private function endpoint(string $envKey, string $default): string
    {
        $url = Env::get($envKey, $default);
        if (!str_starts_with($url, 'https://') && Env::isProduction()) {
            throw new \RuntimeException("{$envKey} must use https in production.");
        }
        return $url;
    }

    private function request(string $url, array $options): ?array
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, $options + [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 10,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
        ]);
        $body = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($body === false || $status !== 200) {
            return null;
        }
        $data = json_decode((string) $body, true);
        return is_array($data) ? $data : null;
    }
}
