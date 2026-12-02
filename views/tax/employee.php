<p class="eyebrow">BIR Form 1700 · practice form</p><h1>Employee annual income tax</h1>
<p class="text-secondary">Enter fictional annual amounts. Persona values are prefilled; you can change them to explore the calculation.</p>
<div class="alert alert-info">Last verified: <?= e($verifiedOn) ?>. Annual compensation is modeled as regular compensation plus 13th-month pay. The ₱90,000 benefit cap applies to 13th-month pay and other benefits together.</div>
<?php if (count($errors) > 0): ?><div class="alert alert-danger"><strong>Please correct these fields:</strong><ul class="mb-0"><?php foreach ($errors as $message): ?><li><?= e($message) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<form method="post" action="index.php?r=tax/employee/preview" class="card app-card"><div class="card-body row g-3">
<?php $fields = ['tax_year' => 'Tax year', 'gross_income' => 'Regular compensation income (PHP)', 'thirteenth_month' => '13th-month pay (PHP)', 'contributions' => 'Employee mandatory contributions (PHP)', 'tax_withheld' => 'Income tax withheld (PHP)']; foreach ($fields as $key => $label): ?>
<div class="col-md-6"><label class="form-label" for="<?= e($key) ?>"><?= e($label) ?></label><input class="form-control" id="<?= e($key) ?>" name="<?= e($key) ?>" type="number" min="0" step="<?= $key === 'tax_year' ? '1' : '0.01' ?>" required value="<?= e((string) ($values[$key] ?? '')) ?>"></div>
<?php endforeach; ?>
<div class="col-12"><p class="small text-secondary">The simulator subtracts employee SSS/GSIS, PhilHealth, Pag-IBIG and union dues as exempt compensation. Enter their combined annual amount.</p><button class="btn btn-primary">Preview calculation</button></div>
</div></form>
