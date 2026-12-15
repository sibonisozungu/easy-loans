<?php
declare(strict_types=1);

namespace App\Core;

use App\Services\AuthService;

abstract class Controller
{
    protected function user(): array
    {
        return AuthService::currentUser() ?? throw new HttpException(401, 'Please sign in.');
    }

    protected function view(string $view, array $data = [], string $layout = 'app'): Response
    {
        return Response::html(View::render($view, $data, $layout));
    }

    protected function redirect(string $to): Response
    {
        return Response::redirect($to);
    }

    protected function flash(string $type, string $message): void
    {
        Session::flash($type, $message);
    }

    protected function abort(int $status = 404, string $message = ''): never
    {
        throw new HttpException($status, $message);
    }

    /** Back to a page with an error message. */
    protected function fail(string $to, string|array $errors): Response
    {
        $this->flash('danger', is_array($errors) ? implode(' ', $errors) : $errors);
        return $this->redirect($to);
    }
}
