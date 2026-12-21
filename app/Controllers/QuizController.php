<?php

namespace App\Controllers;

use App\Models\LmsCourse;
use App\Models\LmsLesson;
use App\Models\LmsQuiz;
use App\Models\LmsQuizAttempt;
use App\Models\LmsQuizQuestion;
use App\Models\Users;
use App\Services\Access;
use App\Services\Dt;
use App\Services\GuestProgress;
use App\Services\Notify;
use Sphp\Auth\Auth;
use Sphp\Core\Controller;
use Sphp\Core\Request;
use Sphp\Core\View;

/**
 * Quizzes & exams module.
 * Question types: mcq (one answer), multi (several) and tf are marked automatically; short, fill and long are marked by the teacher.
 * Answers are stored by ORIGINAL option index, so shuffled display never affects grading.
 * Attempt status: in_progress | submitted | expired. Timing is decided by the server clock only.
 */
class QuizController extends Controller
{
    public const TYPES = ['mcq' => 'Single choice', 'multi' => 'Multiple choice', 'tf' => 'True / false', 'short' => 'Short answer', 'fill' => 'Fill in the blank', 'long' => 'Written answer'];
    public const AUTO = ['mcq', 'multi', 'tf'];
    /** Network slack for the final auto-submit. Answers arriving later are not accepted. */
    public const GRACE_SECONDS = 30;
    /** Number of proctoring violations (tab switch / fullscreen exit) before automatic submission. */
    public const MAX_VIOLATIONS = 3;
    public const VIOLATION_LABELS = [
        'tab_switch' => 'Switched tab or window',
        'fullscreen_exit' => 'Exited fullscreen',
        'copy_attempt' => 'Blocked copy / shortcut',
    ];

    // ----- Dashboards -----------------------------------------------------------------------

    public function index(): void
    {
        $user = Auth::user();
        if (Access::isAdmin($user)) {
            redirect('/dashboard', ['info' => 'Quizzes are managed by each course\'s teacher.']);
            return;
        }
        $courses = Access::myCourses($user);
        $course = (int) Request::query('course', 0);
        $q = trim((string) Request::query('q', ''));
        $kind = in_array(Request::query('type'), ['quiz', 'exam'], true) ? (string) Request::query('type') : '';
        $ids = $course && isset($courses[$course]) ? [$course] : array_keys($courses);
        $teacher = Access::isTeacher($user);

        $quizQ = LmsQuiz::query('z')
            ->select('z.*', 'c.title AS course_title')
            ->selectSub(LmsQuizQuestion::query('x')->select('COUNT(*)')->whereColumn('x.quiz_id', '=', 'z.id'), 'questions')
            ->selectSub(LmsQuizQuestion::query('x')->selectCoalesce('SUM(marks)', 0, 'total_marks')->whereColumn('x.quiz_id', '=', 'z.id'), 'total_marks')
            ->selectSub(LmsQuizAttempt::query('t')->select('COUNT(*)')->whereColumn('t.quiz_id', '=', 'z.id')->where('t.status', '!=', 'in_progress'), 'attempts')
            ->selectSub(LmsQuizAttempt::query('t')->select('COUNT(*)')->whereColumn('t.quiz_id', '=', 'z.id')->where('t.needs_review', 1), 'to_review')
            ->join('lms_courses c', 'c.id', '=', 'z.course_id')
            ->whereIn('z.course_id', $ids);
        if (!$teacher) {
            $quizQ->where('z.status', 'published');
        }
        $rows = $quizQ->orderBy('z.id', 'DESC')->get();
        $rows = array_values(array_filter($rows, fn ($r) => ($q === '' || stripos($r['title'], $q) !== false) && ($kind === '' || $r['kind'] === $kind)));
        foreach ($rows as &$r) {
            $r['state'] = self::state($r);
        }
        unset($r);

        if ($teacher) {
            $buckets = ['all' => $rows];
            foreach (['draft', 'scheduled', 'open', 'closed'] as $s) {
                $buckets[$s] = array_values(array_filter($rows, fn ($r) => $r['state'] === $s));
            }
            $buckets['review'] = array_values(array_filter($rows, fn ($r) => (int) $r['to_review'] > 0));
            $status = isset($buckets[(string) Request::query('status')]) ? (string) Request::query('status') : 'all';
            View::render('quizzes/teacher-index.php', compact('courses', 'course', 'q', 'kind', 'status', 'buckets') + ['rows' => $buckets[$status]]);
            return;
        }

        $mine = [];
        foreach (LmsQuizAttempt::query()->where('user_id', (int) $user['id'])->orderBy('id', 'DESC')->get() as $a) {
            $mine[(int) $a['quiz_id']][] = $a;
        }
        $buckets = ['available' => [], 'upcoming' => [], 'done' => []];
        foreach ($rows as $r) {
            $attempts = $mine[(int) $r['id']] ?? [];
            $r['my_attempts'] = $attempts;
            $inProgress = (bool) array_filter($attempts, fn ($a) => $a['status'] === 'in_progress');
            $canStart = self::cannotStart($r, count($attempts)) === null;
            $key = match (true) {
                $inProgress || $canStart => 'available',
                $r['state'] === 'scheduled' => 'upcoming',
                default => 'done',
            };
            if ($key !== 'done' || $attempts || $r['state'] === 'closed') {
                $buckets[$key][] = $r;
            }
        }
        $status = isset($buckets[(string) Request::query('status')]) ? (string) Request::query('status') : 'available';
        View::render('quizzes/student-index.php', compact('courses', 'course', 'q', 'kind', 'status', 'buckets'));
    }

    /** draft | scheduled | open | closed */
    public static function state(array $quiz, ?int $now = null): string
    {
        $now ??= time();
        return match (true) {
            $quiz['status'] !== 'published' => 'draft',
            $quiz['opens_at'] && strtotime($quiz['opens_at']) > $now => 'scheduled',
            $quiz['closes_at'] && strtotime($quiz['closes_at']) <= $now => 'closed',
            default => 'open',
        };
    }

    // ----- Create & edit --------------------------------------------------------------------

    public function create(): void
    {
        $courses = Access::teacherCourses(Auth::user());
        if (!$courses) {
            redirect('/courses', ['info' => 'Create a course first, then add quizzes to it.']);
            return;
        }
        View::render('quizzes/create.php', ['courses' => $courses, 'course' => (int) Request::query('course', array_key_first($courses))]);
    }

    public function store(): void
    {
        $course = Access::course((int) Request::input('course_id', 0));
        if (!$course) {
            return;
        }
        $data = $this->validatedSettings('/quizzes/new?course=' . (int) $course['id']);
        if (!$data) {
            return;
        }
        $quizId = LmsQuiz::create($data + ['course_id' => (int) $course['id'], 'status' => 'draft', 'results_published' => 0, 'created_at' => Dt::now()]);
        redirect("/quizzes/{$quizId}/edit", ['success' => 'Draft created. Add questions, then publish.']);
    }

