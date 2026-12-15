<?php
declare(strict_types=1);

/** Tiny HTTP client with a cookie jar for the container-side smoke tests. */
final class Browser
{
    private string $jar;
    public array $lastHeaders = [];
    /** Adds a dummy reCAPTCHA token to every POST (Docker uses Google's test keys, which accept any token). */
    public bool $sendCaptcha = true;

    public function __construct()
    {
        $this->jar = tempnam(sys_get_temp_dir(), 'jar');
    }

    /** URLs the app emits for the host browser are mapped to container-internal addresses. */
    private function rewrite(string $url): string
    {
        return str_replace(
            ['http://localhost:8180', 'http://localhost:8195'],
            ['http://localhost', 'http://mock-google:8090'],
            $url
        );
    }

    /** @return array{status:int, body:string, url:string, location:?string} */
    public function request(string $method, string $url, array $post = [], bool $follow = true): array
    {
        for ($i = 0; $i < 10; $i++) {
            $this->lastHeaders = [];
            $ch = curl_init($this->rewrite($url));
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_COOKIEJAR => $this->jar,
                CURLOPT_COOKIEFILE => $this->jar,
                CURLOPT_FOLLOWLOCATION => false,
                CURLOPT_TIMEOUT => 15,
                CURLOPT_HEADERFUNCTION => function ($c, $h) {
                    if (str_contains($h, ':')) {
                        [$k, $v] = explode(':', $h, 2);
                        $this->lastHeaders[strtolower(trim($k))] = trim($v);
                    }
                    return strlen($h);
                },
            ]);
            if ($method === 'POST') {
                if ($this->sendCaptcha && !isset($post['g-recaptcha-response'])) {
                    $post['g-recaptcha-response'] = 'test-token';
                }
                curl_setopt($ch, CURLOPT_POST, true);
                $hasFile = false;
                foreach ($post as $v) {
                    if ($v instanceof CURLFile) {
                        $hasFile = true;
                    }
                }
                curl_setopt($ch, CURLOPT_POSTFIELDS, $hasFile ? $post : http_build_query($post));
            }
            $body = (string) curl_exec($ch);
            $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            $location = $this->lastHeaders['location'] ?? null;
            if ($follow && $location !== null && $status >= 300 && $status < 400) {
                $url = str_starts_with($location, '/') ? 'http://localhost:8180' . $location : $location;
                $method = 'GET';
                $post = [];
                continue;
            }
            return ['status' => $status, 'body' => $body, 'url' => $url, 'location' => $location];
        }
        throw new RuntimeException('Too many redirects');
    }

    public function get(string $url, bool $follow = true): array
    {
        return $this->request('GET', $url, [], $follow);
    }

    public function post(string $url, array $data, bool $follow = true): array
    {
        return $this->request('POST', $url, $data, $follow);
    }

    public function csrf(string $pageUrl): string
    {
        $page = $this->get($pageUrl);
        preg_match('/name="_csrf" value="([a-f0-9]+)"/', $page['body'], $m);
        return $m[1] ?? '';
    }

    public function login(string $email, string $password): array
    {
        $token = $this->csrf('http://localhost:8180/login');
        return $this->post('http://localhost:8180/login', ['_csrf' => $token, 'email' => $email, 'password' => $password]);
    }

    public function logout(): array
    {
        $page = $this->get('http://localhost:8180/portal');
        preg_match('/name="_csrf" value="([a-f0-9]+)"/', $page['body'], $m);
        return $this->post('http://localhost:8180/logout', ['_csrf' => $m[1] ?? '']);
    }
}
