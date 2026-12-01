<?php

namespace App\Services;

use App\Models\User;
use App\Models\UserRoleAssignment;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;

class UserRoleAssignmentService
{

    /**
     * Crée une affectation métier pour un utilisateur.
     *
     * @param User $actor Utilisateur qui effectue l'opération.
     * @param User $targetUser Utilisateur qui reçoit l'affectation.
     * @param array $data Données de l'affectation.
     */
    public function assign(
        User $actor,
        User $targetUser,
        array $data
    ): UserRoleAssignment {
        $validated = $this->validateAssignment($data);

        return DB::transaction(function () use (
            $actor,
            $targetUser,
            $validated
        ) {
            // Verrouille le bénéficiaire pour éviter les conflits
            // lors de la création de plusieurs affectations principales.
            $lockedTargetUser = User::query()
                ->lockForUpdate()
                ->findOrFail($targetUser->id);

            $role = Role::query()
                ->findOrFail($validated['role_id']);

            // Vérification du périmètre correspondant au rôle.
            $this->validateRoleScope($role->name, $validated);

            // Vérification des autorisations de l'acteur.
            if (!$actor->can(
                'assign',
                [
                    UserRoleAssignment::class,
                    $lockedTargetUser,
                    $role->name,
                    $validated,
                ]
            )) {
                throw new \Illuminate\Auth\Access\AuthorizationException(
                    "Vous n'êtes pas autorisé à attribuer ce rôle dans ce périmètre."
                );
            }

            $isActive = $validated['is_active'] ?? true;
            $isPrimary = $validated['is_primary'] ?? false;

            if ($isPrimary && !$isActive) {
                throw ValidationException::withMessages([
                    'is_primary' => [
                        'Une affectation inactive ne peut pas être principale.',
                    ],
                ]);
            }

            // Empêche les doublons d'affectations actives identiques.
            if ($isActive) {
                $duplicateExists = UserRoleAssignment::query()
                    ->where('user_id', $lockedTargetUser->id)
                    ->where('role_id', $role->id)
                    ->where('is_active', true)
                    ->when(
                        $validated['province_id'] ?? null,
                        fn ($query, $value) => $query->where('province_id', $value),
                        fn ($query) => $query->whereNull('province_id')
                    )
                    ->when(
                        $validated['education_subdivision_id'] ?? null,
                        fn ($query, $value) => $query->where('education_subdivision_id', $value),
                        fn ($query) => $query->whereNull('education_subdivision_id')
                    )
                    ->when(
                        $validated['establishment_id'] ?? null,
                        fn ($query, $value) => $query->where('establishment_id', $value),
                        fn ($query) => $query->whereNull('establishment_id')
                    )
                    ->exists();

                if ($duplicateExists) {
                    throw ValidationException::withMessages([
                        'role_id' => [
                            'Cet utilisateur possède déjà une affectation active identique pour ce rôle et ce périmètre.',
                        ],
                    ]);
                }
            }

            // Récupère les anciennes affectations principales avant remplacement.
            $previousPrimaryAssignments = collect();

            if ($isPrimary) {
                $previousPrimaryAssignments = UserRoleAssignment::query()
                    ->where('user_id', $lockedTargetUser->id)
                    ->where('is_primary', true)
                    ->where('is_active', true)
                    ->lockForUpdate()
                    ->get();

                $previousSnapshots = $previousPrimaryAssignments
                    ->mapWithKeys(fn (UserRoleAssignment $item) => [
                        $item->id => $this->assignmentSnapshot($item),
                    ]);

                UserRoleAssignment::query()
                    ->where('user_id', $lockedTargetUser->id)
                    ->where('is_primary', true)
                    ->where('is_active', true)
                    ->update([
                        'is_primary' => false,
                    ]);

                // Journalise chaque ancienne affectation démotée.
                foreach ($previousPrimaryAssignments as $previousAssignment) {
                    $oldValues = $previousSnapshots[$previousAssignment->id];

                    $previousAssignment->is_primary = false;

                    app(AuditService::class)->record([
                        'category' => 'business',
                        'action' => 'user_role_assignment.primary_replaced',
                        'description' => 'Retrait du statut principal lors de la création d’une nouvelle affectation.',
                        'auditable' => $previousAssignment,
                        'old_values' => $oldValues,
                        'new_values' => $this->assignmentSnapshot($previousAssignment),
                    ], $actor);
                }
            }

            // Création de la nouvelle affectation.
            $assignment = UserRoleAssignment::create([
                ...$validated,
                'user_id' => $lockedTargetUser->id,
                'is_active' => $isActive,
                'is_primary' => $isPrimary,
            ]);

            // Journalise la création.
            app(AuditService::class)->record([
                'category' => 'business',
                'action' => 'user_role_assignment.created',
                'description' => 'Création d’une affectation de rôle.',
                'auditable' => $assignment,
                'old_values' => null,
                'new_values' => $this->assignmentSnapshot($assignment),
            ], $actor);

            return $assignment;

        });
    }