    public function show(string $id): void
    {
        [$course, $quiz] = $this->load($id, 'participate');
        if (!$quiz) {
            return;
        }
        $user = Auth::user();
        if (Access::canManage($user, $course)) {
            redirect("/quizzes/{$quiz['id']}/edit");
            return;
        }
        $this->expireStale((int) $quiz['id'], (int) $user['id']);
        $attempts = LmsQuizAttempt::select(['*'], [['quiz_id', '=', (int) $quiz['id']], ['user_id', '=', (int) $user['id']]], 'id DESC', 50);
        View::render('quizzes/student-show.php', [
            'course' => $course, 'quiz' => $quiz, 'attempts' => $attempts,
            'questionCount' => LmsQuizQuestion::count([['quiz_id', '=', (int) $quiz['id']]]),
            'total' => $this->totalMarks((int) $quiz['id']),
            'why' => $this->completionGateReason($course, $quiz, (int) $user['id']) ?? self::cannotStart($quiz, count($attempts)),
            'open' => array_values(array_filter($attempts, fn ($a) => $a['status'] === 'in_progress'))[0] ?? null,
        ]);
    }

    public function edit(string $id): void
    {
        [$course, $quiz] = $this->load($id);
        if (!$quiz) {
            return;
        }
        $courses = Access::teacherCourses(Auth::user());
        $bank = LmsQuizQuestion::query('x')
            ->select('x.id', 'x.type', 'x.prompt', 'x.marks', 'z.title AS quiz_title')
            ->join('lms_quizzes z', 'z.id', '=', 'x.quiz_id')
            ->whereIn('z.course_id', array_keys($courses))->where('z.id', '!=', (int) $quiz['id'])
            ->orderBy('z.id', 'DESC')->orderBy('x.sort_order')->limit(300)->get();
        View::render('quizzes/edit.php', [
            'course' => $course,
            'quiz' => $quiz,
            'questions' => LmsQuizQuestion::select(['*'], [['quiz_id', '=', (int) $quiz['id']]], 'sort_order ASC, id ASC', 500),
            'attemptCount' => LmsQuizAttempt::count([['quiz_id', '=', (int) $quiz['id']]]),
            'lessons' => LmsLesson::select(['id', 'title'], [['course_id', '=', (int) $course['id']]], 'sort_order ASC, id ASC', 500),
            'bank' => $bank,
            'imported' => $_SESSION['quiz_import_preview'][(int) $quiz['id']] ?? null,
        ]);
    }

    /** Settings form; also used by the editor's autosave (fetch → JSON). */
    public function settings(string $id): void
    {
        [, $quiz] = $this->load($id);
        if (!$quiz) {
            return;
        }
        $ajax = ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch';
        $back = "/quizzes/{$quiz['id']}/edit";
        $data = $this->validatedSettings($back, $ajax);
        if (!$data) {
            return;
        }
        LmsQuiz::update($data, (int) $quiz['id']);
        if ($ajax) {
            header('Content-Type: application/json');
            echo json_encode(['saved' => true]);
            return;
        }
        redirect($back, ['success' => 'Settings saved.']);
    }

    public function addQuestion(string $id): void
    {
        [, $quiz] = $this->load($id);
        if (!$quiz || !$this->editable($quiz)) {
            return;
        }
        $built = self::buildQuestion(...self::questionInput());
        $back = "/quizzes/{$quiz['id']}/edit";
        if (isset($built['error'])) {
            redirect($back . '#add', ['error' => $built['error']]);
            return;
        }
        $this->insertQuestions((int) $quiz['id'], [$built + ['explanation' => trim((string) Request::input('explanation', ''))]]);
        redirect($back . '#add', ['success' => 'Question added.']);
    }

    public function updateQuestion(string $id, string $questionId): void
    {
        [, $quiz] = $this->load($id);
        if (!$quiz || !$this->editable($quiz)) {
            return;
        }
        $back = "/quizzes/{$quiz['id']}/edit";
        $question = LmsQuizQuestion::findByID((int) $questionId);
        if (!$question || (int) $question['quiz_id'] !== (int) $quiz['id']) {
            redirect($back, ['error' => 'Question not found.']);
            return;
        }
        $built = self::buildQuestion(...self::questionInput());
        if (isset($built['error'])) {
            redirect($back . '#q' . (int) $question['id'], ['error' => $built['error']]);
            return;
        }
        LmsQuizQuestion::update($built + ['explanation' => trim((string) Request::input('explanation', ''))], (int) $question['id']);
        redirect($back . '#q' . (int) $question['id'], ['success' => 'Question updated.']);
    }

    public function duplicateQuestion(string $id, string $questionId): void
    {
        [, $quiz] = $this->load($id);
        if (!$quiz || !$this->editable($quiz)) {
            return;
        }
        $question = LmsQuizQuestion::findByID((int) $questionId);
        if ($question && (int) $question['quiz_id'] === (int) $quiz['id']) {
            $this->insertQuestions((int) $quiz['id'], [$this->copyable($question)]);
        }
        redirect("/quizzes/{$quiz['id']}/edit", ['success' => 'Question duplicated at the end.']);
    }

    public function deleteQuestion(string $id, string $questionId): void
    {
        [, $quiz] = $this->load($id);
        if (!$quiz || !$this->editable($quiz)) {
            return;
        }
        $question = LmsQuizQuestion::findByID((int) $questionId);
        if ($question && (int) $question['quiz_id'] === (int) $quiz['id']) {
            LmsQuizQuestion::delete((int) $question['id']);
        }
        redirect("/quizzes/{$quiz['id']}/edit", ['success' => 'Question removed.']);
    }

    /** Drag-and-drop order (fetch, JSON body {order: [ids]}). */
    public function reorder(string $id): void
    {
        header('Content-Type: application/json');
        [, $quiz] = $this->load($id);
        if (!$quiz) {
            return;
        }
        $order = Request::input('order', []);
        $mine = array_map('intval', array_column(LmsQuizQuestion::select(['id'], [['quiz_id', '=', (int) $quiz['id']]], 'id ASC', 500), 'id'));
        foreach (is_array($order) ? array_values($order) : [] as $i => $qid) {
            if (in_array((int) $qid, $mine, true)) {
                LmsQuizQuestion::update(['sort_order' => $i + 1], (int) $qid);
            }
        }
        echo json_encode(['saved' => true]);
    }

