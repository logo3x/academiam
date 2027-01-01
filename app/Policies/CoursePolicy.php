<?php

namespace App\Policies;

use App\Models\Course;
use App\Models\User;

class CoursePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isStaff();
    }

    public function view(User $user, Course $course): bool
    {
        return $this->manages($user, $course);
    }

    public function create(User $user): bool
    {
        return $user->isStaff();
    }

    public function update(User $user, Course $course): bool
    {
        return $this->manages($user, $course);
    }

    /** Un curso con matrículas o ventas se archiva; no se elimina. */
    public function delete(User $user, Course $course): bool
    {
        return $this->manages($user, $course)
            && $course->enrollments()->doesntExist()
            && $course->orders()->doesntExist()
            && $course->bundles()->doesntExist();
    }

    private function manages(User $user, Course $course): bool
    {
        return $user->isAdmin() || ($user->isTeacher() && $course->teacher_id === $user->id);
    }
}
