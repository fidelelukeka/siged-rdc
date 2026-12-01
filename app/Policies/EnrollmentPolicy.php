<?php

namespace App\Policies;

use App\Models\Enrollment;
use App\Models\User;
use App\Policies\Concerns\AuthorizesStudentRecords;
use Illuminate\Database\Eloquent\Builder;

class EnrollmentPolicy
{
    use AuthorizesStudentRecords;

    public function viewAny(User $user): bool
    {
        return $this->canUseBusinessPermission($user, 'enrollments.view');
    }

    public function view(User $user, Enrollment $enrollment): bool
    {
        return $this->canUseBusinessPermission($user, 'enrollments.view')
            && $this->canAccessEstablishment(
                $user,
                (int) $enrollment->establishment_id
            );
    }

    public function create(User $user, int $establishmentId): bool
    {
        return $this->canUseBusinessPermission($user, 'enrollments.create')
            && $this->canAccessEstablishment($user, $establishmentId);
    }

    public function update(User $user, Enrollment $enrollment): bool
    {
        return $this->canUseBusinessPermission($user, 'enrollments.update')
            && $this->canAccessEstablishment(
                $user,
                (int) $enrollment->establishment_id
            );
    }

    public function submit(User $user, Enrollment $enrollment): bool
    {
        return $this->canUseBusinessPermission($user, 'enrollments.submit')
            && $this->canAccessEstablishment(
                $user,
                (int) $enrollment->establishment_id
            );
    }

    public function approve(User $user, Enrollment $enrollment): bool
    {
        return $this->canUseBusinessPermission($user, 'enrollments.approve')
            && $this->canAccessEstablishment(
                $user,
                (int) $enrollment->establishment_id
            );
    }

    public function delete(User $user, Enrollment $enrollment): bool
    {
        return false;
    }

    public function restore(User $user, Enrollment $enrollment): bool
    {
        return false;
    }

    public function forceDelete(User $user, Enrollment $enrollment): bool
    {
        return false;
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return $this->restrictEnrollmentsQuery($query, $user);
    }
}
