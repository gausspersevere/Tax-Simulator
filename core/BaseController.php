<?php

require_once __DIR__ . '/Auth.php';
require_once __DIR__ . '/Session.php';
require_once __DIR__ . '/View.php';
require_once __DIR__ . '/../models/TaxpayerProfileModel.php';

// Shared behavior for every controller.
abstract class BaseController
{
    protected Auth $auth;
    protected Session $session;
    protected View $view;

    public function __construct(Auth $auth, Session $session)
    {
        $this->auth = $auth;
        $this->session = $session;
        $this->view = new View();
    }

    protected function render(string $template, array $data = []): void
    {
        $data['user'] = $this->auth->currentUser();
        $data['flash'] = $this->session->getFlash();
        $data['currentRoute'] = $_GET['r'] ?? 'home';

        $this->view->render($template, $data);
    }

    protected function redirect(string $url): void
    {
        header('Location: ' . $url);
        exit;
    }

    protected function flash(string $type, string $message): void
    {
        $this->session->flash($type, $message);
    }

    protected function dashboardUrl(): string
    {
        return $this->auth->isAdmin() ? 'index.php?r=admin/dashboard' : 'index.php?r=dashboard';
    }

    protected function post(string $key, string $default = ''): string
    {
        $value = $_POST[$key] ?? $default;
        return is_string($value) ? trim($value) : $default;
    }

    protected function rawPost(string $key, string $default = ''): string
    {
        $value = $_POST[$key] ?? $default;
        return is_string($value) ? $value : $default;
    }

    protected function query(string $key, string $default = ''): string
    {
        $value = $_GET[$key] ?? $default;
        return is_string($value) ? trim($value) : $default;
    }

    protected function notFound(string $message = 'The page you requested was not found.'): void
    {
        http_response_code(404);
        $this->render('errors/404', [
            'title' => 'Page not found',
            'message' => $message,
        ]);
        exit;
    }

    // Returns the logged-in student's profile with persona details, or null.
    protected function currentProfile(): ?array
    {
        $userId = $this->auth->id();
        if ($userId === null) {
            return null;
        }

        $profiles = new TaxpayerProfileModel();
        $profile = $profiles->findWithPersonaByUserId($userId);

        if ($profile === null) {
            $this->auth->setProfileId(null);

            return null;
        }

        $this->auth->setProfileId((int) $profile['id']);

        return $profile;
    }
}
