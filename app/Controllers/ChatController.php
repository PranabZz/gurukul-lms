<?php

namespace App\Controllers;

use App\Models\LmsAssignment;
use App\Models\LmsChat;
use App\Models\LmsChatMessage;
use App\Models\LmsChatMessageEdit;
use App\Models\LmsChatReaction;
use App\Models\LmsCourse;
use App\Models\LmsEnrollment;
use App\Models\LmsLesson;
use App\Models\LmsNotification;
use App\Models\LmsQuiz;
use App\Models\LmsQuizAttempt;
use App\Models\LmsQuizQuestion;
use App\Models\Users;
use App\Services\Access;
use App\Services\Dt;
use App\Services\Notify;
use App\Services\Uploads;
use Sphp\Auth\Auth;
use Sphp\Core\Controller;
use Sphp\Core\Request;
use Sphp\Core\View;

/**
 * Student <-> Teacher chat inbox.
 * Strictly one chat per (student_id, teacher_id) pair, with inline reply threads (parent_id),
 * private PDF/photo attachments (<= 2 MB), and a student context drawer (attachments, assignments, quizzes).
 */
class ChatController extends Controller
{
    public const ALLOWED_REACTIONS = ['👍', '❤️', '😂', '😮', '😢', '🙏', '🔥', '👏'];

    public function index(): void
    {
        $user = Auth::user();
        if (!$user || Access::isAdmin($user)) {
            redirect('/dashboard', ['error' => 'Chats are available for students and teachers.']);
            return;
        }

        $chats = $this->loadInbox($user);
        $activeId = !empty($chats) ? (int) $chats[0]['id'] : 0;
        if ($activeId > 0) {
            $this->renderInbox($user, $chats, $activeId);
            return;
        }

        View::render('chats/index.php', [
            'user' => $user,
            'chats' => [],
            'activeChat' => null,
            'otherUser' => null,
            'messages' => [],
            'threadsByParent' => [],
            'attachments' => [],
            'assignments' => [],
            'quizzes' => [],
            'sharedCourses' => [],
            'contacts' => $this->availableContacts($user),
            'lastMessageId' => 0,
            'oldestMessageId' => 0,
            'hasMoreOlder' => false,
            'syncAt' => Dt::now(),
        ]);
    }

    public function show(string $id): void
    {
        $user = Auth::user();
        $wantsJson = str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json');

        if (!$user || Access::isAdmin($user)) {
            $this->respondError($wantsJson, 'Chats are available for students and teachers.', 403, '/dashboard');
            return;
        }

        $chatId = (int) $id;
        $chat = $this->authorizedChat($user, $chatId);
        if (!$chat) {
            $this->respondError($wantsJson, 'Chat not found.', 404, '/chats');
            return;
        }

        if ($wantsJson) {
            $this->jsonResponse(['success' => true] + $this->buildChatPayload($user, $chat));
            return;
        }

        $chats = $this->loadInbox($user);
        $this->renderInbox($user, $chats, $chatId);
    }

    /** Lightweight JSON endpoint for live-updating the left Inbox sidebar. */
    public function inbox(): void
    {
        $user = Auth::user();
        if (!$user || Access::isAdmin($user)) {
            $this->jsonResponse(['success' => false, 'error' => 'Unauthorized.'], 403);
            return;
        }

        $chats = array_map(function (array $c): array {
            $timeRaw = (string) ($c['last_message_at'] ?: $c['created_at'] ?: '');
            return [
                'id' => (int) $c['id'],
                'other_name' => (string) ($c['other_name'] ?? 'User'),
                'other_email' => (string) ($c['other_email'] ?? ''),
                'preview' => (string) ($c['preview'] ?? ''),
                'unread' => (int) ($c['unread'] ?? 0),
                'time_label' => $timeRaw !== '' ? date('g:i a', strtotime($timeRaw)) : '',
            ];
        }, $this->loadInbox($user));

        $this->jsonResponse(['success' => true, 'chats' => $chats]);
    }

    /** Start or open the single chat with a teacher (if student) or enrolled student (if teacher). */
    public function start(): void
    {
        $user = Auth::user();
        $wantsJson = str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') || !empty(Request::json());

        if (!$user || Access::isAdmin($user)) {
            $this->respondError($wantsJson, 'Chats are available for students and teachers.', 403, '/dashboard');
            return;
        }

        $targetId = (int) Request::input('user_id', 0);
        if ($targetId <= 0 || $targetId === (int) $user['id']) {
            $this->respondError($wantsJson, 'Choose a valid person to chat with.', 422, '/chats');
            return;
        }

        $allowedIds = array_column($this->availableContacts($user), 'id');
        if (!in_array($targetId, array_map('intval', $allowedIds), true)) {
            $this->respondError($wantsJson, 'You can only start chats with your course teachers or enrolled students.', 403, '/chats');
            return;
        }

        [$studentId, $teacherId] = Access::isTeacher($user)
            ? [$targetId, (int) $user['id']]
            : [(int) $user['id'], $targetId];

        $chat = $this->findOrCreateChat($studentId, $teacherId);
        if ($wantsJson) {
            $this->jsonResponse(['success' => true, 'chat_id' => (int) $chat['id']]);
            return;
        }
        redirect('/chats/' . (int) $chat['id']);
    }

