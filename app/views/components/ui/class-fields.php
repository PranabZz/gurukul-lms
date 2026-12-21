<?php
/** Class session fields. Props: s (row, optional), courses (only when creating). */
use App\Services\Dt;
$s = $s ?? [];
$e = fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$u = (int) ($s['id'] ?? 0);
$start = $s['starts_at'] ?? date('Y-m-d H:00:00', strtotime('+1 day 10:00'));
$end = $s['ends_at'] ?? date('Y-m-d H:i:s', strtotime($start) + 3600);
?>
<div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
    <?php if (!empty($courses)): ?>
        <div>
            <label class="label" for="c-course">Course</label>
            <select id="c-course" name="course_id" class="field">
                <?php foreach ($courses as $cid => $c): ?><option value="<?= (int) $cid ?>" <?= (int) ($course ?? 0) === (int) $cid ? 'selected' : '' ?>><?= $e($c['title']) ?></option><?php endforeach; ?>
            </select>
        </div>
    <?php endif; ?>
    <div class="<?= empty($courses) ? 'sm:col-span-2' : '' ?>">
        <label class="label" for="topic<?= $u ?>">Topic</label>
        <input id="topic<?= $u ?>" name="topic" required maxlength="200" value="<?= $e($s['topic'] ?? '') ?>" class="field" placeholder="e.g. Routing and middleware">
    </div>
    <div>
        <label class="label" for="starts<?= $u ?>">Starts</label>
        <input id="starts<?= $u ?>" type="datetime-local" name="starts_at" required value="<?= $e(Dt::toInput($start)) ?>" class="field" data-start>
    </div>
    <div>
        <label class="label" for="ends<?= $u ?>">Ends</label>
        <input id="ends<?= $u ?>" type="datetime-local" name="ends_at" required value="<?= $e(Dt::toInput($end)) ?>" class="field" data-end>
    </div>
    <div>
        <label class="label" for="loc<?= $u ?>">Location <span class="font-normal text-muted">(optional)</span></label>
        <input id="loc<?= $u ?>" name="location" value="<?= $e($s['location'] ?? '') ?>" class="field" placeholder="Room 402">
    </div>
    <div>
        <label class="label" for="url<?= $u ?>">Online meeting link <span class="font-normal text-muted">(optional)</span></label>
        <input id="url<?= $u ?>" type="url" name="meeting_url" value="<?= $e($s['meeting_url'] ?? '') ?>" class="field" placeholder="https://meet.google.com/...">
    </div>
    <div class="sm:col-span-2">
        <label class="label" for="desc<?= $u ?>">Notes for students <span class="font-normal text-muted">(optional)</span></label>
        <textarea id="desc<?= $u ?>" name="description" rows="2" class="field h-auto py-2.5"><?= $e($s['description'] ?? '') ?></textarea>
    </div>
</div>
