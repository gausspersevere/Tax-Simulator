<p class="eyebrow">BIR Form 1700 · review</p><h1>Review your tax calculation</h1>
<p>Tax year <?= e((string) $values['tax_year']) ?> · Rules last verified <?= e($verifiedOn) ?>.</p>
<div class="card app-card mb-4"><div class="card-body"><dl class="row mb-0">
<dt class="col-sm-7">Regular compensation</dt><dd class="col-sm-5">₱<?= e(number_format($result['regular_income'], 2)) ?></dd>
<dt class="col-sm-7">13th-month pay</dt><dd class="col-sm-5">₱<?= e(number_format($result['thirteenth_month'], 2)) ?></dd>
<dt class="col-sm-7">Exempt benefits (within ₱90,000 cap)</dt><dd class="col-sm-5">₱<?= e(number_format($result['exempt_benefits'], 2)) ?></dd>
<dt class="col-sm-7">Employee mandatory contributions</dt><dd class="col-sm-5">₱<?= e(number_format($result['contributions'], 2)) ?></dd>
<dt class="col-sm-7">Taxable income</dt><dd class="col-sm-5">₱<?= e(number_format($result['taxable_income'], 2)) ?></dd>
<dt class="col-sm-7">Tax due</dt><dd class="col-sm-5">₱<?= e(number_format($result['tax_due'], 2)) ?></dd>
<dt class="col-sm-7">Tax withheld</dt><dd class="col-sm-5">₱<?= e(number_format($result['tax_withheld'], 2)) ?></dd>
<dt class="col-sm-7 fw-bold">Amount payable / (overpayment)</dt><dd class="col-sm-5 fw-bold"><?php if ($result['amount_payable'] < 0): ?>Overpayment ₱<?= e(number_format($result['overpayment'], 2)) ?><?php else: ?>₱<?= e(number_format($result['amount_payable'], 2)) ?><?php endif; ?></dd>
</dl></div></div>
<form method="post" action="index.php?r=tax/employee/file" class="d-inline"><?php foreach ($values as $key => $value): ?><input type="hidden" name="<?= e($key) ?>" value="<?= e((string) $value) ?>"><?php endforeach; ?><button class="btn btn-primary">File practice return</button></form>
<a class="btn btn-outline-secondary" href="index.php?r=tax/employee">Edit amounts</a>
