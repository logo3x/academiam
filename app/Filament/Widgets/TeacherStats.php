<?php

namespace App\Filament\Widgets;

use App\Enums\EnrollmentStatus;
use App\Filament\Resources\Courses\CourseResource;
use App\Filament\Resources\Enrollments\EnrollmentResource;
use App\Models\Course;
use App\Models\Enrollment;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/** Resumen del docente: solo cuenta sus propios cursos. */
class TeacherStats extends StatsOverviewWidget
{
    public static function canView(): bool
    {
        return auth()->user()?->isTeacher() === true;
    }

    protected function getStats(): array
    {
        $enrollments = Enrollment::query()->whereRelation('course', 'teacher_id', auth()->id());

        return [
            Stat::make('Mis cursos', Course::query()->where('teacher_id', auth()->id())->count())->url(CourseResource::getUrl()),
            Stat::make('Estudiantes activos', (clone $enrollments)->where('status', EnrollmentStatus::Active)->count())->url(EnrollmentResource::getUrl()),
            Stat::make('Cursos terminados', (clone $enrollments)->where('status', EnrollmentStatus::Completed)->count())->url(EnrollmentResource::getUrl()),
        ];
    }
}
