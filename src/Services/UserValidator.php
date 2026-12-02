<?php
namespace App\Services;

use App\Models\User;

class UserValidator
{
    public static function validateRegister(array $in, User $users): array
    {
        $errors   = [];
        $username = trim((string)($in['username'] ?? ''));
        $email    = trim((string)($in['email'] ?? ''));
        $password = (string)($in['password'] ?? '');
        $confirm  = (string)($in['password_confirm'] ?? '');

        if (!preg_match('/^[A-Za-z0-9_]{3,30}$/', $username)) {
            $errors['username'] = 'Username: 3-30 letters, digits or underscores.';
        } elseif ($users->usernameExists($username)) {
            $errors['username'] = 'This username is already taken.';
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 120) {
            $errors['email'] = 'Enter a valid email address.';
        } elseif (!preg_match('/^[^@\s]+@gmail\.com$/i', $email)) {
            $errors['email'] = 'Use a Gmail address ending in @gmail.com.';
        } elseif ($users->emailExists($email)) {
            $errors['email'] = 'This email is already registered.';
        }

        if (strlen($password) < 8 || !preg_match('/[A-Za-z]/', $password) || !preg_match('/\d/', $password)) {
            $errors['password'] = 'Password needs at least 8 characters with a letter and a digit.';
        }
        if ($password !== $confirm) {
            $errors['password_confirm'] = 'Passwords do not match.';
        }
        return $errors;
    }
}
