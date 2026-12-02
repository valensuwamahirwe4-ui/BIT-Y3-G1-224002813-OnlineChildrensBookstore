<?php
namespace App\Controllers;

use App\Support\Auth;
use App\Support\Csrf;
use App\Support\Flash;
use App\Support\View;

abstract class BaseController
{
    protected function render(string $view, array $data = [], int $status = 200): void
    {
        View::render($view, $data, $status);
    }

    /** Every mutation: POST only + CSRF token. */
    protected function requirePost(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            http_response_code(405);
            header('Allow: POST');
            exit('Method not allowed');
        }
        Csrf::verify();
    }

    protected function requireLogin(): void
    {
        if (!Auth::check()) {
            Flash::error('Please log in to continue.');
            redirect('login');
        }
    }

    /** Authorisation, not just authentication. */
    protected function requireAdmin(): void
    {
        $this->requireLogin();
        if (!Auth::isAdmin()) {
            $this->abort(403, 'You do not have permission to do that.');
        }
    }

    protected function abort(int $status, string $message): void
    {
        View::render('errors/error', ['title' => 'Error', 'status' => $status, 'message' => $message], $status);
        exit;
    }
}
