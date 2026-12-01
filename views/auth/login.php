<div class="row justify-content-center">
    <div class="col-md-6 col-lg-5">
        <div class="card shadow-sm">
            <div class="card-body p-4">
                <h1 class="h3 mb-1">Log in</h1>
                <p class="text-secondary mb-4">Use your student or admin username.</p>

                <?php if (isset($errors['login'])): ?>
                    <div class="alert alert-danger" role="alert"><?= e($errors['login']) ?></div>
                <?php endif; ?>

                <form method="post" action="index.php?r=login/attempt">
                    <div class="mb-3">
                        <label for="username" class="form-label">Username</label>
                        <input type="text" class="form-control <?= isset($errors['username']) ? 'is-invalid' : '' ?>"
                               id="username" name="username" value="<?= e($oldUsername) ?>"
                               autocomplete="username" maxlength="50" required autofocus>
                        <?php if (isset($errors['username'])): ?>
                            <div class="invalid-feedback"><?= e($errors['username']) ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="mb-4">
                        <label for="password" class="form-label">Password</label>
                        <input type="password" class="form-control <?= isset($errors['password']) ? 'is-invalid' : '' ?>"
                               id="password" name="password" autocomplete="current-password" maxlength="72" required>
                        <?php if (isset($errors['password'])): ?>
                            <div class="invalid-feedback"><?= e($errors['password']) ?></div>
                        <?php endif; ?>
                    </div>

                    <button type="submit" class="btn btn-primary w-100">Log in</button>
                </form>

                <p class="small text-secondary mt-4 mb-0">
                    No account yet? <a href="index.php?r=register">Create a student account</a>.
                </p>
            </div>
        </div>
    </div>
</div>
