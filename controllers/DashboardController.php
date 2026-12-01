<?php

require_once __DIR__ . '/../core/BaseController.php';

// Placeholder student dashboard for M0.
class DashboardController extends BaseController
{
    public function index(): void
    {
        $this->render('dashboard/index', [
            'title' => 'Dashboard',
        ]);
    }
}