    /** Paste-in importer (also how AI output comes back). Step 1 previews, step 2 adds. Nothing is published. */
    public function import(string $id): void
    {
        [, $quiz] = $this->load($id);
        if (!$quiz || !$this->editable($quiz)) {
            return;
        }
        $back = "/quizzes/{$quiz['id']}/edit";
        if (Request::input('step') === 'add') {
            $preview = $_SESSION['quiz_import_preview'][(int) $quiz['id']] ?? null;
            unset($_SESSION['quiz_import_preview'][(int) $quiz['id']]);
            if (!$preview || !$preview['questions']) {
                redirect($back, ['error' => 'Nothing to add. Paste questions and preview them first.']);
                return;
            }
            $this->insertQuestions((int) $quiz['id'], $preview['questions']);
            redirect($back, ['success' => count($preview['questions']) . ' questions added. Review them before publishing.']);
            return;
        }
        if (Request::input('step') === 'cancel') {
            unset($_SESSION['quiz_import_preview'][(int) $quiz['id']]);
            redirect($back);
            return;
        }
        $text = (string) Request::input('text', '');
        $parsed = self::parseQuestions($text);
        $_SESSION['quiz_import_preview'][(int) $quiz['id']] = $parsed + ['text' => mb_substr($text, 0, 50000)];
        redirect($back . '#import', $parsed['questions'] ? ['info' => count($parsed['questions']) . ' questions ready. Check them, then add.'] : ['error' => 'No questions recognised. Check the format.']);
    }

    /** Question bank: copy questions from your other quizzes. */
    public function copyFromBank(string $id): void
    {
        [, $quiz] = $this->load($id);
        if (!$quiz || !$this->editable($quiz)) {
            return;
        }
        $ids = array_map('intval', (array) Request::input('ids', []));
        $allowed = array_keys(Access::teacherCourses(Auth::user()));
        $rows = $ids ? LmsQuizQuestion::query('x')
            ->select('x.*')
            ->join('lms_quizzes z', 'z.id', '=', 'x.quiz_id')
            ->whereIn('z.course_id', $allowed)->whereIn('x.id', $ids)
            ->orderBy('x.quiz_id')->orderBy('x.sort_order')->get() : [];
        $this->insertQuestions((int) $quiz['id'], array_map(fn ($q) => $this->copyable($q), $rows));
        redirect("/quizzes/{$quiz['id']}/edit", ['success' => count($rows) . ' questions copied from your bank.']);
    }

    /** Lesson text for the "generate questions" AI prompt (teacher only, same course). */
    public function lessonSource(string $id, string $lessonId): void
    {
        header('Content-Type: application/json');
        [$course, $quiz] = $this->load($id);
        if (!$quiz) {
            return;
        }
        $lesson = LmsLesson::findByID((int) $lessonId);
        if (!$lesson || (int) $lesson['course_id'] !== (int) $course['id']) {
            http_response_code(404);
            echo json_encode(['error' => 'Lesson not found']);
            return;
        }
        $md = (string) ($lesson['content_md'] ?? '');
        echo json_encode(['title' => $lesson['title'], 'text' => mb_substr(preg_replace("/\n{3,}/", "\n\n", $md), 0, 6000)]);
    }

    public function publish(string $id): void
    {
        [$course, $quiz] = $this->load($id);
        if (!$quiz) {
            return;
        }
        $back = "/quizzes/{$quiz['id']}/edit";
        if (LmsQuizQuestion::count([['quiz_id', '=', (int) $quiz['id']]]) === 0) {
            redirect($back, ['error' => 'Add at least one question before publishing.']);
            return;
        }
        if ($quiz['status'] !== 'published') {
            LmsQuiz::update(['status' => 'published'], (int) $quiz['id']);
            $when = $quiz['opens_at'] ? ' Opens ' . Dt::show($quiz['opens_at']) . '.' : '';
            Notify::course((int) $course['id'], 'New ' . ($quiz['kind'] === 'exam' ? 'exam' : 'quiz') . ' in ' . $course['title'] . ': "' . $quiz['title'] . '".' . $when, "/quizzes/{$quiz['id']}");
        }
        redirect($back, ['success' => 'Published to students.']);
    }

    public function duplicate(string $id): void
    {
        [, $quiz] = $this->load($id);
        if (!$quiz) {
            return;
        }
        $copy = array_intersect_key($quiz, array_flip(['course_id', 'description', 'kind', 'time_limit', 'pass_marks', 'max_attempts', 'shuffle_questions', 'shuffle_options', 'negative_marks', 'require_fullscreen', 'block_tab_switch', 'block_copy', 'max_violations']));
        $newId = LmsQuiz::create($copy + ['title' => mb_substr($quiz['title'] . ' (copy)', 0, 200), 'status' => 'draft', 'results_published' => 0, 'created_at' => Dt::now()]);
        $this->insertQuestions($newId, array_map(fn ($q) => $this->copyable($q), LmsQuizQuestion::select(['*'], [['quiz_id', '=', (int) $quiz['id']]], 'sort_order ASC, id ASC', 500)));
        redirect("/quizzes/{$newId}/edit", ['success' => 'Copied as a draft. Set the dates, then publish.']);
    }

    public function destroy(string $id): void
    {
        [, $quiz] = $this->load($id);
        if (!$quiz) {
            return;
        }
        LmsCourse::query()->where('completion_quiz_id', (int) $quiz['id'])->update(['completion_quiz_id' => null]);
        LmsQuizAttempt::query()->where('quiz_id', (int) $quiz['id'])->delete();
        LmsQuizQuestion::query()->where('quiz_id', (int) $quiz['id'])->delete();
        LmsQuiz::delete((int) $quiz['id']);
        redirect('/quizzes', ['success' => 'Deleted.']);
    }

    /** Teacher: see it exactly as a student would, without starting an attempt. */
    public function preview(string $id): void
    {
        [$course, $quiz] = $this->load($id);
        if (!$quiz) {
            return;
        }
        $questions = LmsQuizQuestion::select(['id', 'type', 'prompt', 'options_json', 'marks'], [['quiz_id', '=', (int) $quiz['id']]], 'sort_order ASC, id ASC', 500);
        View::render('quizzes/take.php', [
            'course' => $course, 'quiz' => $quiz, 'attempt' => null, 'questions' => $questions, 'optionOrder' => [],
            'answers' => [], 'remaining' => (int) $quiz['time_limit'] > 0 ? (int) $quiz['time_limit'] * 60 : null, 'preview' => true,
        ]);
    }

    // ----- Question building ----------------------------------------------------------------

