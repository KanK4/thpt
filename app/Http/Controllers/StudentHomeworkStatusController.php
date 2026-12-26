<?php

namespace App\Http\Controllers;

use App\Models\ClassStudent;
use App\Models\Homework;
use App\Models\HomeworkStatus;
use App\Models\Student;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Học sinh tự đánh dấu "đã làm" một bài của lớp mình. Quyền do route (can:manage,student). */
final class StudentHomeworkStatusController extends Controller
{
    public function __invoke(Request $request, Student $student, int $homework): JsonResponse|RedirectResponse
    {
        $done = (bool) $request->validate(['done' => ['required', 'boolean']])['done'];

        $item = Homework::query()
            ->whereKey($homework)
            ->whereIn('class_id', ClassStudent::query()->select('class_id')->where('student_id', $student->id)->whereNull('left_at'))
            ->firstOrFail();

        HomeworkStatus::query()->updateOrCreate(
            ['homework_id' => $item->id, 'student_id' => $student->id],
            ['completed_at' => $done ? now() : null],
        );

        return $request->expectsJson()
            ? response()->json(['done' => $done])
            : redirect()->route('student.homework', $student);
    }
}
