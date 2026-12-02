<?php
$statusClasses = [
    'draft' => 'text-bg-secondary',
    'submitted' => 'text-bg-warning',
    'approved' => 'text-bg-success',
    'rejected' => 'text-bg-danger',
];
$hasTin = !empty($profile['practice_tin']);
?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-start gap-3 mb-4">
    <div>
        <h1 class="h3 mb-1">TIN registration</h1>
        <p class="text-secondary mb-0">
            <?= e($typeRules['label']) ?> · <?= e($typeRules['form_label']) ?>
        </p>
    </div>
    <a class="btn btn-outline-secondary" href="index.php?r=dashboard">Back to dashboard</a>
</div>

<?php if ($hasTin): ?>
    <div class="alert alert-success">
        <h2 class="h5">Practice TIN issued</h2>
        <p class="mb-1"><strong><?= e($profile['practice_tin']) ?></strong></p>
        <p class="mb-0 small">This is a fake practice TIN in the SIM- format. It is not a real BIR TIN.</p>
    </div>
<?php elseif ($activeApplication !== null): ?>
    <div class="card mb-4 border-primary">
        <div class="card-body d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
            <div>
                <h2 class="h5 mb-1">You have an active TIN application</h2>
                <p class="text-secondary mb-0">
                    BIR Form <?= e($activeApplication['form_type']) ?> · status <?= e(ucfirst($activeApplication['status'])) ?>
                </p>
            </div>
            <a class="btn btn-primary" href="index.php?r=tin/show&id=<?= e($activeApplication['id']) ?>">Open application</a>
        </div>
    </div>
<?php else: ?>
    <div class="card mb-4 border-primary">
        <div class="card-body d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
            <div>
                <h2 class="h5 mb-1">No TIN application yet</h2>
                <p class="text-secondary mb-0">
                    Fill out the guided Form 1901/1902 practice form, complete the checklist,
                    and submit it for simulated approval.
                </p>
            </div>
            <a class="btn btn-primary" href="index.php?r=tin/create">Start TIN application</a>
        </div>
    </div>
<?php endif; ?>

<div class="row g-3 mb-4">
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-body">
                <h2 class="h5 mb-3">Your registration path</h2>
                <p class="mb-2"><strong>Form:</strong> <?= e($typeRules['form_label']) ?></p>
                <p class="mb-2"><strong>When to register:</strong> <?= e($typeRules['registration_timing']) ?></p>
                <p class="mb-2"><strong>Fee:</strong> <?= e($typeRules['fee']) ?></p>
                <p class="mb-0 small text-secondary"><?= e($typeRules['fee_note']) ?></p>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-body">
                <h2 class="h5 mb-3">Document checklist</h2>
                <ul class="list-unstyled small mb-0">
                    <?php foreach ($typeRules['requirements'] as $requirement): ?>
                        <li class="mb-3">
                            <span class="badge <?= !empty($requirement['required']) ? 'text-bg-primary' : 'text-bg-light' ?>">
                                <?= !empty($requirement['required']) ? 'Required' : 'If applicable' ?>
                            </span>
                            <?= e($requirement['label']) ?>
                            <span class="d-block text-secondary"><?= e($requirement['hint']) ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
    </div>
</div>

<div class="card mb-4">
    <div class="card-body">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h2 class="h5 mb-0">Application history</h2>
            <span class="badge text-bg-light"><?= count($applications) ?> application<?= count($applications) === 1 ? '' : 's' ?></span>
        </div>

        <?php if (count($applications) === 0): ?>
            <p class="text-secondary mb-0">No TIN application yet.</p>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead>
                    <tr>
                        <th>Form</th>
                        <th>Status</th>
                        <th>Submitted</th>
                        <th>Approved</th>
                        <th>Practice TIN</th>
                        <th></th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($applications as $application): ?>
                        <tr>
                            <td>BIR Form <?= e($application['form_type']) ?></td>
                            <td>
                                <span class="badge <?= e($statusClasses[$application['status']] ?? 'text-bg-secondary') ?>">
                                    <?= e($application['status_label']) ?>
                                </span>
                            </td>
                            <td><?= e($application['submitted_sim_date'] !== null ? date('j M Y', strtotime($application['submitted_sim_date'])) : '—') ?></td>
                            <td><?= e($application['approved_sim_date'] !== null ? date('j M Y', strtotime($application['approved_sim_date'])) : '—') ?></td>
                            <td><?= e($application['issued_tin'] ?? '—') ?></td>
                            <td class="text-end">
                                <a class="btn btn-sm btn-outline-primary" href="index.php?r=tin/show&id=<?= e($application['id']) ?>">View</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <h2 class="h5 mb-2">Where these rules come from</h2>
        <p class="text-secondary small mb-2">
            Rules last verified: <?= e($verifiedOn) ?>. Current forms: <?= e($tinRules['form_versions'] ?? '') ?>.
        </p>
        <p class="small mb-3"><?= e($tinRules['notes'] ?? '') ?></p>
        <ul class="small mb-0">
            <li class="mb-1">
                <a href="<?= e($tinRules['source_url']) ?>" target="_blank" rel="noopener">
                    BIR Citizen's Charter (2026 Edition)
                </a>
            </li>
            <?php foreach (($tinRules['supporting_sources'] ?? []) as $source): ?>
                <li class="mb-1">
                    <a href="<?= e($source['url']) ?>" target="_blank" rel="noopener">
                        <?= e($source['label']) ?>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>
</div>