    /** Called from learn.php ("Ask teacher" selection toolbar). Reuses the single (student, teacher) chat. */
    public function askFromLesson(): void
    {
        $user = Auth::user();
        $wantsJson = str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') || !empty(Request::json());

        if (!$user) {
            $this->respondError($wantsJson, 'Please sign in to ask your teacher.', 401, '/login');
            return;
        }
        if (Access::isAdmin($user)) {
            $this->respondError($wantsJson, 'Admins cannot start student-teacher chats.', 403, '/dashboard');
            return;
        }

        $courseId = (int) Request::input('course_id', 0);
        $lessonId = (int) Request::input('lesson_id', 0);
        $quotedText = trim((string) Request::input('quoted_text', ''));
        $body = trim((string) Request::input('body', ''));

        if ($courseId <= 0 || $body === '') {
            $this->respondError($wantsJson, 'Please enter your question for the teacher.', 422);
            return;
        }
        if (mb_strlen($body) > 4000) {
            $this->respondError($wantsJson, 'Question is too long (max 4000 characters).', 422);
            return;
        }

        $course = LmsCourse::findByID($courseId);
        if (!$course) {
            $this->respondError($wantsJson, 'Course not found.', 404);
            return;
        }

        $teacherId = (int) ($course['teacher_id'] ?? 0);
        if ($teacherId <= 0) {
            $this->respondError($wantsJson, 'This course does not have an assigned teacher yet.', 422);
            return;
        }

        $uid = (int) $user['id'];
        if ($uid === $teacherId) {
            $this->respondError($wantsJson, 'You are the teacher of this course.', 422);
            return;
        }

        // Student must be enrolled, or viewing a published public course.
        $isPublic = (int) ($course['is_published'] ?? 1) === 1 && ($course['visibility'] ?? 'public') === 'public';
        if (!$isPublic && !Access::canParticipate($user, $course)) {
            $this->respondError($wantsJson, 'You do not have access to this course.', 403);
            return;
        }

        $validLessonId = null;
        if ($lessonId > 0) {
            $lesson = LmsLesson::findByID($lessonId);
            if ($lesson && (int) $lesson['course_id'] === $courseId) {
                $validLessonId = $lessonId;
            }
        }

        $chat = $this->findOrCreateChat($uid, $teacherId);
        $now = Dt::now();

        $msgId = LmsChatMessage::create([
            'chat_id' => (int) $chat['id'],
            'sender_id' => $uid,
            'parent_id' => null,
            'course_id' => $courseId,
            'lesson_id' => $validLessonId,
            'quoted_text' => $quotedText !== '' ? mb_substr($quotedText, 0, 1500) : null,
            'body' => $body,
            'is_read' => 0,
            'updated_at' => $now,
            'created_at' => $now,
        ]);

        LmsChat::update(['last_message_at' => $now], (int) $chat['id']);

        $url = '/chats/' . (int) $chat['id'] . '#msg-' . $msgId;
        Notify::user($teacherId, ($user['name'] ?? 'A student') . ' asked a question in ' . $course['title'], $url);

        if ($wantsJson) {
            $this->jsonResponse([
                'success' => true,
                'chat_id' => (int) $chat['id'],
                'message_id' => $msgId,
                'url' => $url,
            ]);
            return;
        }

        redirect($url, ['success' => 'Question sent to your teacher.']);
    }

    /** Send a message to the main chat or inside a thread (parent_id), with optional PDF/photo (<= 2 MB). */
    public function send(string $id): void
    {
        $user = Auth::user();
        $wantsJson = str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json');

        if (!$user || Access::isAdmin($user)) {
            $this->respondError($wantsJson, 'Unauthorized.', 403, '/dashboard');
            return;
        }

        $chatId = (int) $id;
        $chat = $this->authorizedChat($user, $chatId);
        if (!$chat) {
            $this->respondError($wantsJson, 'Chat not found.', 404, '/chats');
            return;
        }

        $body = trim((string) Request::input('body', ''));
        $parentId = (int) Request::input('parent_id', 0);
        $replyToId = (int) Request::input('reply_to_id', 0);
        $validParentId = null;
        $validReplyToId = null;

        if ($parentId > 0) {
            $parent = LmsChatMessage::findByID($parentId);
            if (!$parent || (int) $parent['chat_id'] !== $chatId || $parent['parent_id'] !== null) {
                $this->respondError($wantsJson, 'Invalid thread.', 422, "/chats/{$chatId}");
                return;
            }
            $validParentId = $parentId;
        }

        if ($replyToId > 0) {
            $replyTarget = LmsChatMessage::findByID($replyToId);
            if ($replyTarget && (int) $replyTarget['chat_id'] === $chatId) {
                $validReplyToId = $replyToId;
            }
        }

        $file = Request::file('attachment');
        $hasFile = $file && ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
        $stored = null;

        if ($hasFile) {
            $stored = Uploads::storeChatAttachment($file);
            if (isset($stored['error'])) {
                $this->respondError($wantsJson, $stored['error'], 422, "/chats/{$chatId}");
                return;
            }
        }

        if ($body === '' && !$stored) {
            $this->respondError($wantsJson, 'Write a message or attach a PDF/photo.', 422, "/chats/{$chatId}");
            return;
        }
        if (mb_strlen($body) > 4000) {
            if ($stored) {
                $this->deleteChatFile($stored['path']);
            }
            $this->respondError($wantsJson, 'Message is too long (max 4000 characters).', 422, "/chats/{$chatId}");
            return;
        }

        $uid = (int) $user['id'];
        $now = Dt::now();

        $msgId = LmsChatMessage::create([
            'chat_id' => $chatId,
            'sender_id' => $uid,
            'parent_id' => $validParentId,
            'reply_to_id' => $validReplyToId,
            'body' => $body !== '' ? $body : null,
            'attachment_path' => $stored['path'] ?? null,
            'attachment_name' => $stored['name'] ?? null,
            'attachment_type' => $stored['type'] ?? null,
            'attachment_size' => $stored['size'] ?? null,
            'is_read' => 0,
            'updated_at' => $now,
            'created_at' => $now,
        ]);

        LmsChat::update(['last_message_at' => $now], $chatId);

        $recipientId = $uid === (int) $chat['student_id'] ? (int) $chat['teacher_id'] : (int) $chat['student_id'];
        $preview = $body !== '' ? mb_substr($body, 0, 80) : ('Sent ' . ($stored['name'] ?? 'an attachment'));
        Notify::user($recipientId, ($user['name'] ?? 'New message') . ': ' . $preview, "/chats/{$chatId}#msg-{$msgId}");

        $row = $this->loadSingleMessage($msgId);
        $formatted = $this->formatMessagesBatch($row ? [$row] : [], $uid)[0] ?? null;

        if ($wantsJson) {
            $this->jsonResponse([
                'success' => true,
                'message' => $formatted,
            ]);
            return;
        }

        redirect("/chats/{$chatId}");
    }