    /**
     * Question builder fields → buildQuestion() arguments.
     * Structured form: opt[] (option texts), correct[] (indexes of correct options), accept[] (accepted answers).
     * The plain "options"/"answer" text form (one per line, * marks correct) still works.
     */
    public static function questionInput(?array $in = null): array
    {
        $in ??= ['type' => Request::input('type'), 'prompt' => Request::input('prompt'), 'opt' => Request::input('opt'), 'correct' => Request::input('correct'),
            'accept' => Request::input('accept'), 'options' => Request::input('options'), 'answer' => Request::input('answer'), 'marks' => Request::input('marks')];
        $options = (string) ($in['options'] ?? '');
        $answer = is_array($in['answer'] ?? null) ? '' : (string) ($in['answer'] ?? '');
        if (is_array($in['opt'] ?? null)) {
            $correct = array_map('strval', (array) ($in['correct'] ?? []));
            $lines = [];
            foreach ($in['opt'] as $i => $text) {
                $text = trim(str_replace(["\r", "\n"], ' ', (string) $text));
                if ($text !== '') {
                    $lines[] = (in_array((string) $i, $correct, true) ? '*' : '') . ltrim($text, '*');
                }
            }
            $options = implode("\n", $lines);
        }
        if (is_array($in['accept'] ?? null)) {
            $answer = implode("\n", array_map(fn ($v) => trim((string) $v), $in['accept']));
        }
        return [(string) ($in['type'] ?? ''), trim((string) ($in['prompt'] ?? '')), $options, $answer, (int) ($in['marks'] ?? 1)];
    }

    /**
     * Validate teacher input into a question row.
     * mcq/multi: one option per line, correct ones start with "*". tf: "true"/"false".
     * short/fill: accepted answers, one per line or separated by "|". long: no key.
     */
    public static function buildQuestion(string $type, string $prompt, string $optionsText, string $answerText, int $marks): array
    {
        if (!isset(self::TYPES[$type])) {
            return ['error' => 'Choose a question type.'];
        }
        if ($prompt === '') {
            return ['error' => 'Write the question.'];
        }
        if ($marks < 1 || $marks > 100) {
            return ['error' => 'Marks must be between 1 and 100.'];
        }
        $options = null;
        $answer = null;
        if ($type === 'mcq' || $type === 'multi') {
            $lines = array_values(array_filter(array_map('trim', preg_split('/\R/', $optionsText)), 'strlen'));
            $correct = [];
            $options = [];
            foreach ($lines as $i => $line) {
                if (str_starts_with($line, '*')) {
                    $correct[] = $i;
                    $line = ltrim(substr($line, 1));
                }
                $options[] = $line;
            }
            if (count($options) < 2) {
                return ['error' => 'Add at least two options, one per line.'];
            }
            if ($type === 'mcq' && count($correct) !== 1) {
                return ['error' => 'Mark exactly one correct option with * at the start of the line.'];
            }
            if ($type === 'multi' && count($correct) < 1) {
                return ['error' => 'Mark the correct options with * at the start of the line.'];
            }
            $answer = $correct;
        } elseif ($type === 'tf') {
            $answerText = strtolower(trim($answerText));
            if (!in_array($answerText, ['true', 'false'], true)) {
                return ['error' => 'Choose whether the statement is true or false.'];
            }
            $answer = $answerText;
        } elseif ($type === 'short' || $type === 'fill') {
            $answer = array_values(array_filter(array_map('trim', preg_split('/\R|\|/', $answerText)), 'strlen'));
            if (!$answer) {
                return ['error' => 'Give the expected answer.'];
            }
        }
        return [
            'type' => $type,
            'prompt' => $prompt,
            'options_json' => $options === null ? null : json_encode($options),
            'answer_json' => $answer === null ? null : json_encode($answer),
            'marks' => $marks,
        ];
    }

    /**
     * Parse pasted questions (hand-written or from an AI) into question rows.
     *
     *   Q: Which verb creates a resource? [2]
     *   - GET
     *   * POST
     *   Explanation: POST sends new data.
     *
     *   Q: PHP 8 has enums.
     *   Answer: true
     *
     *   Q: Laravel's ORM is called ___
     *   Answer: Eloquent | Eloquent ORM
     *
     *   Q: Explain middleware. [5]
     *   Type: written
     *
     * Also understands "1." numbering, "- [x] option", and "Answer: B" for lettered options.
     * @return array{questions: array, errors: string[]}
     */
    public static function parseQuestions(string $text): array
    {
        $blocks = [];
        foreach (preg_split('/\R/', $text) as $line) {
            if (preg_match('/^\s*(?:\*\*)?(?:Q(?:uestion)?\s*\d*\s*[:.)]|\d+\s*[.)])\s*(?:\*\*)?\s*(.+)$/i', $line, $m)) {
                $blocks[] = ['prompt' => [trim($m[1], " *")], 'options' => [], 'answer' => null, 'explanation' => '', 'marks' => 1, 'written' => false];
                continue;
            }
            if (!$blocks || trim($line) === '') {
                continue;
            }
            $b = &$blocks[count($blocks) - 1];
            $t = trim($line);
            if (preg_match('/^(?:correct\s+)?answers?\s*[:=]\s*(.+)$/i', $t, $m)) {
                $b['answer'] = trim($m[1], " *");
            } elseif (preg_match('/^explanation\s*:\s*(.+)$/i', $t, $m)) {
                $b['explanation'] = trim($m[1]);
            } elseif (preg_match('/^marks?\s*:\s*(\d+)/i', $t, $m)) {
                $b['marks'] = (int) $m[1];
            } elseif (preg_match('/^type\s*:\s*(written|long|essay)\b/i', $t) || preg_match('/^\(?(written|essay)( answer)?\)?$/i', $t)) {
                $b['written'] = true;
            } elseif (preg_match('/^(?:[-*•]|[A-Ha-h][.)])\s*(?:\[( |x|X)\]\s*)?(.+)$/u', $t, $m)) {
                $isStar = str_starts_with($t, '*') || strtolower($m[1]) === 'x';
                $b['options'][] = ['text' => trim(preg_replace('/\s*\((?:correct|✓)\)\s*$/i', '', $m[2], -1, $flag)), 'correct' => $isStar || $flag > 0];
            } elseif (!$b['options'] && $b['answer'] === null) {
                $b['prompt'][] = $t;
            }
            unset($b);
        }

        $questions = [];
        $errors = [];
        foreach ($blocks as $i => $b) {
            $prompt = trim(implode("\n", $b['prompt']));
            if (preg_match('/\s*[\[(](\d+)\s*(?:marks?|pts?|points?)?[\])]\s*$/i', $prompt, $m)) {
                $b['marks'] = (int) $m[1];
                $prompt = trim(substr($prompt, 0, -strlen($m[0])));
            }
            $prompt = trim($prompt, " *\t"); // markdown bold from AI output
            if ($b['options']) {
                if ($b['answer'] !== null) { // "Answer: B" or "Answer: POST"
                    foreach (preg_split('/\s*[,&]\s*|\s+and\s+/i', $b['answer']) as $ans) {
                        foreach ($b['options'] as $oi => $o) {
                            $letter = chr(65 + $oi);
                            if (strcasecmp(trim($ans, ' .)'), $letter) === 0 || strcasecmp(trim($ans), $o['text']) === 0) {
                                $b['options'][$oi]['correct'] = true;
                            }
                        }
                    }
                }
                $correct = count(array_filter($b['options'], fn ($o) => $o['correct']));
                $type = $correct > 1 ? 'multi' : 'mcq';
                $optText = implode("\n", array_map(fn ($o) => ($o['correct'] ? '*' : '') . $o['text'], $b['options']));
                $built = self::buildQuestion($type, $prompt, $optText, '', max(1, $b['marks']));
            } elseif ($b['answer'] !== null && in_array(strtolower(trim($b['answer'], ' .')), ['true', 'false'], true)) {
                $built = self::buildQuestion('tf', $prompt, '', strtolower(trim($b['answer'], ' .')), max(1, $b['marks']));
            } elseif ($b['answer'] !== null && !$b['written']) {
                $built = self::buildQuestion(str_contains($prompt, '___') ? 'fill' : 'short', $prompt, '', $b['answer'], max(1, $b['marks']));
            } else {
                $built = self::buildQuestion('long', $prompt, '', '', max(1, $b['marks']));
            }
            if (isset($built['error'])) {
                $errors[] = 'Question ' . ($i + 1) . ': ' . $built['error'];
            } else {
                $questions[] = $built + ['explanation' => $b['explanation']];
            }
        }
        return ['questions' => $questions, 'errors' => $errors];
    }

