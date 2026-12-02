<?php
namespace App\Controllers;

use App\Models\User;
use App\Services\UserValidator;
use App\Support\Auth;
use App\Support\Flash;

class AuthController extends BaseController
{
    public function registerForm(): void
    {
        $this->render('auth/register', ['title' => 'Register', 'old' => [], 'errors' => []]);
    }

    public function register(): void
    {
        $this->requirePost();
        $users  = new User();
        $input  = $_POST;
        $errors = UserValidator::validateRegister($input, $users);
        if ($errors) {
            unset($input['password'], $input['password_confirm']);
            $this->render('auth/register', ['title' => 'Register', 'old' => $input, 'errors' => $errors], 422);
            return;
        }
        try {
            $users->create(
                trim($input['username']),
                strtolower(trim($input['email'])),
                password_hash($input['password'], PASSWORD_DEFAULT)
            );
        } catch (\PDOException $e) {
            if ((int)($e->errorInfo[1] ?? 0) !== 1062) {
                throw $e;
            }
            // Race condition: UNIQUE constraint caught the duplicate at database level.
            unset($input['password'], $input['password_confirm']);
            $this->render('auth/register', ['title' => 'Register', 'old' => $input, 'errors' => ['email' => 'Username or email already registered.']], 422);
            return;
        }
        Flash::success('Account created. You can now log in.');
        redirect('login');
    }

    public function loginForm(): void
    {
        $this->render('auth/login', ['title' => 'Log in', 'old' => [], 'error' => null]);
    }

    public function login(): void
    {
        $this->requirePost();
        $email    = strtolower(trim((string)($_POST['email'] ?? '')));
        $password = (string)($_POST['password'] ?? '');
        $user     = $email !== '' ? (new User())->findByEmail($email) : null;

        // Same message for unknown email and wrong password: no account enumeration.
        if (!$user || !password_verify($password, $user['password_hash'])) {
            $this->render('auth/login', ['title' => 'Log in', 'old' => ['email' => $email], 'error' => 'Invalid email or password.'], 401);
            return;
        }
        Auth::login($user);
        Flash::success('Welcome back, ' . $user['username'] . '!');
        redirect($user['role'] === 'admin' ? 'admin-books' : 'books');
    }

    public function logout(): void
    {
        $this->requirePost();
        Auth::logout();
        session_start();
        Flash::success('You have been logged out.');
        redirect('books');
    }
}