    /**
     * Modifie les dates et le statut principal d'une affectation.
     *
     * Le bénéficiaire, le rôle et le périmètre sont immuables.
     */
    public function update(
        User $actor,
        UserRoleAssignment $assignment,
        array $data
    ): UserRoleAssignment {
        $allowedFields = [
            'starts_at',
            'ends_at',
            'is_primary',
        ];

        $unsupportedFields = array_diff(
            array_keys($data),
            $allowedFields
        );

        if ($unsupportedFields !== []) {
            throw ValidationException::withMessages([
                'assignment' => [
                    'Le bénéficiaire, le rôle, le périmètre et le statut actif ne peuvent pas être modifiés. Créez une nouvelle affectation si nécessaire.',
                ],
            ]);
        }

        if ($data === []) {
            throw ValidationException::withMessages([
                'assignment' => [
                    'Aucune donnée à modifier.',
                ],
            ]);
        }

        return DB::transaction(function () use (
            $actor,
            $assignment,
            $data
        ) {
            // Verrouille le bénéficiaire pour protéger
            // l'unicité de son affectation principale.
            $lockedUser = User::query()
                ->lockForUpdate()
                ->findOrFail($assignment->user_id);

            // Verrouille l'affectation à modifier.
            $lockedAssignment = UserRoleAssignment::query()
                ->lockForUpdate()
                ->findOrFail($assignment->id);

            // Vérifie les autorisations métier.
            if (!$actor->can('update', $lockedAssignment)) {
                throw new AuthorizationException(
                    "Vous n'êtes pas autorisé à modifier cette affectation."
                );
            }

            if (!$lockedAssignment->is_active) {
                throw ValidationException::withMessages([
                    'assignment' => [
                        'Une affectation inactive ne peut pas être modifiée.',
                    ],
                ]);
            }

            // Les dates existantes sont conservées si elles ne
            // sont pas présentes dans les nouvelles données.
            $validationData = [
                'starts_at' => $lockedAssignment->starts_at?->toDateString(),
                'ends_at' => $lockedAssignment->ends_at?->toDateString(),
            ];

            $validationData = array_merge(
                $validationData,
                $data
            );

            $validated = Validator::make($validationData, [
                'starts_at' => [
                    'nullable',
                    'date',
                ],
                'ends_at' => [
                    'nullable',
                    'date',
                ],
                'is_primary' => [
                    'sometimes',
                    'boolean',
                ],
            ])->validate();

            // Vérifie la cohérence des dates, y compris lorsque
            // une seule des deux dates est modifiée.
            if (
                !empty($validationData['starts_at'])
                && !empty($validationData['ends_at'])
                && strtotime($validationData['ends_at'])
                    < strtotime($validationData['starts_at'])
            ) {
                throw ValidationException::withMessages([
                    'ends_at' => [
                        'La date de fin doit être postérieure ou égale à la date de début.',
                    ],
                ]);
            }

            $changes = array_intersect_key(
                $validated,
                array_flip(array_keys($data))
            );

            $oldSnapshot = $this->assignmentSnapshot($lockedAssignment);

            $isPrimary = $changes['is_primary']
                ?? $lockedAssignment->is_primary;

            
            $previousPrimaryAssignments = collect();

            if ($isPrimary) {
                $previousPrimaryAssignments = UserRoleAssignment::query()
                    ->where('user_id', $lockedUser->id)
                    ->where('id', '!=', $lockedAssignment->id)
                    ->where('is_active', true)
                    ->where('is_primary', true)
                    ->lockForUpdate()
                    ->get();

                $previousSnapshots = $previousPrimaryAssignments
                    ->mapWithKeys(fn (UserRoleAssignment $item) => [
                        $item->id => $this->assignmentSnapshot($item),
                    ]);

                UserRoleAssignment::query()
                    ->where('user_id', $lockedUser->id)
                    ->where('id', '!=', $lockedAssignment->id)
                    ->where('is_active', true)
                    ->where('is_primary', true)
                    ->update([
                        'is_primary' => false,
                    ]);

                foreach ($previousPrimaryAssignments as $previousAssignment) {
                    $oldValues = $previousSnapshots[$previousAssignment->id];

                    $previousAssignment->is_primary = false;

                    app(AuditService::class)->record([
                        'category' => 'business',
                        'action' => 'user_role_assignment.primary_replaced',
                        'description' => 'Retrait du statut principal lors de la modification d’une affectation.',
                        'auditable' => $previousAssignment,
                        'old_values' => $oldValues,
                        'new_values' => $this->assignmentSnapshot($previousAssignment),
                    ], $actor);
                }
            }

            $lockedAssignment->fill($changes);
            $lockedAssignment->save();

            $lockedAssignment->refresh();

            $newSnapshot = $this->assignmentSnapshot($lockedAssignment);

            // Évite de créer un événement si aucune valeur n'a réellement changé.
            if ($oldSnapshot !== $newSnapshot) {
                app(AuditService::class)->record([
                    'category' => 'business',
                    'action' => 'user_role_assignment.updated',
                    'description' => 'Modification des dates ou du statut principal d’une affectation.',
                    'auditable' => $lockedAssignment,
                    'old_values' => $oldSnapshot,
                    'new_values' => $newSnapshot,
                ], $actor);
            }

            return $lockedAssignment;
        });
    }