    // ----- Taking ---------------------------------------------------------------------------

    public function start(string $id): void
    {
        [$course, $quiz] = $this->load($id, 'participate');
        if (!$quiz) {
            return;
        }
        $back = "/quizzes/{$quiz['id']}";
        $uid = (int) Auth::user()['id'];
        if (!Access::isEnrolled($uid, (int) $course['id'])) {
            redirect($back, ['error' => 'Only enrolled students can take this.']);
            return;
        }
        $this->expireStale((int) $quiz['id'], $uid);
        $open = LmsQuizAttempt::findOne(['quiz_id' => (int) $quiz['id'], 'user_id' => $uid, 'status' => 'in_progress']);
        if ($open) {
            redirect("/quizzes/{$quiz['id']}/attempts/{$open['id']}");
            return;
        }
        $reason = $this->completionGateReason($course, $quiz, $uid)
            ?? self::cannotStart($quiz, LmsQuizAttempt::count([['quiz_id', '=', (int) $quiz['id']], ['user_id', '=', $uid]]));
        if ($reason) {
            redirect($back, ['error' => $reason]);
            return;
        }
        $questions = LmsQuizQuestion::select(['id', 'options_json'], [['quiz_id', '=', (int) $quiz['id']]], 'sort_order ASC, id ASC', 500);
        $ids = array_map(fn ($q) => (int) $q['id'], $questions);
        if ((int) $quiz['shuffle_questions']) {
            shuffle($ids);
        }
        $optionOrder = [];
        foreach ($questions as $q) {
            if ($q['options_json']) {
                $order = array_keys(json_decode($q['options_json'], true));
                if ((int) $quiz['shuffle_options']) {
                    shuffle($order);
                }
                $optionOrder[(int) $q['id']] = $order;
            }
        }
        $attemptId = LmsQuizAttempt::create([
            'quiz_id' => (int) $quiz['id'], 'user_id' => $uid, 'started_at' => Dt::now(),
            'deadline_at' => self::deadline($quiz, time()),
            'order_json' => json_encode(['questions' => $ids, 'options' => $optionOrder]),
            'answers_json' => '{}', 'status' => 'in_progress',
        ]);
        redirect("/quizzes/{$quiz['id']}/attempts/{$attemptId}");
    }

    /** If a quiz is set as the course's completion quiz, students must finish 100% of lessons first. */
    private function completionGateReason(array $course, array $quiz, int $userId): ?string
    {
        if ((int) ($course['completion_quiz_id'] ?? 0) !== (int) $quiz['id']) {
            return null;
        }
        $p = GuestProgress::userCompletedCourse($userId, (int) $course['id']);
        if ($p['complete']) {
            return null;
        }
        return "Complete 100% of \"{$course['title']}\" ({$p['done']}/{$p['total']} lessons done) to unlock this quiz.";
    }

    /** Why a student cannot start now, or null. */
    public static function cannotStart(array $quiz, int $attemptsUsed, ?int $now = null): ?string
    {
        $now ??= time();
        return match (true) {
            $quiz['status'] !== 'published' => 'This is not available yet.',
            $quiz['opens_at'] && strtotime($quiz['opens_at']) > $now => 'Opens ' . Dt::show($quiz['opens_at']) . '.',
            $quiz['closes_at'] && strtotime($quiz['closes_at']) <= $now => 'This has closed.',
            (int) $quiz['max_attempts'] > 0 && $attemptsUsed >= (int) $quiz['max_attempts'] => 'You have used all your attempts.',
            default => null,
        };
    }

    /** Attempt deadline: the time limit or the closing time, whichever comes first (null = untimed). */
    public static function deadline(array $quiz, int $startTs): ?string
    {
        $ends = [];
        if ((int) $quiz['time_limit'] > 0) {
            $ends[] = $startTs + (int) $quiz['time_limit'] * 60;
        }
        if ($quiz['closes_at']) {
            $ends[] = strtotime($quiz['closes_at']);
        }
        return $ends ? date('Y-m-d H:i:s', min($ends)) : null;
    }

    public function take(string $id, string $attemptId): void
    {
        [$course, $quiz, $attempt] = $this->ownAttempt($id, $attemptId);
        if (!$attempt) {
            return;
        }
        if ($attempt['status'] !== 'in_progress') {
            redirect("/quizzes/{$quiz['id']}/attempts/{$attempt['id']}/result");
            return;
        }
        $maxV = (int) ($quiz['max_violations'] ?? self::MAX_VIOLATIONS);
        if ($maxV > 0 && (int) ($attempt['violations_count'] ?? 0) >= $maxV) {
            $this->finalize($quiz, $attempt, json_decode($attempt['answers_json'] ?: '{}', true) ?: [], 'submitted');
            redirect("/quizzes/{$quiz['id']}/attempts/{$attempt['id']}/result", ['warning' => 'Quiz auto-submitted after exceeding exam protocol violations.']);
            return;
        }
        $order = json_decode($attempt['order_json'], true);
        $byId = [];
        foreach (LmsQuizQuestion::select(['id', 'type', 'prompt', 'options_json', 'marks'], [['quiz_id', '=', (int) $quiz['id']]], 'id ASC', 500) as $q) {
            $byId[(int) $q['id']] = $q; // answer keys are never loaded into the page
        }
        View::render('quizzes/take.php', [
            'course' => $course, 'quiz' => $quiz, 'attempt' => $attempt,
            'questions' => array_values(array_filter(array_map(fn ($qid) => $byId[$qid] ?? null, $order['questions']))),
            'optionOrder' => $order['options'],
            'answers' => json_decode($attempt['answers_json'] ?: '{}', true),
            'remaining' => $attempt['deadline_at'] ? max(0, strtotime($attempt['deadline_at']) - time()) : null,
            'requireFullscreen' => (int) ($quiz['require_fullscreen'] ?? 1) === 1,
            'blockTabSwitch' => (int) ($quiz['block_tab_switch'] ?? 1) === 1,
            'blockCopy' => (int) ($quiz['block_copy'] ?? 1) === 1,
            'maxViolations' => (int) ($quiz['max_violations'] ?? self::MAX_VIOLATIONS),
            'preview' => false,
        ]);
    }

