<?php
declare(strict_types=1);

namespace App\Middleware;

use App\Core\Request;
use App\Core\Response;
use App\Services\AuthService;

/** Session authentication for API routes: answers with JSON errors instead of redirecting. */
final class ApiMiddleware
{
    /** @param string[] $roles */
    public function __construct(private array $roles)
    {
    }

    public function handle(Request $request): ?Response
    {
        $user = AuthService::currentUser();
        if ($user === null) {
            return Response::json(['error' => ['code' => 'unauthenticated', 'message' => 'Sign in to use this endpoint.']], 401);
        }
        if ($this->roles && !in_array($user['role'], $this->roles, true)) {
            return Response::json(['error' => ['code' => 'forbidden', 'message' => 'Your role cannot use this endpoint.']], 403);
        }
        return null;
    }
}
