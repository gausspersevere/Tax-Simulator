<div class="page-heading">
    <div><p class="eyebrow">Tax practice</p><h1>Income tax returns</h1><p class="text-secondary">Practice filing an annual employee return using fictional persona data.</p></div>
</div>
<div class="card app-card mb-4"><div class="card-body">
    <h2 class="h5">Employee path: BIR Form 1700</h2>
    <p>Form 1700 is for purely compensation income. Substituted filing is available only when all applicable requirements are met; one Philippine employer and correctly withheld tax are key conditions, and other employer, certificate, and spouse conditions can apply. This simulator still lets you practice the return calculation.</p>
    <?php if ($profile['taxpayer_type'] === 'employee'): ?>
        <a class="btn btn-primary" href="index.php?r=tax/employee">Prepare employee annual return</a>
    <?php else: ?>
        <p class="mb-0 text-secondary">Employee filing is available after you choose the employee persona.</p>
    <?php endif; ?>
</div></div>
<h2 class="h4">Your practice returns</h2>
<?php if (count($returns) === 0): ?><p class="text-secondary">No returns filed yet.</p><?php else: ?>
<div class="table-responsive"><table class="table align-middle"><thead><tr><th>Tax year</th><th>Form</th><th>Status</th><th>Amount payable<details class="small fw-normal mt-1"><summary>What does this mean?</summary><p class="mt-1 mb-0">The remaining tax after withholding. If withholding is greater than tax due, the row shows the difference as an overpayment.</p></details></th><th></th></tr></thead><tbody>
<?php foreach ($returns as $return): ?><tr><td><?= e((string) $return['tax_year']) ?></td><td><?= e($return['form_type']) ?></td><td><?= e(ucfirst($return['status'])) ?></td><td><?php if ((float) $return['amount_payable'] < 0): ?>Overpayment ₱<?= e(number_format(abs((float) $return['amount_payable']), 2)) ?><?php else: ?>₱<?= e(number_format((float) $return['amount_payable'], 2)) ?><?php endif; ?></td><td><a href="index.php?r=tax/show&amp;id=<?= e((string) $return['id']) ?>">View</a></td></tr><?php endforeach; ?>
</tbody></table></div><?php endif; ?>