    /** Record a proctoring violation (tab switch, fullscreen exit, copy attempt) on an active attempt. */
    public function recordViolation(string $id, string $attemptId): void
    {
        header('Content-Type: application/json');
        [, $quiz, $attempt] = $this->ownAttempt($id, $attemptId);
        if (!$attempt || $attempt['status'] !== 'in_progress') {
            http_response_code(409);
            echo json_encode(['recorded' => false]);
            return;
        }
        $type = (string) Request::input('type', 'tab_switch');
        if (!isset(self::VIOLATION_LABELS[$type])) {
            $type = 'tab_switch';
        }
        $enabled = match ($type) {
            'fullscreen_exit' => (int) ($quiz['require_fullscreen'] ?? 1) === 1,
            'tab_switch' => (int) ($quiz['block_tab_switch'] ?? 1) === 1,
            'copy_attempt' => (int) ($quiz['block_copy'] ?? 1) === 1,
            default => false,
        };
        $max = (int) ($quiz['max_violations'] ?? self::MAX_VIOLATIONS);
        $strikes = (int) ($attempt['violations_count'] ?? 0);
        if (!$enabled) {
            echo json_encode(['recorded' => false, 'count' => $strikes, 'max' => $max, 'auto_submit' => false]);
            return;
        }

        $log = json_decode((string) ($attempt['violations_json'] ?? '[]'), true);
        if (!is_array($log)) {
            $log = [];
        }
        $log[] = ['type' => $type, 'at' => Dt::now()];
        $strikes++;
        LmsQuizAttempt::update([
            'violations_count' => $strikes,
            'violations_json' => json_encode(array_slice($log, -50)),
        ], (int) $attempt['id']);

        $autoSubmit = $max > 0 && $strikes >= $max;
        if ($autoSubmit) {
            // Enforce violation limit server-side so blocking client JS cannot bypass auto-submit.
            $savedAnswers = json_decode((string) ($attempt['answers_json'] ?: '{}'), true);
            $this->finalize($quiz, $attempt, is_array($savedAnswers) ? $savedAnswers : [], 'submitted');
        }

        echo json_encode([
            'recorded' => true,
            'count' => $strikes,
            'max' => $max,
            'auto_submit' => $autoSubmit,
        ]);
    }

    /** Autosave so work survives a closed tab or an expired timer. */
    public function save(string $id, string $attemptId): void
    {
        header('Content-Type: application/json');
        [, $quiz, $attempt] = $this->ownAttempt($id, $attemptId);
        $maxV = $quiz ? (int) ($quiz['max_violations'] ?? self::MAX_VIOLATIONS) : 0;
        $exceeded = $attempt && $maxV > 0 && (int) ($attempt['violations_count'] ?? 0) >= $maxV;
        if (!$attempt || !$this->inTime($attempt) || $exceeded) {
            http_response_code(409);
            echo json_encode(['saved' => false]);
            return;
        }
        LmsQuizAttempt::update(['answers_json' => json_encode($this->cleanAnswers((int) $quiz['id'], Request::input('answers', [])))], (int) $attempt['id']);
        echo json_encode(['saved' => true]);
    }

    public function submit(string $id, string $attemptId): void
    {
        [, $quiz, $attempt] = $this->ownAttempt($id, $attemptId);
        if (!$attempt) {
            return;
        }
        $result = "/quizzes/{$quiz['id']}/attempts/{$attempt['id']}/result";
        if ($attempt['status'] !== 'in_progress') {
            redirect($result, ['info' => 'This attempt was already submitted.']);
            return;
        }
        $inTime = $this->inTime($attempt);
        $answers = $inTime ? Request::input('answers', []) : json_decode($attempt['answers_json'] ?: '{}', true);
        $autoProctor = Request::input('proctor_auto_submit') === '1';
        $this->finalize($quiz, $attempt, is_array($answers) ? $answers : [], $inTime ? 'submitted' : 'expired');
        $flash = match (true) {
            $autoProctor => ['warning' => 'Quiz auto-submitted after exceeding exam protocol violations.'],
            $inTime => ['success' => 'Submitted.'],
            default => ['warning' => 'Time was up, so only answers saved before the deadline were kept.'],
        };
        redirect($result, $flash);
    }

    public function result(string $id, string $attemptId): void
    {
        [$course, $quiz, $attempt] = $this->ownAttempt($id, $attemptId);
        if (!$attempt) {
            return;
        }
        $published = (int) $quiz['results_published'] === 1;
        $used = LmsQuizAttempt::count([['quiz_id', '=', (int) $quiz['id']], ['user_id', '=', (int) $attempt['user_id']]]);
        // Only reveal the answer key once the quiz is closed or this student has no attempts remaining.
        $showKey = $published && self::cannotStart($quiz, $used) !== null;
        View::render('quizzes/result.php', [
            'course' => $course, 'quiz' => $quiz, 'attempt' => $attempt, 'published' => $published,
            'showKey' => $showKey,
            'questions' => $published ? LmsQuizQuestion::select(['*'], [['quiz_id', '=', (int) $quiz['id']]], 'sort_order ASC, id ASC', 500) : [],
            'total' => $this->totalMarks((int) $quiz['id']),
        ]);
    }

    // ----- Results & grading ----------------------------------------------------------------

    public function results(string $id): void
    {
        [$course, $quiz] = $this->load($id);
        if (!$quiz) {
            return;
        }
        foreach (Access::students((int) $course['id']) as $st) {
            $this->expireStale((int) $quiz['id'], (int) $st['id']);
        }
        View::render('quizzes/results.php', [
            'course' => $course, 'quiz' => $quiz,
            'attempts' => LmsQuizAttempt::query('a')
                ->select('a.*', 'u.name', 'u.email')
                ->join('users u', 'u.id', '=', 'a.user_id')
                ->where('a.quiz_id', (int) $quiz['id'])
                ->orderBy('u.name')->orderBy('a.id')->get(),
            'questions' => LmsQuizQuestion::select(['*'], [['quiz_id', '=', (int) $quiz['id']]], 'sort_order ASC, id ASC', 500),
            'total' => $this->totalMarks((int) $quiz['id']),
            'enrolled' => count(Access::students((int) $course['id'])),
        ]);
    }

