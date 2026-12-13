<div class="admin-account-settings">
    <section class="admin-card" aria-labelledby="admin-account-details">
        <h2 id="admin-account-details">Profile</h2>
        <dl>
            <dt>Name</dt>
            <dd><?= e($currentUser['name']) ?></dd>
            <dt>Email address</dt>
            <dd><?= e($currentUser['email']) ?></dd>
        </dl>
    </section>
    <section class="admin-card" aria-labelledby="admin-change-password">
        <h2 id="admin-change-password">Change password</h2>
        <form class="form-grid" method="post">
            <?php admin_hidden('admin_password_change', 'account-settings'); ?>
            <label>Current password<input type="password" name="current_password" autocomplete="current-password"
                    required></label>
            <label>New password<input type="password" data-account-email="<?= e($currentUser['email']) ?>"
                    name="password" autocomplete="new-password" minlength="8" maxlength="72" required></label>
            <label>Confirm new password<input type="password" name="confirm_password" autocomplete="new-password"
                    minlength="8" maxlength="72" required></label>
            <small class="password-static-rule">Minimum 8 characters</small>
            <button type="submit" class="btn">Change password</button>
        </form>
    </section>
</div>