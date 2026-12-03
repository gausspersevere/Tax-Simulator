<p class="eyebrow">Practice return filed</p><h1>BIR Form <?= e($return['form_type']) ?> · tax year <?= e((string) $return['tax_year']) ?></h1>
<div class="card app-card"><div class="card-body">
    <p>Status: <strong><?= e(ucfirst($return['status'])) ?></strong></p>
    <div class="mb-3">Filed on simulated date <?= e($return['filed_sim_date']) ?>.<details class="small mt-1"><summary>What is the simulated date?</summary><p class="mt-1 mb-0">The fictional date used by this learning simulator. It does not submit a return to the BIR.</p></details></div>
    <div class="mb-3">Due date <?= e($return['due_date']) ?>.<details class="small mt-1"><summary>What is the due date?</summary><p class="mt-1 mb-0">The deadline assigned to this practice return using the date rule in the simulator.</p></details></div>
    <div><?php if ((float) $return['amount_payable'] < 0): ?>Overpayment: <strong>₱<?= e(number_format(abs((float) $return['amount_payable']), 2)) ?></strong><?php else: ?>Amount payable: <strong>₱<?= e(number_format((float) $return['amount_payable'], 2)) ?></strong><?php endif; ?><details class="small mt-1"><summary>What does this amount mean?</summary><p class="mt-1 mb-0">Tax due less tax withheld. A positive amount remains payable; an overpayment means withholding was greater than tax due.</p></details></div>
</div></div>
<?php if ($return['status'] === 'filed' && (float) $return['amount_payable'] > 0): ?><a class="btn btn-primary mt-3" href="index.php?r=payment/create&amp;id=<?= e((string) $return['id']) ?>">Review practice payment</a><?php endif; ?>
<a class="btn btn-outline-primary mt-3" href="index.php?r=tax/index">Return to income tax</a>
