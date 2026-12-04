<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?> | <?= e($appName) ?></title>
    <link rel="stylesheet" href="assets/vendor/bootstrap/bootstrap.min.css">
    <link rel="stylesheet" href="assets/css/app.css">
</head>
<body>
<div class="practice-banner text-center py-2 px-3">
    <?= e($banner) ?>
</div>

<nav class="navbar navbar-expand-lg navbar-dark app-navbar">
    <div class="container">
        <a class="navbar-brand fw-semibold" href="index.php?r=home">
            <?= e($appName) ?>
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav"
                aria-controls="mainNav" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="mainNav">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                <?php if ($user === null): ?>
                    <li class="nav-item">
                        <a class="nav-link <?= $currentRoute === 'home' ? 'active' : '' ?>" href="index.php?r=home">Home</a>
                    </li>
                <?php else: ?>
                    <?php if ($user['role'] === 'student'): ?>
                        <li class="nav-item">
                            <a class="nav-link <?= $currentRoute === 'dashboard' ? 'active' : '' ?>"
                               href="index.php?r=dashboard">Dashboard</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= is_string($currentRoute) && str_starts_with($currentRoute, 'tax/') ? 'active' : '' ?>"
                               href="index.php?r=tax/index">Income tax</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= is_string($currentRoute) && str_starts_with($currentRoute, 'tin/') ? 'active' : '' ?>"
                               href="index.php?r=tin/index">TIN registration</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= is_string($currentRoute) && str_starts_with($currentRoute, 'payment/') ? 'active' : '' ?>"
                               href="index.php?r=payment/index">Payments</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= is_string($currentRoute) && str_starts_with($currentRoute, 'notice/') ? 'active' : '' ?>"
                               href="index.php?r=notice/index">Notices</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= $currentRoute === 'persona/index' ? 'active' : '' ?>"
                               href="index.php?r=persona/index">Personas</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= is_string($currentRoute) && str_starts_with($currentRoute, 'glossary/') ? 'active' : '' ?>"
                               href="index.php?r=glossary/index">Glossary</a>
                        </li>
                    <?php endif; ?>
                    <?php if ($user['role'] === 'admin'): ?>
                        <li class="nav-item">
                            <a class="nav-link <?= $currentRoute === 'admin/dashboard' ? 'active' : '' ?>"
                               href="index.php?r=admin/dashboard">Admin</a>
                        </li>
                    <?php endif; ?>
                <?php endif; ?>
            </ul>

            <div class="d-flex align-items-center gap-2">
                <?php if ($user === null): ?>
                    <a class="btn btn-outline-light btn-sm" href="index.php?r=login">Log in</a>
                    <a class="btn btn-light btn-sm" href="index.php?r=register">Create account</a>
                <?php else: ?>
                    <span class="navbar-text small">
                        <?= e($user['username']) ?>
                        <span class="badge text-bg-secondary"><?= e($user['role']) ?></span>
                    </span>
                    <form method="post" action="index.php?r=logout" class="m-0">
                        <button type="submit" class="btn btn-outline-light btn-sm">Log out</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</nav>

<main class="container py-4">
    <?php if ($flash !== null): ?>
        <div class="alert alert-<?= e($flash['type']) ?> alert-dismissible fade show" role="alert">
            <?= e($flash['message']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>
