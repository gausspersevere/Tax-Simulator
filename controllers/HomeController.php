<?php

require_once __DIR__ . '/../core/BaseController.php';

// Shows the public landing page.
class HomeController extends BaseController
{
    public function index(): void
    {
        $this->render('home/index', [
            'title' => APP_NAME,
        ]);
    }
}
