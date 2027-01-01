<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\ExamAttempt;
use App\Services\ExamService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ExamController extends Controller
{
    public function __construct(private ExamService $exams) {}

    public function show(Request $request, Course $course): View|RedirectResponse
    {
        $enrollment = Enrollment::findForClassroom($request->user(), $course);
        abort_unless($enrollment->course->exam, 404);

        $openAttempt = $enrollment->examAttempts->first(fn (ExamAttempt $attempt): bool => $attempt->isOpen());

        if ($openAttempt?->hasExpired()) {
            $this->exams->submit($openAttempt);

            return redirect()->route('exam.result', [$course, $openAttempt->id]);
        }

        return view('exam.show', [
            'enrollment' => $enrollment,
            'exam' => $enrollment->course->exam,
            'openAttempt' => $openAttempt,
        ]);
    }

    public function start(Request $request, Course $course): RedirectResponse
    {
        $attempt = $this->exams->start(Enrollment::findForClassroom($request->user(), $course));

        return redirect()->route('exam.question', [$course, $attempt->id, 1]);
    }

    public function question(Request $request, Course $course, int $attempt, int $question): View|RedirectResponse
    {
        $enrollment = Enrollment::findForClassroom($request->user(), $course);
        $examAttempt = $enrollment->examAttempts()->findOrFail($attempt);

        if ($closed = $this->redirectIfClosed($course, $examAttempt)) {
            return $closed;
        }

        abort_unless(isset($examAttempt->questions[$question - 1]), 404);

        return view('exam.question', [
            'enrollment' => $enrollment,
            'course' => $course,
            'attempt' => $examAttempt,
            'number' => $question,
            'total' => count($examAttempt->questions),
            'question' => $examAttempt->questions[$question - 1],
            'selected' => $examAttempt->answers[$question - 1] ?? [],
            'pending' => collect($examAttempt->questions)->keys()->filter(fn (int $index): bool => empty($examAttempt->answers[$index]))->count(),
        ]);
    }

    public function answer(Request $request, Course $course, int $attempt, int $question): RedirectResponse
    {
        $enrollment = Enrollment::findForClassroom($request->user(), $course);
        $examAttempt = $enrollment->examAttempts()->findOrFail($attempt);

        $data = $request->validate([
            'options' => ['nullable', 'array'],
            'options.*' => ['integer', 'min:0'],
            'go' => ['required', 'in:previous,next,finish'],
        ]);

        $this->exams->saveAnswer($examAttempt, $question - 1, array_map(intval(...), $data['options'] ?? []));

        if ($data['go'] === 'finish') {
            $this->exams->submit($examAttempt);
        }

        if ($closed = $this->redirectIfClosed($course, $examAttempt->refresh())) {
            return $closed;
        }

        $target = $question + ($data['go'] === 'previous' ? -1 : 1);

        return redirect()->route('exam.question', [$course, $examAttempt->id, max(1, min(count($examAttempt->questions), $target))]);
    }

    public function result(Request $request, Course $course, int $attempt): View|RedirectResponse
    {
        $enrollment = Enrollment::findForClassroom($request->user(), $course);
        $examAttempt = $enrollment->examAttempts()->findOrFail($attempt);

        if ($examAttempt->isOpen()) {
            return redirect()->route('exam.show', $course);
        }

        return view('exam.result', ['enrollment' => $enrollment, 'attempt' => $examAttempt, 'exams' => $this->exams]);
    }

    private function redirectIfClosed(Course $course, ExamAttempt $attempt): ?RedirectResponse
    {
        if ($attempt->isOpen() && $attempt->hasExpired()) {
            $this->exams->submit($attempt);
        }

        return $attempt->refresh()->isOpen() ? null : redirect()->route('exam.result', [$course, $attempt->id]);
    }
}
