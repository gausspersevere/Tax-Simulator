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

<form method="post" action="<?= e($formAction) ?>">
    <?php if ($applicationId !== null): ?>
        <input type="hidden" name="application_id" value="<?= e($applicationId) ?>">
    <?php endif; ?>

    <div class="mb-3">
        <label class="form-label" for="full_name">Full name</label>
        <input class="form-control <?= isset($errors['full_name']) ? 'is-invalid' : '' ?>"
               id="full_name" name="full_name" type="text" maxlength="150"
               value="<?= e($old['full_name']) ?>" required>
        <?php if (isset($errors['full_name'])): ?>
            <div class="invalid-feedback"><?= e($errors['full_name']) ?></div>
        <?php endif; ?>
    </div>

    <div class="mb-3">
        <label class="form-label" for="address">Address</label>
        <textarea class="form-control <?= isset($errors['address']) ? 'is-invalid' : '' ?>"
                  id="address" name="address" rows="3" maxlength="500" required><?= e($old['address']) ?></textarea>
        <?php if (isset($errors['address'])): ?>
            <div class="invalid-feedback"><?= e($errors['address']) ?></div>
        <?php endif; ?>
    </div>

    <?php if ($applicationType === 'self_employed'): ?>
        <div class="mb-3">
            <label class="form-label" for="business_name">Business name <span class="text-secondary">(if any)</span></label>
            <input class="form-control <?= isset($errors['business_name']) ? 'is-invalid' : '' ?>"
                   id="business_name" name="business_name" type="text" maxlength="150"
                   value="<?= e($old['business_name']) ?>">
            <?php if (isset($errors['business_name'])): ?>
                <div class="invalid-feedback"><?= e($errors['business_name']) ?></div>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <hr>

    <h2 class="h5 mb-2">Document checklist</h2>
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
                <span class="badge rounded-pill text-bg-light" data-bs-toggle="tooltip"
                      title="<?= e($requirement['hint']) ?>">?</span>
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
