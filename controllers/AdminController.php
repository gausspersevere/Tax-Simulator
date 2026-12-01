<?php

require_once __DIR__ . '/../core/BaseController.php';

// Placeholder admin page for M0. Full admin tools arrive in M8.
class AdminController extends BaseController
{
    public function index(): void
    {
        $this->render('admin/dashboard', [
            'title' => 'Admin dashboard',
        ]);
    }
}
