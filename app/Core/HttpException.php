<?php
declare(strict_types=1);

namespace App\Core;

/** Thrown by controllers to stop a request with an error page (404, 403, 422...). */
final class HttpException extends \RuntimeException
{
    public function __construct(public readonly int $status, string $message = '')
    {
        parent::__construct($message);
    }
}