    /** Edit your own message, storing the previous version in lms_chat_message_edits. */
    public function editMessage(string $id, string $msgId): void
    {
        $user = Auth::user();
        if (!$user || Access::isAdmin($user)) {
            $this->jsonResponse(['success' => false, 'error' => 'Unauthorized.'], 403);
            return;
        }

        $chatId = (int) $id;
        if (!$this->authorizedChat($user, $chatId)) {
            $this->jsonResponse(['success' => false, 'error' => 'Chat not found.'], 404);
            return;
        }

        $uid = (int) $user['id'];
        $mid = (int) $msgId;
        $msg = LmsChatMessage::findByID($mid);
        if (!$msg || (int) $msg['chat_id'] !== $chatId || (int) $msg['sender_id'] !== $uid || !empty($msg['deleted_at'])) {
            $this->jsonResponse(['success' => false, 'error' => 'You can only edit your own active messages.'], 403);
            return;
        }

        $newBody = trim((string) Request::input('body', ''));
        if ($newBody === '' || mb_strlen($newBody) > 4000) {
            $this->jsonResponse(['success' => false, 'error' => 'Message must be 1 to 4000 characters.'], 422);
            return;
        }

        $oldBody = (string) ($msg['body'] ?? '');
        if ($newBody !== $oldBody) {
            $now = Dt::now();
            if ($oldBody !== '') {
                LmsChatMessageEdit::create([
                    'message_id' => $mid,
                    'previous_body' => $oldBody,
                    'edited_at' => $now,
                ]);
            }
            LmsChatMessage::update([
                'body' => $newBody,
                'edited_at' => $now,
                'updated_at' => $now,
            ], $mid);

            $notifUrl = "/chats/{$chatId}#msg-{$mid}";
            $newNotifText = mb_substr(($user['name'] ?? 'New message') . ': ' . mb_substr($newBody, 0, 80), 0, 300);
            $updated = LmsNotification::query()
                ->where('url', $notifUrl)
                ->update(['message' => $newNotifText]);
            if ($updated === 0 && $oldBody !== '') {
                $legacyText = mb_substr(($user['name'] ?? 'New message') . ': ' . mb_substr($oldBody, 0, 80), 0, 300);
                LmsNotification::query()
                    ->where('url', "/chats/{$chatId}")
                    ->where('message', $legacyText)
                    ->update(['message' => $newNotifText, 'url' => $notifUrl]);
            }
        }

        $row = $this->loadSingleMessage($mid);
        $formatted = $this->formatMessagesBatch($row ? [$row] : [], $uid)[0] ?? null;
        $this->jsonResponse(['success' => true, 'message' => $formatted]);
    }

    /** Soft-delete your own message (and remove any attached file from disk). */
    public function deleteMessage(string $id, string $msgId): void
    {
        $user = Auth::user();
        if (!$user || Access::isAdmin($user)) {
            $this->jsonResponse(['success' => false, 'error' => 'Unauthorized.'], 403);
            return;
        }

        $chatId = (int) $id;
        if (!$this->authorizedChat($user, $chatId)) {
            $this->jsonResponse(['success' => false, 'error' => 'Chat not found.'], 404);
            return;
        }

        $uid = (int) $user['id'];
        $mid = (int) $msgId;
        $msg = LmsChatMessage::findByID($mid);
        if (!$msg || (int) $msg['chat_id'] !== $chatId || (int) $msg['sender_id'] !== $uid) {
            $this->jsonResponse(['success' => false, 'error' => 'You can only delete your own messages.'], 403);
            return;
        }

        if (empty($msg['deleted_at'])) {
            $oldBody = (string) ($msg['body'] ?? '');
            $oldAttName = (string) ($msg['attachment_name'] ?? '');
            if (!empty($msg['attachment_path'])) {
                $this->deleteChatFile((string) $msg['attachment_path']);
            }
            $now = Dt::now();
            LmsChatMessage::update([
                'body' => null,
                'attachment_path' => null,
                'attachment_name' => null,
                'attachment_type' => null,
                'attachment_size' => null,
                'deleted_at' => $now,
                'updated_at' => $now,
            ], $mid);
            LmsChatReaction::query()->where('message_id', $mid)->delete();
            LmsNotification::query()->where('url', "/chats/{$chatId}#msg-{$mid}")->delete();

            // Also remove any legacy notification saved before #msg-{id} URLs were introduced.
            $oldPreview = $oldBody !== '' ? mb_substr($oldBody, 0, 80) : ($oldAttName !== '' ? 'Sent ' . $oldAttName : '');
            if ($oldPreview !== '') {
                $legacyText = mb_substr(($user['name'] ?? 'New message') . ': ' . $oldPreview, 0, 300);
                LmsNotification::query()
                    ->where('url', "/chats/{$chatId}")
                    ->where('message', $legacyText)
                    ->delete();
            }
        }

        $row = $this->loadSingleMessage($mid);
        $formatted = $this->formatMessagesBatch($row ? [$row] : [], $uid)[0] ?? null;
        $this->jsonResponse(['success' => true, 'message' => $formatted]);
    }

