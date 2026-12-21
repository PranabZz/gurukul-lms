<?php
/**
 * Filter bar: status tabs (links) + course select + search. Works without JS (GET form); selects submit on change.
 * Props: tabs ([key => [label, count|null]]), tab (current), tabParam (default 'status'),
 *        courses ([id => row], optional), course (current id), q (search), extra (hidden [name => value]), placeholder, search (bool, default true).
 */
$e = fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$tabParam = $tabParam ?? 'status';
$query = array_filter(['course' => $course ?? null, 'q' => $q ?? null] + ($extra ?? []), fn ($v) => $v !== null && $v !== '' && $v !== 0);
?>
<div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3">
    <?php if (!empty($tabs)): ?>
        <nav class="flex gap-1 overflow-x-auto" aria-label="Filter by status">
            <?php foreach ($tabs as $key => [$label, $count]): $on = (string) ($tab ?? '') === (string) $key; ?>
                <a href="?<?= $e(http_build_query($query + [$tabParam => $key])) ?>"<?= $on ? ' aria-current="page"' : '' ?>
                   class="shrink-0 h-8 px-3 inline-flex items-center gap-1.5 rounded-control text-[13px] transition-colors <?= $on ? 'bg-subtle text-ink font-semibold' : 'text-muted hover:text-ink' ?>">
                    <?= $e($label) ?><?php if ($count !== null): ?><span class="text-[11px] tabular-nums text-muted"><?= (int) $count ?></span><?php endif; ?>
                </a>
            <?php endforeach; ?>
        </nav>
    <?php endif; ?>
    <form method="GET" class="flex items-center gap-2" role="search">
        <?php if (!empty($tabs)): ?><input type="hidden" name="<?= $e($tabParam) ?>" value="<?= $e($tab ?? '') ?>"><?php endif; ?>
        <?php foreach ($extra ?? [] as $k => $v): ?><input type="hidden" name="<?= $e($k) ?>" value="<?= $e($v) ?>"><?php endforeach; ?>
        <?php if (!empty($courses) && count($courses) > 1): ?>
            <label class="sr-only" for="f-course">Course</label>
            <select id="f-course" name="course" class="field h-8 py-0 text-[13px] w-44" onchange="this.form.submit()">
                <option value="">All courses</option>
                <?php foreach ($courses as $cid => $c): ?><option value="<?= (int) $cid ?>" <?= (int) ($course ?? 0) === (int) $cid ? 'selected' : '' ?>><?= $e($c['title']) ?></option><?php endforeach; ?>
            </select>
        <?php endif; ?>
        <?php if ($search ?? true): ?>
        <label class="sr-only" for="f-q">Search</label>
        <div class="relative">
            <?= component('ui/icon', ['name' => 'search', 'class' => 'w-4 h-4 text-muted absolute left-2.5 top-2']) ?>
            <input id="f-q" type="search" name="q" value="<?= $e($q ?? '') ?>" placeholder="<?= $e($placeholder ?? 'Search') ?>" class="field h-8 py-0 pl-8 text-[13px] w-48">
        </div>
        <?php endif; ?>
    </form>
</div>
