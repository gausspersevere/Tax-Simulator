<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h1 class="h3 mb-1">Student dashboard</h1>
        <p class="text-secondary mb-0">Welcome, <?= e($user['username']) ?>.</p>
    </div>
    <span class="badge text-bg-success align-self-start">Account active</span>
</div>

<div class="row g-3">
    <div class="col-md-4">
        <div class="card h-100">
            <div class="card-body">
                <h2 class="h5">Your account</h2>
                <p class="mb-1">Username: <strong><?= e($user['username']) ?></strong></p>
                <p class="mb-0">Role: <strong><?= e($user['role']) ?></strong></p>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card h-100">
            <div class="card-body">
                <h2 class="h5">Next milestone</h2>
                <p class="mb-0">Persona selection, the event timeline, and the simulated date will be added in M1.</p>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card h-100">
            <div class="card-body">
                <h2 class="h5">Practice reminder</h2>
                <p class="mb-0">No real personal data is collected. Nothing here is filed with the BIR.</p>
            </div>
        </div>
    </div>
</div>
