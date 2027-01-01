<?php

namespace App\Services;

use App\Enums\EnrollmentStatus;
use App\Enums\QuestionType;
use App\Models\Enrollment;
use App\Models\ExamAttempt;
use App\Models\Question;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ExamService
{
    /** Margen para la respuesta que va en camino cuando termina el tiempo. */
    private const GRACE_SECONDS = 5;

    public function __construct(private EnrollmentService $enrollments) {}

    public function start(Enrollment $enrollment): ExamAttempt
    {
        return DB::transaction(function () use ($enrollment): ExamAttempt {
            $enrollment = Enrollment::query()->lockForUpdate()->findOrFail($enrollment->id);
            $exam = $enrollment->course->exam;

            $openAttempt = $enrollment->examAttempts->first(fn (ExamAttempt $attempt): bool => $attempt->isOpen());

            if ($openAttempt) {
                return $openAttempt;
            }

            $error = match (true) {
                ! $exam || $enrollment->status !== EnrollmentStatus::Active => 'La evaluación no está disponible.',
                $exam->questions()->doesntExist() => 'La evaluación está en preparación.',
                ! $enrollment->hasCompletedLessons() => 'Completa todas las lecciones antes de presentar la evaluación.',
                $enrollment->hasPassedExam() => 'Ya aprobaste esta evaluación.',
                $enrollment->remainingAttempts() === 0 => 'No tienes más intentos. Escríbenos si necesitas uno adicional.',
                default => null,
            };

            if ($error) {
                throw ValidationException::withMessages(['exam' => $error]);
            }

            $questions = $exam->questions()->inRandomOrder()
                ->when($exam->questions_per_attempt, fn ($query, int $limit) => $query->limit($limit))
                ->get();

            return $enrollment->examAttempts()->create([
                'exam_id' => $exam->id,
                'number' => $enrollment->examAttempts->max('number') + 1,
                'questions' => $questions->map(fn (Question $question): array => $this->snapshot($question))->all(),
                'answers' => [],
                'passing_score' => $exam->passing_score,
                'started_at' => now(),
                'expires_at' => $exam->time_limit_minutes ? now()->addMinutes($exam->time_limit_minutes) : null,
            ]);
        });
    }

    /** @param list<int> $selected */
    public function saveAnswer(ExamAttempt $attempt, int $index, array $selected): void
    {
        DB::transaction(function () use ($attempt, $index, $selected): void {
            $attempt = ExamAttempt::query()->lockForUpdate()->findOrFail($attempt->id);
            $question = $attempt->questions[$index] ?? null;

            $isTooLate = $attempt->expires_at?->copy()->addSeconds(self::GRACE_SECONDS)->isPast() === true;

            if (! $question || ! $attempt->isOpen() || $isTooLate) {
                return;
            }

            $valid = array_values(array_unique(array_intersect($selected, array_keys($question['options']))));
            $answers = $attempt->answers ?? [];
            $answers[$index] = $question['type'] === QuestionType::Multiple->value ? $valid : array_slice($valid, 0, 1);

            $attempt->update(['answers' => $answers]);
        });
    }

    public function submit(ExamAttempt $attempt): ExamAttempt
    {
        return DB::transaction(function () use ($attempt): ExamAttempt {
            $attempt = ExamAttempt::query()->lockForUpdate()->findOrFail($attempt->id);

            if (! $attempt->isOpen()) {
                return $attempt;
            }

            $correct = collect($attempt->questions)
                ->filter(fn (array $question, int $index): bool => $this->isCorrect($question, $attempt->answers[$index] ?? []))
                ->count();

            $score = intdiv($correct * 100, max(1, count($attempt->questions)));

            $attempt->update([
                'score' => $score,
                'passed' => $score >= $attempt->passing_score,
                'submitted_at' => $attempt->hasExpired() ? $attempt->expires_at : now(),
            ]);

            if ($attempt->passed) {
                $this->enrollments->completeIfReady($attempt->enrollment);
            }

            return $attempt;
        });
    }

    /** Cierra los intentos abandonados y los califica con lo que quedó guardado. */
    public function submitExpired(): int
    {
        $attempts = ExamAttempt::query()
            ->whereNull('submitted_at')
            ->where('expires_at', '<', now()->subSeconds(self::GRACE_SECONDS))
            ->get();

        $attempts->each(fn (ExamAttempt $attempt) => $this->submit($attempt));

        return $attempts->count();
    }

    /** @param list<int> $selected */
    public function isCorrect(array $question, array $selected): bool
    {
        $correct = array_keys(Arr::where($question['options'], fn (array $option): bool => $option['is_correct']));
        sort($selected);

        return $correct !== [] && $correct === $selected;
    }

    /**
     * Copia la pregunta en el intento para que una edición posterior no cambie la nota.
     *
     * @return array<string, mixed>
     */
    private function snapshot(Question $question): array
    {
        $options = collect($question->options)->map(fn (array $option): array => [
            'text' => $option['text'],
            'is_correct' => (bool) ($option['is_correct'] ?? false),
        ]);

        return [
            'type' => $question->type->value,
            'statement' => $question->statement,
            'explanation' => $question->explanation,
            'options' => ($question->type === QuestionType::TrueFalse ? $options : $options->shuffle())->values()->all(),
        ];
    }
}
