<?php
$inputId = 'field_' . $key;
$hasError = isset($error) && $error !== null && $error !== '';
$inputClass = 'form-control' . ($hasError ? ' is-invalid' : '');
$type = (string) ($field['type'] ?? 'text');
$wide = $type === 'textarea';
$hint = (string) ($field['hint'] ?? '');
?>
<div class="<?= $wide ? 'col-12' : 'col-md-6' ?>">
    <label class="form-label" for="<?= e($inputId) ?>">
        <?= e($field['label']) ?>
        <?php if (!empty($field['required'])): ?>
            <span class="text-danger">*</span>
        <?php endif; ?>
    </label>

    <?php if ($type === 'select'): ?>
        <select class="<?= e('form-select' . ($hasError ? ' is-invalid' : '')) ?>" id="<?= e($inputId) ?>" name="<?= e($key) ?>">
            <option value="">— Select —</option>
            <?php foreach (($field['options'] ?? []) as $optionValue => $optionLabel): ?>
                <option value="<?= e($optionValue) ?>" <?= (string) $optionValue === $value ? 'selected' : '' ?>>
                    <?= e($optionLabel) ?>
                </option>
            <?php endforeach; ?>
        </select>
    <?php elseif ($type === 'choice'): ?>
        <div>
            <?php foreach (($field['options'] ?? []) as $optionValue => $optionLabel): ?>
                <div class="form-check form-check-inline">
                    <input class="form-check-input <?= $hasError ? 'is-invalid' : '' ?>"
                           type="radio"
                           id="<?= e($inputId . '_' . $optionValue) ?>"
                           name="<?= e($key) ?>"
                           value="<?= e($optionValue) ?>"
                           <?= (string) $optionValue === $value ? 'checked' : '' ?>>
                    <label class="form-check-label" for="<?= e($inputId . '_' . $optionValue) ?>">
                        <?= e($optionLabel) ?>
                    </label>
                </div>
            <?php endforeach; ?>
        </div>
    <?php elseif ($type === 'textarea'): ?>
        <textarea class="<?= e($inputClass) ?>" id="<?= e($inputId) ?>" name="<?= e($key) ?>" rows="2"><?= e($value) ?></textarea>
    <?php else: ?>
        <input class="<?= e($inputClass) ?>" type="<?= e($type) ?>" id="<?= e($inputId) ?>"
               name="<?= e($key) ?>" value="<?= e($value) ?>">
    <?php endif; ?>

    <?php if ($hint !== ''): ?>
        <div class="form-text"><?= e($hint) ?></div>
    <?php endif; ?>

    <?php if ($hasError): ?>
        <div class="text-danger small mt-1"><?= e($error) ?></div>
    <?php endif; ?>
</div>
