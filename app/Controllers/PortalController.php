<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Services\AuthService;

final class PortalController
{
    /** Sends the signed-in user to the dashboard for their role. */
    public function index(Request $request): Response
    {
        $user = AuthService::currentUser();
        return Response::redirect(role_home($user['role']));
    }
}
