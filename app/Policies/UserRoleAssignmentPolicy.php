<?php

namespace App\Policies;

use App\Models\User;
use App\Models\UserRoleAssignment;
use Illuminate\Support\Facades\DB;

class UserRoleAssignmentPolicy
{
    /**
     * Rôles pouvant administrer les affectations.
     */
    private const MANAGER_ROLES = [
        'administration-centrale',
        'administration-provinciale',
        'sous-division',
        'direction-etablissement',
    ];

    /**
     * Rôles attribuables par chaque niveau hiérarchique.
     */
    private const DELEGATION = [
        'administration-centrale' => [
            'administration-centrale',
            'administration-provinciale',
            'sous-division',
            'direction-etablissement',
            'agent-verification',
            'admin-technique',
        ],

        'administration-provinciale' => [
            'sous-division',
            'direction-etablissement',
            'agent-verification',
        ],

        'sous-division' => [
            'direction-etablissement',
            'agent-verification',
        ],

        'direction-etablissement' => [
            'agent-verification',
        ],
    ];

    /**
     * Consultation de la liste des affectations.
     */
    public function viewAny(User $user): bool
    {
        return $user->roleAssignments()
            ->with('role')
            ->where('is_active', true)
            ->where(function ($query) {
                $query->whereNull('starts_at')
                    ->orWhereDate('starts_at', '<=', today());
            })
            ->where(function ($query) {
                $query->whereNull('ends_at')
                    ->orWhereDate('ends_at', '>=', today());
            })
            ->whereHas('role', function ($query) {
                $query->whereIn('name', [
                    ...self::MANAGER_ROLES,
                    'agent-verification',
                ]);
            })
            ->exists();
    }

    /**
     * Consultation d'une affectation particulière.
     */
    public function view(
        User $user,
        UserRoleAssignment $assignment
    ): bool {
        return $this->canAccessAssignment($user, $assignment);
    }

    /**
     * Autorisation générale d'ouvrir la création.
     * La méthode assign() vérifie ensuite le rôle et le périmètre précis.
     */
    public function create(User $user): bool
    {
        return $user->roleAssignments()
            ->with('role')
            ->where('is_active', true)
            ->where(function ($query) {
                $query->whereNull('starts_at')
                    ->orWhereDate('starts_at', '<=', today());
            })
            ->where(function ($query) {
                $query->whereNull('ends_at')
                    ->orWhereDate('ends_at', '>=', today());
            })
            ->whereHas('role', function ($query) {
                $query->whereIn('name', self::MANAGER_ROLES);
            })
            ->exists();
    }


    public function assign(
        User $actor,
        User $targetUser,
        string $roleName,
        array $scope
    ): bool {
        // Interdire l'auto-attribution.
        if ($actor->is($targetUser)) {
            return false;
        }


        // Une affectation métier active et valide est obligatoire.
        $assignments = $actor->roleAssignments()
            ->with('role')
            ->where('is_active', true)
            ->where(function ($query) {
                $query->whereNull('starts_at')
                    ->orWhereDate('starts_at', '<=', today());
            })
            ->where(function ($query) {
                $query->whereNull('ends_at')
                    ->orWhereDate('ends_at', '>=', today());
            })
            ->get();

        foreach ($assignments as $assignment) {
            $actorRole = $assignment->role?->name;

            if (!$actorRole) {
                continue;
            }

            // Le rôle exact doit être autorisé à déléguer.
            if (!in_array($roleName, self::DELEGATION[$actorRole] ?? [], true)) {
                continue;
            }

            // Administration centrale : uniquement une affectation
            // centrale globale, sans périmètre géographique.
            if ($actorRole === 'administration-centrale') {
                if (
                    $assignment->province_id === null
                    && $assignment->education_subdivision_id === null
                    && $assignment->establishment_id === null
                ) {
                    return true;
                }

                continue;
            }

            if ($this->assignmentCoversScope($assignment, $scope)) {
                return true;
            }
        }

        return false;
    }
    /**
     * Modification d'une affectation existante.
     */
    public function update(
        User $user,
        UserRoleAssignment $assignment
    ): bool {
        return $this->canManageAssignment($user, $assignment);
    }

    /**
     * Désactivation d'une affectation.
     */
    public function deactivate(
        User $user,
        UserRoleAssignment $assignment
    ): bool {
        return $this->canManageAssignment($user, $assignment);
    }


