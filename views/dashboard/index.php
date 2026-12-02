<?php
$statusClasses = [
    'no_tin' => 'text-bg-secondary',
    'tin_pending' => 'text-bg-warning',
    'tin_registered' => 'text-bg-info',
    'tax_filed' => 'text-bg-primary',
    'tax_paid' => 'text-bg-success',
    'delinquent' => 'text-bg-danger',
];
$statusClass = $statusClasses[$profile['status']] ?? 'text-bg-secondary';
$practiceTin = $profile['practice_tin'] ?? '';
$eventLabels = [
    'persona_selected' => 'Persona selected',
    'date_advanced' => 'Date advanced',
    'tin_draft_created' => 'TIN draft created',
    'tin_draft_updated' => 'TIN draft updated',
    'tin_draft_deleted' => 'TIN draft deleted',
    'tin_submitted' => 'TIN application submitted',
    'tin_approved' => 'TIN approved',
];
?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-start gap-3 mb-4">
    <div>
        <h1 class="h3 mb-1">Dashboard for <?= e($profile['persona_name']) ?></h1>
        <p class="text-secondary mb-0">
            <?= e($typeLabel) ?> persona · Simulated date <?= e(date('j F Y', strtotime($profile['sim_date']))) ?>
        </p>
    </div>
    <a class="btn btn-outline-primary" href="index.php?r=persona/index">Change persona</a>
</div>

<div class="row g-3 mb-4">
    <div class="col-lg-4">
        <div class="card h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start gap-2 mb-3">
                    <h2 class="h5 mb-0">Persona</h2>
                    <span class="badge text-bg-light"><?= e($typeLabel) ?></span>
                </div>
                <p class="mb-1"><strong><?= e($profile['persona_name']) ?></strong></p>
                <p class="text-secondary small mb-3"><?= e($profile['persona_description']) ?></p>
                <?php if (!empty($profile['business_name'])): ?>
                    <p class="mb-1 small">Business: <strong><?= e($profile['business_name']) ?></strong></p>
                <?php endif; ?>
                <p class="mb-1 small">Annual gross income: <strong>PHP <?= e(number_format((float) $profile['annual_gross_income'], 2)) ?></strong></p>
                <p class="mb-0 small">Tax option: <strong><?= e($taxOptionLabel) ?></strong></p>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card h-100">
            <div class="card-body">
                <h2 class="h5 mb-3">Profile status</h2>
                <p class="mb-2">Status: <span class="badge <?= e($statusClass) ?>"><?= e($statusLabel) ?></span></p>
                <p class="mb-2">Practice TIN: <strong><?= e($practiceTin !== '' ? $practiceTin : 'Not issued yet') ?></strong></p>
                <p class="mb-2">Simulated date: <strong><?= e(date('j F Y', strtotime($profile['sim_date']))) ?></strong></p>
                <?php if ($practiceTin === ''): ?>
                    <a class="btn btn-sm btn-primary" href="index.php?r=tin/index">TIN registration</a>
                <?php else: ?>
                    <a class="btn btn-sm btn-outline-primary" href="index.php?r=tin/index">View TIN registration</a>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card h-100 border-primary">
            <div class="card-body d-flex flex-column">
                <h2 class="h5 mb-3">Next verified deadline</h2>
                <?php if (count($nextDeadlines) === 0): ?>
                    <p class="text-secondary mb-0">No upcoming deadline is available.</p>
                <?php else: ?>
                    <p class="mb-2"><strong><?= e($nextDeadlines[0]['due_date_text']) ?></strong></p>
                    <ul class="list-unstyled small mb-3">
                        <?php foreach ($nextDeadlines as $deadline): ?>
                            <li class="mb-1">
                                BIR Form <?= e($deadline['form']) ?> — <?= e($deadline['title']) ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                    <form method="post" action="index.php?r=sim/advance" class="mt-auto">
                        <button type="submit" class="btn btn-primary w-100">Fast-forward to this deadline</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-lg-8">
        <div class="card h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h2 class="h5 mb-0">Timeline</h2>
                    <span class="badge text-bg-light"><?= count($timeline) ?> event<?= count($timeline) === 1 ? '' : 's' ?></span>
                </div>
                <?php if (count($timeline) === 0): ?>
                    <p class="text-secondary mb-0">No events yet.</p>
                <?php else: ?>
                    <div class="list-group list-group-flush">
                        <?php foreach ($timeline as $event): ?>
                            <div class="list-group-item px-0">
                                <div class="d-flex flex-column flex-sm-row justify-content-between gap-1">
                                    <strong><?= e($eventLabels[$event['event_type']] ?? ucfirst(str_replace('_', ' ', $event['event_type']))) ?></strong>
                                    <span class="text-secondary small"><?= e(date('j F Y', strtotime($event['sim_date']))) ?></span>
                                </div>
                                <p class="mb-0 small text-secondary"><?= e($event['details']) ?></p>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card h-100">
            <div class="card-body">
                <h2 class="h5 mb-3">How this works</h2>
                <p class="small">Every action is saved to the timeline, so you can see the effect on the persona.</p>
                <p class="small mb-0">The fast-forward button moves the simulated date to the next verified BIR deadline. Nothing is filed with the real BIR.</p>
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <h2 class="h5 mb-2">Where these rules come from</h2>
        <p class="text-secondary small mb-3">Rules last verified: <?= e($verifiedOn) ?>. The simulator uses verified filing deadlines and TIN registration requirements.</p>
        <ul class="small mb-0">
            <?php foreach ($sources as $source): ?>
                <li class="mb-1">
                    <a href="<?= e($source['url']) ?>" target="_blank" rel="noopener">
                        <?= e($source['label']) ?>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>
</div>
