<?php

declare(strict_types=1);

use App\Middleware\CorsMiddleware;
use App\Middleware\CsrfMiddleware;
use App\Middleware\JsonBodyParserMiddleware;
use App\Middleware\SessionMiddleware;
use App\Support\ErrorHandler;
use App\Support\SessionManager;
use Dotenv\Dotenv;
use Slim\Factory\AppFactory;

require __DIR__ . '/../vendor/autoload.php';

$rootDir = dirname(__DIR__);
if (file_exists($rootDir . '/.env')) {
    $dotenv = Dotenv::createImmutable($rootDir);
    $dotenv->safeLoad();
}

$appConfig = require $rootDir . '/config/app.php';
$dbConfig = require $rootDir . '/config/database.php';

$session = new SessionManager($appConfig['session']);

$app = AppFactory::create();

if (!empty($appConfig['base_path'])) {
    $app->setBasePath($appConfig['base_path']);
}

$app->addRoutingMiddleware();
$app->add(new JsonBodyParserMiddleware());
$app->add(new CsrfMiddleware($session));
$app->add(new SessionMiddleware($session));
$app->add(new CorsMiddleware($appConfig['frontend_origin']));

// Custom safe error handler: logs details server-side, never leaks internals or secrets
$errorMiddleware = $app->addErrorMiddleware(false, true, true);
$errorMiddleware->setDefaultErrorHandler(new ErrorHandler($appConfig['log_path']));

$registerRoutes = require $rootDir . '/routes/api.php';
$registerRoutes($app, [
    'app' => $appConfig,
    'db' => $dbConfig,
    'session' => $session,
]);

$app->run();
