<p class="eyebrow">BIR Form 1700 · practice form</p><h1>Employee annual income tax</h1>
<p class="text-secondary">Enter fictional annual amounts. Persona values are prefilled; you can change them to explore the calculation.</p>
<div class="alert alert-info">Last verified: <?= e($verifiedOn) ?>. Annual compensation is modeled as regular compensation plus 13th-month pay. The ₱90,000 benefit cap applies to 13th-month pay and other benefits together.</div>
<?php if (count($errors) > 0): ?><div class="alert alert-danger"><strong>Please correct these fields:</strong><ul class="mb-0"><?php foreach ($errors as $message): ?><li><?= e($message) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<form method="post" action="index.php?r=tax/employee/preview" class="card app-card"><div class="card-body row g-3">
<?php $fields = [
    'tax_year' => ['label' => 'Tax year', 'help' => 'The calendar year when this fictional compensation was earned.', 'help_tl' => 'Ang taon sa kalendaryo kung kailan kinita ang kathang-isip na kompensasyong ito.'],
    'gross_income' => ['label' => 'Regular compensation income (PHP)', 'help' => 'Pay from salary and other regular compensation. In this practice form, enter it without 13th-month pay because that has its own field.', 'help_tl' => 'Sahod at iba pang regular na kompensasyon. Sa practice form na ito, huwag isama ang 13th-month pay dahil may hiwalay itong field.'],
    'thirteenth_month' => ['label' => '13th-month pay (PHP)', 'help' => 'The annual 13th-month payment. The simulator combines this with other benefits for the PHP 90,000 tax-exempt cap.', 'help_tl' => 'Ang taunang 13th-month pay. Pinagsasama ito ng simulator sa iba pang benepisyo para sa pinagsamang PHP 90,000 na limitasyong hindi binubuwisan.'],
    'contributions' => ['label' => 'Employee mandatory contributions (PHP)', 'help' => 'Your combined employee share of SSS or GSIS, PhilHealth, Pag-IBIG and union dues for the year. The simulator subtracts this from compensation when calculating taxable income.', 'help_tl' => 'Pinagsamang bahagi ng empleyado para sa SSS o GSIS, PhilHealth, Pag-IBIG, at bayarin sa unyon para sa taon. Ibinabawas ito ng simulator sa kompensasyon upang kwentahin ang kitang papatawan ng buwis.'],
    'tax_withheld' => ['label' => 'Income tax withheld (PHP)', 'help' => 'Income tax already taken from your pay by your employer during the year. It is credited against your tax due.', 'help_tl' => 'Buwis sa kita na ibinawas na ng iyong employer sa sahod mo sa loob ng taon. Ibinabawas ang halagang ito sa buwis na dapat bayaran.'],
]; foreach ($fields as $key => $field): ?>
<div class="col-md-6">
    <label class="form-label" for="<?= e($key) ?>"><?= e($field['label']) ?></label>
    <input class="form-control" id="<?= e($key) ?>" name="<?= e($key) ?>" type="number" min="0" step="<?= $key === 'tax_year' ? '1' : '0.01' ?>" required value="<?= e((string) ($values[$key] ?? '')) ?>">
    <details class="small mt-1"><summary>What does this mean?</summary><p class="mt-1 mb-0"><?= e($field['help']) ?></p><p class="mt-1 mb-0"><strong>Tagalog:</strong> <em><?= e($field['help_tl']) ?></em></p></details>
</div>
<?php endforeach; ?>
<div class="col-12"><p class="small text-secondary">The simulator subtracts employee SSS/GSIS, PhilHealth, Pag-IBIG and union dues as exempt compensation. Enter their combined annual amount.</p><button class="btn btn-primary">Preview calculation</button></div>
</div></form>
