<?php

namespace App\Services;

use App\Enums\EnrollmentStatus;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Order;
use App\Models\SeatPack;
use App\Models\User;
use App\Notifications\AccountInvitation;
use App\Notifications\CourseActivated;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;

class EnrollmentService
{
    public function __construct(private CertificateService $certificates) {}

    /** Devuelve null cuando la persona ya tenía una matrícula vigente en el curso. */
    public function enroll(User $student, Course $course, ?Order $order = null, ?SeatPack $seatPack = null): ?Enrollment
    {
        $enrollment = Enrollment::query()
            ->where('user_id', $student->id)
            ->where('course_id', $course->id)
            ->lockForUpdate()
            ->first();

        if ($enrollment?->grantsAccess()) {
            return null;
        }

        $enrollment ??= new Enrollment(['user_id' => $student->id, 'course_id' => $course->id]);

        $enrollment->fill([
            'order_id' => $order?->id ?? $seatPack?->order_id,
            'seat_pack_id' => $seatPack?->id,
            'status' => EnrollmentStatus::Active,
            'extra_attempts' => $enrollment->exists ? $enrollment->examAttempts()->count() : 0,
            'completed_at' => null,
        ])->save();

        return $enrollment;
    }

    /** @param Collection<int, Course> $courses */
    public function notifyActivation(User $student, Collection $courses): void
    {
        $courseTitles = $courses->pluck('title')->all();

        $student->hasVerifiedEmail() || ! $student->wasRecentlyCreated
            ? $student->notify(new CourseActivated($courseTitles))
            : $student->notify(new AccountInvitation(Password::broker('invitations')->createToken($student), $courseTitles));
    }

    public function completeLesson(Enrollment $enrollment, int $lessonId): void
    {
        $enrollment->lessonCompletions()->firstOrCreate(['lesson_id' => $lessonId]);

        $this->completeIfReady($enrollment);
    }

    /** Termina la matrícula y expide la constancia cuando se cumplen todos los requisitos. */
    public function completeIfReady(Enrollment $enrollment): void
    {
        DB::transaction(function () use ($enrollment): void {
            $enrollment = Enrollment::query()->lockForUpdate()->findOrFail($enrollment->id);

            $isReady = $enrollment->status === EnrollmentStatus::Active
                && $enrollment->hasCompletedLessons()
                && ($enrollment->course->exam === null || $enrollment->hasPassedExam());

            if (! $isReady) {
                return;
            }

            $enrollment->update(['status' => EnrollmentStatus::Completed, 'completed_at' => now()]);

            if (! $enrollment->validCertificate()->exists()) {
                $this->certificates->issue($enrollment);
            }
        });
    }
}