    /**
     * Désactive une affectation sans supprimer son historique.
     */
    public function deactivate(
        User $actor,
        UserRoleAssignment $assignment
    ): UserRoleAssignment {
        return DB::transaction(function () use (
            $actor,
            $assignment
        ) {
            // Verrouille le bénéficiaire.
            $lockedUser = User::query()
                ->lockForUpdate()
                ->findOrFail($assignment->user_id);

            // Verrouille l'affectation.
            $lockedAssignment = UserRoleAssignment::query()
                ->lockForUpdate()
                ->findOrFail($assignment->id);

            // Vérifie les autorisations métier.
            if (!$actor->can('deactivate', $lockedAssignment)) {
                throw new AuthorizationException(
                    "Vous n'êtes pas autorisé à désactiver cette affectation."
                );
            }

            // Désactivation idempotente : si elle est déjà inactive,
            // on retourne simplement l'affectation.
            if (!$lockedAssignment->is_active) {
                return $lockedAssignment;
            }

            $oldSnapshot = $this->assignmentSnapshot($lockedAssignment);

            // Désactive sans supprimer l'enregistrement.
            $lockedAssignment->is_active = false;
            $lockedAssignment->is_primary = false;
            $lockedAssignment->save();

            $lockedAssignment->refresh();

            app(AuditService::class)->record([
                'category' => 'business',
                'action' => 'user_role_assignment.deactivated',
                'description' => 'Désactivation d’une affectation sans suppression de son historique.',
                'auditable' => $lockedAssignment,
                'old_values' => $oldSnapshot,
                'new_values' => $this->assignmentSnapshot($lockedAssignment),
            ], $actor);

            return $lockedAssignment;
        });
    }

