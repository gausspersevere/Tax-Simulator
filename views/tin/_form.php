<?php
$formAction = $applicationId === null ? 'index.php?r=tin/store' : 'index.php?r=tin/update';
$buttonLabel = $applicationId === null ? 'Save draft' : 'Save changes';
?>

<?php if (count($errors) > 0): ?>
    <div class="alert alert-danger">
        <p class="mb-2"><strong>Please fix the following:</strong></p>
        <ul class="mb-0">
            <?php foreach ($errors as $error): ?>
                <li><?= e($error) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<div class="alert alert-warning small">
    <strong>Practice form.</strong> This is a guided version of <?= e($form['source_label']) ?>.
    It is not an official BIR form. Use only fictional details.
</div>

<form method="post" action="<?= e($formAction) ?>">
    <?php if ($applicationId !== null): ?>
        <input type="hidden" name="application_id" value="<?= e($applicationId) ?>">
    <?php endif; ?>

    <?php foreach ($sections as $section): ?>
        <section class="mb-4">
            <h2 class="h5 mb-0"><?= e($section['part']) ?> — <?= e($section['title']) ?></h2>
            <p class="small text-secondary mb-2"><?= e($section['items']) ?></p>

            <?php if (!empty($section['note'])): ?>
                <p class="small text-secondary"><?= e($section['note']) ?></p>
            <?php endif; ?>

            <div class="row g-3">
                <?php foreach ($section['fields'] as $key => $field): ?>
                    <?php
                    $value = (string) ($values[$key] ?? '');
                    $error = $errors[$key] ?? null;
                    require __DIR__ . '/_field.php';
                    ?>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endforeach; ?>

    <hr>

    <h2 class="h5 mb-2">Attachments</h2>
    <p class="small text-secondary">
        Tick the documents you are including. You can save a draft with missing items,
        but all required items must be checked before you submit.
    </p>

    <?php foreach ($typeRules['requirements'] as $key => $requirement): ?>
        <div class="form-check mb-3">
            <input class="form-check-input" type="checkbox" name="requirements[<?= e($key) ?>]"
                   id="requirement_<?= e($key) ?>" value="1" <?= !empty($checked[$key]) ? 'checked' : '' ?>>
            <label class="form-check-label" for="requirement_<?= e($key) ?>">
                <?= e($requirement['label']) ?>
                <?php if (!empty($requirement['required'])): ?>
                    <span class="badge text-bg-primary">Required</span>
                <?php else: ?>
                    <span class="badge text-bg-light">If applicable</span>
                <?php endif; ?>
                <span class="d-block small text-secondary"><?= e($requirement['hint']) ?></span>
            </label>
        </div>
    <?php endforeach; ?>

    <div class="d-flex flex-wrap gap-2">
        <button type="submit" class="btn btn-primary"><?= e($buttonLabel) ?></button>
        <?php if ($applicationId === null): ?>
            <a class="btn btn-outline-secondary" href="index.php?r=tin/index">Cancel</a>
        <?php else: ?>
            <a class="btn btn-outline-secondary" href="index.php?r=tin/show&id=<?= e($applicationId) ?>">Cancel</a>
        <?php endif; ?>
    </div>
</form>
