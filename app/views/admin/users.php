@layout('app', ['title' => 'Users'])
<?php
use App\Controllers\Admin\UserAdminController;
$e = fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
?>
<?= component('ui/app-open', ['section' => 'users', 'title' => 'Users', 'subtitle' => count($users) . ' accounts. Assign a teacher to a course from that course\'s settings.']) ?>
<section class="card overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-[13px]">
            <thead class="bg-subtle"><tr><th class="th">Name</th><th class="th">Teaching</th><th class="th">Enrolled in</th><th class="th">Role</th></tr></thead>
            <tbody class="divide-y divide-line">
                <?php foreach ($users as $u): ?>
                    <tr>
                        <td class="td"><p class="font-semibold"><?= $e($u['name']) ?></p><p class="text-xs text-muted"><?= $e($u['email']) ?></p></td>
                        <td class="td tabular-nums"><?= (int) $u['teaching'] ?: '<span class="text-muted">—</span>' ?></td>
                        <td class="td tabular-nums"><?= (int) $u['enrolled'] ?: '<span class="text-muted">—</span>' ?></td>
                        <td class="td">
                            <?php if ((int) $u['id'] === $me): ?>
                                <?= component('ui/chip', ['label' => 'Admin (you)', 'variant' => 'brand']) ?>
                            <?php else: ?>
                                <form action="/admin/users/<?= (int) $u['id'] ?>/role" method="POST" class="flex items-center gap-2">
                                    <?php csrf(); ?>
                                    <label class="sr-only" for="role-<?= (int) $u['id'] ?>">Role for <?= $e($u['name']) ?></label>
                                    <select id="role-<?= (int) $u['id'] ?>" name="role" class="field h-9 w-32" onchange="this.form.requestSubmit()">
                                        <?php foreach (UserAdminController::ROLES as $k => $label): ?><option value="<?= $k ?>" <?= ($u['role'] ?: 'user') === $k ? 'selected' : '' ?>><?= $label ?></option><?php endforeach; ?>
                                    </select>
                                    <noscript><button class="btn btn-ghost">Save</button></noscript>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?= component('ui/app-close') ?>
