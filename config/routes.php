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
    'glossary/index' => ['GlossaryController', 'index', 'GET', 'student'],
    'admin/dashboard' => ['AdminController', 'index', 'GET', 'admin'],

    'persona/index' => ['PersonaController', 'index', 'GET', 'student'],
    'persona/select' => ['PersonaController', 'select', 'POST', 'student'],
    'persona/reset' => ['PersonaController', 'reset', 'POST', 'student'],
    'sim/advance' => ['DashboardController', 'advance', 'POST', 'student'],

    'tin/index' => ['TinController', 'index', 'GET', 'student'],
    'tin/create' => ['TinController', 'create', 'GET', 'student'],
    'tin/store' => ['TinController', 'store', 'POST', 'student'],
    'tin/show' => ['TinController', 'show', 'GET', 'student'],
    'tin/edit' => ['TinController', 'edit', 'GET', 'student'],
    'tin/update' => ['TinController', 'update', 'POST', 'student'],
    'tin/delete' => ['TinController', 'delete', 'POST', 'student'],
    'tin/submit' => ['TinController', 'submit', 'POST', 'student'],

    'tax/index' => ['TaxReturnController', 'index', 'GET', 'student'],
    'tax/reset' => ['TaxReturnController', 'reset', 'POST', 'student'],
    'tax/employee' => ['TaxReturnController', 'employee', 'GET', 'student'],
    'tax/employee/preview' => ['TaxReturnController', 'preview', 'POST', 'student'],
    'tax/employee/file' => ['TaxReturnController', 'file', 'POST', 'student'],
    'tax/show' => ['TaxReturnController', 'show', 'GET', 'student'],
    'tax/freelancer' => ['TaxReturnController', 'freelancer', 'GET', 'student'],
    'tax/freelancer/preview' => ['TaxReturnController', 'freelancerPreview', 'POST', 'student'],
    'tax/freelancer/file' => ['TaxReturnController', 'freelancerFile', 'POST', 'student'],
    'tax/freelancer/annual' => ['TaxReturnController', 'freelancerAnnual', 'GET', 'student'],
    'tax/freelancer/annual/preview' => ['TaxReturnController', 'freelancerAnnualPreview', 'POST', 'student'],
    'tax/freelancer/annual/file' => ['TaxReturnController', 'freelancerAnnualFile', 'POST', 'student'],
    'tax/option' => ['TaxReturnController', 'option', 'GET', 'student'],
    'tax/option/save' => ['TaxReturnController', 'saveOption', 'POST', 'student'],
    'tax/percentage' => ['TaxReturnController', 'percentage', 'GET', 'student'],
    'tax/percentage/preview' => ['TaxReturnController', 'percentagePreview', 'POST', 'student'],
    'tax/percentage/file' => ['TaxReturnController', 'percentageFile', 'POST', 'student'],

    'payment/index' => ['PaymentController', 'index', 'GET', 'student'],
    'payment/create' => ['PaymentController', 'create', 'GET', 'student'],
    'payment/store' => ['PaymentController', 'store', 'POST', 'student'],
    'payment/show' => ['PaymentController', 'show', 'GET', 'student'],

    'notice/index' => ['NoticeController', 'index', 'GET', 'student'],
    'notice/show' => ['NoticeController', 'show', 'GET', 'student'],
    'notice/read' => ['NoticeController', 'read', 'POST', 'student'],
];
