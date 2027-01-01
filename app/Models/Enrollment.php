<?php

namespace App\Models;

use App\Enums\CertificateStatus;
use App\Enums\EnrollmentStatus;
use Database\Factories\EnrollmentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'user_id',
    'course_id',
    'order_id',
    'seat_pack_id',
    'status',
    'extra_attempts',
    'completed_at',
])]
class Enrollment extends Model
{
    /** @use HasFactory<EnrollmentFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => EnrollmentStatus::class,
            'completed_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<Course, $this> */
    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    /** @return BelongsTo<Order, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /** @return BelongsTo<SeatPack, $this> */
    public function seatPack(): BelongsTo
    {
        return $this->belongsTo(SeatPack::class);
    }

    /** @return HasMany<LessonCompletion, $this> */
    public function lessonCompletions(): HasMany
    {
        return $this->hasMany(LessonCompletion::class);
    }

    /** @return HasMany<ExamAttempt, $this> */
    public function examAttempts(): HasMany
    {
        return $this->hasMany(ExamAttempt::class)->orderBy('number');
    }

    /** @return HasMany<Certificate, $this> */
    public function certificates(): HasMany
    {
        return $this->hasMany(Certificate::class);
    }

    /** @return HasOne<Certificate, $this> */
    public function validCertificate(): HasOne
    {
        return $this->hasOne(Certificate::class)->where('status', CertificateStatus::Valid);
    }

    /** Matrícula vigente del usuario, con lo que necesita el aula. Responde 404 si no tiene acceso. */
    public static function findForClassroom(User $user, Course $course): self
    {
        return self::query()
            ->where('user_id', $user->id)
            ->where('course_id', $course->id)
            ->where('status', '!=', EnrollmentStatus::Cancelled)
            ->with(['course.lessons', 'course.exam', 'lessonCompletions', 'examAttempts', 'validCertificate'])
            ->firstOrFail();
    }

    public function grantsAccess(): bool
    {
        return $this->status !== EnrollmentStatus::Cancelled;
    }

    /** Porcentaje de avance: cada lección y la evaluación, si existe, pesan lo mismo. */
    public function progress(): int
    {
        if ($this->status === EnrollmentStatus::Completed) {
            return 100;
        }

        $lessonIds = $this->course->lessons->pluck('id');
        $steps = $lessonIds->count() + ($this->course->exam ? 1 : 0);

        if ($steps === 0) {
            return 0;
        }

        $done = $this->lessonCompletions->whereIn('lesson_id', $lessonIds)->count()
            + ($this->course->exam && $this->hasPassedExam() ? 1 : 0);

        return intdiv($done * 100, $steps);
    }

    public function hasCompletedLessons(): bool
    {
        $lessonIds = $this->course->lessons->pluck('id');

        return $lessonIds->isNotEmpty()
            && $lessonIds->diff($this->lessonCompletions->pluck('lesson_id'))->isEmpty();
    }

    /** Primera lección pendiente. */
    public function nextLesson(): ?Lesson
    {
        $completedIds = $this->lessonCompletions->pluck('lesson_id');

        return $this->course->lessons->first(fn (Lesson $lesson): bool => ! $completedIds->contains($lesson->id));
    }

    /** Lo que sigue para el estudiante, en una frase. */
    public function nextStep(): string
    {
        $lesson = $this->nextLesson();

        return match (true) {
            $this->validCertificate !== null => 'Terminaste. Tu constancia está lista.',
            $this->course->lessons->isEmpty() => 'Este curso todavía no tiene lecciones.',
            $lesson !== null => "Sigue: {$lesson->title}",
            $this->course->exam !== null && ! $this->hasPassedExam() => 'Sigue: '.$this->course->exam->title,
            default => 'Completaste el contenido.',
        };
    }

    public function hasPassedExam(): bool
    {
        return $this->examAttempts->contains('passed', true);
    }

    public function allowedAttempts(): int
    {
        return ($this->course->exam?->max_attempts ?? 0) + $this->extra_attempts;
    }

    public function remainingAttempts(): int
    {
        return max(0, $this->allowedAttempts() - $this->examAttempts->count());
    }
}
