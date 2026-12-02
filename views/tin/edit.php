<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-start gap-3 mb-4">
    <div>
        <h1 class="h3 mb-1">Edit TIN application draft</h1>
        <p class="text-secondary mb-0">
            <?= e($typeRules['label']) ?> · <?= e($typeRules['form_label']) ?>
        </p>
    </div>
    <a class="btn btn-outline-secondary" href="index.php?r=tin/show&id=<?= e($applicationId) ?>">Back to application</a>
</div>

<div class="row g-3">
    <div class="col-lg-7">
        <div class="card">
            <div class="card-body">
                <h2 class="h5 mb-3">Application details</h2>
                <?php require __DIR__ . '/_form.php'; ?>
            </div>
        </div>
    </div>
    <div class="col-lg-5">
        <?php require __DIR__ . '/_guidance.php'; ?>
    </div>
</div>
