<?php
$currentPersonaId = $currentProfile === null ? null : (int) $currentProfile['persona_id'];
?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-start gap-3 mb-4">
    <div>
        <h1 class="h3 mb-1">Choose a practice persona</h1>
        <p class="text-secondary mb-0">Each persona is fictional. Pick one to start, or change it later.</p>
    </div>
    <?php if ($currentProfile !== null): ?>
        <a class="btn btn-outline-secondary" href="index.php?r=dashboard">Back to dashboard</a>
    <?php endif; ?>
</div>

<?php if (isset($errors['persona_id'])): ?>
    <div class="alert alert-danger" role="alert"><?= e($errors['persona_id']) ?></div>
<?php endif; ?>

<?php if ($currentProfile !== null): ?>
    <div class="alert alert-warning" role="alert">
        <strong>Current persona:</strong> <?= e($currentProfile['persona_name']) ?>.
        Choosing another persona deletes the current profile, its timeline, and any later practice records.
        This cannot be undone.
    </div>
<?php endif; ?>

<?php if (count($personas) === 0): ?>
    <div class="alert alert-info" role="alert">
        No personas are available yet. Ask the site admin to run <code>database/seed.sql</code>.
    </div>
<?php else: ?>
    <div class="row g-3">
        <?php foreach ($personas as $persona): ?>
            <?php
            $isCurrent = $currentPersonaId !== null && $currentPersonaId === (int) $persona['id'];
            $startDate = date('j F Y', strtotime($persona['start_sim_date']));
            ?>
            <div class="col-lg-4">
                <div class="card h-100 <?= $isCurrent ? 'border-success' : '' ?>">
                    <div class="card-body d-flex flex-column">
                        <div class="d-flex justify-content-between align-items-start gap-2 mb-3">
                            <span class="badge text-bg-light"><?= e($persona['type_label']) ?></span>
                            <?php if ($isCurrent): ?>
                                <span class="badge text-bg-success">Current persona</span>
                            <?php endif; ?>
                        </div>
                        <h2 class="h5 mb-1"><?= e($persona['name']) ?></h2>
                        <p class="text-secondary small mb-3"><?= e($persona['description']) ?></p>
                        <ul class="list-unstyled small mb-3">
                            <li class="mb-1">Annual gross income: <strong>PHP <?= e(number_format((float) $persona['annual_gross_income'], 2)) ?></strong></li>
                            <?php if (!empty($persona['business_name'])): ?>
                                <li class="mb-1">Business: <strong><?= e($persona['business_name']) ?></strong></li>
                            <?php endif; ?>
                            <li class="mb-1">Tax option: <strong><?= e($persona['tax_option_label']) ?></strong></li>
                            <li class="mb-0">Starts on: <strong><?= e($startDate) ?></strong></li>
                        </ul>
                        <?php if ($isCurrent): ?>
                            <button type="button" class="btn btn-outline-success mt-auto" disabled>Already selected</button>
                        <?php else: ?>
                            <form method="post" action="index.php?r=persona/select" class="mt-auto"
                                  <?php if ($currentProfile !== null): ?>onsubmit="return confirm('Changing persona deletes your current profile and timeline. Continue?')"><?php endif; ?>>
                                <input type="hidden" name="persona_id" value="<?= (int) $persona['id'] ?>">
                                <button type="submit" class="btn btn-primary w-100">
                                    <?= $currentProfile !== null ? 'Switch to this persona' : 'Choose this persona' ?>
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php if ($currentProfile !== null): ?>
    <div class="card border-danger mt-4">
        <div class="card-body">
            <h2 class="h5">Remove current persona</h2>
            <p class="text-secondary small mb-3">
                This deletes your current profile and timeline so you can start over.
                It does not affect other students.
            </p>
            <form method="post" action="index.php?r=persona/reset" onsubmit="return confirm('Remove your current persona and timeline? This cannot be undone.')">
                <button type="submit" class="btn btn-outline-danger">Remove persona</button>
            </form>
        </div>
    </div>
<?php endif; ?>
