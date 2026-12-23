<?php

namespace App\Controllers;

use App\Models\LmsAnnouncement;
use App\Models\LmsAssignment;
use App\Models\LmsChatMessage;
use App\Models\LmsClassSession;
use App\Models\LmsLesson;
use App\Models\LmsLessonCompletion;
use App\Models\LmsNotification;
use App\Services\Access;
use App\Services\Dt;
use App\Services\GuestProgress;
use App\Services\Notify;
use Sphp\Auth\Auth;
use Sphp\Core\Controller;
use Sphp\Core\Request;
use Sphp\Core\View;

/** Student course overview, announcements, people, and the notifications inbox. */
class CourseHubController extends Controller
{
    /** Called from LmsCourseController::show for enrolled students (managers get the studio). */
    public function overview(array $course): void
    {
        $cid = (int) $course['id'];
        $uid = (int) Auth::user()['id'];
        $lessons = LmsLesson::count([['course_id', '=', $cid], ['is_published', '=', 1]]);
        $done = LmsLessonCompletion::count([['course_id', '=', $cid], ['user_id', '=', $uid]]);

        View::render('courses/hub.php', [
            'course' => $course,
            'progress' => $lessons ? min(100, (int) round($done / $lessons * 100)) : 0,
            'lessons' => $lessons,
            'done' => $done,
            'nextClass' => LmsClassSession::select(['*'], [['course_id', '=', $cid], ['status', '=', 'scheduled'], ['ends_at', '>=', Dt::now()]], 'starts_at ASC', 1)[0] ?? null,
            'dueSoon' => LmsAssignment::select(['*'], [['course_id', '=', $cid], ['status', '=', 'published'], ['due_at', '>=', Dt::now()]], 'due_at ASC', 5),
            'announcements' => LmsAnnouncement::select(['*'], [['course_id', '=', $cid]], 'id DESC', 3),
        ]);
    }

    public function announcements(string $id): void
    {
        $course = Access::course((int) $id, 'participate');
        if (!$course) {
            return;
        }
        $rows = LmsAnnouncement::query('a')
            ->select('a.*', 'u.name AS author')
            ->leftJoin('users u', 'u.id', '=', 'a.user_id')
            ->where('a.course_id', (int) $course['id'])
            ->orderBy('a.id', 'DESC')
            ->get();
        View::render('courses/announcements.php', [
            'course' => $course,
            'manage' => Access::canManage(Auth::user(), $course),
            'announcements' => $rows,
        ]);
    }

    public function storeAnnouncement(string $id): void
    {
        $course = Access::course((int) $id);
        if (!$course) {
            return;
        }
        $cid = (int) $course['id'];
        $title = trim((string) Request::input('title', ''));
        $body = trim((string) Request::input('body', ''));
        if ($title === '' || mb_strlen($title) > 200 || $body === '') {
            redirect("/courses/{$cid}/announcements", ['error' => 'Add a title (up to 200 characters) and a message.']);
            return;
        }
        LmsAnnouncement::create(['course_id' => $cid, 'user_id' => (int) Auth::user()['id'], 'title' => $title, 'body' => $body, 'created_at' => Dt::now()]);
        Notify::course($cid, $course['title'] . ': ' . $title, "/courses/{$cid}/announcements");
        redirect("/courses/{$cid}/announcements", ['success' => 'Announcement posted and students notified.']);
    }

    public function deleteAnnouncement(string $id, string $annId): void
    {
        $course = Access::course((int) $id);
        if (!$course) {
            return;
        }
        $a = LmsAnnouncement::findByID((int) $annId);
        if ($a && (int) $a['course_id'] === (int) $course['id']) {
            LmsAnnouncement::delete((int) $a['id']);
        }
        redirect("/courses/{$course['id']}/announcements", ['success' => 'Announcement removed.']);
    }

    /** Teacher and classmates' names. Emails are shown only to course managers. */
    public function people(string $id): void
    {
        $course = Access::course((int) $id, 'participate');
        if (!$course) {
            return;
        }
        $teacher = $course['teacher_id'] ? \App\Models\Users::findByID((int) $course['teacher_id']) : null;
        View::render('courses/people.php', [
            'course' => $course,
            'manage' => Access::canManage(Auth::user(), $course),
            'teacher' => $teacher,
            'students' => Access::students((int) $course['id']),
        ]);
    }

    public function notifications(): void
    {
        $uid = (int) Auth::user()['id'];
        $items = LmsNotification::select(['*'], [['user_id', '=', $uid]], 'id DESC', 100);

        // Never show notifications pointing to deleted chat messages.
        $chatMsgIds = [];
        foreach ($items as $item) {
            if (preg_match('~^/chats/\d+#msg-(\d+)$~', (string) ($item['url'] ?? ''), $m)) {
                $chatMsgIds[] = (int) $m[1];
            }
        }
        if (!empty($chatMsgIds)) {
            $deletedRows = LmsChatMessage::query()
                ->select('id')
                ->whereIn('id', array_values(array_unique($chatMsgIds)))
                ->whereNotNull('deleted_at')
                ->get();
            $deletedIds = array_flip(array_map(fn ($r) => (int) $r['id'], $deletedRows));
            if (!empty($deletedIds)) {
                $staleNotifIds = [];
                $items = array_values(array_filter($items, function (array $item) use ($deletedIds, &$staleNotifIds): bool {
                    if (preg_match('~^/chats/\d+#msg-(\d+)$~', (string) ($item['url'] ?? ''), $m) && isset($deletedIds[(int) $m[1]])) {
                        $staleNotifIds[] = (int) $item['id'];
                        return false;
                    }
                    return true;
                }));
                if (!empty($staleNotifIds)) {
                    LmsNotification::query()->whereIn('id', $staleNotifIds)->delete();
                }
            }
        }

        View::render('notifications.php', [
            'items' => $items,
        ]);
    }

    /** Mark one read and follow its link (internal paths only). */
    public function openNotification(string $nid): void
    {
        $n = LmsNotification::findByID((int) $nid);
        if (!$n || (int) $n['user_id'] !== (int) Auth::user()['id']) {
            redirect('/notifications', ['error' => 'Notification not found.']);
            return;
        }
        LmsNotification::update(['is_read' => 1], (int) $n['id']);
        redirect(GuestProgress::safeNext((string) $n['url']) ?? '/notifications');
    }

    public function readAll(): void
    {
        $uid = (int) Auth::user()['id'];
        LmsNotification::query()->where('user_id', $uid)->where('is_read', 0)->update(['is_read' => 1]);
        redirect('/notifications', ['success' => 'All caught up.']);
    }
}
