<?php
declare(strict_types=1);

namespace App\Middleware;

use App\Core\Request;
use App\Core\Response;
use App\Core\View;
use App\Services\AuditLogger;
use App\Services\AuthService;

final class RoleMiddleware
{
    /** @param string[] $roles */
    public function __construct(private array $roles)
    {
    }

    public function handle(Request $request): ?Response
    {
        $user = AuthService::currentUser();
        if ($user === null) {
            return Response::redirect('/login');
        }
        if (!in_array($user['role'], $this->roles, true)) {
            AuditLogger::log((int) $user['id'], 'auth.forbidden', null, null, ['path' => $request->path]);
            return Response::html(View::render('errors/message', [
                'title' => 'Access denied',
                'message' => 'You do not have permission to view this page.',
            ]), 403);
        }
        return null;
    }
}
