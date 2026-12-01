<?php

namespace App\Policies;

use App\Models\Student;
use App\Models\User;
use App\Policies\Concerns\AuthorizesStudentRecords;
use Illuminate\Database\Eloquent\Builder;

class StudentPolicy
{
    use AuthorizesStudentRecords;

    public function viewAny(User $user): bool
    {
        return $this->canUseBusinessPermission($user, 'students.view');
    }

    public function view(User $user, Student $student): bool
    {
        return $this->canUseBusinessPermission($user, 'students.view')
            && $this->canAccessStudent($user, $student);
    }

    public function create(User $user, int $establishmentId): bool
    {
        return $this->canUseBusinessPermission($user, 'students.create')
            && $this->canAccessEstablishment($user, $establishmentId);
    }

    public function update(User $user, Student $student): bool
    {
        return $this->canUseBusinessPermission($user, 'students.update')
            && $this->canAccessStudent($user, $student);
    }

    public function submit(User $user, Student $student): bool
    {
        return $this->canUseBusinessPermission($user, 'students.submit')
            && $this->canAccessStudent($user, $student);
    }

    public function approve(User $user, Student $student): bool
    {
        return $this->canUseBusinessPermission($user, 'students.approve')
            && $this->canAccessStudent($user, $student);
    }

    public function delete(User $user, Student $student): bool
    {
        return false;
    }

    public function restore(User $user, Student $student): bool
    {
        return false;
    }

    public function forceDelete(User $user, Student $student): bool
    {
        return false;
    }

    /**
     * Filtre les élèves selon le périmètre administratif.
     */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return $this->restrictStudentsQuery($query, $user);
    }
}
