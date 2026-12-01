<div class="row justify-content-center">
    <div class="col-md-7 col-lg-6">
        <div class="card shadow-sm">
            <div class="card-body p-4">
                <h1 class="h3 mb-1">Create a student account</h1>
                <p class="text-secondary mb-4">Username and password only. No email is collected.</p>

                <?php if (isset($errors['register'])): ?>
                    <div class="alert alert-danger" role="alert"><?= e($errors['register']) ?></div>
                <?php endif; ?>

                <form method="post" action="index.php?r=register/store">
                    <div class="mb-3">
                        <label for="username" class="form-label">Username</label>
                        <input type="text" class="form-control <?= isset($errors['username']) ? 'is-invalid' : '' ?>"
                               id="username" name="username" value="<?= e($oldUsername) ?>"
                               autocomplete="username" minlength="3" maxlength="50" required autofocus>
                        <div class="form-text">3–50 characters: letters, numbers, or underscore.</div>
                        <?php if (isset($errors['username'])): ?>
                            <div class="invalid-feedback"><?= e($errors['username']) ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="mb-3">
                        <label for="password" class="form-label">Password</label>
                        <input type="password" class="form-control <?= isset($errors['password']) ? 'is-invalid' : '' ?>"
                               id="password" name="password" autocomplete="new-password" minlength="8" maxlength="72" required>
                        <div class="form-text">At least 8 characters.</div>
                        <?php if (isset($errors['password'])): ?>
                            <div class="invalid-feedback"><?= e($errors['password']) ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="mb-4">
                        <label for="password_confirm" class="form-label">Confirm password</label>
                        <input type="password" class="form-control <?= isset($errors['password_confirm']) ? 'is-invalid' : '' ?>"
                               id="password_confirm" name="password_confirm" autocomplete="new-password" maxlength="72" required>
                        <?php if (isset($errors['password_confirm'])): ?>
                            <div class="invalid-feedback"><?= e($errors['password_confirm']) ?></div>
                        <?php endif; ?>
                    </div>

                    <button type="submit" class="btn btn-primary w-100">Create account</button>
                </form>

                <p class="small text-secondary mt-4 mb-0">
                    Already have an account? <a href="index.php?r=login">Log in</a>.
                </p>
            </div>
        </div>
    </div>
</div>
