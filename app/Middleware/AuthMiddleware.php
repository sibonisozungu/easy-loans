<?php
declare(strict_types=1);

namespace App\Middleware;

use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Services\AuthService;

final class AuthMiddleware
{
    public function handle(Request $request): ?Response
    {
        if (AuthService::currentUser() === null) {
            if (isset($_SESSION['user_id'])) {
                Session::destroy();
                Session::start();
            }
            Session::flash('warning', 'Please sign in to continue.');
            return Response::redirect('/login');
        }
        $user = AuthService::currentUser();
        if ((int) $user['must_change_password'] === 1 && !in_array($request->path, ['/account/password', '/logout'], true)) {
            Session::flash('warning', 'Please choose a new password before you continue.');
            return Response::redirect('/account/password');
        }
        return null;
    }
}
