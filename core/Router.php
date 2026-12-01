<?php

require_once __DIR__ . '/Auth.php';
require_once __DIR__ . '/Session.php';
require_once __DIR__ . '/View.php';

// Finds a route, checks method and access, then calls the controller.
class Router
{
    private array $routes;
    private Auth $auth;
    private Session $session;
    private View $view;

    public function __construct(array $routes, Auth $auth, Session $session, View $view)
    {
        $this->routes = $routes;
        $this->auth = $auth;
        $this->session = $session;
        $this->view = $view;
    }

    public function dispatch(): void
    {
        $routeName = $_GET['r'] ?? 'home';
        if (!is_string($routeName) || $routeName === '') {
            $routeName = 'home';
        }

        if (!isset($this->routes[$routeName])) {
            $this->error(404, 'The page you requested was not found.');
        }

        $route = $this->routes[$routeName];
        $controllerClass = $route[0];
        $method = $route[1];
        $allowedMethod = $route[2];
        $access = $route[3];

        if ($_SERVER['REQUEST_METHOD'] !== $allowedMethod) {
            $this->error(405, 'This page does not allow that request method.');
        }

        if (!$this->enforceAccess($access)) {
            return;
        }

        $controllerFile = __DIR__ . '/../controllers/' . $controllerClass . '.php';
        if (!is_file($controllerFile)) {
            $this->error(500, 'The controller for this page was not found.');
        }

        require_once $controllerFile;

        if (!class_exists($controllerClass)) {
            $this->error(500, 'The controller class was not found.');
        }

        $controller = new $controllerClass($this->auth, $this->session);

        if (!method_exists($controller, $method)) {
            $this->error(500, 'The controller action was not found.');
        }

        $controller->$method();
    }

    private function enforceAccess(string $access): bool
    {
        if ($access === 'public') {
            return true;
        }

        if (!$this->auth->check()) {
            $this->session->flash('warning', 'Please log in first.');
            header('Location: index.php?r=login');
            exit;
        }

        if ($access === 'any') {
            return true;
        }

        if ($access === 'student' && $this->auth->isStudent()) {
            return true;
        }

        if ($access === 'admin' && $this->auth->isAdmin()) {
            return true;
        }

        $this->error(403, 'You do not have permission to open this page.');
        return false;
    }

    private function error(int $code, string $message): void
    {
        $titles = [
            403 => 'Forbidden',
            404 => 'Page not found',
            405 => 'Method not allowed',
            500 => 'Something went wrong',
        ];

        http_response_code($code);
        $this->view->render('errors/' . $code, [
            'title' => $titles[$code] ?? 'Error',
            'message' => $message,
            'user' => $this->auth->currentUser(),
            'flash' => $this->session->getFlash(),
            'currentRoute' => $_GET['r'] ?? 'home',
        ]);
        exit;
    }
}
