<?php

namespace App\Policies;

use App\Models\Enrollment;
use App\Models\User;

/** El docente consulta el avance de sus cursos; solo el administrador modifica. */
class EnrollmentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isStaff();
    }

    public function view(User $user, Enrollment $enrollment): bool
    {
        return $user->isAdmin() || ($user->isTeacher() && $enrollment->course->teacher_id === $user->id);
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, Enrollment $enrollment): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user, Enrollment $enrollment): bool
    {
        return false;
    }
}