    /** Toggle an emoji reaction on any active message in the chat. */
    public function toggleReaction(string $id, string $msgId): void
    {
        $user = Auth::user();
        if (!$user || Access::isAdmin($user)) {
            $this->jsonResponse(['success' => false, 'error' => 'Unauthorized.'], 403);
            return;
        }

        $chatId = (int) $id;
        if (!$this->authorizedChat($user, $chatId)) {
            $this->jsonResponse(['success' => false, 'error' => 'Chat not found.'], 404);
            return;
        }

        $mid = (int) $msgId;
        $msg = LmsChatMessage::findByID($mid);
        if (!$msg || (int) $msg['chat_id'] !== $chatId || !empty($msg['deleted_at'])) {
            $this->jsonResponse(['success' => false, 'error' => 'Message not found.'], 404);
            return;
        }

        $emoji = trim((string) Request::input('emoji', ''));
        if (!in_array($emoji, self::ALLOWED_REACTIONS, true)) {
            $this->jsonResponse(['success' => false, 'error' => 'Unsupported reaction.'], 422);
            return;
        }

        $uid = (int) $user['id'];
        $existing = LmsChatReaction::findOne([
            'message_id' => $mid,
            'user_id' => $uid,
            'emoji' => $emoji,
        ]);
        $now = Dt::now();

        if ($existing) {
            LmsChatReaction::delete((int) $existing['id']);
        } else {
            LmsChatReaction::create([
                'message_id' => $mid,
                'user_id' => $uid,
                'emoji' => $emoji,
                'created_at' => $now,
            ]);
        }

        LmsChatMessage::update(['updated_at' => $now], $mid);

        $row = $this->loadSingleMessage($mid);
        $formatted = $this->formatMessagesBatch($row ? [$row] : [], $uid)[0] ?? null;
        $this->jsonResponse(['success' => true, 'message' => $formatted]);
    }

    /** Short-polling endpoint: GET /chats/{id}/messages?after={lastId}&since={syncAt} */
    public function poll(string $id): void
    {
        $user = Auth::user();
        if (!$user || Access::isAdmin($user)) {
            $this->jsonResponse(['success' => false, 'error' => 'Unauthorized.'], 403);
            return;
        }

        $chatId = (int) $id;
        $chat = $this->authorizedChat($user, $chatId);
        if (!$chat) {
            $this->jsonResponse(['success' => false, 'error' => 'Chat not found.'], 404);
            return;
        }

        $uid = (int) $user['id'];
        $before = max(0, (int) Request::query('before', 0));
        if ($before > 0) {
            $limit = max(1, min(50, (int) Request::query('limit', 10)));
            $page = $this->loadTopLevelPage($chatId, $uid, $limit, $before);
            $this->jsonResponse([
                'success' => true,
                'messages' => $page['messages'],
                'threads' => $page['threads'],
                'has_more_older' => $page['has_more_older'],
                'oldest_message_id' => $page['oldest_message_id'],
            ]);
            return;
        }

        $after = max(0, (int) Request::query('after', 0));
        $since = trim((string) Request::query('since', ''));
        $syncAt = Dt::now();

        $rows = LmsChatMessage::query('m')
            ->select(
                'm.*',
                'u.name AS sender_name',
                'c.title AS course_title',
                'c.slug AS course_slug',
                'l.title AS lesson_title',
                'l.slug AS lesson_slug'
            )
            ->join('users u', 'u.id', '=', 'm.sender_id')
            ->leftJoin('lms_courses c', 'c.id', '=', 'm.course_id')
            ->leftJoin('lms_lessons l', 'l.id', '=', 'm.lesson_id')
            ->where('m.chat_id', $chatId)
            ->where('m.id', '>', $after)
            ->orderBy('m.id', 'ASC')
            ->limit(100)
            ->get();

        // Mark incoming messages read when the active chat polls.
        if (!empty($rows)) {
            LmsChatMessage::query()
                ->where('chat_id', $chatId)
                ->where('sender_id', '!=', $uid)
                ->where('is_read', 0)
                ->update(['is_read' => 1]);
        }

        $updatedRows = [];
        if ($after > 0 && $since !== '') {
            $updatedRows = LmsChatMessage::query('m')
                ->select(
                    'm.*',
                    'u.name AS sender_name',
                    'c.title AS course_title',
                    'c.slug AS course_slug',
                    'l.title AS lesson_title',
                    'l.slug AS lesson_slug'
                )
                ->join('users u', 'u.id', '=', 'm.sender_id')
                ->leftJoin('lms_courses c', 'c.id', '=', 'm.course_id')
                ->leftJoin('lms_lessons l', 'l.id', '=', 'm.lesson_id')
                ->where('m.chat_id', $chatId)
                ->where('m.id', '<=', $after)
                ->where('m.updated_at', '>=', $since)
                ->orderBy('m.id', 'ASC')
                ->limit(100)
                ->get();
        }

        $this->jsonResponse([
            'success' => true,
            'messages' => $this->formatMessagesBatch($rows, $uid),
            'updated' => $this->formatMessagesBatch($updatedRows, $uid),
            'sync_at' => $syncAt,
        ]);
    }

    /** Stream a private chat PDF or photo attachment after checking membership. */
    public function attachment(string $id, string $msgId): void
    {
        $user = Auth::user();
        if (!$user || Access::isAdmin($user)) {
            http_response_code(403);
            echo 'Forbidden.';
            return;
        }

        $chatId = (int) $id;
        if (!$this->authorizedChat($user, $chatId)) {
            http_response_code(403);
            echo 'Forbidden.';
            return;
        }

        $msg = LmsChatMessage::findByID((int) $msgId);
        if (!$msg || (int) $msg['chat_id'] !== $chatId || empty($msg['attachment_path'])) {
            http_response_code(404);
            echo 'File not found.';
            return;
        }

        $download = (string) Request::query('download', '0') === '1';
        Uploads::sendChatAttachment($msg['attachment_path'], $msg['attachment_name'], $msg['attachment_type'], $download);
    }

    // -------------------------------------------------------------------------
    // Helpers
    // -------------------------------------------------------------------------

    private function renderInbox(array $user, array $chats, int $activeId): void
    {
        $activeChat = $this->authorizedChat($user, $activeId);
        if (!$activeChat) {
            redirect('/chats');
            return;
        }

        $payload = $this->buildChatPayload($user, $activeChat);

        foreach ($chats as &$c) {
            if ((int) $c['id'] === $activeId) {
                $c['unread'] = 0;
            }
        }
        unset($c);

        View::render('chats/index.php', [
            'user' => $user,
            'chats' => $chats,
            'activeChat' => $activeChat,
            'otherUser' => $payload['other_user'],
            'messages' => $payload['messages'],
            'threadsByParent' => $payload['threads'],
            'attachments' => $payload['attachments'],
            'assignments' => $payload['assignments'],
            'quizzes' => $payload['quizzes'],
            'sharedCourses' => $payload['shared_courses'],
            'contacts' => $this->availableContacts($user),
            'lastMessageId' => $payload['last_message_id'],
            'oldestMessageId' => $payload['oldest_message_id'],
            'hasMoreOlder' => $payload['has_more_older'],
            'syncAt' => $payload['sync_at'],
        ]);
    }

