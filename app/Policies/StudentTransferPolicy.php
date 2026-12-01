<?php

namespace App\Policies;

use App\Models\StudentTransfer;
use App\Models\User;
use App\Policies\Concerns\AuthorizesStudentRecords;
use Illuminate\Database\Eloquent\Builder;

class StudentTransferPolicy
{
    use AuthorizesStudentRecords;

    public function viewAny(User $user): bool
    {
        return $this->canUseBusinessPermission($user, 'transfers.view');
    }

    public function view(User $user, StudentTransfer $transfer): bool
    {
        if (! $this->canUseBusinessPermission($user, 'transfers.view')) {
            return false;
        }

        return $this->canAccessEstablishment(
            $user,
            (int) $transfer->source_establishment_id
        ) || $this->canAccessEstablishment(
            $user,
            (int) $transfer->destination_establishment_id
        );
    }

    public function create(User $user, int $sourceEstablishmentId): bool
    {
        return $this->canUseBusinessPermission($user, 'transfers.create')
            && $this->canAccessEstablishment($user, $sourceEstablishmentId);
    }

    public function update(User $user, StudentTransfer $transfer): bool
    {
        return $this->canUseBusinessPermission($user, 'transfers.update')
            && $transfer->status === 'pending'
            && (int) $transfer->requested_by === (int) $user->id
            && $this->canAccessEstablishment(
                $user,
                (int) $transfer->source_establishment_id
            );
    }

    public function submit(User $user, StudentTransfer $transfer): bool
    {
        return $this->canUseBusinessPermission($user, 'transfers.submit')
            && $transfer->status === 'pending'
            && (int) $transfer->requested_by === (int) $user->id
            && $this->canAccessEstablishment(
                $user,
                (int) $transfer->source_establishment_id
            );
    }

    public function approve(User $user, StudentTransfer $transfer): bool
    {
        if (
            ! $this->canUseBusinessPermission($user, 'transfers.approve')
            || $transfer->status !== 'pending'
        ) {
            return false;
        }

        return $this->canAccessEstablishment(
            $user,
            (int) $transfer->source_establishment_id
        ) || $this->canAccessEstablishment(
            $user,
            (int) $transfer->destination_establishment_id
        );
    }

    /**
     * Le rejet utilise la permission transfers.approve,
     * puisqu'aucune permission transfers.reject n'est définie.
     */
    public function reject(User $user, StudentTransfer $transfer): bool
    {
        return $this->approve($user, $transfer);
    }

    public function delete(User $user, StudentTransfer $transfer): bool
    {
        return false;
    }

    public function restore(User $user, StudentTransfer $transfer): bool
    {
        return false;
    }

    public function forceDelete(User $user, StudentTransfer $transfer): bool
    {
        return false;
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return $this->restrictTransfersQuery($query, $user);
    }
}
