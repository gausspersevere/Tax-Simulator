<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h1 class="h3 mb-1">Admin dashboard</h1>
        <p class="text-secondary mb-0">Signed in as <?= e($user['username']) ?>.</p>
    </div>
    <span class="badge text-bg-dark align-self-start">Admin</span>
</div>

<div class="alert alert-info" role="alert">
    Admin tools are scheduled for M8. This page confirms that admin-only routes are protected.
</div>

<div class="row g-3">
    <div class="col-md-4">
        <div class="card h-100">
            <div class="card-body">
                <h2 class="h5">Personas</h2>
                <p class="mb-0">Create, edit, and deactivate preset personas.</p>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card h-100">
            <div class="card-body">
                <h2 class="h5">Passwords</h2>
                <p class="mb-0">Reset a student password without email.</p>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card h-100">
            <div class="card-body">
                <h2 class="h5">Progress</h2>
                <p class="mb-0">View student TIN, filing, payment, and quiz progress.</p>
            </div>
        </div>
    </div>
</div>
