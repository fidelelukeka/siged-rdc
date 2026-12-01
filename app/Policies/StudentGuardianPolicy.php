<?php

namespace App\Policies;

use App\Models\Student;
use App\Models\StudentGuardian;
use App\Models\User;
use App\Policies\Concerns\AuthorizesStudentRecords;
use Illuminate\Database\Eloquent\Builder;

class StudentGuardianPolicy
{
    use AuthorizesStudentRecords;

    public function viewAny(User $user): bool
    {
        return $this->canUseBusinessPermission($user, 'students.view');
    }

    public function view(User $user, StudentGuardian $guardian): bool
    {
        return $this->canUseBusinessPermission($user, 'students.view')
            && $guardian->student !== null
            && $this->canAccessStudent($user, $guardian->student);
    }

    public function create(User $user, int $studentId): bool
    {
        if (! $this->canUseBusinessPermission($user, 'students.create')) {
            return false;
        }

        $student = Student::query()->find($studentId);

        return $student !== null
            && $this->canAccessStudent($user, $student);
    }

    public function update(User $user, StudentGuardian $guardian): bool
    {
        return $this->canUseBusinessPermission($user, 'students.update')
            && $guardian->student !== null
            && $this->canAccessStudent($user, $guardian->student);
    }

    public function delete(User $user, StudentGuardian $guardian): bool
    {
        return false;
    }

    public function restore(User $user, StudentGuardian $guardian): bool
    {
        return false;
    }

    public function forceDelete(User $user, StudentGuardian $guardian): bool
    {
        return false;
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        $establishmentIds = $this->accessibleEstablishments($user)
            ->select('establishments.id');

        return $query->whereHas('student', function ($students) use ($establishmentIds) {
            $students->whereHas('enrollments', function ($enrollments) use ($establishmentIds) {
                $enrollments->whereIn('establishment_id', $establishmentIds);
            });
        });
    }
}
