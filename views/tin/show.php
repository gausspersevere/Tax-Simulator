<?php
$statusClasses = [
    'draft' => 'text-bg-secondary',
    'submitted' => 'text-bg-warning',
    'approved' => 'text-bg-success',
    'rejected' => 'text-bg-danger',
];
$statusClass = $statusClasses[$application['status']] ?? 'text-bg-secondary';
$isDraft = $application['status'] === 'draft';
$isApproved = $application['status'] === 'approved';
?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-start gap-3 mb-4">
    <div>
        <h1 class="h3 mb-1">TIN application</h1>
        <p class="text-secondary mb-0">
            BIR Form <?= e($application['form_type']) ?> · <?= e($typeRules['label']) ?>
        </p>
    </div>
    <a class="btn btn-outline-secondary" href="index.php?r=tin/index">All TIN applications</a>
</div>

<?php if ($isApproved): ?>
    <div class="alert alert-success">
        <h2 class="h5">Practice TIN issued</h2>
        <p class="display-6 mb-1"><?= e($application['issued_tin']) ?></p>
        <p class="mb-0 small">This is a fake practice TIN. It is not a real BIR TIN.</p>
    </div>
<?php endif; ?>

<div class="row g-3 mb-4">
    <div class="col-lg-7">
        <div class="card h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start gap-2 mb-3">
                    <h2 class="h5 mb-0">Applicant</h2>
                    <span class="badge <?= e($statusClass) ?>"><?= e($statusLabel) ?></span>
                </div>

                <dl class="row mb-0 small">
                    <dt class="col-sm-4">Full name</dt>
                    <dd class="col-sm-8"><?= e($application['full_name']) ?></dd>

                    <dt class="col-sm-4">Address</dt>
                    <dd class="col-sm-8"><?= e($application['address']) ?></dd>

                    <dt class="col-sm-4">Business name</dt>
                    <dd class="col-sm-8"><?= e($application['business_name'] ?? '—') ?></dd>

                    <dt class="col-sm-4">Application type</dt>
                    <dd class="col-sm-8"><?= e($typeRules['label']) ?></dd>

                    <dt class="col-sm-4">Submitted</dt>
                    <dd class="col-sm-8">
                        <?= e($application['submitted_sim_date'] !== null ? date('j F Y', strtotime($application['submitted_sim_date'])) : 'Not submitted yet') ?>
                    </dd>

                    <dt class="col-sm-4">Approved</dt>
                    <dd class="col-sm-8">
                        <?= e($application['approved_sim_date'] !== null ? date('j F Y', strtotime($application['approved_sim_date'])) : 'Not approved yet') ?>
                    </dd>

                    <dt class="col-sm-4">Practice TIN</dt>
                    <dd class="col-sm-8"><?= e($application['issued_tin'] ?? 'Not issued yet') ?></dd>
                </dl>

                <?php if (!empty($application['rejection_reason'])): ?>
                    <div class="alert alert-danger small mt-3 mb-0">
                        <strong>Reason:</strong> <?= e($application['rejection_reason']) ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card h-100">
            <div class="card-body">
                <h2 class="h5 mb-3">Document checklist</h2>
                <ul class="list-unstyled small mb-0">
                    <?php foreach ($typeRules['requirements'] as $key => $requirement): ?>
                        <?php
                        if (!empty($checked[$key])) {
                            $checkLabel = 'Checked';
                            $checkClass = 'text-bg-success';
                        } elseif ($isDraft) {
                            $checkLabel = 'Missing';
                            $checkClass = 'text-bg-secondary';
                        } else {
                            $checkLabel = 'Not included';
                            $checkClass = 'text-bg-light';
                        }
                        ?>
                        <li class="mb-3">
                            <span class="badge <?= e($checkClass) ?>"><?= e($checkLabel) ?></span>
                            <?= e($requirement['label']) ?>
                            <?php if (!empty($requirement['required'])): ?>
                                <span class="badge text-bg-primary">Required</span>
                            <?php else: ?>
                                <span class="badge text-bg-light">If applicable</span>
                            <?php endif; ?>
                            <span class="d-block text-secondary"><?= e($requirement['hint']) ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
    </div>
</div>

<?php if ($isDraft): ?>
    <div class="card mb-4">
        <div class="card-body">
            <h2 class="h5 mb-2">Submit this application</h2>

            <?php if (count($missing) > 0): ?>
                <div class="alert alert-warning">
                    <strong>Required items still missing:</strong>
                    <?= e(implode('; ', $missing)) ?>
                </div>
            <?php endif; ?>

            <p class="small text-secondary">
                This simulator approves a complete application immediately and issues a fake Practice TIN.
                The real BIR process evaluates the application first.
            </p>

            <div class="d-flex flex-wrap gap-2">
                <a class="btn btn-outline-primary" href="index.php?r=tin/edit&id=<?= e($application['id']) ?>">Edit draft</a>

                <form method="post" action="index.php?r=tin/submit"
                      onsubmit="return confirm('Submit this TIN application now? A Practice TIN will be issued immediately.');">
                    <input type="hidden" name="application_id" value="<?= e($application['id']) ?>">
                    <button type="submit" class="btn btn-primary">Submit application</button>
                </form>

                <form method="post" action="index.php?r=tin/delete"
                      onsubmit="return confirm('Delete this draft? This cannot be undone.');">
                    <input type="hidden" name="application_id" value="<?= e($application['id']) ?>">
                    <button type="submit" class="btn btn-outline-danger">Delete draft</button>
                </form>
            </div>
        </div>
    </div>
<?php elseif ($isApproved): ?>
    <div class="card mb-4">
        <div class="card-body">
            <h2 class="h5 mb-2">What happens next</h2>
            <p class="small mb-3">
                The Practice TIN is saved on the persona profile and shown on the dashboard.
                Later milestones use it for tax returns and payments.
            </p>
            <a class="btn btn-primary" href="index.php?r=dashboard">Go to dashboard</a>
        </div>
    </div>
<?php else: ?>
    <div class="card mb-4">
        <div class="card-body">
            <h2 class="h5 mb-2">Application status</h2>
            <p class="small mb-0">
                This application is marked as <?= e($statusLabel) ?>. No Practice TIN was issued.
            </p>
        </div>
    </div>
<?php endif; ?>

<div class="card">
    <div class="card-body">
        <h2 class="h5 mb-2">Rules and notes</h2>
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
