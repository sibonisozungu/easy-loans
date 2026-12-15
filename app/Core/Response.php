<?php
declare(strict_types=1);

namespace App\Core;

final class Response
{
    public bool $indexable = false;

    public function __construct(
        public int $status = 200,
        public string $body = '',
        public array $headers = []
    ) {
    }

    public static function html(string $body, int $status = 200): self
    {
        return new self($status, $body, ['Content-Type' => 'text/html; charset=utf-8']);
    }

    public static function json(array $data, int $status = 200): self
    {
        return new self($status, json_encode($data, JSON_UNESCAPED_SLASHES), ['Content-Type' => 'application/json; charset=utf-8']);
    }

    public static function text(string $body, string $type = 'text/plain'): self
    {
        return new self(200, $body, ['Content-Type' => $type . '; charset=utf-8', 'Cache-Control' => 'public, max-age=3600']);
    }

    public static function redirect(string $location, int $status = 302): self
    {
        return new self($status, '', ['Location' => $location]);
    }

    /** Serve a private file inline (PDF, image) or as a download. */
    public static function file(string $path, string $mime, string $name, bool $inline = true): self
    {
        $safe = preg_replace('/[^\w .()\-]+/', '_', $name) ?: 'document';
        return new self(200, (string) file_get_contents($path), [
            'Content-Type' => $mime,
            'Content-Disposition' => ($inline ? 'inline' : 'attachment') . '; filename="' . $safe . '"',
            'Content-Security-Policy' => "default-src 'none'; sandbox",
            'Cache-Control' => 'private, no-store',
        ]);
    }

    /** Mark a public page as indexable. Every other response is sent with X-Robots-Tag: noindex. */
    public function indexable(): self
    {
        $this->indexable = true;
        return $this;
    }

    public function send(): void
    {
        http_response_code($this->status);
        if (!$this->indexable) {
            header('X-Robots-Tag: noindex, nofollow, noarchive');
        }
        foreach ($this->headers as $name => $value) {
            header($name . ': ' . $value);
        }
        echo $this->body;
    }
}

