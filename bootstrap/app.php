<?php

use Sphp\Core\App;
use Sphp\Core\Database;
use Sphp\Core\Router;
use Sphp\Core\ErrorHandler;

// 1. Load helper functions, environment, and error handler
require_once __DIR__ . '/../Sphp/function.php';
ErrorHandler::register();

// Class times, due dates and exam deadlines are entered and compared in this timezone (e.g. Asia/Kathmandu).
$tz = (string) env('APP_TIMEZONE', '');
date_default_timezone_set(in_array($tz, timezone_identifiers_list(), true) ? $tz : 'UTC');

// 2. Create Application Container
$app = new App();

// 3. Register Core Service Singletons
$app->singleton('config', function () {
    return require __DIR__ . '/../app/config/config.php';
});

$app->singleton('db', function ($app) {
    return new Database($app->make('config'));
});

$app->singleton('router', function () {
    return new Router();
});

return $app;