    /** Load a page of top-level messages (default last 10, or 10 older than $beforeId) plus their thread replies. */
    private function loadTopLevelPage(int $chatId, int $viewerId, int $limit = 10, int $beforeId = 0): array
    {
        $q = LmsChatMessage::query('m')
            ->select(
                'm.*',
                'u.name AS sender_name',
                'c.title AS course_title',
                'c.slug AS course_slug',
                'l.title AS lesson_title',
                'l.slug AS lesson_slug'
            )
            ->join('users u', 'u.id', '=', 'm.sender_id')
            ->leftJoin('lms_courses c', 'c.id', '=', 'm.course_id')
            ->leftJoin('lms_lessons l', 'l.id', '=', 'm.lesson_id')
            ->where('m.chat_id', $chatId)
            ->whereNull('m.parent_id')
            ->whereNull('m.deleted_at');

        if ($beforeId > 0) {
            $q->where('m.id', '<', $beforeId);
        }

        $descRows = $q->orderBy('m.id', 'DESC')->limit($limit + 1)->get();
        $hasMore = count($descRows) > $limit;
        if ($hasMore) {
            array_pop($descRows);
        }
        $topRows = array_reverse($descRows);

        $topIds = array_map(fn ($r) => (int) $r['id'], $topRows);
        $replyRows = [];
        if (!empty($topIds)) {
            $replyRows = LmsChatMessage::query('m')
                ->select(
                    'm.*',
                    'u.name AS sender_name',
                    'c.title AS course_title',
                    'c.slug AS course_slug',
                    'l.title AS lesson_title',
                    'l.slug AS lesson_slug'
                )
                ->join('users u', 'u.id', '=', 'm.sender_id')
                ->leftJoin('lms_courses c', 'c.id', '=', 'm.course_id')
                ->leftJoin('lms_lessons l', 'l.id', '=', 'm.lesson_id')
                ->where('m.chat_id', $chatId)
                ->whereIn('m.parent_id', $topIds)
                ->whereNull('m.deleted_at')
                ->orderBy('m.id', 'ASC')
                ->get();
        }

        $formattedAll = $this->formatMessagesBatch(array_merge($topRows, $replyRows), $viewerId);
        $messages = [];
        $threads = [];
        foreach ($formattedAll as $fm) {
            if ($fm['parent_id'] === null) {
                $messages[] = $fm;
            } else {
                $threads[$fm['parent_id']][] = $fm;
            }
        }

        return [
            'messages' => $messages,
            'threads' => $threads,
            'has_more_older' => $hasMore,
            'oldest_message_id' => !empty($messages) ? (int) $messages[0]['id'] : 0,
        ];
    }

    /** Mark incoming messages read and return the complete data payload for one active chat (last 10 messages). */
    private function buildChatPayload(array $user, array $activeChat): array
    {
        $uid = (int) $user['id'];
        $activeId = (int) $activeChat['id'];

        LmsChatMessage::query()
            ->where('chat_id', $activeId)
            ->where('sender_id', '!=', $uid)
            ->where('is_read', 0)
            ->update(['is_read' => 1]);

        $otherId = $uid === (int) $activeChat['student_id']
            ? (int) $activeChat['teacher_id']
            : (int) $activeChat['student_id'];
        $otherUser = Users::findByID($otherId);

        $page = $this->loadTopLevelPage($activeId, $uid, 10, 0);
        $lastMessageId = (int) (LmsChatMessage::query()
            ->where('chat_id', $activeId)
            ->orderBy('id', 'DESC')
            ->value('id') ?? 0);

        $attRows = LmsChatMessage::query('m')
            ->select('m.*', 'u.name AS sender_name')
            ->join('users u', 'u.id', '=', 'm.sender_id')
            ->where('m.chat_id', $activeId)
            ->whereNotNull('m.attachment_path')
            ->whereNull('m.deleted_at')
            ->orderBy('m.id', 'DESC')
            ->limit(50)
            ->get();
        $attachments = $this->formatMessagesBatch($attRows, $uid);

        $context = $this->studentContext(
            (int) $activeChat['student_id'],
            (int) $activeChat['teacher_id'],
            $activeId,
            Access::isTeacher($user)
        );

        return [
            'chat' => ['id' => $activeId],
            'other_user' => $otherUser ? [
                'id' => (int) $otherUser['id'],
                'name' => (string) ($otherUser['name'] ?? 'User'),
                'email' => (string) ($otherUser['email'] ?? ''),
                'role' => (($otherUser['role'] ?? 'user') === 'teacher') ? 'Teacher' : 'Student',
            ] : null,
            'messages' => $page['messages'],
            'threads' => $page['threads'],
            'attachments' => $attachments,
            'assignments' => $context['assignments'],
            'quizzes' => $context['quizzes'],
            'shared_courses' => $context['courses'],
            'last_message_id' => $lastMessageId,
            'oldest_message_id' => $page['oldest_message_id'],
            'has_more_older' => $page['has_more_older'],
            'sync_at' => Dt::now(),
        ];
    }

    /** Strictly one chat per (student_id, teacher_id). */
    public function findOrCreateChat(int $studentId, int $teacherId): array
    {
        $existing = LmsChat::findOne(['student_id' => $studentId, 'teacher_id' => $teacherId]);
        if ($existing) {
            return $existing;
        }
        $now = Dt::now();
        $id = LmsChat::create([
            'student_id' => $studentId,
            'teacher_id' => $teacherId,
            'last_message_at' => $now,
            'created_at' => $now,
        ]);
        return LmsChat::findByID($id) ?? [
            'id' => $id,
            'student_id' => $studentId,
            'teacher_id' => $teacherId,
            'last_message_at' => $now,
            'created_at' => $now,
        ];
    }

