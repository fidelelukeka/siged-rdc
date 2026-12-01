<?php

namespace App\Policies\Concerns;

use App\Models\Establishment;
use App\Models\Student;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

trait AuthorizesStudentRecords
{
    /**
     * Rôles autorisés à intervenir sur les dossiers scolaires.
     */
    protected const BUSINESS_ROLES = [
        'administration-centrale',
        'administration-provinciale',
        'sous-division',
        'direction-etablissement',
        'agent-verification',
    ];

    /**
     * Retourne les affectations métier actuellement valides.
     */
    protected function activeBusinessAssignments(User $user)
    {
        $today = now()->toDateString();

        return $user->roleAssignments()
            ->with('role')
            ->where('is_active', true)
            ->where(function ($query) use ($today) {
                $query->whereNull('starts_at')
                    ->orWhereDate('starts_at', '<=', $today);
            })
            ->where(function ($query) use ($today) {
                $query->whereNull('ends_at')
                    ->orWhereDate('ends_at', '>=', $today);
            })
            ->whereHas('role', function ($query) {
                $query->whereIn('name', self::BUSINESS_ROLES);
            })
            ->get();
    }

    /**
     * Vérifie qu'un utilisateur possède la permission et une affectation métier active.
     */
    protected function canUseBusinessPermission(
        User $user,
        string $permission
    ): bool {
        return $user->can($permission)
            && $this->activeBusinessAssignments($user)->isNotEmpty();
    }

    /**
     * Construit la requête des établissements accessibles à l'utilisateur.
     *
     * Administration centrale : tous les établissements.
     * Administration provinciale : établissements de sa province.
     * Sous-division : établissements de sa sous-division.
     * Direction : son établissement.
     * Agent de vérification : périmètre exact de son affectation.
     */
    protected function accessibleEstablishments(User $user): Builder
    {
        $assignments = $this->activeBusinessAssignments($user);

        $query = Establishment::query()->whereRaw('1 = 0');

        foreach ($assignments as $assignment) {
            $role = $assignment->role->name;

            if ($role === 'administration-centrale') {
                return Establishment::query();
            }

            if (
                in_array($role, [
                    'administration-provinciale',
                    'agent-verification',
                ], true)
                && $assignment->province_id
            ) {
                $provinceEstablishments = DB::table('establishments')
                    ->join(
                        'education_subdivisions',
                        'education_subdivisions.id',
                        '=',
                        'establishments.education_subdivision_id'
                    )
                    ->join(
                        'education_provinces',
                        'education_provinces.id',
                        '=',
                        'education_subdivisions.education_province_id'
                    )
                    ->where(
                        'education_provinces.province_id',
                        $assignment->province_id
                    )
                    ->select('establishments.id');

                $query->orWhereIn('establishments.id', $provinceEstablishments);
            }

            if (
                in_array($role, [
                    'sous-division',
                    'agent-verification',
                ], true)
                && $assignment->education_subdivision_id
            ) {
                $query->orWhere(
                    'establishments.education_subdivision_id',
                    $assignment->education_subdivision_id
                );
            }

            if (
                in_array($role, [
                    'direction-etablissement',
                    'agent-verification',
                ], true)
                && $assignment->establishment_id
            ) {
                $query->orWhere(
                    'establishments.id',
                    $assignment->establishment_id
                );
            }
        }

        return $query;
    }

    /**
     * Vérifie si un établissement appartient au périmètre de l'utilisateur.
     */
    protected function canAccessEstablishment(
        User $user,
        int $establishmentId
    ): bool {
        return $this->accessibleEstablishments($user)
            ->whereKey($establishmentId)
            ->exists();
    }

    /**
     * Vérifie si l'utilisateur peut accéder au dossier d'un élève.
     *
     * Un élève est accessible lorsqu'il possède au moins une inscription
     * dans un établissement relevant du périmètre de l'utilisateur.
     */
    protected function canAccessStudent(
        User $user,
        Student $student
    ): bool {
        $establishmentIds = $this->accessibleEstablishments($user)
            ->select('establishments.id');

        return $student->enrollments()
            ->whereIn('establishment_id', $establishmentIds)
            ->exists();
    }

    /**
     * Restreint une requête Student aux dossiers accessibles.
     */
    protected function restrictStudentsQuery(
        Builder $query,
        User $user
    ): Builder {
        $establishmentIds = $this->accessibleEstablishments($user)
            ->select('establishments.id');

        return $query->whereHas('enrollments', function ($enrollments) use ($establishmentIds) {
            $enrollments->whereIn('establishment_id', $establishmentIds);
        });
    }

    /**
     * Restreint une requête Enrollment aux établissements accessibles.
     */
    protected function restrictEnrollmentsQuery(
        Builder $query,
        User $user
    ): Builder {
        $establishmentIds = $this->accessibleEstablishments($user)
            ->select('establishments.id');

        return $query->whereIn('establishment_id', $establishmentIds);
    }

    /**
     * Restreint une requête StudentTransfer :
     * l'origine ou la destination doit relever du périmètre de l'utilisateur.
     */
    protected function restrictTransfersQuery(
        Builder $query,
        User $user
    ): Builder {
        $establishmentIds = $this->accessibleEstablishments($user)
            ->select('establishments.id');

        return $query->where(function ($transfers) use ($establishmentIds) {
            $transfers
                ->whereIn('source_establishment_id', $establishmentIds)
                ->orWhereIn('destination_establishment_id', $establishmentIds);
        });
    }
}
