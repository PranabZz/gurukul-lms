@layout('app', ['title' => 'Explore Courses · Gurukul'])

<?php
$user = $user ?? null;
$isLoggedIn = !empty($isLoggedIn);
$allCourses = $allCourses ?? [];
$courses = $courses ?? [];
$filters = $filters ?? ['q' => '', 'sort' => 'popular', 'length' => '', 'feature' => '', 'instructor' => '', 'enrollment' => ''];
$instructors = $instructors ?? [];
$lengthCounts = $lengthCounts ?? ['short' => 0, 'medium' => 0, 'long' => 0];
$featureCounts = $featureCounts ?? ['quizzes' => 0, 'assignments' => 0, 'final_quiz' => 0];
$enrollmentCounts = $enrollmentCounts ?? ['enrolled' => 0, 'available' => 0];
$catalogStats = $catalogStats ?? ['courses' => count($allCourses), 'lessons' => 0, 'enrollments' => 0];
$e = fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');

$activeFilterCount = 0;
foreach (['q', 'length', 'feature', 'instructor', 'enrollment'] as $fk) {
    if (($filters[$fk] ?? '') !== '') {
        $activeFilterCount++;
    }
}
?>

<body class="bg-canvas text-ink font-sans antialiased min-h-screen flex flex-col">
    @component('toaster')

    <?= component('catalog/navbar', ['user' => $user, 'searchQuery' => $filters['q'] ?? '', 'liveSearch' => true]) ?>

    <!-- Coursera-style Catalog Banner -->
    <section class="bg-surface border-b border-line">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-10">
            <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-6">
                <div class="max-w-2xl space-y-2.5">
                    <p class="text-xs font-semibold uppercase tracking-wider text-brand">Course Catalog</p>
                    <h1 class="text-2xl sm:text-4xl font-bold tracking-tight">Explore courses and hands-on workshops</h1>
                    <p class="text-sm sm:text-[15px] text-muted leading-relaxed">
                        Structured Markdown lessons, interactive Rough.js architecture diagrams, quizzes, and real projects — learn at your own pace.
                    </p>
                </div>

                <!-- Real Catalog Summary Metrics -->
                <div class="flex flex-wrap items-center gap-6 sm:gap-8 text-sm shrink-0">
                    <div>
                        <p class="text-xl font-bold tabular-nums"><?= (int) $catalogStats['courses'] ?></p>
                        <p class="text-xs text-muted"><?= (int) $catalogStats['courses'] === 1 ? 'Course' : 'Courses' ?></p>
                    </div>
                    <div class="h-8 w-px bg-line hidden sm:block" aria-hidden="true"></div>
                    <div>
                        <p class="text-xl font-bold tabular-nums"><?= number_format((int) $catalogStats['lessons']) ?></p>
                        <p class="text-xs text-muted">Published lessons</p>
                    </div>
                    <?php if ((int) $catalogStats['enrollments'] > 0): ?>
                        <div class="h-8 w-px bg-line hidden sm:block" aria-hidden="true"></div>
                        <div>
                            <p class="text-xl font-bold tabular-nums"><?= number_format((int) $catalogStats['enrollments']) ?></p>
                            <p class="text-xs text-muted">Enrollments</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Quick Filter Pills (Coursera topic strip) -->
            <div class="mt-6 flex items-center gap-2 overflow-x-auto pb-1" role="group" aria-label="Quick filters">
                <button
                    type="button"
                    data-quick-filter="all"
                    class="quick-pill h-8 px-3.5 rounded-full text-xs font-semibold whitespace-nowrap transition-colors cursor-pointer <?= ($filters['feature'] === '' && $filters['enrollment'] === '' && $filters['length'] === '') ? 'bg-brand text-white' : 'bg-subtle text-ink hover:bg-line/70' ?>"
                >
                    All courses (<?= count($allCourses) ?>)
                </button>
                <?php if ($featureCounts['quizzes'] > 0): ?>
                    <button
                        type="button"
                        data-quick-filter="feature:quizzes"
                        class="quick-pill h-8 px-3.5 rounded-full text-xs font-semibold whitespace-nowrap transition-colors cursor-pointer <?= $filters['feature'] === 'quizzes' ? 'bg-brand text-white' : 'bg-subtle text-ink hover:bg-line/70' ?>"
                    >
                        With quizzes (<?= $featureCounts['quizzes'] ?>)
                    </button>
                <?php endif; ?>
                <?php if ($featureCounts['assignments'] > 0): ?>
                    <button
                        type="button"
                        data-quick-filter="feature:assignments"
                        class="quick-pill h-8 px-3.5 rounded-full text-xs font-semibold whitespace-nowrap transition-colors cursor-pointer <?= $filters['feature'] === 'assignments' ? 'bg-brand text-white' : 'bg-subtle text-ink hover:bg-line/70' ?>"
                    >
                        Hands-on projects (<?= $featureCounts['assignments'] ?>)
                    </button>
                <?php endif; ?>
                <?php if ($featureCounts['final_quiz'] > 0): ?>
                    <button
                        type="button"
                        data-quick-filter="feature:final_quiz"
                        class="quick-pill h-8 px-3.5 rounded-full text-xs font-semibold whitespace-nowrap transition-colors cursor-pointer <?= $filters['feature'] === 'final_quiz' ? 'bg-brand text-white' : 'bg-subtle text-ink hover:bg-line/70' ?>"
                    >
                        Final assessment (<?= $featureCounts['final_quiz'] ?>)
                    </button>
                <?php endif; ?>
                <?php if ($isLoggedIn && $enrollmentCounts['enrolled'] > 0): ?>
                    <button
                        type="button"
                        data-quick-filter="enrollment:enrolled"
                        class="quick-pill h-8 px-3.5 rounded-full text-xs font-semibold whitespace-nowrap transition-colors cursor-pointer <?= $filters['enrollment'] === 'enrolled' ? 'bg-brand text-white' : 'bg-subtle text-ink hover:bg-line/70' ?>"
                    >
                        My enrolled (<?= $enrollmentCounts['enrolled'] ?>)
                    </button>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- Main Two-Column Coursera Catalog Layout -->
    <main class="flex-1 w-full max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <div class="flex flex-col lg:flex-row gap-8 items-start">

            <!-- Left Filter Sidebar (Desktop sticky, Mobile collapsible) -->
            <aside class="w-full lg:w-64 shrink-0 lg:sticky lg:top-24">
                <details id="catalog-filters-drawer" class="group card lg:open" open>
                    <summary class="flex items-center justify-between gap-2 px-5 py-4 cursor-pointer list-none [&::-webkit-details-marker]:hidden lg:cursor-default">
                        <span class="flex items-center gap-2 text-sm font-semibold">
                            <?= component('ui/icon', ['name' => 'filter', 'class' => 'w-4 h-4 text-brand']) ?>
                            Filter by
                        </span>
                        <div class="flex items-center gap-2">
                            <button
                                type="button"
                                id="clear-filters-btn"
                                class="text-xs font-semibold text-brand hover:underline cursor-pointer <?= $activeFilterCount === 0 ? 'hidden' : '' ?>"
                            >
                                Clear all
                            </button>
                            <span class="lg:hidden text-muted transition-transform group-open:rotate-180">
                                <?= component('ui/icon', ['name' => 'chevron', 'class' => 'w-4 h-4']) ?>
                            </span>
                        </div>
                    </summary>

                    <div class="px-5 pb-5 pt-1 space-y-6 border-t border-line text-[13px]">
                        <!-- Duration / Length -->
                        <fieldset class="space-y-2.5 pt-4">
                            <legend class="text-xs font-semibold uppercase tracking-wide text-muted mb-2">Course Length</legend>
                            <?php foreach ([
                                '' => ['Any length', count($allCourses)],
                                'short' => ['Short (1–8 lessons)', $lengthCounts['short']],
                                'medium' => ['Medium (9–15 lessons)', $lengthCounts['medium']],
                                'long' => ['Comprehensive (16+)', $lengthCounts['long']],
                            ] as $val => [$label, $cnt]): ?>
                                <label class="flex items-center justify-between gap-2 cursor-pointer group/opt">
                                    <span class="flex items-center gap-2.5">
                                        <input
                                            type="radio"
                                            name="filter_length"
                                            value="<?= $val ?>"
                                            <?= $filters['length'] === $val ? 'checked' : '' ?>
                                            class="accent-brand w-4 h-4 cursor-pointer"
                                        >
                                        <span class="group-hover/opt:text-brand transition-colors"><?= $e($label) ?></span>
                                    </span>
                                    <span class="text-xs text-muted tabular-nums"><?= (int) $cnt ?></span>
                                </label>
                            <?php endforeach; ?>
                        </fieldset>

                        <!-- Learning Features -->
                        <fieldset class="space-y-2.5 pt-4 border-t border-line">
                            <legend class="text-xs font-semibold uppercase tracking-wide text-muted mb-2">Learning Features</legend>
                            <?php foreach ([
                                '' => ['All features', count($allCourses)],
                                'quizzes' => ['Quizzes & exams', $featureCounts['quizzes']],
                                'assignments' => ['Hands-on assignments', $featureCounts['assignments']],
                                'final_quiz' => ['Final completion quiz', $featureCounts['final_quiz']],
                            ] as $val => [$label, $cnt]): ?>
                                <label class="flex items-center justify-between gap-2 cursor-pointer group/opt">
                                    <span class="flex items-center gap-2.5">
                                        <input
                                            type="radio"
                                            name="filter_feature"
                                            value="<?= $val ?>"
                                            <?= $filters['feature'] === $val ? 'checked' : '' ?>
                                            class="accent-brand w-4 h-4 cursor-pointer"
                                        >
                                        <span class="group-hover/opt:text-brand transition-colors"><?= $e($label) ?></span>
                                    </span>
                                    <span class="text-xs text-muted tabular-nums"><?= (int) $cnt ?></span>
                                </label>
                            <?php endforeach; ?>
                        </fieldset>

                        <!-- Instructors -->
                        <?php if (!empty($instructors)): ?>
                            <fieldset class="space-y-2.5 pt-4 border-t border-line">
                                <legend class="text-xs font-semibold uppercase tracking-wide text-muted mb-2">Instructor</legend>
                                <label class="flex items-center justify-between gap-2 cursor-pointer group/opt">
                                    <span class="flex items-center gap-2.5">
                                        <input
                                            type="radio"
                                            name="filter_instructor"
                                            value=""
                                            <?= $filters['instructor'] === '' ? 'checked' : '' ?>
                                            class="accent-brand w-4 h-4 cursor-pointer"
                                        >
                                        <span class="group-hover/opt:text-brand transition-colors">All instructors</span>
                                    </span>
                                    <span class="text-xs text-muted tabular-nums"><?= count($allCourses) ?></span>
                                </label>
                                <?php foreach ($instructors as $instName => $cnt): ?>
                                    <label class="flex items-center justify-between gap-2 cursor-pointer group/opt">
                                        <span class="flex items-center gap-2.5 min-w-0">
                                            <input
                                                type="radio"
                                                name="filter_instructor"
                                                value="<?= $e(strtolower($instName)) ?>"
                                                <?= strcasecmp($filters['instructor'], $instName) === 0 ? 'checked' : '' ?>
                                                class="accent-brand w-4 h-4 shrink-0 cursor-pointer"
                                            >
                                            <span class="truncate group-hover/opt:text-brand transition-colors"><?= $e($instName) ?></span>
                                        </span>
                                        <span class="text-xs text-muted tabular-nums shrink-0"><?= (int) $cnt ?></span>
                                    </label>
                                <?php endforeach; ?>
                            </fieldset>
                        <?php endif; ?>

                        <!-- Enrollment status (signed-in learners) -->
                        <?php if ($isLoggedIn): ?>
                            <fieldset class="space-y-2.5 pt-4 border-t border-line">
                                <legend class="text-xs font-semibold uppercase tracking-wide text-muted mb-2">Enrollment</legend>
                                <?php foreach ([
                                    '' => ['All courses', count($allCourses)],
                                    'enrolled' => ['Enrolled', $enrollmentCounts['enrolled']],
                                    'available' => ['Not enrolled yet', $enrollmentCounts['available']],
                                ] as $val => [$label, $cnt]): ?>
                                    <label class="flex items-center justify-between gap-2 cursor-pointer group/opt">
                                        <span class="flex items-center gap-2.5">
                                            <input
                                                type="radio"
                                                name="filter_enrollment"
                                                value="<?= $val ?>"
                                                <?= $filters['enrollment'] === $val ? 'checked' : '' ?>
                                                class="accent-brand w-4 h-4 cursor-pointer"
                                            >
                                            <span class="group-hover/opt:text-brand transition-colors"><?= $e($label) ?></span>
                                        </span>
                                        <span class="text-xs text-muted tabular-nums"><?= (int) $cnt ?></span>
                                    </label>
                                <?php endforeach; ?>
                            </fieldset>
                        <?php endif; ?>
                    </div>
                </details>
            </aside>

            <!-- Right Course Results Column -->
            <section class="flex-1 min-w-0 space-y-5" aria-labelledby="results-heading">
                <!-- Results Toolbar -->
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 id="results-heading" class="text-base font-semibold">
                            <span id="results-count"><?= count($courses) ?></span>
                            <span id="results-label"><?= count($courses) === 1 ? 'course' : 'courses' ?></span>
                            <?php if (($filters['q'] ?? '') !== ''): ?>
                                <span id="results-query" class="font-normal text-muted">for “<?= $e($filters['q']) ?>”</span>
                            <?php else: ?>
                                <span id="results-query" class="font-normal text-muted hidden"></span>
                            <?php endif; ?>
                        </h2>
                    </div>

                    <div class="flex items-center gap-2.5">
                        <label for="catalog-sort" class="text-xs font-medium text-muted">Sort by:</label>
                        <select id="catalog-sort" class="h-9 px-3 rounded-control bg-surface border border-line text-[13px] text-ink focus:outline-none focus:border-brand cursor-pointer">
                            <option value="popular" <?= ($filters['sort'] ?? 'popular') === 'popular' ? 'selected' : '' ?>>Most popular</option>
                            <option value="newest" <?= ($filters['sort'] ?? '') === 'newest' ? 'selected' : '' ?>>Newest</option>
                            <option value="lessons" <?= ($filters['sort'] ?? '') === 'lessons' ? 'selected' : '' ?>>Most lessons</option>
                            <option value="title" <?= ($filters['sort'] ?? '') === 'title' ? 'selected' : '' ?>>Title (A–Z)</option>
                        </select>
                    </div>
                </div>

                <!-- Course Grid -->
                <?php if (empty($allCourses)): ?>
                    <div class="card p-12 text-center space-y-3">
                        <div class="w-12 h-12 mx-auto rounded-full bg-subtle text-muted inline-flex items-center justify-center">
                            <?= component('ui/icon', ['name' => 'book', 'class' => 'w-6 h-6']) ?>
                        </div>
                        <h3 class="text-base font-semibold">No courses published yet</h3>
                        <p class="text-[13px] text-muted max-w-sm mx-auto">Teachers can create and publish new courses from their dashboard.</p>
                    </div>
                <?php else: ?>
                    <div id="catalog-grid" class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5">
                        <?php
                        // Render all cards so instant client-side filtering & sorting work with zero network latency,
                        // while hiding non-matching ones on initial server-rendered load.
                        $matchedIds = array_flip(array_map(fn ($x) => (int) $x['id'], $courses));
                        foreach ($allCourses as $card):
                            $hidden = !isset($matchedIds[(int) $card['id']]);
                        ?>
                            <div class="<?= $hidden ? 'hidden' : '' ?>" data-card-slot>
                                <?= component('catalog/course-card', ['course' => $card, 'user' => $user]) ?>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <!-- Dynamic Empty State when filters match 0 -->
                    <div id="catalog-empty" class="card p-12 text-center space-y-3 <?= empty($courses) ? '' : 'hidden' ?>">
                        <div class="w-12 h-12 mx-auto rounded-full bg-subtle text-muted inline-flex items-center justify-center">
                            <?= component('ui/icon', ['name' => 'search', 'class' => 'w-6 h-6']) ?>
                        </div>
                        <h3 class="text-base font-semibold">No matching courses</h3>
                        <p class="text-[13px] text-muted max-w-sm mx-auto">Try adjusting your search query or clearing one of the active filters.</p>
                        <button type="button" id="empty-reset-btn" class="btn btn-primary mt-1">Reset filters</button>
                    </div>
                <?php endif; ?>
            </section>
        </div>
    </main>

    <!-- Footer -->
    <footer class="border-t border-line bg-surface mt-12">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 flex flex-wrap items-center justify-between gap-4 text-xs text-muted">
            <div class="flex items-center gap-3">
                <a href="/" class="font-bold text-ink">Gurukul</a>
                <span>·</span>
                <span>Open courses with Markdown lessons &amp; Rough.js diagrams</span>
            </div>
            <div class="flex items-center gap-4">
                <a href="/" class="hover:text-ink transition-colors">Home</a>
                <a href="/catalog" class="hover:text-ink transition-colors">Catalog</a>
                <?php if ($user): ?>
                    <a href="/dashboard" class="hover:text-ink transition-colors">Dashboard</a>
                <?php else: ?>
                    <a href="/login" class="hover:text-ink transition-colors">Sign in</a>
                <?php endif; ?>
            </div>
        </div>
    </footer>

    <script>
        (function () {
            const grid = document.getElementById('catalog-grid');
            if (!grid) return;

            const searchInput = document.getElementById('catalog-search-input');
            const sortSelect = document.getElementById('catalog-sort');
            const clearBtn = document.getElementById('clear-filters-btn');
            const emptyResetBtn = document.getElementById('empty-reset-btn');
            const emptyState = document.getElementById('catalog-empty');
            const countEl = document.getElementById('results-count');
            const labelEl = document.getElementById('results-label');
            const queryEl = document.getElementById('results-query');
            const drawer = document.getElementById('catalog-filters-drawer');

            // Collapse filter drawer by default on small viewports
            if (drawer && window.innerWidth < 1024) {
                drawer.open = false;
            }

            const getRadio = (name) => {
                const checked = document.querySelector(`input[name="${name}"]:checked`);
                return checked ? checked.value : '';
            };
            const setRadio = (name, val) => {
                const el = document.querySelector(`input[name="${name}"][value="${CSS.escape(val)}"]`);
                if (el) el.checked = true;
            };

            const syncQuickPills = () => {
                const feat = getRadio('filter_feature');
                const enr = getRadio('filter_enrollment');
                const len = getRadio('filter_length');
                document.querySelectorAll('[data-quick-filter]').forEach((btn) => {
                    const key = btn.dataset.quickFilter;
                    const active =
                        (key === 'all' && feat === '' && enr === '' && len === '') ||
                        key === `feature:${feat}` ||
                        key === `enrollment:${enr}`;
                    btn.classList.toggle('bg-brand', active);
                    btn.classList.toggle('text-white', active);
                    btn.classList.toggle('bg-subtle', !active);
                    btn.classList.toggle('text-ink', !active);
                });
            };

            const apply = (pushUrl = false) => {
                const q = (searchInput?.value || '').trim().toLowerCase();
                const length = getRadio('filter_length');
                const feature = getRadio('filter_feature');
                const instructor = getRadio('filter_instructor');
                const enrollment = getRadio('filter_enrollment');
                const sort = sortSelect?.value || 'popular';

                const slots = Array.from(grid.querySelectorAll('[data-card-slot]'));
                let visible = 0;

                slots.forEach((slot) => {
                    const card = slot.querySelector('[data-catalog-card]');
                    if (!card) return;
                    let ok = true;
                    if (q !== '' && !(card.dataset.search || '').includes(q)) ok = false;
                    if (length !== '' && card.dataset.length !== length) ok = false;
                    if (feature === 'quizzes' && Number(card.dataset.quizzes || 0) <= 0) ok = false;
                    if (feature === 'assignments' && Number(card.dataset.assignments || 0) <= 0) ok = false;
                    if (feature === 'final_quiz' && card.dataset.finalQuiz !== '1') ok = false;
                    if (instructor !== '' && card.dataset.instructor !== instructor) ok = false;
                    if (enrollment === 'enrolled' && card.dataset.enrolled !== '1') ok = false;
                    if (enrollment === 'available' && card.dataset.enrolled === '1') ok = false;

                    slot.classList.toggle('hidden', !ok);
                    if (ok) visible++;
                });

                // Reorder slots by selected sort
                slots.sort((sa, sb) => {
                    const a = sa.querySelector('[data-catalog-card]');
                    const b = sb.querySelector('[data-catalog-card]');
                    if (!a || !b) return 0;
                    if (sort === 'newest') {
                        return (b.dataset.created || '').localeCompare(a.dataset.created || '');
                    }
                    if (sort === 'lessons') {
                        return Number(b.dataset.lessons || 0) - Number(a.dataset.lessons || 0)
                            || (a.dataset.title || '').localeCompare(b.dataset.title || '');
                    }
                    if (sort === 'title') {
                        return (a.dataset.title || '').localeCompare(b.dataset.title || '');
                    }
                    return Number(b.dataset.popularity || 0) - Number(a.dataset.popularity || 0)
                        || Number(b.dataset.lessons || 0) - Number(a.dataset.lessons || 0);
                });
                slots.forEach((slot) => grid.appendChild(slot));

                if (countEl) countEl.textContent = String(visible);
                if (labelEl) labelEl.textContent = visible === 1 ? 'course' : 'courses';
                if (queryEl) {
                    if (q !== '') {
                        queryEl.textContent = `for “${searchInput.value.trim()}”`;
                        queryEl.classList.remove('hidden');
                    } else {
                        queryEl.textContent = '';
                        queryEl.classList.add('hidden');
                    }
                }
                if (emptyState) emptyState.classList.toggle('hidden', visible > 0);

                const hasActive = q !== '' || length !== '' || feature !== '' || instructor !== '' || enrollment !== '';
                if (clearBtn) clearBtn.classList.toggle('hidden', !hasActive);
                syncQuickPills();

                if (pushUrl && window.history?.replaceState) {
                    const params = new URLSearchParams();
                    if (q !== '') params.set('q', searchInput.value.trim());
                    if (length !== '') params.set('length', length);
                    if (feature !== '') params.set('feature', feature);
                    if (instructor !== '') params.set('instructor', instructor);
                    if (enrollment !== '') params.set('enrollment', enrollment);
                    if (sort !== 'popular') params.set('sort', sort);
                    const qs = params.toString();
                    window.history.replaceState({}, '', '/catalog' + (qs ? '?' + qs : ''));
                }
            };

            const resetAll = () => {
                if (searchInput) searchInput.value = '';
                setRadio('filter_length', '');
                setRadio('filter_feature', '');
                setRadio('filter_instructor', '');
                setRadio('filter_enrollment', '');
                if (sortSelect) sortSelect.value = 'popular';
                apply(true);
            };

            searchInput?.addEventListener('input', () => apply(true));
            sortSelect?.addEventListener('change', () => apply(true));
            document.querySelectorAll('input[name^="filter_"]').forEach((el) => {
                el.addEventListener('change', () => apply(true));
            });

            document.querySelectorAll('[data-quick-filter]').forEach((btn) => {
                btn.addEventListener('click', () => {
                    const key = btn.dataset.quickFilter;
                    setRadio('filter_feature', '');
                    setRadio('filter_enrollment', '');
                    setRadio('filter_length', '');
                    if (key.startsWith('feature:')) {
                        setRadio('filter_feature', key.slice(8));
                    } else if (key.startsWith('enrollment:')) {
                        setRadio('filter_enrollment', key.slice(11));
                    }
                    apply(true);
                });
            });

            clearBtn?.addEventListener('click', (ev) => {
                ev.preventDefault();
                ev.stopPropagation();
                resetAll();
            });
            emptyResetBtn?.addEventListener('click', resetAll);

            // Press "/" outside inputs to focus catalog search
            document.addEventListener('keydown', (ev) => {
                if (ev.key !== '/' || ev.metaKey || ev.ctrlKey || ev.altKey) return;
                const tag = (document.activeElement?.tagName || '').toLowerCase();
                if (tag === 'input' || tag === 'textarea' || tag === 'select') return;
                ev.preventDefault();
                searchInput?.focus();
            });

            apply(false);
        })();
    </script>
</body>
</html>
