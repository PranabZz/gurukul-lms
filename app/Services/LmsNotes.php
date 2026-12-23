<?php

namespace App\Services;

use App\Models\LmsNotes as LmsNotesModel;

enum NotesType: string
{
    case Sticky = 'sticky';
    case CourseNotes = 'course_notes';
}

class LmsNotes
{
    /*
     * Only students can take notes.
     * Two types: "sticky" (course, lesson, line_number) and "course_notes" (course-level notebook).
     */

    public static function hasStickyNotes(int $lessonId, int $userId): bool
    {
        $q = LmsNotesModel::query()->where('lesson_id', $lessonId);
        $q->where('user_id', $userId);
        $q->where('note_type', NotesType::Sticky->value);

        return $q->count() > 0;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function getStickyNotesForLesson(int $lessonId, int $userId): array
    {
        if ($lessonId <= 0 || $userId <= 0) {
            return [];
        }

        $rows = LmsNotesModel::query()
            ->where('lesson_id', $lessonId)
            ->where('user_id', $userId)
            ->where('note_type', NotesType::Sticky->value)
            ->whereNotNull('line_number')
            ->orderBy('line_number', 'ASC')
            ->get();

        $byLine = [];
        foreach ($rows as $row) {
            $byLine[(int) $row['line_number']] = $row;
        }

        return $byLine;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function getCourseNotesForUser(int $userId): array
    {
        if ($userId <= 0) {
            return [];
        }

        try {
            return LmsNotesModel::query('n')
                ->select('n.*', 'c.title AS course_title')
                ->leftJoin('lms_courses c', 'c.id', '=', 'n.course_id')
                ->where('n.user_id', $userId)
                ->where('n.note_type', NotesType::CourseNotes->value)
                ->orderBy('n.updated_at', 'DESC')
                ->orderBy('n.id', 'DESC')
                ->get();
        } catch (\Throwable) {
            return [];
        }
    }

    public static function lineNumberOfStickyNotes(int $lessonId, int $userId): array
    {
        $lines = LmsNotesModel::query()
            ->where('lesson_id', $lessonId)
            ->where('user_id', $userId)
            ->where('note_type', NotesType::Sticky->value)
            ->whereNotNull('line_number')
            ->pluck('line_number');

        return array_map('intval', $lines);
    }
}
