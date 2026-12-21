<?php
$userName = $user['name'] ?? $_SESSION['user']['name'] ?? 'User';
$userEmail = $user['email'] ?? $_SESSION['user']['email'] ?? '';
$userRole = ['admin' => 'Administrator', 'teacher' => 'Teacher'][$user['role'] ?? 'user'] ?? 'Student';
?>
<div class="grid grid-cols-1 xl:grid-cols-2 gap-6 items-start">


    <!-- Profile Information -->
    <section class="card p-6 space-y-5">
        <div class="flex items-center justify-between gap-4">
            <div class="flex items-center gap-3.5 min-w-0">
                <?= component('ui/avatar', ['name' => $userName, 'size' => 'lg']) ?>
                <div class="min-w-0">
                    <div class="flex items-center gap-2">
                        <h2 class="text-sm font-semibold text-ink truncate"><?= htmlspecialchars($userName, ENT_QUOTES, 'UTF-8') ?></h2>
                        <?= component('ui/chip', ['label' => $userRole, 'variant' => $userRole === 'Administrator' ? 'brand' : 'neutral']) ?>
                    </div>
                    <p class="text-xs text-muted truncate mt-0.5"><?= htmlspecialchars($userEmail, ENT_QUOTES, 'UTF-8') ?></p>
                </div>
            </div>
            <?php if (empty($user['verified'])): ?>
                <form action="/verify-email/resend" method="POST" class="shrink-0 m-0">
                    <?php csrf(); ?>
                    <button type="submit" class="btn btn-ghost">
                        Verify Email
                    </button>
                </form>
            <?php endif; ?>
        </div>

        <form action="/settings/profile" method="POST" class="space-y-4">
            <?php csrf(); ?>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="profile_name" class="label">Full name</label>
                    <input id="profile_name" name="name" type="text" required value="<?= htmlspecialchars($userName, ENT_QUOTES, 'UTF-8') ?>" class="field">
                </div>
                <div>
                    <label for="profile_email" class="label">Email address</label>
                    <input id="profile_email" name="email" type="email" required value="<?= htmlspecialchars($userEmail, ENT_QUOTES, 'UTF-8') ?>" class="field">
                </div>
            </div>

            <div class="pt-1">
                <button type="submit" class="btn btn-primary">
                    Save Changes
                </button>
            </div>
        </form>
    </section>

    <!-- Update Password -->
    <section class="card p-6 space-y-4">
        <div>
            <h2 class="text-sm font-semibold text-ink">Change Password</h2>
            <p class="text-xs text-muted mt-0.5">Use a strong password of at least 6 characters.</p>
        </div>

        <form action="/settings/password" method="POST" class="space-y-4">
            <?php csrf(); ?>
            <div>
                <label for="current_password" class="label">Current password</label>
                <input id="current_password" name="current_password" type="password" required autocomplete="current-password" class="field">
            </div>
            <div>
                <label for="new_password" class="label">New password</label>
                <input id="new_password" name="new_password" type="password" required autocomplete="new-password" class="field">
            </div>
            <div>
                <label for="confirm_password" class="label">Confirm new password</label>
                <input id="confirm_password" name="confirm_password" type="password" required autocomplete="new-password" class="field">
            </div>

            <div class="pt-1">
                <button type="submit" class="btn btn-primary">
                    Update Password
                </button>
            </div>
        </form>
    </section>

    <!-- Delete Account -->
    <section class="card p-6 space-y-4 xl:col-span-2 border-danger/30">
        <div>
            <h2 class="text-sm font-semibold text-danger">Delete Account</h2>
            <p class="text-xs text-muted mt-0.5">Permanently remove your account and sign out. Enter your password to confirm.</p>
        </div>

        <form action="/settings/delete" method="POST" class="flex flex-col sm:flex-row sm:items-end gap-3 xl:max-w-xl" onsubmit="return confirm('Permanently delete your account? This cannot be undone.');">
            <?php csrf(); ?>
            <div class="flex-1">
                <input id="delete_password" name="password" type="password" required placeholder="Confirm your password" autocomplete="current-password" class="field focus:!border-danger">
            </div>
            <button type="submit" class="btn btn-danger shrink-0">
                Delete Account
            </button>
        </form>
    </section>

</div>
