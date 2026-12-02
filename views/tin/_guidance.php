<div class="card h-100">
    <div class="card-body">
        <h2 class="h5 mb-3">Before you start</h2>
        <p class="small mb-2"><strong>Form:</strong> <?= e($typeRules['form_label']) ?></p>
        <p class="small mb-2"><strong>When to register:</strong> <?= e($typeRules['registration_timing']) ?></p>
        <p class="small mb-2"><strong>Fee:</strong> <?= e($typeRules['fee']) ?></p>
        <p class="small text-secondary"><?= e($typeRules['fee_note']) ?></p>
        <p class="small mb-0">
            Saving a draft does not send anything to the BIR. You can edit the draft until you submit it.
            Use fictional details only.
        </p>
    </div>
</div>