    /**
     * Vérifie si l'utilisateur peut gérer une affectation existante.
     */
    private function canManageAssignment(
        User $user,
        UserRoleAssignment $assignment
    ): bool {
        $targetRoleName = $assignment->role?->name;

        if (!$targetRoleName) {
            return false;
        }

        foreach ($this->activeRoleAssignments($user) as $actorAssignment) {
            $roleName = $actorAssignment->role?->name;

            if (!$roleName) {
                continue;
            }

            // Administration centrale : périmètre global obligatoire.
            if ($roleName === 'administration-centrale') {
                $isGlobal =
                    $actorAssignment->province_id === null
                    && $actorAssignment->education_subdivision_id === null
                    && $actorAssignment->establishment_id === null;

                if (
                    $isGlobal
                    && in_array(
                        $targetRoleName,
                        self::DELEGATION['administration-centrale'],
                        true
                    )
                ) {
                    return true;
                }

                continue;
            }

            // Vérifier que le rôle de l'acteur peut gérer
            // le rôle de l'affectation cible.
            if (!in_array($roleName, self::MANAGER_ROLES, true)) {
                continue;
            }

            if (!in_array(
                $targetRoleName,
                self::DELEGATION[$roleName] ?? [],
                true
            )) {
                continue;
            }

            // Vérifier ensuite la correspondance des périmètres.
            if ($this->assignmentCoversScope(
                $actorAssignment,
                [
                    'province_id' => $assignment->province_id,
                    'education_subdivision_id' => $assignment->education_subdivision_id,
                    'establishment_id' => $assignment->establishment_id,
                ]
            )) {
                return true;
            }
        }

        return false;
    }

    /**
     * Vérifie si l'utilisateur peut consulter une affectation.
     *
     * Les agents de vérification bénéficient uniquement de la consultation.
     */
    private function canAccessAssignment(
        User $user,
        UserRoleAssignment $assignment
    ): bool {
        foreach ($this->activeRoleAssignments($user) as $actorAssignment) {
            $roleName = $actorAssignment->role?->name;

            if (!$roleName) {
                continue;
            }

            // Administration centrale : accès global uniquement.
            if ($roleName === 'administration-centrale') {
                if (
                    $actorAssignment->province_id === null
                    && $actorAssignment->education_subdivision_id === null
                    && $actorAssignment->establishment_id === null
                ) {
                    return true;
                }

                continue;
            }

            // Les autres rôles doivent correspondre à leur périmètre.
            if (!in_array($roleName, [
                ...self::MANAGER_ROLES,
                'agent-verification',
            ], true)) {
                continue;
            }

            if ($this->assignmentCoversScope(
                $actorAssignment,
                [
                    'province_id' => $assignment->province_id,
                    'education_subdivision_id' => $assignment->education_subdivision_id,
                    'establishment_id' => $assignment->establishment_id,
                ]
            )) {
                return true;
            }
        }

        return false;
    }

    /**
     * Retourne uniquement les affectations métier actives et valides.
     */
    private function activeRoleAssignments(User $user)
    {
        return $user->roleAssignments()
            ->with('role')
            ->where('is_active', true)
            ->where(function ($query) {
                $query->whereNull('starts_at')
                    ->orWhereDate('starts_at', '<=', today());
            })
            ->where(function ($query) {
                $query->whereNull('ends_at')
                    ->orWhereDate('ends_at', '>=', today());
            })
            ->get();
    }


    private function assignmentCoversScope(
        UserRoleAssignment $assignment,
        array $scope
    ): bool {
        $roleName = $assignment->role?->name;

        $provinceId = $scope['province_id'] ?? null;
        $subdivisionId = $scope['education_subdivision_id'] ?? null;
        $establishmentId = $scope['establishment_id'] ?? null;

        // Résoudre le périmètre d'un établissement.
        if ($establishmentId !== null) {
            $establishment = DB::table('establishments')
                ->where('id', $establishmentId)
                ->whereNull('deleted_at')
                ->first(['id', 'education_subdivision_id']);

            if (!$establishment) {
                return false;
            }

            $subdivisionId = $establishment->education_subdivision_id;
        }

        // Résoudre la province à partir de la sous-division.
        if ($subdivisionId !== null) {
            $subdivision = DB::table('education_subdivisions')
                ->join(
                    'education_provinces',
                    'education_provinces.id',
                    '=',
                    'education_subdivisions.education_province_id'
                )
                ->where('education_subdivisions.id', $subdivisionId)
                ->whereNull('education_subdivisions.deleted_at')
                ->whereNull('education_provinces.deleted_at')
                ->first(['education_provinces.province_id']);

            if (!$subdivision) {
                return false;
            }

            $provinceId = $provinceId ?? $subdivision->province_id;
        }


        return match ($roleName) {
            'administration-provinciale' =>
                $provinceId !== null
                && $assignment->province_id !== null
                && (int) $assignment->province_id === (int) $provinceId,

            'sous-division' =>
                $subdivisionId !== null
                && $assignment->education_subdivision_id !== null
                && (int) $assignment->education_subdivision_id === (int) $subdivisionId,

            'direction-etablissement' =>
                $establishmentId !== null
                && $assignment->establishment_id !== null
                && (int) $assignment->establishment_id === (int) $establishmentId,

            // L'agent de vérification consulte uniquement son périmètre
            // et les niveaux inférieurs de la hiérarchie.
            'agent-verification' =>
                (
                    $assignment->establishment_id !== null
                    && $establishmentId !== null
                    && (int) $assignment->establishment_id === (int) $establishmentId
                )
                || (
                    $assignment->education_subdivision_id !== null
                    && $subdivisionId !== null
                    && (int) $assignment->education_subdivision_id === (int) $subdivisionId
                )
                || (
                    $assignment->province_id !== null
                    && $provinceId !== null
                    && (int) $assignment->province_id === (int) $provinceId
                ),

            default => false,
        };
    }
}
