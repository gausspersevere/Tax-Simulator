<?php

// Route table.
// Each route is: controller class, method, allowed HTTP method, access level.
// Access levels: public, any (logged in), student, admin.

return [
    'home' => ['HomeController', 'index', 'GET', 'public'],

    'register' => ['AuthController', 'showRegister', 'GET', 'public'],
    'register/store' => ['AuthController', 'register', 'POST', 'public'],

    'login' => ['AuthController', 'showLogin', 'GET', 'public'],
    'login/attempt' => ['AuthController', 'login', 'POST', 'public'],

    'logout' => ['AuthController', 'logout', 'POST', 'any'],

    'dashboard' => ['DashboardController', 'index', 'GET', 'student'],
    'admin/dashboard' => ['AdminController', 'index', 'GET', 'admin'],

    'persona/index' => ['PersonaController', 'index', 'GET', 'student'],
    'persona/select' => ['PersonaController', 'select', 'POST', 'student'],
    'persona/reset' => ['PersonaController', 'reset', 'POST', 'student'],
    'sim/advance' => ['DashboardController', 'advance', 'POST', 'student'],
];