    private function authorizedChat(array $user, int $chatId): ?array
    {
        if ($chatId <= 0) {
            return null;
        }
        $chat = LmsChat::findByID($chatId);
        if (!$chat) {
            return null;
        }
        $uid = (int) $user['id'];
        if ((int) $chat['student_id'] !== $uid && (int) $chat['teacher_id'] !== $uid) {
            return null;
        }
        return $chat;
    }

    /** @return list<array<string,mixed>> */
    private function loadInbox(array $user): array
    {
        $uid = (int) $user['id'];
        $isTeacher = Access::isTeacher($user);
        $col = $isTeacher ? 'c.teacher_id' : 'c.student_id';
        $otherCol = $isTeacher ? 'c.student_id' : 'c.teacher_id';

        $rows = LmsChat::query('c')
            ->select(
                'c.*',
                'u.name AS other_name',
                'u.email AS other_email',
                'u.role AS other_role'
            )
            ->join('users u', 'u.id', '=', $otherCol)
            ->selectSub(
                LmsChatMessage::query('um')
                    ->select('COUNT(*)')
                    ->whereColumn('um.chat_id', '=', 'c.id')
                    ->where('um.sender_id', '!=', $uid)
                    ->where('um.is_read', 0)
                    ->whereNull('um.deleted_at'),
                'unread'
            )
            ->selectSub(
                LmsChatMessage::query('lm')
                    ->select('lm.body')
                    ->whereColumn('lm.chat_id', '=', 'c.id')
                    ->whereNull('lm.deleted_at')
                    ->orderBy('lm.id', 'DESC')
                    ->limit(1),
                'last_body'
            )
            ->selectSub(
                LmsChatMessage::query('la')
                    ->select('la.attachment_name')
                    ->whereColumn('la.chat_id', '=', 'c.id')
                    ->whereNull('la.deleted_at')
                    ->orderBy('la.id', 'DESC')
                    ->limit(1),
                'last_attachment'
            )
            ->where($col, $uid)
            ->orderByCoalesce(['c.last_message_at', 'c.created_at'], 'DESC')
            ->limit(200)
            ->get();

        foreach ($rows as &$r) {
            $r['unread'] = (int) ($r['unread'] ?? 0);
            $preview = trim((string) ($r['last_body'] ?? ''));
            if ($preview === '' && !empty($r['last_attachment'])) {
                $preview = 'Attachment: ' . $r['last_attachment'];
            }
            $r['preview'] = $preview !== '' ? $preview : 'No messages yet';
        }
        unset($r);

        return $rows;
    }

    /**
     * Load the student's assignments and quizzes across all courses shared between student and teacher.
     * @return array{courses: list<array>, assignments: list<array>, quizzes: list<array>}
     */
    private function studentContext(int $studentId, int $teacherId, int $chatId, bool $viewerIsTeacher): array
    {
        $courses = LmsCourse::query('c')
            ->select('c.id', 'c.title', 'c.slug')
            ->join('lms_enrollments e', 'e.course_id', '=', 'c.id')
            ->where('c.teacher_id', $teacherId)
            ->where('e.user_id', $studentId)
            ->orderBy('c.title', 'ASC')
            ->get();

        // Also include any course referenced by "Ask teacher" messages in this chat (e.g. public course before enrolling).
        $msgCourseIds = LmsChatMessage::query()
            ->select('course_id')
            ->where('chat_id', $chatId)
            ->whereNotNull('course_id')
            ->get();
        $courseIds = array_map(fn ($c) => (int) $c['id'], $courses);
        foreach ($msgCourseIds as $mc) {
            $cid = (int) ($mc['course_id'] ?? 0);
            if ($cid > 0 && !in_array($cid, $courseIds, true)) {
                $extra = LmsCourse::findByID($cid);
                if ($extra && (int) ($extra['teacher_id'] ?? 0) === $teacherId) {
                    $courses[] = ['id' => $extra['id'], 'title' => $extra['title'], 'slug' => $extra['slug']];
                    $courseIds[] = $cid;
                }
            }
        }

        if (empty($courseIds)) {
            return ['courses' => [], 'assignments' => [], 'quizzes' => []];
        }

        $assignments = LmsAssignment::query('a')
            ->select(
                'a.id',
                'a.course_id',
                'a.title',
                'a.due_at',
                'a.max_marks',
                'c.title AS course_title',
                's.id AS submission_id',
                's.status AS sub_status',
                's.marks AS sub_marks',
                's.grade_published',
                's.submitted_at'
            )
            ->join('lms_courses c', 'c.id', '=', 'a.course_id')
            ->leftJoin('lms_submissions s', fn ($on) => $on
                ->whereColumn('s.assignment_id', '=', 'a.id')
                ->where('s.user_id', $studentId))
            ->whereIn('a.course_id', $courseIds)
            ->where('a.status', 'published')
            ->orderBy('a.due_at', 'DESC')
            ->limit(30)
            ->get();

        foreach ($assignments as &$a) {
            $aid = (int) $a['id'];
            $subId = (int) ($a['submission_id'] ?? 0);
            $a['url'] = ($viewerIsTeacher && $subId > 0)
                ? "/assignments/{$aid}/submissions/{$subId}"
                : "/assignments/{$aid}";
            if ($subId === 0) {
                $a['badge'] = 'Pending';
                $a['badge_tone'] = 'muted';
            } elseif (($a['sub_status'] ?? '') === 'graded' && ($viewerIsTeacher || (int) ($a['grade_published'] ?? 0) === 1)) {
                $a['badge'] = rtrim(rtrim(number_format((float) $a['sub_marks'], 1), '0'), '.') . '/' . (int) $a['max_marks'];
                $a['badge_tone'] = 'success';
            } else {
                $a['badge'] = 'Submitted';
                $a['badge_tone'] = 'brand';
            }
        }
        unset($a);

        $quizzes = LmsQuiz::query('q')
            ->select('q.id', 'q.course_id', 'q.title', 'q.kind', 'q.results_published', 'c.title AS course_title')
            ->join('lms_courses c', 'c.id', '=', 'q.course_id')
            ->whereIn('q.course_id', $courseIds)
            ->where('q.status', 'published')
            ->orderBy('q.id', 'DESC')
            ->limit(30)
            ->get();

        $quizIds = array_map(fn ($q) => (int) $q['id'], $quizzes);
        $latestAttempts = [];
        $quizMaxMarks = [];
        if (!empty($quizIds)) {
            $attempts = LmsQuizAttempt::query()
                ->whereIn('quiz_id', $quizIds)
                ->where('user_id', $studentId)
                ->orderBy('id', 'DESC')
                ->limit(100)
                ->get();
            foreach ($attempts as $att) {
                $qid = (int) $att['quiz_id'];
                if (!isset($latestAttempts[$qid])) {
                    $latestAttempts[$qid] = $att;
                }
            }
            $markRows = LmsQuizQuestion::query()
                ->select('quiz_id', 'SUM(marks) AS total_marks')
                ->whereIn('quiz_id', $quizIds)
                ->groupBy('quiz_id')
                ->get();
            foreach ($markRows as $mr) {
                $quizMaxMarks[(int) $mr['quiz_id']] = (float) ($mr['total_marks'] ?? 0);
            }
        }

        foreach ($quizzes as &$q) {
            $qid = (int) $q['id'];
            $att = $latestAttempts[$qid] ?? null;
            if (!$att) {
                $q['url'] = "/quizzes/{$qid}";
                $q['badge'] = 'Not taken';
                $q['badge_tone'] = 'muted';
            } else {
                $attId = (int) $att['id'];
                $q['url'] = $viewerIsTeacher
                    ? "/quizzes/{$qid}/attempts/{$attId}/review"
                    : "/quizzes/{$qid}/attempts/{$attId}/result";
                $status = (string) ($att['status'] ?? '');
                $canSeeScore = $viewerIsTeacher || (int) ($q['results_published'] ?? 0) === 1;
                $maxMarks = (float) ($quizMaxMarks[$qid] ?? 0);
                if ($status === 'in_progress') {
                    $q['badge'] = 'In progress';
                    $q['badge_tone'] = 'warning';
                } elseif ($canSeeScore && $att['score'] !== null) {
                    $scoreStr = rtrim(rtrim(number_format((float) $att['score'], 1), '0'), '.');
                    $q['badge'] = $maxMarks > 0
                        ? $scoreStr . '/' . rtrim(rtrim(number_format($maxMarks, 1), '0'), '.')
                        : $scoreStr . ' pts';
                    $q['badge_tone'] = 'success';
                } else {
                    $q['badge'] = 'Submitted';
                    $q['badge_tone'] = 'brand';
                }
            }
        }
        unset($q);

        return ['courses' => $courses, 'assignments' => $assignments, 'quizzes' => $quizzes];
    }

