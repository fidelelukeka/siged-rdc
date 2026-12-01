<?php

namespace App\Policies;

use App\Models\AuditLog;
use App\Models\User;
use App\Models\UserRoleAssignment;
use Illuminate\Database\Eloquent\Builder;

class AuditLogPolicy
{
    /**
     * Profils autorisés à consulter les journaux métier.
     */
    private const VIEWER_ROLES = [
        "administration-centrale",
        "administration-provinciale",
        "sous-division",
        "direction-etablissement",
        "agent-verification",
    ];

    /**
     * Vérifie si l'utilisateur dispose de la permission
     * et d'au moins une affectation métier valide.
     */
    public function viewAny(User $user): bool
    {
        if (! $user->hasPermissionTo("audit.view", "web")) {
            return false;
        }

        return $this->activeRoleAssignments($user)
            ->contains(fn (UserRoleAssignment $assignment): bool =>
                $this->hasValidScope($assignment)
            );
    }

    /**
     * Vérifie l'accès à un événement d'audit individuel.
     */
    public function view(User $user, AuditLog $auditLog): bool
    {
        if (! $this->viewAny($user)) {
            return false;
        }

        return $this->scopeVisibleTo(
            AuditLog::query(),
            $user
        )->whereKey($auditLog->getKey())->exists();
    }

    /**
     * Filtre les événements accessibles selon les affectations
     * métier actives de l'utilisateur.
     *
     * Cette méthode doit obligatoirement être appliquée
     * aux requêtes de consultation des journaux.
     */
    public function scopeVisibleTo(
        Builder $query,
        User $user
    ): Builder {
        if (! $this->viewAny($user)) {
            return $query->whereRaw("1 = 0");
        }

        $assignments = $this->activeRoleAssignments($user);

        // Une affectation centrale globale donne accès à tous
        // les événements, y compris ceux sans périmètre géographique.
        foreach ($assignments as $assignment) {
            if (
                $assignment->role?->name === "administration-centrale"
                && $this->hasGlobalScope($assignment)
            ) {
                return $query;
            }
        }

        return $query->where(function (Builder $scope) use ($assignments): void {
            foreach ($assignments as $assignment) {
                $roleName = $assignment->role?->name;

                switch ($roleName) {
                    case "administration-provinciale":
                        if ($assignment->province_id !== null) {
                            $scope->orWhere(
                                "province_id",
                                $assignment->province_id
                            );
                        }
                        break;

                    case "sous-division":
                        if ($assignment->education_subdivision_id !== null) {
                            $scope->orWhere(
                                "education_subdivision_id",
                                $assignment->education_subdivision_id
                            );
                        }
                        break;

                    case "direction-etablissement":
                        if ($assignment->establishment_id !== null) {
                            $scope->orWhere(
                                "establishment_id",
                                $assignment->establishment_id
                            );
                        }
                        break;

                    case "agent-verification":
                        // L'agent consulte son périmètre le plus précis.
                        if ($assignment->establishment_id !== null) {
                            $scope->orWhere(
                                "establishment_id",
                                $assignment->establishment_id
                            );
                        } elseif ($assignment->education_subdivision_id !== null) {
                            $scope->orWhere(
                                "education_subdivision_id",
                                $assignment->education_subdivision_id
                            );
                        } elseif ($assignment->province_id !== null) {
                            $scope->orWhere(
                                "province_id",
                                $assignment->province_id
                            );
                        }
                        break;
                }
            }
        });
    }

    /**
     * Retourne les affectations actives et valides dans le temps.
     */
    private function activeRoleAssignments(User $user)
    {
        return $user->roleAssignments()
            ->with("role")
            ->where("is_active", true)
            ->where(function ($query): void {
                $query->whereNull("starts_at")
                    ->orWhereDate("starts_at", "<=", today());
            })
            ->where(function ($query): void {
                $query->whereNull("ends_at")
                    ->orWhereDate("ends_at", ">=", today());
            })
            ->whereHas("role", function ($query): void {
                $query->whereIn("name", self::VIEWER_ROLES);
            })
            ->get();
    }

    /**
     * Vérifie la validité géographique d'une affectation.
     */
    private function hasValidScope(UserRoleAssignment $assignment): bool
    {
        $roleName = $assignment->role?->name;

        return match ($roleName) {
            "administration-centrale" =>
                $this->hasGlobalScope($assignment),

            "administration-provinciale" =>
                $assignment->province_id !== null,

            "sous-division" =>
                $assignment->education_subdivision_id !== null,

            "direction-etablissement" =>
                $assignment->establishment_id !== null,

            "agent-verification" =>
                $assignment->establishment_id !== null
                || $assignment->education_subdivision_id !== null
                || $assignment->province_id !== null,

            default => false,
        };
    }

    /**
     * Une affectation centrale globale ne possède aucun périmètre.
     */
    private function hasGlobalScope(UserRoleAssignment $assignment): bool
    {
        return $assignment->province_id === null
            && $assignment->education_subdivision_id === null
            && $assignment->establishment_id === null;
    }
}