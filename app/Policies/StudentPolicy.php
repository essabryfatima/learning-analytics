<?php

namespace App\Policies;

use App\Models\Student;
use App\Models\User;

class StudentPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Student $student): bool
    {
        return Student::query()->visibleTo($user)->whereKey($student->getKey())->exists();
    }

    public function create(User $user): bool
    {
        return $user->isResponsable();
    }

    public function update(User $user, Student $student): bool
    {
        return $user->isResponsable();
    }

    public function delete(User $user, Student $student): bool
    {
        return $user->isResponsable();
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
