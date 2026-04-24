<?php

declare(strict_types=1);

use App\Controllers\AppController;
use App\Controllers\AdminController;
use App\Controllers\AuthController;
use App\Core\Env;
use App\Core\Logger;
use App\Core\Security;
use App\Repositories\DashboardRepository;
use App\Repositories\UserRepository;
use App\Services\AuthService;
use App\Services\TeamDrawService;

$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');

session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'domain' => '',
    'secure' => $isHttps,
    'httponly' => true,
    'samesite' => 'Lax',
]);
ini_set('session.use_strict_mode', '1');
ini_set('session.cookie_httponly', '1');
ini_set('session.cookie_secure', $isHttps ? '1' : '0');

session_start();

spl_autoload_register(static function (string $class): void {
    $prefix = 'App\\';
    $baseDir = __DIR__ . '/../app/';

    if (!str_starts_with($class, $prefix)) {
        return;
    }

    $relativeClass = substr($class, strlen($prefix));
    $file = $baseDir . str_replace('\\', '/', $relativeClass) . '.php';

    if (is_file($file)) {
        require $file;
    }
});

Env::load(__DIR__ . '/../.env');
Security::csrfToken();

set_exception_handler(static function (\Throwable $exception): void {
    Logger::error('Unhandled exception', [
        'message' => $exception->getMessage(),
        'file' => $exception->getFile(),
        'line' => $exception->getLine(),
    ]);
    http_response_code(500);
    require __DIR__ . '/../app/Views/layout/header.php';
    require __DIR__ . '/../app/Views/errors/500.php';
    require __DIR__ . '/../app/Views/layout/footer.php';
});

$userRepository = new UserRepository();

$authController = new AuthController(
    new AuthService($userRepository)
);

$appController = new AppController(
    new DashboardRepository(),
    new TeamDrawService(),
    $userRepository
);

$adminController = new AdminController($userRepository);

$uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$routes = [
    'GET' => [
        '/' => [$authController, 'showLogin'],
        '/home' => [$appController, 'home'],
        '/calendario' => [$appController, 'calendar'],
        '/mercado' => [$appController, 'market'],
        '/financeiro' => [$appController, 'finance'],
        '/sorteio' => [$appController, 'draw'],
        '/admin/usuarios' => [$adminController, 'index'],
    ],
    'POST' => [
        '/login' => [$authController, 'login'],
        '/logout' => [$authController, 'logout'],
        '/rodada/disponibilidade' => [$appController, 'updateAvailability'],
        '/rodada/fechar' => [$appController, 'closeRound'],
        '/rodadas' => [$appController, 'createRound'],
        '/eventos' => [$appController, 'createEvent'],
        '/mercado/demandas' => [$appController, 'createDemand'],
        '/financeiro/cobrancas' => [$appController, 'createPayment'],
        '/sorteio' => [$appController, 'draw'],
        '/admin/usuarios' => [$adminController, 'createUser'],
        '/admin/usuarios/acesso' => [$adminController, 'updateAccess'],
        '/admin/usuarios/perfil' => [$adminController, 'updateRole'],
        '/admin/usuarios/pin' => [$adminController, 'resetPin'],
    ],
];

if (isset($routes[$method][$uri])) {
    [$controller, $action] = $routes[$method][$uri];
    $controller->{$action}();
    return;
}

http_response_code(404);
echo 'Página não encontrada.';
