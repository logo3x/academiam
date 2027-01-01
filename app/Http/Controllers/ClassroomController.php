<?php

namespace App\Http\Controllers;

use App\Enums\EnrollmentStatus;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Services\EnrollmentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ClassroomController extends Controller
{
    public function index(Request $request): View
    {
        return view('classroom.index', [
            'enrollments' => $request->user()->enrollments()
                ->where('status', '!=', EnrollmentStatus::Cancelled)
                ->with(['course.lessons', 'course.exam', 'course.category', 'lessonCompletions', 'examAttempts', 'validCertificate'])
                ->latest('id')
                ->get(),
        ]);
    }

    /** Retoma en la primera lección pendiente. */
    public function course(Request $request, Course $course): RedirectResponse
    {
        $enrollment = Enrollment::findForClassroom($request->user(), $course);
        $completedIds = $enrollment->lessonCompletions->pluck('lesson_id');
        $nextLesson = $enrollment->course->lessons->first(fn (Lesson $lesson): bool => ! $completedIds->contains($lesson->id));

        if ($nextLesson) {
            return redirect()->route('classroom.lesson', [$course, $nextLesson]);
        }

        if ($enrollment->course->exam) {
            return redirect()->route('exam.show', $course);
        }

        $firstLesson = $enrollment->course->lessons->first();

        return $firstLesson
            ? redirect()->route('classroom.lesson', [$course, $firstLesson])
            : redirect()->route('classroom.index')->with('status', 'Este curso todavía no tiene lecciones.');
    }

    public function lesson(Request $request, Course $course, Lesson $lesson): View
    {
        return view('classroom.lesson', [
            'enrollment' => Enrollment::findForClassroom($request->user(), $course),
            'lesson' => $lesson,
        ]);
    }

    public function complete(Request $request, Course $course, Lesson $lesson, EnrollmentService $enrollments): RedirectResponse
    {
        $enrollment = Enrollment::findForClassroom($request->user(), $course);
        $enrollments->completeLesson($enrollment, $lesson->id);

        $lessons = $enrollment->course->lessons->values();
        $position = $lessons->search(fn (Lesson $item): bool => $item->is($lesson));
        $nextLesson = $lessons->get($position + 1);

        if ($nextLesson) {
            return redirect()->route('classroom.lesson', [$course, $nextLesson]);
        }

        if ($enrollment->fresh()->status === EnrollmentStatus::Completed && ! $enrollment->course->exam) {
            return redirect()->route('certificates.index')->with('status', 'Terminaste el curso. Tu constancia está lista.');
        }

        return redirect()->route('classroom.course', $course);
    }

    /** Los archivos son privados: solo se entregan con una matrícula vigente. */
    public function file(Request $request, Course $course, Lesson $lesson, string $file): BinaryFileResponse
    {
        Enrollment::findForClassroom($request->user(), $course);

        $path = $file === 'pdf' ? $lesson->pdf_path : $lesson->audio_path;

        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return response()->file(Storage::disk('local')->path($path), ['Cache-Control' => 'private, max-age=3600']);
    }
}
