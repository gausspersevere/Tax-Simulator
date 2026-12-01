<?php

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/core/helpers.php';
require_once __DIR__ . '/core/Database.php';
require_once __DIR__ . '/core/Session.php';
require_once __DIR__ . '/core/Auth.php';
require_once __DIR__ . '/core/Validator.php';
require_once __DIR__ . '/core/View.php';
require_once __DIR__ . '/core/BaseController.php';
require_once __DIR__ . '/core/BaseModel.php';
require_once __DIR__ . '/core/Router.php';
require_once __DIR__ . '/models/UserModel.php';

date_default_timezone_set(APP_TIMEZONE);

error_reporting(E_ALL);
if (APP_DEBUG) {
    ini_set('display_errors', '1');
} else {
    ini_set('display_errors', '0');
}

$view = new View();

try {
    $session = new Session();
    $userModel = new UserModel();
    $auth = new Auth($userModel, $session);
    $routes = require __DIR__ . '/config/routes.php';
    $router = new Router($routes, $auth, $session, $view);
    $router->dispatch();
} catch (PDOException $exception) {
    error_log($exception->getMessage());
    http_response_code(500);
    $view->render('errors/500', [
        'title' => 'Database error',
        'message' => 'The application could not connect to the database. Check config/config.local.php and make sure the schema was imported.',
        'user' => null,
        'flash' => null,
        'currentRoute' => 'home',
    ]);
}
