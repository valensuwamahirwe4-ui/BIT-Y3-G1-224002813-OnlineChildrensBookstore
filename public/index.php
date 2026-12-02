<?php
declare(strict_types=1);

// ---- Bootstrap: PSR-4 style autoloader (namespace App\ => src/) ----
spl_autoload_register(function (string $class): void {
    if (strncmp($class, 'App\\', 4) !== 0) {
        return;
    }
    $file = __DIR__ . '/../src/' . str_replace('\\', '/', substr($class, 4)) . '.php';
    if (is_file($file)) {
        require $file;
    }
});
require __DIR__ . '/../src/Support/helpers.php';

use App\Controllers\{ApiController, AuthController, BookController, CartController, OrderController};
use App\Support\{Config, Logger, View};

// ---- Safe session settings ----
ini_set('session.use_strict_mode', '1');
session_set_cookie_params([
    'lifetime' => 0,
    'path'     => '/',
    'secure'   => !empty($_SERVER['HTTPS']),   // set automatically when served over HTTPS
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_start();

// Do not cache pages whose header or content depends on cart/order/session state.
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

// ---- Errors: public message is generic, details go to the private log ----
ini_set('display_errors', Config::get('app', 'debug') ? '1' : '0');
$route = (string)($_GET['route'] ?? 'books');

set_exception_handler(function (Throwable $e) use ($route): void {
    Logger::error($e, $route);
    http_response_code(500);
    if (str_starts_with($route, 'api-')) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['message' => 'Something went wrong. Please try again later.']);
        return;
    }
    View::render('errors/error', [
        'title' => 'Error', 'status' => 500,
        'message' => 'Something went wrong. Please try again later.',
    ], 500);
});

// ---- Front controller: route => [controller, method] ----
$routes = [
    'books'         => [BookController::class,  'index'],
    'book'          => [BookController::class,  'show'],
    'admin-books'   => [BookController::class,  'manage'],
    'book-form'     => [BookController::class,  'form'],
    'book-save'     => [BookController::class,  'save'],
    'book-bulk-save' => [BookController::class, 'bulkSave'],
    'book-delete'   => [BookController::class,  'delete'],
    'register'      => [AuthController::class,  'registerForm'],
    'register-save' => [AuthController::class,  'register'],
    'login'         => [AuthController::class,  'loginForm'],
    'login-submit'  => [AuthController::class,  'login'],
    'logout'        => [AuthController::class,  'logout'],
    'cart'          => [CartController::class,  'index'],
    'cart-add'      => [CartController::class,  'add'],
    'cart-update'   => [CartController::class,  'update'],
    'cart-remove'   => [CartController::class,  'remove'],
    'checkout'      => [CartController::class,  'checkout'],
    'orders'        => [OrderController::class, 'index'],
    'order'         => [OrderController::class, 'show'],
    'order-edit'    => [OrderController::class, 'edit'],
    'order-save'    => [OrderController::class, 'save'],
    'order-status'  => [OrderController::class, 'updateStatus'],
    'order-cancel'  => [OrderController::class, 'cancel'],
    'order-delete'  => [OrderController::class, 'delete'],
    'api-books'     => [ApiController::class,   'books'],
];

if (!isset($routes[$route])) {
    if (str_starts_with($route, 'api-')) {
        (new ApiController())->notFound();
    }
    View::render('errors/error', ['title' => 'Not found', 'status' => 404, 'message' => 'Page not found.'], 404);
    exit;
}
[$class, $method] = $routes[$route];
(new $class())->$method();
