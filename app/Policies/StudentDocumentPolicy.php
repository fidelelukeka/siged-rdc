<?php

namespace App\Policies;

use App\Models\Student;
use App\Models\StudentDocument;
use App\Models\User;
use App\Policies\Concerns\AuthorizesStudentRecords;
use Illuminate\Database\Eloquent\Builder;

class StudentDocumentPolicy
{
    use AuthorizesStudentRecords;

    public function viewAny(User $user): bool
    {
        return $this->canUseBusinessPermission(
            $user,
            'document-verification.view'
        );
    }

    public function view(User $user, StudentDocument $document): bool
    {
        return $this->canUseBusinessPermission(
            $user,
            'document-verification.view'
        )
            && $document->student !== null
            && $this->canAccessStudent($user, $document->student);
    }

    public function create(User $user, int $studentId): bool
    {
        if (! $this->canUseBusinessPermission(
            $user,
            'document-verification.create'
        )) {
            return false;
        }

        $student = Student::query()->find($studentId);

        return $student !== null
            && $this->canAccessStudent($user, $student);
    }

    public function update(User $user, StudentDocument $document): bool
    {
        return false;
    }

    public function submit(User $user, StudentDocument $document): bool
    {
        return $this->canUseBusinessPermission(
            $user,
            'document-verification.submit'
        )
            && $document->student !== null
            && $this->canAccessStudent($user, $document->student);
    }

    public function approve(User $user, StudentDocument $document): bool
    {
        return $this->canUseBusinessPermission(
            $user,
            'document-verification.approve'
        )
            && $document->student !== null
            && $this->canAccessStudent($user, $document->student);
    }

    public function reject(User $user, StudentDocument $document): bool
    {
        return $this->canUseBusinessPermission(
            $user,
            'document-verification.reject'
        )
            && $document->student !== null
            && $this->canAccessStudent($user, $document->student);
    }

    public function delete(User $user, StudentDocument $document): bool
    {
        return false;
    }

    public function restore(User $user, StudentDocument $document): bool
    {
        return false;
    }

    public function forceDelete(User $user, StudentDocument $document): bool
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