    /** One student's attempt, every answer, with marks boxes for teacher-marked questions. */
    public function review(string $id, string $attemptId): void
    {
        [$course, $quiz] = $this->load($id);
        if (!$quiz) {
            return;
        }
        $attempt = LmsQuizAttempt::findByID((int) $attemptId);
        if (!$attempt || (int) $attempt['quiz_id'] !== (int) $quiz['id'] || $attempt['status'] === 'in_progress') {
            redirect("/quizzes/{$quiz['id']}/results", ['error' => 'Attempt not found or still in progress.']);
            return;
        }
        $student = Users::query()->select('id', 'name', 'email')->where('id', (int) $attempt['user_id'])->first() ?? ['name' => 'Student', 'email' => ''];
        View::render('quizzes/review.php', [
            'course' => $course, 'quiz' => $quiz, 'attempt' => $attempt, 'student' => $student,
            'questions' => LmsQuizQuestion::select(['*'], [['quiz_id', '=', (int) $quiz['id']]], 'sort_order ASC, id ASC', 500),
            'total' => $this->totalMarks((int) $quiz['id']),
            'roster' => self::reviewRoster((int) $quiz['id']),
        ]);
    }

    /** Submitted attempts in marking order (by student name). */
    private static function reviewRoster(int $quizId): array
    {
        return LmsQuizAttempt::query('a')->select('a.id', 'a.score', 'a.needs_review', 'a.status', 'u.name')
            ->join('users u', 'u.id', '=', 'a.user_id')
            ->where('a.quiz_id', $quizId)->where('a.status', '!=', 'in_progress')
            ->orderBy('u.name')->orderBy('a.id')->get();
    }

    public function gradeAttempt(string $id, string $attemptId): void
    {
        [, $quiz] = $this->load($id);
        if (!$quiz) {
            return;
        }
        $back = "/quizzes/{$quiz['id']}/results";
        $attempt = LmsQuizAttempt::findByID((int) $attemptId);
        if (!$attempt || (int) $attempt['quiz_id'] !== (int) $quiz['id'] || $attempt['status'] === 'in_progress') {
            redirect($back, ['error' => 'Attempt not found or still in progress.']);
            return;
        }
        $questions = LmsQuizQuestion::select(['*'], [['quiz_id', '=', (int) $quiz['id']]], 'id ASC', 500);
        $in = (array) Request::input('manual', []);
        $manual = [];
        foreach ($questions as $q) {
            if (!in_array($q['type'], self::AUTO, true) && isset($in[$q['id']]) && $in[$q['id']] !== '') {
                $manual[(int) $q['id']] = max(0, min((float) $q['marks'], (float) $in[$q['id']]));
            }
        }
        [$score, $needsReview] = self::score($questions, json_decode($attempt['answers_json'] ?: '{}', true), $manual, (float) $quiz['negative_marks']);
        LmsQuizAttempt::update(['manual_json' => json_encode($manual, JSON_FORCE_OBJECT), 'score' => $score, 'needs_review' => $needsReview ? 1 : 0], (int) $attempt['id']);
        $here = "/quizzes/{$quiz['id']}/attempts/{$attempt['id']}/review";
        if (Request::input('then') === 'next') {
            $roster = self::reviewRoster((int) $quiz['id']);
            $pos = array_search((int) $attempt['id'], array_map('intval', array_column($roster, 'id')), true);
            // Next attempt after this one that still needs marking, wrapping round; else the results list.
            foreach (array_merge(array_slice($roster, $pos + 1), array_slice($roster, 0, $pos)) as $r) {
                if ((int) $r['needs_review']) {
                    redirect("/quizzes/{$quiz['id']}/attempts/{$r['id']}/review", ['success' => 'Marks saved for ' . $score . ' / ' . $this->totalMarks((int) $quiz['id']) . '.']);
                    return;
                }
            }
            redirect($back, ['success' => 'Marks saved. Every attempt is marked.']);
            return;
        }
        redirect($here, ['success' => 'Marks saved.']);
    }

    public function publishResults(string $id): void
    {
        [, $quiz] = $this->load($id);
        if (!$quiz) {
            return;
        }
        LmsQuiz::update(['results_published' => 1], (int) $quiz['id']);
        foreach (array_unique(array_column(LmsQuizAttempt::select(['user_id'], [['quiz_id', '=', (int) $quiz['id']]], 'id ASC', 5000), 'user_id')) as $uid) {
            Notify::user((int) $uid, 'Results for "' . $quiz['title'] . '" are available.', "/quizzes/{$quiz['id']}");
        }
        redirect("/quizzes/{$quiz['id']}/results", ['success' => 'Results published to students.']);
    }

    // ----- Scoring --------------------------------------------------------------------------

    /** Points for one answer, or null for teacher-graded questions. */
    public static function autoScore(array $q, mixed $answer): ?float
    {
        $key = json_decode((string) $q['answer_json'], true);
        $ok = match ($q['type']) {
            'mcq' => is_scalar($answer) && $answer !== '' && (int) $answer === (int) $key[0],
            'multi' => is_array($answer) && self::sameSet(array_map('intval', $answer), $key),
            'tf' => $answer === $key,
            default => null,
        };
        return $ok === null ? null : ($ok ? (float) $q['marks'] : 0.0);
    }

    /**
     * [total score, needs teacher review]. A wrong (not blank) objective answer loses $negative marks.
     * The total never goes below zero.
     */
    public static function score(array $questions, array $answers, array $manual = [], float $negative = 0.0): array
    {
        $score = 0.0;
        $review = false;
        foreach ($questions as $q) {
            $given = $answers[$q['id']] ?? null;
            $auto = self::autoScore($q, $given);
            if ($auto !== null) {
                $blank = $given === null || $given === '' || $given === [];
                $score += $auto > 0 || $blank ? $auto : -$negative;
            } elseif (isset($manual[(int) $q['id']])) {
                $score += (float) $manual[(int) $q['id']];
            } elseif (trim((string) ($given ?? '')) !== '') {
                $review = true;
            }
        }
        return [max(0.0, round($score, 2)), $review];
    }

    private static function sameSet(array $a, array $b): bool
    {
        sort($a);
        sort($b);
        return $a === array_map('intval', $b);
    }

    // ----- Internals ------------------------------------------------------------------------

    private function insertQuestions(int $quizId, array $rows): void
    {
        $n = LmsQuizQuestion::count([['quiz_id', '=', $quizId]]);
        foreach ($rows as $row) {
            LmsQuizQuestion::create($row + ['quiz_id' => $quizId, 'sort_order' => ++$n]);
        }
    }

