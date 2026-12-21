<?php
/**
 * Course tabs. Props: course, active (overview|announcements|people).
 * Coursework lives in the modules; the right-hand links open each module filtered to this course.
 */
$cid = (int) $course['id'];
$tabs = [
    'overview' => ['Overview', "/courses/{$cid}"],
    'announcements' => ['Announcements', "/courses/{$cid}/announcements"],
    'people' => ['People', "/courses/{$cid}/people"],
];
$modules = ['Assignments' => '/assignments', 'Quizzes & exams' => '/quizzes', 'Classes' => '/classes', 'Attendance' => '/attendance'];
?>
<nav class="flex items-end justify-between gap-4 overflow-x-auto border-b border-line" aria-label="Course sections">
    <div class="flex gap-1">
        <?php foreach ($tabs as $key => [$label, $href]): $on = ($active ?? '') === $key; ?>
            <a href="<?= $href ?>"<?= $on ? ' aria-current="page"' : '' ?> class="whitespace-nowrap px-3.5 py-2.5 -mb-px border-b-2 text-[13px] transition-colors <?= $on ? 'border-brand text-ink font-semibold' : 'border-transparent text-muted hover:text-ink' ?>"><?= $label ?></a>
        <?php endforeach; ?>
    </div>
    <div class="flex gap-1 pb-1.5">
        <?php foreach ($modules as $label => $href): ?>
            <a href="<?= $href ?>?course=<?= $cid ?>" class="whitespace-nowrap h-7 px-2.5 inline-flex items-center rounded-control text-xs text-muted hover:text-ink hover:bg-subtle"><?= $label ?></a>
        <?php endforeach; ?>
    </div>
</nav>
