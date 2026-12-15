<?php
declare(strict_types=1);
namespace App\Middleware;

use App\Core\Request;
use App\Core\Response;
use App\Core\View;
use App\Services\AuditLogger;
use App\Services\AuthService;
use App\Services\Privileges;

/** Blocks a staff member whose administrator has switched this privilege off. */
final class PrivilegeMiddleware
{
    public function __construct(private string $privilege)
    {
    }

    public function handle(Request $request): ?Response
    {
        $user = AuthService::currentUser();
        if ($user === null) {
            return Response::redirect('/login');
        }
        if (!Privileges::has($user, $this->privilege)) {
            AuditLogger::log((int) $user['id'], 'auth.forbidden', null, null, ['path' => $request->path, 'privilege' => $this->privilege]);
            return Response::html(View::render('errors/message', [
                'title' => 'Access denied',
                'message' => 'An administrator has switched this privilege off for your account.',
            ]), 403);
        }
        return null;
    }
}
