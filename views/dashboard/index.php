<?php
$practiceTin = $profile['practice_tin'] ?? '';
$eventLabels = [
    'persona_selected' => 'Persona selected',
    'date_advanced' => 'Date advanced',
    'tin_draft_created' => 'TIN draft created',
    'tin_draft_updated' => 'TIN draft updated',
    'tin_draft_deleted' => 'TIN draft deleted',
    'tin_submitted' => 'TIN application submitted',
    'tin_approved' => 'TIN approved',
    'tax_payment_made' => 'Tax payment made',
    'overdue_notice_created' => 'Overdue notice created',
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

<section class="card border-primary mb-4" aria-labelledby="next-step-title">
    <div class="card-body">
        <p class="eyebrow mb-1">Recommended next action</p>
        <h2 class="h4" id="next-step-title"><?= e($nextStep['title']) ?></h2>
        <p class="text-secondary mb-3"><?= e($nextStep['description']) ?></p>
        <a class="btn btn-primary" href="<?= e($nextStep['url']) ?>"><?= e($nextStep['button']) ?></a>
        <details class="mt-3">
            <summary>What is the usual practice path?</summary>
            <ol class="small mt-2 mb-0">
                <li>Choose a fictional persona.</li>
                <li>Complete its TIN registration and receive a fake Practice TIN.</li>
                <li>Prepare, preview, and file an available practice return.</li>
                <li>Review any balance and record a fictional practice payment.</li>
                <li>After filing at least one income tax return, use fast-forward to explore what happens after a deadline.</li>
            </ol>
        </details>
    </div>
</section>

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
                <h2 class="h5 mb-3">Process status</h2>
                <p class="mb-2">TIN registration: <span class="badge <?= e($tinStatusClass) ?>"><?= e($tinStatus) ?></span></p>
                <p class="mb-2">Income tax: <span class="badge <?= e($incomeTaxStatusClass) ?>"><?= e($incomeTaxStatus) ?></span></p>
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
                    <?php if ($hasFiledIncomeReturn): ?>
                        <form method="post" action="index.php?r=sim/advance" class="mt-auto">
                            <button type="submit" class="btn btn-primary w-100"
                                    onclick="return confirm('Advance the simulated date to the day after this deadline? Any filed return that is still unpaid and due by then may create an overdue practice notice.');">
                                Fast-forward past this deadline
                            </button>
                        </form>
                    <?php else: ?>
                        <div class="alert alert-info small mt-auto mb-0">
                            Fast-forward is locked until you file your first income tax practice return. This makes the date change part of a filing and deadline exercise. Percentage-tax returns alone do not unlock it.
                            <a class="alert-link d-block mt-2" href="index.php?r=tax/index">Go to income tax practice</a>
                        </div>
                    <?php endif; ?>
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
                <p class="small">Fast-forward is a learning control. It becomes available after you file at least one income tax practice return. Filing unlocks the date exercise; fast-forward itself does not file or pay anything.</p>
                <ol class="small mb-3">
                    <li>First, file an income tax practice return. A percentage-tax return by itself does not unlock fast-forward.</li>
                    <li>The dashboard then lists the next verified deadline for this persona and tax option.</li>
                    <li>When you fast-forward, the date jumps directly to the day after that deadline. It does not move one day at a time.</li>
                    <li>The simulator checks filed returns that are still unpaid and due on or before the new date. It can add an overdue practice notice and show the applicable surcharge when you review payment.</li>
                    <li>Already paid returns do not get overdue notices, and repeating the action does not create a duplicate notice for the same return.</li>
                    <li>The new date and the advance appear in the dashboard and timeline. You can then open Notices or Payments to continue the practice flow.</li>
                </ol>
                <p class="small text-secondary mb-0">A filed return that is not yet due will not become overdue until the simulated date passes its due date. Nothing is sent to the BIR and no real money moves.</p>
            </div>
        </div>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-lg-6"><div class="card h-100"><div class="card-body"><h2 class="h5">Unpaid filed returns</h2><?php if (count($unpaidReturns) === 0): ?><p class="text-secondary mb-0">No unpaid filed returns.</p><?php else: ?><ul class="mb-0"><?php foreach ($unpaidReturns as $return): ?><li>Form <?= e($return['form_type']) ?> · <?= e((string) $return['tax_year']) ?> · PHP <?= e(number_format((float) $return['amount_payable'], 2)) ?> <a href="index.php?r=payment/create&amp;id=<?= e((string) $return['id']) ?>">Pay</a></li><?php endforeach; ?></ul><?php endif; ?><a class="btn btn-sm btn-outline-primary mt-3" href="index.php?r=payment/index">View payments</a></div></div></div>
    <div class="col-lg-6"><div class="card h-100"><div class="card-body"><h2 class="h5">Notices <span class="badge text-bg-secondary"><?= count($openNotices) ?></span></h2><?php if (count($openNotices) === 0): ?><p class="text-secondary mb-0">No open notices.</p><?php else: ?><ul class="mb-0"><?php foreach ($openNotices as $notice): ?><li><a href="index.php?r=notice/show&amp;id=<?= e((string) $notice['id']) ?>"><?= e($notice['title']) ?></a> · <?= e(ucfirst($notice['status'])) ?></li><?php endforeach; ?></ul><?php endif; ?><a class="btn btn-sm btn-outline-primary mt-3" href="index.php?r=notice/index">View all notices</a></div></div></div>
</div>

<div class="card">
    <div class="card-body">
        <h2 class="h5 mb-2">Where these rules come from</h2>
        <p class="text-secondary small mb-3">Rules last verified: <?= e($verifiedOn) ?>. The simulator uses verified filing deadlines, TIN requirements, and late surcharge rates.</p>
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
