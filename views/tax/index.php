<div class="page-heading">
<div><p class="eyebrow">Tax practice</p><h1>Income tax returns</h1><p class="text-secondary">Practice filing tax returns using fictional persona data.</p></div>
</div>
<?php $hasPracticeTin = !empty($profile['practice_tin']); ?>
<?php if (!$hasPracticeTin): ?><div class="alert alert-warning"><h2 class="h5">Register a TIN before filing</h2><p>BIR instructions require TIN registration before filing. To keep the practice flow in order, issue this persona a Practice TIN first.</p><a class="btn btn-primary" href="index.php?r=tin/index">Continue TIN registration</a></div><?php endif; ?>
<?php if ($profile['taxpayer_type'] !== 'employee' && $hasPracticeTin): ?><div class="card app-card mb-4"><div class="card-body"><h2 class="h5">Self-employed tax path</h2><p>Current option: <?= e(($profile['tax_option'] ?? 'graduated') === 'eight_percent' ? '8% option' : 'Graduated rates') ?>.</p><a class="btn btn-outline-primary" href="index.php?r=tax/option">Compare / choose option</a> <?php for ($quarter = 1; $quarter <= 3; $quarter++): ?><a class="btn btn-primary" href="index.php?r=tax/freelancer&amp;quarter=<?= $quarter ?>">Prepare Q<?= $quarter ?> income return</a> <?php endfor; ?><a class="btn btn-outline-primary" href="index.php?r=tax/freelancer/annual">Prepare annual reconciliation</a><?php if (($profile['tax_option'] ?? 'graduated') !== 'eight_percent'): ?> <?php for ($quarter = 1; $quarter <= 4; $quarter++): ?><a class="btn btn-outline-secondary" href="index.php?r=tax/percentage&amp;quarter=<?= $quarter ?>">Prepare Q<?= $quarter ?> percentage tax</a> <?php endfor; ?><?php endif; ?></div></div><?php endif; ?>
<div class="card app-card mb-4"><div class="card-body">
    <h2 class="h5">Employee path: BIR Form 1700</h2>
    <p>Form 1700 is for purely compensation income. Substituted filing is available only when all applicable requirements are met; one Philippine employer and correctly withheld tax are key conditions, and other employer, certificate, and spouse conditions can apply. This simulator still lets you practice the return calculation.</p>
    <?php if ($profile['taxpayer_type'] === 'employee' && $hasPracticeTin): ?>
        <a class="btn btn-primary" href="index.php?r=tax/employee">Prepare employee annual return</a>
    <?php elseif ($profile['taxpayer_type'] !== 'employee'): ?>
        <p class="mb-0 text-secondary">Employee filing is not available for this persona.</p>
    <?php endif; ?>
</div></div>
<h2 class="h4">Your practice returns</h2>
<?php if (count($returns) === 0): ?><p class="text-secondary">No returns filed yet.</p><?php else: ?>
<div class="table-responsive"><table class="table align-middle"><thead><tr><th>Tax year</th><th>Form</th><th>Status</th><th>Amount payable<details class="small fw-normal mt-1"><summary>What does this mean?</summary><p class="mt-1 mb-0">The remaining tax after withholding. If withholding is greater than tax due, the row shows the difference as an overpayment.</p><p class="mt-1 mb-0"><strong>Tagalog:</strong> <em>Natitirang buwis matapos ibawas ang na-withhold na buwis. Kapag mas malaki ang withholding kaysa sa buwis na dapat bayaran, ipinapakita sa row ang diperensya bilang sobrang bayad.</em></p></details></th><th></th></tr></thead><tbody>
<?php foreach ($returns as $return): ?><tr><td><?= e((string) $return['tax_year']) ?></td><td><?= e($return['form_type']) ?></td><td><?= e(ucfirst($return['status'])) ?></td><td><?php if ((float) $return['amount_payable'] < 0): ?>Overpayment ₱<?= e(number_format(abs((float) $return['amount_payable']), 2)) ?><?php else: ?>₱<?= e(number_format((float) $return['amount_payable'], 2)) ?><?php endif; ?></td><td><a href="index.php?r=tax/show&amp;id=<?= e((string) $return['id']) ?>">View</a></td></tr><?php endforeach; ?>
</tbody></table></div><?php endif; ?>
<div class="card border-warning mt-5"><div class="card-body">
    <h2 class="h5">Restart tax practice</h2>
    <p class="text-secondary">This removes tax returns, practice payments, overdue notices, and tax timeline events, then restores the persona’s starting date and default tax option. Your persona, TIN application, issued Practice TIN, and TIN timeline remain.</p>
    <form method="post" action="index.php?r=tax/reset" onsubmit="return confirm('Restart tax practice? This permanently deletes its returns, payments, notices, and tax timeline events. Your TIN application and Practice TIN will remain.')">
        <button class="btn btn-outline-warning">Restart tax practice</button>
    </form>
</div></div>
