<?php
/**
 * Initial avatar. Props: name, size (sm|md|lg)
 */
$sizes = ['sm' => 'w-8 h-8 text-xs', 'md' => 'w-9 h-9 text-sm', 'lg' => 'w-12 h-12 text-base'];
$initial = strtoupper(mb_substr(trim((string) ($name ?? '')) ?: '?', 0, 1));
?>
<span class="<?= $sizes[$size ?? 'md'] ?? $sizes['md'] ?> rounded-full bg-brand text-white font-semibold inline-flex items-center justify-center shrink-0" aria-hidden="true"><?= htmlspecialchars($initial, ENT_QUOTES, 'UTF-8') ?></span>