    /**
     * Produit une photographie stable d'une affectation pour le journal d'audit.
     */
    private function assignmentSnapshot(UserRoleAssignment $assignment): array
    {
        $assignment->loadMissing([
            'role',
            'province',
            'educationSubdivision.educationProvince.province',
            'establishment.educationSubdivision.educationProvince.province',
        ]);

        $subdivision = $assignment->educationSubdivision
            ?? $assignment->establishment?->educationSubdivision;

        $province = $assignment->province
            ?? $subdivision?->educationProvince?->province;

        return [
            'user_id' => $assignment->user_id,
            'role_id' => $assignment->role_id,
            'role' => $assignment->role?->name,

            'province_id' => $assignment->province_id ?? $province?->id,
            'province_name' => $province?->name,

            'education_subdivision_id' =>
                $assignment->education_subdivision_id
                ?? $assignment->establishment?->education_subdivision_id
                ?? $subdivision?->id,

            'subdivision_name' => $subdivision?->name,

            'establishment_id' => $assignment->establishment_id,
            'establishment_name' => $assignment->establishment?->name,

            'is_active' => $assignment->is_active,
            'is_primary' => $assignment->is_primary,

            'starts_at' => $assignment->starts_at?->toDateString(),
            'ends_at' => $assignment->ends_at?->toDateString(),
        ];
    }

    /**
     * Valide les données générales et les structures de rattachement.
     */
    private function validateAssignment(array $data): array
    {
        return Validator::make($data, [

            'role_id' => [
                'required',
                'integer',
                'exists:roles,id',
            ],

            'province_id' => [
                'nullable',
                'integer',
                Rule::exists('provinces', 'id')
                    ->where('is_active', true)
                    ->whereNull('deleted_at'),
            ],

            'education_subdivision_id' => [
                'nullable',
                'integer',
                Rule::exists('education_subdivisions', 'id')
                    ->where('is_active', true)
                    ->whereNull('deleted_at'),
            ],

            'establishment_id' => [
                'nullable',
                'integer',
                Rule::exists('establishments', 'id')
                    ->where('is_active', true)
                    ->whereNull('deleted_at'),
            ],

            'is_primary' => [
                'sometimes',
                'boolean',
            ],

            'is_active' => [
                'sometimes',
                'boolean',
            ],

            'starts_at' => [
                'nullable',
                'date',
            ],

            'ends_at' => [
                'nullable',
                'date',
                'after_or_equal:starts_at',
            ],

        ], [
            'province_id.exists' =>
                'La province sélectionnée est inexistante ou inactive.',

            'education_subdivision_id.exists' =>
                'La sous-division sélectionnée est inexistante ou inactive.',

            'establishment_id.exists' =>
                'L’établissement sélectionné est inexistant ou inactif.',

            'ends_at.after_or_equal' =>
                'La date de fin doit être postérieure ou égale à la date de début.',
        ])->validate();
    }

    /**
     * Vérifie la correspondance entre le rôle et son périmètre.
     */
    private function validateRoleScope(string $roleName, array $data): void
    {
        $hasProvince = !empty($data['province_id']);
        $hasSubdivision = !empty($data['education_subdivision_id']);
        $hasEstablishment = !empty($data['establishment_id']);

        $valid = match ($roleName) {

            // Accès global
            'administration-centrale',
            'admin-technique' =>
                !$hasProvince
                && !$hasSubdivision
                && !$hasEstablishment,

            // Périmètre provincial
            'administration-provinciale' =>
                $hasProvince
                && !$hasSubdivision
                && !$hasEstablishment,

            // Périmètre de sous-division
            'sous-division' =>
                !$hasProvince
                && $hasSubdivision
                && !$hasEstablishment,

            // Périmètre d'établissement
            'direction-etablissement' =>
                !$hasProvince
                && !$hasSubdivision
                && $hasEstablishment,

            // Un seul périmètre parmi les trois possibilités
            'agent-verification' =>
                (
                    (int) $hasProvince +
                    (int) $hasSubdivision +
                    (int) $hasEstablishment
                ) === 1,

            default => false,
        };

        if (!$valid) {
            throw ValidationException::withMessages([
                'role_id' => [
                    "Le périmètre sélectionné n'est pas autorisé pour le rôle {$roleName}.",
                ],
            ]);
        }
    }
}
