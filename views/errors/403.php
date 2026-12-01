<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card border-danger">
            <div class="card-body p-4">
                <h1 class="h3 text-danger">403 — Forbidden</h1>
                <p class="mb-4"><?= e($message) ?></p>
                <a class="btn btn-primary" href="index.php?r=<?= $user === null ? 'home' : ($user['role'] === 'admin' ? 'admin/dashboard' : 'dashboard') ?>">
                    Go back
                </a>
            </div>
        </div>
    </div>
</div>