    /** People the signed-in user is allowed to start a chat with. */
    private function availableContacts(array $user): array
    {
        $uid = (int) $user['id'];
        if (Access::isTeacher($user)) {
            $rows = LmsEnrollment::query('e')
                ->select('u.id', 'u.name', 'u.email')
                ->join('lms_courses c', 'c.id', '=', 'e.course_id')
                ->join('users u', 'u.id', '=', 'e.user_id')
                ->where('c.teacher_id', $uid)
                ->where('u.id', '!=', $uid)
                ->orderBy('u.name', 'ASC')
                ->get();
        } else {
            $rows = LmsCourse::query('c')
                ->select('u.id', 'u.name', 'u.email')
                ->join('lms_enrollments e', 'e.course_id', '=', 'c.id')
                ->join('users u', 'u.id', '=', 'c.teacher_id')
                ->where('e.user_id', $uid)
                ->where('u.id', '!=', $uid)
                ->orderBy('u.name', 'ASC')
                ->get();
        }

        $unique = [];
        foreach ($rows as $r) {
            $unique[(int) $r['id']] = $r;
        }
        return array_values($unique);
    }

    private function loadSingleMessage(int $msgId): array
    {
        return LmsChatMessage::query('m')
            ->select(
                'm.*',
                'u.name AS sender_name',
                'c.title AS course_title',
                'c.slug AS course_slug',
                'l.title AS lesson_title',
                'l.slug AS lesson_slug'
            )
            ->join('users u', 'u.id', '=', 'm.sender_id')
            ->leftJoin('lms_courses c', 'c.id', '=', 'm.course_id')
            ->leftJoin('lms_lessons l', 'l.id', '=', 'm.lesson_id')
            ->where('m.id', $msgId)
            ->first() ?? [];
    }