    private function copyable(array $q): array
    {
        return array_intersect_key($q, array_flip(['type', 'prompt', 'options_json', 'answer_json', 'marks', 'explanation']));
    }

    /** Questions lock once any student has started, so grading stays fair. */
    private function editable(array $quiz): bool
    {
        if (LmsQuizAttempt::count([['quiz_id', '=', (int) $quiz['id']]]) > 0) {
            redirect("/quizzes/{$quiz['id']}/edit", ['error' => 'Students have already started this, so questions are locked.']);
            return false;
        }
        return true;
    }

    private function inTime(array $attempt): bool
    {
        return $attempt['status'] === 'in_progress'
            && (!$attempt['deadline_at'] || time() <= strtotime($attempt['deadline_at']) + self::GRACE_SECONDS);
    }

    private function cleanAnswers(int $quizId, mixed $raw): array
    {
        $clean = [];
        foreach (LmsQuizQuestion::select(['id'], [['quiz_id', '=', $quizId]], 'id ASC', 500) as $q) {
            $v = is_array($raw) ? ($raw[$q['id']] ?? null) : null;
            if ($v !== null) {
                $clean[(int) $q['id']] = is_array($v) ? array_values(array_map('strval', $v)) : mb_substr((string) $v, 0, 10000);
            }
        }
        return $clean;
    }

    private function finalize(array $quiz, array $attempt, array $answers, string $status): void
    {
        $clean = $this->cleanAnswers((int) $quiz['id'], $answers);
        [$score, $review] = self::score(LmsQuizQuestion::select(['*'], [['quiz_id', '=', (int) $quiz['id']]], 'id ASC', 500), $clean, [], (float) $quiz['negative_marks']);
        LmsQuizAttempt::update([
            'answers_json' => json_encode($clean), 'submitted_at' => Dt::now(),
            'score' => $score, 'needs_review' => $review ? 1 : 0, 'status' => $status,
        ], (int) $attempt['id']);
    }

    /** Close attempts whose deadline (plus grace) passed without a submit, e.g. the browser was closed. */
    private function expireStale(int $quizId, int $userId): void
    {
        $quiz = LmsQuiz::findByID($quizId);
        foreach (LmsQuizAttempt::select(['*'], [['quiz_id', '=', $quizId], ['user_id', '=', $userId], ['status', '=', 'in_progress']], 'id ASC', 10) as $a) {
            if ($a['deadline_at'] && strtotime($a['deadline_at']) + self::GRACE_SECONDS < time()) {
                $this->finalize($quiz, $a, json_decode($a['answers_json'] ?: '{}', true), 'expired');
            }
        }
    }

    private function totalMarks(int $quizId): int
    {
        return (int) LmsQuizQuestion::query()->where('quiz_id', $quizId)->sum('marks');
    }

    /** [course, quiz] the user may use. Students only see published quizzes. */
    private function load(string $id, string $mode = 'manage'): array
    {
        $quiz = LmsQuiz::findByID((int) $id);
        if (!$quiz) {
            redirect('/quizzes', ['error' => 'Quiz not found.']);
            return [null, null];
        }
        $course = Access::course((int) $quiz['course_id'], $mode);
        if (!$course) {
            return [null, null];
        }
        if ($quiz['status'] !== 'published' && !Access::canManage(Auth::user(), $course)) {
            redirect('/quizzes', ['error' => 'Quiz not found.']);
            return [$course, null];
        }
        return [$course, $quiz];
    }

    /** An attempt that belongs to the signed-in student. */
    private function ownAttempt(string $id, string $attemptId): array
    {
        [$course, $quiz] = $this->load($id, 'participate');
        if (!$quiz) {
            return [null, null, null];
        }
        $attempt = LmsQuizAttempt::findByID((int) $attemptId);
        if (!$attempt || (int) $attempt['quiz_id'] !== (int) $quiz['id'] || (int) $attempt['user_id'] !== (int) Auth::user()['id']) {
            redirect('/quizzes', ['error' => 'Attempt not found.']);
            return [$course, $quiz, null];
        }
        if ($attempt['status'] === 'in_progress') {
            $this->expireStale((int) $quiz['id'], (int) $attempt['user_id']);
            $attempt = LmsQuizAttempt::findByID((int) $attempt['id']);
        }
        return [$course, $quiz, $attempt];
    }

    private function validatedSettings(string $back, bool $ajax = false): ?array
    {
        $title = trim((string) Request::input('title', ''));
        $opens = Dt::fromInput(Request::input('opens_at'));
        $closes = Dt::fromInput(Request::input('closes_at'));
        $limit = (int) Request::input('time_limit', 0);
        $attempts = (int) Request::input('max_attempts', 1);
        $negative = (float) Request::input('negative_marks', 0);
        $maxViolations = (int) Request::input('max_violations', self::MAX_VIOLATIONS);
        $error = match (true) {
            $title === '' || mb_strlen($title) > 200 => 'Give it a title (up to 200 characters).',
            $opens && $closes && strtotime($closes) <= strtotime($opens) => 'The closing time must be after the opening time.',
            $limit < 0 || $limit > 600 => 'Duration must be 0 (untimed) to 600 minutes.',
            $attempts < 0 || $attempts > 20 => 'Attempts must be 0 (unlimited) to 20.',
            $negative < 0 || $negative > 100 => 'Negative marks must be 0 to 100.',
            $maxViolations < 0 || $maxViolations > 20 => 'Violation limit must be 0 (log only) to 20.',
            default => null,
        };
        if ($error) {
            if ($ajax) {
                http_response_code(422);
                header('Content-Type: application/json');
                echo json_encode(['saved' => false, 'error' => $error]);
            } else {
                redirect($back, ['error' => $error]);
            }
            return null;
        }
        return [
            'title' => $title,
            'description' => trim((string) Request::input('description', '')),
            'kind' => Request::input('kind') === 'exam' ? 'exam' : 'quiz',
            'opens_at' => $opens,
            'closes_at' => $closes,
            'time_limit' => $limit,
            'pass_marks' => max(0, (int) Request::input('pass_marks', 0)),
            'max_attempts' => $attempts,
            'shuffle_questions' => Request::input('shuffle_questions') ? 1 : 0,
            'shuffle_options' => Request::input('shuffle_options') ? 1 : 0,
            'negative_marks' => round($negative, 2),
            'require_fullscreen' => Request::input('require_fullscreen') ? 1 : 0,
            'block_tab_switch' => Request::input('block_tab_switch') ? 1 : 0,
            'block_copy' => Request::input('block_copy') ? 1 : 0,
            'max_violations' => $maxViolations,
        ];
    }
}
