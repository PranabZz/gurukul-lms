<?php

namespace App\Controllers;

use App\Models\LmsCourse;
use App\Models\LmsNotes as LmsNotesModel;
use Sphp\Auth\Auth;
use Sphp\Core\Controller;
use Sphp\Core\Request;
use Sphp\Core\View;

class LmsNotesController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        if (!$user) {
            return redirect('/login');
        }

        $uid = (int) $user['id'];
        $courses = LmsCourse::query('c')
            ->select('c.id', 'c.title')
            ->join('lms_enrollments e', 'e.course_id', '=', 'c.id')
            ->where('e.user_id', $uid)
            ->orderBy('c.title', 'ASC')
            ->get();

        $courseNotes = LmsNotesModel::query('n')
            ->select('n.*', 'c.title AS course_title')
            ->leftJoin('lms_courses c', 'c.id', '=', 'n.course_id')
            ->where('n.user_id', $uid)
            ->where('n.note_type', 'course_notes')
            ->orderBy('n.updated_at', 'DESC')
            ->orderBy('n.id', 'DESC')
            ->get();

        return View::render('notes/index.php', [
            'user' => $user,
            'courses' => $courses,
            'courseNotes' => $courseNotes,
        ]);
    }

    public function create()
    {
        $user = Auth::user();
        if (!$user) {
            return redirect('/login');
        }

        $uid = (int) $user['id'];
        $courses = LmsCourse::query('c')
            ->select('c.id', 'c.title')
            ->join('lms_enrollments e', 'e.course_id', '=', 'c.id')
            ->where('e.user_id', $uid)
            ->orderBy('c.title', 'ASC')
            ->get();

        return View::render('notes/create.php', [
            'user' => $user,
            'courses' => $courses,
        ]);
    }

    public function show($id)
    {
        $user = Auth::user();
        if (!$user) {
            return redirect('/login');
        }

        $note = LmsNotesModel::query('n')
            ->select('n.*', 'c.title AS course_title')
            ->leftJoin('lms_courses c', 'c.id', '=', 'n.course_id')
            ->where('n.id', (int) $id)
            ->where('n.user_id', (int) $user['id'])
            ->first();

        if (!$note) {
            return redirect('/notes', ['error' => 'Note not found.']);
        }

        return View::render('notes/show.php', [
            'user' => $user,
            'note' => $note,
        ]);
    }
    public function storeStickyNotes()
    {
        $user = Auth::user();
        if (!$user || ($user['role'] ?? 'student') !== 'student') {
            return redirect('/', ['error' => 'Only students can add sticky notes.']);
        }

        $v = Request::validate([
            'course_id' => 'required|numeric',
            'lesson_id' => 'required|numeric',
            'line_number' => 'required|numeric',
            'title' => 'required|string|min:1|max:200',
            'content' => 'required|string|min:1',
        ], $this->db);

        $wantsJson = str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') || !empty(Request::json());

        if (!$v['valid']) {
            if ($wantsJson) {
                return $this->jsonResponse(['success' => false, 'error' => $v['first']], 422);
            }
            return redirect($_SERVER['HTTP_REFERER'] ?? '/', ['error' => $v['first']]);
        }

        $data = Request::only(['course_id', 'lesson_id', 'line_number', 'title', 'content']);
        $noteData = [
            'user_id' => (int) $user['id'],
            'course_id' => (int) $data['course_id'],
            'lesson_id' => (int) $data['lesson_id'],
            'note_type' => 'sticky',
            'line_number' => (int) $data['line_number'],
            'title' => trim((string) $data['title']),
            'content' => trim((string) $data['content']),
        ];
        $id = LmsNotesModel::create($noteData);
        $noteData['id'] = $id;

        if ($wantsJson) {
            return $this->jsonResponse(['success' => true, 'note' => $noteData]);
        }

        return redirect($_SERVER['HTTP_REFERER'] ?? '/', ['success' => 'Sticky note added.']);
    }

    public function storeCourseNotes()
    {
        $user = Auth::user();
        if (!$user || ($user['role'] ?? 'student') !== 'student') {
            return redirect('/', ['error' => 'Only students can add course notes.']);
        }

        $v = Request::validate([
            'course_id' => 'required|numeric',
            'title' => 'required|string|min:1|max:200',
            'content' => 'required|string|min:1',
        ], $this->db);

        if (!$v['valid']) {
            return redirect($_SERVER['HTTP_REFERER'] ?? '/', ['error' => $v['first']]);
        }

        $data = Request::only(['course_id', 'title', 'content']);
        LmsNotesModel::create([
            'user_id' => (int) $user['id'],
            'course_id' => (int) $data['course_id'],
            'lesson_id' => null,
            'note_type' => 'course_notes',
            'line_number' => null,
            'title' => trim((string) $data['title']),
            'content' => trim((string) $data['content']),
        ]);

        return redirect($_SERVER['HTTP_REFERER'] ?? '/', ['success' => 'Course note saved.']);
    }

    public function editNotes()
    {
        $user = Auth::user();
        $wantsJson = str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') || !empty(Request::json());

        if (!$user || ($user['role'] ?? 'student') !== 'student') {
            if ($wantsJson) {
                return $this->jsonResponse(['success' => false, 'error' => 'Only students can edit notes.'], 403);
            }
            return redirect('/', ['error' => 'Only students can edit notes.']);
        }

        $v = Request::validate([
            'id' => 'required|numeric',
            'title' => 'required|string|min:1|max:200',
            'content' => 'required|string|min:1',
        ], $this->db);

        if (!$v['valid']) {
            if ($wantsJson) {
                return $this->jsonResponse(['success' => false, 'error' => $v['first']], 422);
            }
            return redirect($_SERVER['HTTP_REFERER'] ?? '/', ['error' => $v['first']]);
        }

        $id = (int) Request::input('id');
        $note = LmsNotesModel::findByID($id);
        if (!$note || (int) $note['user_id'] !== (int) $user['id']) {
            if ($wantsJson) {
                return $this->jsonResponse(['success' => false, 'error' => 'Note not found.'], 404);
            }
            return redirect($_SERVER['HTTP_REFERER'] ?? '/', ['error' => 'Note not found.']);
        }

        $title = trim((string) Request::input('title'));
        $content = trim((string) Request::input('content'));
        LmsNotesModel::update([
            'title' => $title,
            'content' => $content,
            'updated_at' => date('Y-m-d H:i:s'),
        ], $id);

        if ($wantsJson) {
            $note['title'] = $title;
            $note['content'] = $content;
            return $this->jsonResponse(['success' => true, 'note' => $note]);
        }

        return redirect($_SERVER['HTTP_REFERER'] ?? '/', ['success' => 'Note updated.']);
    }
}
