<?php

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/helpers.php';

// Renders a page template inside the shared header and footer.
class View
{
    public function render(string $template, array $data = []): void
    {
        $viewFile = __DIR__ . '/../views/' . $template . '.php';

        if (!is_file($viewFile)) {
            http_response_code(500);
            echo 'View not found.';
            return;
        }

        $data['appName'] = $data['appName'] ?? APP_NAME;
        $data['tagline'] = $data['tagline'] ?? APP_TAGLINE;
        $data['banner'] = $data['banner'] ?? PRACTICE_BANNER;
        $data['title'] = $data['title'] ?? APP_NAME;
        $data['user'] = $data['user'] ?? null;
        $data['flash'] = $data['flash'] ?? null;
        $data['currentRoute'] = $data['currentRoute'] ?? ($_GET['r'] ?? 'home');

        extract($data, EXTR_SKIP);

        ob_start();
        require $viewFile;
        $content = ob_get_clean();

        require __DIR__ . '/../views/layout/header.php';
        echo $content;
        require __DIR__ . '/../views/layout/footer.php';
    }
}
