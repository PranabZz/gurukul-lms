<?php
/**
 * Coursera-style top navigation bar for the public Courses Catalog and Course Detail pages.
 * Props: user, searchQuery, liveSearch (bool)
 */
$user = $user ?? null;
$searchQuery = (string) ($searchQuery ?? '');
$liveSearch = !empty($liveSearch);
$role = $user ? \App\Services\Access::role($user) : null;
$e = fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
?>
<header class="sticky top-0 z-30 bg-surface/95 backdrop-blur border-b border-line">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-3 sm:gap-5">
        <!-- Brand & primary nav -->
        <div class="flex items-center gap-5 shrink-0">
            <a href="/" class="flex items-center gap-2 text-lg sm:text-xl font-bold tracking-tight text-brand">
                <img src="<?= asset('img/logo.svg') ?>" alt="" class="w-6 h-6">
                <span>Gurukul</span>
            </a>
            <nav class="hidden md:flex items-center gap-1" aria-label="Catalog navigation">
                <a href="/catalog" class="h-9 px-3 inline-flex items-center rounded-full text-[13px] font-semibold bg-brand/10 text-brand">
                    Explore
                </a>
                <?php if ($user): ?>
                    <a href="/dashboard" class="h-9 px-3 inline-flex items-center rounded-full text-[13px] font-medium text-muted hover:text-ink hover:bg-subtle transition-colors">
                        Dashboard
                    </a>
                    <?php if ($role !== 'admin'): ?>
                        <a href="/courses" class="h-9 px-3 inline-flex items-center rounded-full text-[13px] font-medium text-muted hover:text-ink hover:bg-subtle transition-colors">
                            My courses
                        </a>
                    <?php endif; ?>
                <?php endif; ?>
            </nav>
        </div>

        <!-- Coursera-style center search bar -->
        <form action="/catalog" method="GET" class="flex-1 max-w-xl m-0">
            <label class="relative flex items-center w-full">
                <span class="sr-only">Search courses</span>
                <span class="pointer-events-none absolute left-3.5 text-muted">
                    <?= component('ui/icon', ['name' => 'search', 'class' => 'w-4 h-4']) ?>
                </span>
                <input
                    id="<?= $liveSearch ? 'catalog-search-input' : 'catalog-header-search' ?>"
                    type="search"
                    name="q"
                    value="<?= $e($searchQuery) ?>"
                    placeholder="What do you want to learn?"
                    autocomplete="off"
                    class="w-full h-10 pl-10 pr-12 rounded-full bg-subtle border border-line text-[13px] text-ink placeholder:text-muted focus:outline-none focus:bg-surface focus:border-brand focus:ring-2 focus:ring-brand/20 transition-all"
                >
                <button
                    type="submit"
                    aria-label="Search catalog"
                    class="absolute right-1.5 w-7 h-7 rounded-full bg-brand hover:bg-brand-700 text-white inline-flex items-center justify-center transition-colors cursor-pointer"
                >
                    <?= component('ui/icon', ['name' => 'search', 'class' => 'w-3.5 h-3.5']) ?>
                </button>
            </label>
        </form>

        <!-- Auth & theme controls -->
        <div class="flex items-center gap-2 shrink-0">
            <?php if ($user): ?>
                <a href="/dashboard" class="hidden sm:inline-flex btn btn-ghost !rounded-full">
                    <?= component('ui/avatar', ['name' => $user['name'] ?? '', 'size' => 'sm']) ?>
                    <span class="max-w-[110px] truncate"><?= $e(explode(' ', trim((string) ($user['name'] ?? 'Account')))[0] ?: 'Account') ?></span>
                </a>
                <form action="/logout" method="POST" class="hidden sm:block m-0">
                    <?php csrf(); ?>
                    <button type="submit" class="btn bg-transparent text-muted hover:text-ink !px-2.5">Log out</button>
                </form>
            <?php else: ?>
                <a href="/login" class="hidden sm:inline-flex btn bg-transparent text-muted hover:text-ink">Log in</a>
                <a href="/register" class="btn btn-primary !rounded-full">Join for Free</a>
            <?php endif; ?>
            <?= component('theme-toggle', ['class' => 'w-9 h-9 inline-flex items-center justify-center rounded-full border border-line bg-surface !text-muted hover:!text-ink']) ?>
        </div>
    </div>
</header>
