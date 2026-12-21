<?php
/** Empty state. Props: title, text, action (trusted HTML, optional). */
?>
<div class="px-6 py-12 text-center">
    <p class="text-[13px] font-semibold"><?= htmlspecialchars((string) ($title ?? ''), ENT_QUOTES, 'UTF-8') ?></p>
    <?php if (!empty($text)): ?><p class="text-[13px] text-muted mt-1 max-w-md mx-auto"><?= htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
    <?php if (!empty($action)): ?><div class="mt-4 flex justify-center"><?= $action ?></div><?php endif; ?>
</div>
