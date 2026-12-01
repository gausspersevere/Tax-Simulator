<section class="hero p-4 p-md-5 rounded-4 mb-4">
    <div class="row align-items-center g-4">
        <div class="col-lg-8">
            <span class="badge text-bg-light mb-3">Philippine tax practice simulator</span>
            <h1 class="display-5 fw-bold"><?= e($appName) ?></h1>
            <p class="lead mb-4"><?= e($tagline) ?></p>
            <p class="mb-4">
                Pick a fictional persona, practise TIN registration and tax filing, and see how every
                action changes the persona's status and timeline. Nothing is filed with the real BIR.
            </p>
            <?php if ($user === null): ?>
                <a class="btn btn-light btn-lg me-2" href="index.php?r=register">Create a student account</a>
                <a class="btn btn-outline-light btn-lg" href="index.php?r=login">Log in</a>
            <?php else: ?>
                <a class="btn btn-light btn-lg" href="index.php?r=<?= $user['role'] === 'admin' ? 'admin/dashboard' : 'dashboard' ?>">
                    Open dashboard
                </a>
            <?php endif; ?>
        </div>
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <h2 class="h5">What you will practise</h2>
                    <ul class="mb-0">
                        <li>TIN registration and requirements</li>
                        <li>Income tax filing for preset personas</li>
                        <li>Payments, deadlines, and notices</li>
                        <li>Recovering from common mistakes</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="row g-3">
    <div class="col-md-4">
        <div class="card h-100">
            <div class="card-body">
                <h2 class="h5">Fictional personas</h2>
                <p class="mb-0">Use preset employees, freelancers, and small business owners. No real personal data is collected.</p>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card h-100">
            <div class="card-body">
                <h2 class="h5">See the effects</h2>
                <p class="mb-0">Every action adds a timeline event and changes the persona's simulated status.</p>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card h-100">
            <div class="card-body">
                <h2 class="h5">Practice only</h2>
                <p class="mb-0">This is a learning tool, not a real government filing. Tax rules are cited from official sources when added.</p>
            </div>
        </div>
    </div>
</section>