    /** Batch-hydrate reactions, edit history, and reply-to previews with zero N+1 queries. */
    private function formatMessagesBatch(array $rows, int $viewerId): array
    {
        if (empty($rows)) {
            return [];
        }

        $msgIds = array_values(array_unique(array_map(fn ($r) => (int) $r['id'], $rows)));
        $replyIds = array_values(array_unique(array_filter(array_map(fn ($r) => (int) ($r['reply_to_id'] ?? 0), $rows))));

        // 1. Reactions grouped by message_id + emoji
        $reactionsByMsg = [];
        $rxRows = LmsChatReaction::query('r')
            ->select('r.message_id', 'r.user_id', 'r.emoji', 'u.name AS user_name')
            ->join('users u', 'u.id', '=', 'r.user_id')
            ->whereIn('r.message_id', $msgIds)
            ->orderBy('r.id', 'ASC')
            ->get();
        foreach ($rxRows as $rx) {
            $mid = (int) $rx['message_id'];
            $em = (string) $rx['emoji'];
            if (!isset($reactionsByMsg[$mid][$em])) {
                $reactionsByMsg[$mid][$em] = ['emoji' => $em, 'count' => 0, 'reacted' => false, 'users' => []];
            }
            $reactionsByMsg[$mid][$em]['count']++;
            $reactionsByMsg[$mid][$em]['users'][] = (string) ($rx['user_name'] ?? 'User');
            if ((int) $rx['user_id'] === $viewerId) {
                $reactionsByMsg[$mid][$em]['reacted'] = true;
            }
        }

        // 2. Edit history grouped by message_id
        $editsByMsg = [];
        $editRows = LmsChatMessageEdit::query()
            ->whereIn('message_id', $msgIds)
            ->orderBy('id', 'ASC')
            ->get();
        foreach ($editRows as $ed) {
            $mid = (int) $ed['message_id'];
            $editsByMsg[$mid][] = [
                'previous_body' => (string) ($ed['previous_body'] ?? ''),
                'edited_at' => (string) ($ed['edited_at'] ?? ''),
                'time_label' => !empty($ed['edited_at']) ? date('M j, g:i a', strtotime((string) $ed['edited_at'])) : '',
            ];
        }

        // 3. Reply-to snippets
        $replyMap = [];
        if (!empty($replyIds)) {
            $repRows = LmsChatMessage::query('m')
                ->select('m.id', 'm.body', 'm.attachment_name', 'm.deleted_at', 'u.name AS sender_name')
                ->join('users u', 'u.id', '=', 'm.sender_id')
                ->whereIn('m.id', $replyIds)
                ->get();
            foreach ($repRows as $rr) {
                $isDel = !empty($rr['deleted_at']);
                $replyMap[(int) $rr['id']] = [
                    'id' => (int) $rr['id'],
                    'sender_name' => (string) ($rr['sender_name'] ?? 'User'),
                    'body' => $isDel ? 'This message was deleted' : mb_substr((string) ($rr['body'] ?? ''), 0, 140),
                    'attachment_name' => $isDel ? null : ($rr['attachment_name'] ?? null),
                    'is_deleted' => $isDel,
                ];
            }
        }

        return array_map(function (array $row) use ($viewerId, $reactionsByMsg, $editsByMsg, $replyMap): array {
            $mid = (int) $row['id'];
            $base = $this->formatMessage($row, $viewerId);
            $isDeleted = !empty($row['deleted_at']);
            $replyId = (int) ($row['reply_to_id'] ?? 0);

            $base['is_deleted'] = $isDeleted;
            if ($isDeleted) {
                $base['body'] = '';
                $base['attachment'] = null;
            }
            $base['is_edited'] = !$isDeleted && !empty($row['edited_at']);
            $base['edits'] = $isDeleted ? [] : ($editsByMsg[$mid] ?? []);
            $base['reactions'] = $isDeleted ? [] : array_values($reactionsByMsg[$mid] ?? []);
            $base['reply_to'] = $replyId > 0 ? ($replyMap[$replyId] ?? null) : null;
            return $base;
        }, $rows);
    }

    private function formatMessage(array $row, int $viewerId): array
    {
        $chatId = (int) $row['chat_id'];
        $msgId = (int) $row['id'];
        $attachment = null;
        if (!empty($row['attachment_path'])) {
            $attachment = [
                'name' => (string) ($row['attachment_name'] ?? 'file'),
                'type' => (string) ($row['attachment_type'] ?? 'pdf'),
                'size' => (int) ($row['attachment_size'] ?? 0),
                'size_label' => $this->formatBytes((int) ($row['attachment_size'] ?? 0)),
                'url' => "/chats/{$chatId}/attachments/{$msgId}",
                'download_url' => "/chats/{$chatId}/attachments/{$msgId}?download=1",
            ];
        }

        $lessonUrl = (!empty($row['course_slug']) && !empty($row['lesson_slug']))
            ? '/learn/' . rawurlencode((string) $row['course_slug']) . '/' . rawurlencode((string) $row['lesson_slug'])
            : null;

        return [
            'id' => $msgId,
            'chat_id' => $chatId,
            'sender_id' => (int) $row['sender_id'],
            'sender_name' => (string) ($row['sender_name'] ?? 'User'),
            'is_mine' => (int) $row['sender_id'] === $viewerId,
            'parent_id' => $row['parent_id'] !== null ? (int) $row['parent_id'] : null,
            'course_title' => $row['course_title'] ?? null,
            'lesson_title' => $row['lesson_title'] ?? null,
            'lesson_url' => $lessonUrl,
            'quoted_text' => $row['quoted_text'] ?? null,
            'body' => $row['body'] ?? '',
            'attachment' => $attachment,
            'created_at' => (string) ($row['created_at'] ?? ''),
            'time_label' => !empty($row['created_at']) ? date('g:i a', strtotime((string) $row['created_at'])) : '',
            'day_label' => !empty($row['created_at']) ? $this->dayLabel((string) $row['created_at']) : '',
        ];
    }

    private function formatBytes(int $bytes): string
    {
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 1) . ' MB';
        }
        return max(1, (int) round($bytes / 1024)) . ' KB';
    }

    private function dayLabel(string $dt): string
    {
        $ts = strtotime($dt);
        if (!$ts) {
            return '';
        }
        $day = date('Y-m-d', $ts);
        if ($day === date('Y-m-d')) {
            return 'Today';
        }
        if ($day === date('Y-m-d', strtotime('-1 day'))) {
            return 'Yesterday';
        }
        return date('M j, Y', $ts);
    }

    private function deleteChatFile(string $stored): void
    {
        $path = Uploads::chatDir() . '/' . basename($stored);
        if (is_file($path)) {
            @unlink($path);
        }
    }

    private function respondError(bool $wantsJson, string $message, int $status, ?string $redirectTo = null): void
    {
        if ($wantsJson) {
            $this->jsonResponse(['success' => false, 'error' => $message], $status);
            return;
        }
        redirect($redirectTo ?? ($_SERVER['HTTP_REFERER'] ?? '/chats'), ['error' => $message]);
    }
}
