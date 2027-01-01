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
        abort_unless($enrollment->course->exam !== null, 404);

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

        $answered = collect($examAttempt->questions)->map(fn (array $item, int $index): bool => ! empty($examAttempt->answers[$index]));

        return view('exam.question', [
            'enrollment' => $enrollment,
            'course' => $course,
            'attempt' => $examAttempt,
            'number' => $question,
            'total' => count($examAttempt->questions),
            'question' => $examAttempt->questions[$question - 1],
            'selected' => $examAttempt->answers[$question - 1] ?? [],
            'answered' => $answered,
            'pendingOthers' => $answered->except([$question - 1])->reject(fn (bool $isAnswered): bool => $isAnswered)->count(),
        ]);
    }

    public function answer(Request $request, Course $course, int $attempt, int $question): RedirectResponse
    {
        $enrollment = Enrollment::findForClassroom($request->user(), $course);
        $examAttempt = $enrollment->examAttempts()->findOrFail($attempt);

        $data = $request->validate([
            'options' => ['nullable', 'array'],
            'options.*' => ['integer', 'min:0'],
            'go' => ['required', 'regex:/^(previous|next|finish|[1-9]\d{0,3})$/'],
        ]);

        $this->exams->saveAnswer($examAttempt, $question - 1, array_map(intval(...), $data['options'] ?? []));

        if ($data['go'] === 'finish') {
            $this->exams->submit($examAttempt);
        }

        if ($closed = $this->redirectIfClosed($course, $examAttempt->refresh())) {
            return $closed;
        }

        $target = match ($data['go']) {
            'previous' => $question - 1,
            'next' => $question + 1,
            default => (int) $data['go'],
        };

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
