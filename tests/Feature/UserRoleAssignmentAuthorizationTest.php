
<?php

use App\Models\AdministrativeArea;
use App\Models\EducationProvince;
use App\Models\EducationSubdivision;
use App\Models\Establishment;
use App\Models\Province;
use App\Models\User;
use App\Models\UserRoleAssignment;
use App\Services\UserRoleAssignmentService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;

/*
|--------------------------------------------------------------------------
| Helpers de tests SIGED-RDC
|--------------------------------------------------------------------------
*/

function sigedCreateRole(string $name): Role
{
    return Role::firstOrCreate([
        'name' => $name,
        'guard_name' => 'web',
    ]);
}

function sigedCreateProvince(string $suffix = '01'): Province
{
    return Province::create([
        'code' => "P-{$suffix}",
        'name' => "Province {$suffix}",
        'is_active' => true,
    ]);
}

function sigedCreateSubdivision(Province $province, string $suffix = '01'): EducationSubdivision
{
    $educationProvince = EducationProvince::create([
        'province_id' => $province->id,
        'code' => "EP-{$suffix}",
        'name' => "Province éducative {$suffix}",
        'is_active' => true,
    ]);

    return EducationSubdivision::create([
        'education_province_id' => $educationProvince->id,
        'code' => "SD-{$suffix}",
        'name' => "Sous-division {$suffix}",
        'is_active' => true,
    ]);
}

function sigedCreateEstablishment(
    EducationSubdivision $subdivision,
    string $suffix = '01'
): Establishment {
    return Establishment::create([
        'code' => "ET-{$suffix}",
        'name' => "Établissement {$suffix}",
        'education_subdivision_id' => $subdivision->id,
        'connectivity_status' => 'to_confirm',
        'is_active' => true,
    ]);
}

function sigedCreateActor(
    string $roleName,
    array $scope = [],
    array $dates = []
): User {
    $user = User::factory()->create();

    $role = sigedCreateRole($roleName);

    // Affectation Spatie utilisée par le Policy actuel.
    $user->assignRole($role);

    // Affectation métier avec périmètre.
    UserRoleAssignment::create([
        'user_id' => $user->id,
        'role_id' => $role->id,
        'province_id' => $scope['province_id'] ?? null,
        'education_subdivision_id' => $scope['education_subdivision_id'] ?? null,
        'establishment_id' => $scope['establishment_id'] ?? null,
        'is_primary' => true,
        'is_active' => $dates['is_active'] ?? true,
        'starts_at' => $dates['starts_at'] ?? null,
        'ends_at' => $dates['ends_at'] ?? null,
    ]);

    return $user;
}

function sigedCanAssign(
    User $actor,
    User $target,
    string $roleName,
    array $scope = []
): bool {
    return Gate::forUser($actor)->allows('assign', [
        UserRoleAssignment::class,
        $target,
        $roleName,
        $scope,
    ]);
}

/*
|--------------------------------------------------------------------------
| 1. Administration centrale
|--------------------------------------------------------------------------
*/

it('allows central administration to assign all six reference roles', function () {
    $actor = sigedCreateActor('administration-centrale');

    $target = User::factory()->create();

    $roles = [
        'administration-centrale',
        'administration-provinciale',
        'sous-division',
        'direction-etablissement',
        'agent-verification',
        'admin-technique',
    ];

    foreach ($roles as $roleName) {
        expect(sigedCanAssign(
            $actor,
            $target,
            $roleName
        ))->toBeTrue();
    }
});

/*
|--------------------------------------------------------------------------
| 2. Administration provinciale
|--------------------------------------------------------------------------
*/

it('allows provincial administration to assign permitted roles in its province', function () {
    $province = sigedCreateProvince();

    $actor = sigedCreateActor(
        'administration-provinciale',
        ['province_id' => $province->id]
    );

    $subdivision = sigedCreateSubdivision($province);

    $establishment = sigedCreateEstablishment($subdivision);

    $target = User::factory()->create();

    expect(sigedCanAssign(
        $actor,
        $target,
        'sous-division',
        ['education_subdivision_id' => $subdivision->id]
    ))->toBeTrue();

    expect(sigedCanAssign(
        $actor,
        $target,
        'direction-etablissement',
        ['establishment_id' => $establishment->id]
    ))->toBeTrue();

    expect(sigedCanAssign(
        $actor,
        $target,
        'agent-verification',
        ['province_id' => $province->id]
    ))->toBeTrue();
});

it('prevents provincial administration from assigning central administration', function () {
    $province = sigedCreateProvince();

    $actor = sigedCreateActor(
        'administration-provinciale',
        ['province_id' => $province->id]
    );

    $target = User::factory()->create();

    expect(sigedCanAssign(
        $actor,
        $target,
        'administration-centrale'
    ))->toBeFalse();
});

it('prevents provincial administration from assigning roles outside its province', function () {
    $provinceA = sigedCreateProvince('01');
    $provinceB = sigedCreateProvince('02');

    $actor = sigedCreateActor(
        'administration-provinciale',
        ['province_id' => $provinceA->id]
    );

    $subdivisionB = sigedCreateSubdivision($provinceB);

    $target = User::factory()->create();

    expect(sigedCanAssign(
        $actor,
        $target,
        'sous-division',
        ['education_subdivision_id' => $subdivisionB->id]
    ))->toBeFalse();
});

/*
|--------------------------------------------------------------------------
| 3. Sous-division
|--------------------------------------------------------------------------
*/

it('allows a subdivision to assign establishment and verification roles in its scope', function () {
    $province = sigedCreateProvince();

    $subdivision = sigedCreateSubdivision($province);

    $establishment = sigedCreateEstablishment($subdivision);

    $actor = sigedCreateActor(
        'sous-division',
        ['education_subdivision_id' => $subdivision->id]
    );

    $target = User::factory()->create();

    expect(sigedCanAssign(
        $actor,
        $target,
        'direction-etablissement',
        ['establishment_id' => $establishment->id]
    ))->toBeTrue();

    expect(sigedCanAssign(
        $actor,
        $target,
        'agent-verification',
        ['education_subdivision_id' => $subdivision->id]
    ))->toBeTrue();
});

it('prevents a subdivision from assigning provincial administration', function () {
    $province = sigedCreateProvince();

    $subdivision = sigedCreateSubdivision($province);

    $actor = sigedCreateActor(
        'sous-division',
        ['education_subdivision_id' => $subdivision->id]
    );

    $target = User::factory()->create();

    expect(sigedCanAssign(
        $actor,
        $target,
        'administration-provinciale',
        ['province_id' => $province->id]
    ))->toBeFalse();
});

/*
|--------------------------------------------------------------------------
| 4. Direction d'établissement
|--------------------------------------------------------------------------
*/

it('allows establishment direction to assign only verification roles in its establishment', function () {
    $province = sigedCreateProvince();

    $subdivision = sigedCreateSubdivision($province);

    $establishment = sigedCreateEstablishment($subdivision);

    $actor = sigedCreateActor(
        'direction-etablissement',
        ['establishment_id' => $establishment->id]
    );

    $target = User::factory()->create();

    expect(sigedCanAssign(
        $actor,
        $target,
        'agent-verification',
        ['establishment_id' => $establishment->id]
    ))->toBeTrue();

    expect(sigedCanAssign(
        $actor,
        $target,
        'sous-division',
        ['education_subdivision_id' => $subdivision->id]
    ))->toBeFalse();
});

/*
|--------------------------------------------------------------------------
| 5. Agent de vérification
|--------------------------------------------------------------------------
*/

it('prevents verification agents from assigning roles', function () {
    $province = sigedCreateProvince();

    $actor = sigedCreateActor(
        'agent-verification',
        ['province_id' => $province->id]
    );

    $target = User::factory()->create();

    expect(sigedCanAssign(
        $actor,
        $target,
        'agent-verification',
        ['province_id' => $province->id]
    ))->toBeFalse();
});

/*
|--------------------------------------------------------------------------
| 6. Administrateur technique
|--------------------------------------------------------------------------
*/

it('prevents technical administrators from assigning business roles', function () {
    $actor = sigedCreateActor('admin-technique');

    $target = User::factory()->create();

    expect(sigedCanAssign(
        $actor,
        $target,
        'agent-verification'
    ))->toBeFalse();

    expect(sigedCanAssign(
        $actor,
        $target,
        'administration-provinciale'
    ))->toBeFalse();
});

/*
|--------------------------------------------------------------------------
| 7. Protection contre l'auto-attribution
|--------------------------------------------------------------------------
*/

it('prevents users from assigning roles to themselves', function () {
    $actor = sigedCreateActor('administration-centrale');

    expect(sigedCanAssign(
        $actor,
        $actor,
        'administration-provinciale'
    ))->toBeFalse();
});

/*
|--------------------------------------------------------------------------
| 8. Validité temporelle des affectations
|--------------------------------------------------------------------------
*/

it('rejects assignment when the actor business assignment is inactive', function () {
    $province = sigedCreateProvince();

    $actor = sigedCreateActor(
        'administration-provinciale',
        ['province_id' => $province->id],
        ['is_active' => false]
    );

    $target = User::factory()->create();

    expect(sigedCanAssign(
        $actor,
        $target,
        'agent-verification',
        ['province_id' => $province->id]
    ))->toBeFalse();
});

it('rejects assignment when the actor business assignment has expired', function () {
    $province = sigedCreateProvince();

    $actor = sigedCreateActor(
        'administration-provinciale',
        ['province_id' => $province->id],
        ['ends_at' => now()->subDay()->toDateString()]
    );

    $target = User::factory()->create();

    expect(sigedCanAssign(
        $actor,
        $target,
        'agent-verification',
        ['province_id' => $province->id]
    ))->toBeFalse();
});

/*
|--------------------------------------------------------------------------
| 9. Service d'attribution
|--------------------------------------------------------------------------
*/

it('creates a valid role assignment through the service', function () {
    $actor = sigedCreateActor('administration-centrale');

    $target = User::factory()->create();

    $role = sigedCreateRole('administration-provinciale');

    $province = sigedCreateProvince();

    $assignment = app(UserRoleAssignmentService::class)->assign(
        $actor,
        $target,
        [
            'role_id' => $role->id,
            'province_id' => $province->id,
            'is_primary' => true,
            'is_active' => true,
        ]
    );

    expect($assignment)->toBeInstanceOf(UserRoleAssignment::class)
        ->and($assignment->user_id)->toBe($target->id)
        ->and($assignment->role_id)->toBe($role->id)
        ->and($assignment->province_id)->toBe($province->id)
        ->and($assignment->is_primary)->toBeTrue();
});

it('rejects an assignment with an invalid role scope', function () {
    $actor = sigedCreateActor('administration-centrale');

    $target = User::factory()->create();

    $role = sigedCreateRole('administration-provinciale');

    $province = sigedCreateProvince();

    $subdivision = sigedCreateSubdivision($province);

    expect(fn () => app(UserRoleAssignmentService::class)->assign(
        $actor,
        $target,
        [
            'role_id' => $role->id,
            'province_id' => $province->id,
            'education_subdivision_id' => $subdivision->id,
        ]
    ))->toThrow(ValidationException::class);
});

it('rejects a primary assignment that is inactive', function () {
    $actor = sigedCreateActor('administration-centrale');

    $target = User::factory()->create();

    $role = sigedCreateRole('administration-provinciale');

    $province = sigedCreateProvince();

    expect(fn () => app(UserRoleAssignmentService::class)->assign(
        $actor,
        $target,
        [
            'role_id' => $role->id,
            'province_id' => $province->id,
            'is_primary' => true,
            'is_active' => false,
        ]
    ))->toThrow(ValidationException::class);
});

it('replaces the previous active primary assignment', function () {
    $actor = sigedCreateActor('administration-centrale');

    $target = User::factory()->create();

    $oldProvince = sigedCreateProvince('01');
    $newProvince = sigedCreateProvince('02');

    $role = sigedCreateRole('administration-provinciale');

    $oldAssignment = UserRoleAssignment::create([
        'user_id' => $target->id,
        'role_id' => $role->id,
        'province_id' => $oldProvince->id,
        'is_primary' => true,
        'is_active' => true,
    ]);

    $newAssignment = app(UserRoleAssignmentService::class)->assign(
        $actor,
        $target,
        [
            'role_id' => $role->id,
            'province_id' => $newProvince->id,
            'is_primary' => true,
            'is_active' => true,
        ]
    );

    expect($oldAssignment->fresh()->is_primary)->toBeFalse()
        ->and($newAssignment->is_primary)->toBeTrue();
});


it('denies business delegation to a user who has only a Spatie central role', function () {
    $actor = User::factory()->create();

    // Le rôle existe dans Spatie, mais aucune affectation métier
    // n'est enregistrée dans user_role_assignments.
    $actor->assignRole(sigedCreateRole('administration-centrale'));

    $target = User::factory()->create();

    expect($actor->roleAssignments()->count())->toBe(0);

    expect(sigedCanAssign(
        $actor,
        $target,
        'administration-provinciale'
    ))->toBeFalse();
});


it('denies delegation before the actor assignment start date', function () {
    $province = sigedCreateProvince();

    $actor = sigedCreateActor(
        'administration-provinciale',
        ['province_id' => $province->id],
        ['starts_at' => now()->addDay()->toDateString()]
    );

    $target = User::factory()->create();

    expect(sigedCanAssign(
        $actor,
        $target,
        'agent-verification',
        ['province_id' => $province->id]
    ))->toBeFalse();
});


it('does not combine the delegation rights of one role with the scope of another', function () {
    $provinceA = sigedCreateProvince('01');
    $provinceB = sigedCreateProvince('02');

    $subdivisionB = sigedCreateSubdivision($provinceB);

    $actor = User::factory()->create();

    $provincialRole = sigedCreateRole('administration-provinciale');
    $subdivisionRole = sigedCreateRole('sous-division');

    // Première affectation : délégation autorisée,
    // mais uniquement dans la province A.
    $actor->assignRole($provincialRole);

    UserRoleAssignment::create([
        'user_id' => $actor->id,
        'role_id' => $provincialRole->id,
        'province_id' => $provinceA->id,
        'is_primary' => true,
        'is_active' => true,
    ]);

    // Deuxième affectation : périmètre de la sous-division B,
    // mais ce rôle ne peut pas déléguer un rôle sous-division.
    $actor->assignRole($subdivisionRole);

    UserRoleAssignment::create([
        'user_id' => $actor->id,
        'role_id' => $subdivisionRole->id,
        'education_subdivision_id' => $subdivisionB->id,
        'is_primary' => false,
        'is_active' => true,
    ]);

    $target = User::factory()->create();

    expect($actor->roleAssignments()->count())->toBe(2);

    // Aucun rôle ne possède individuellement les deux droits :
    // déléguer "sous-division" ET agir dans la province B.
    expect(sigedCanAssign(
        $actor,
        $target,
        'sous-division',
        ['education_subdivision_id' => $subdivisionB->id]
    ))->toBeFalse();
});


it('rejects an identical active role assignment for the same user', function () {
    $province = sigedCreateProvince('01');

    $actor = sigedCreateActor(
        'administration-centrale'
    );

    $target = User::factory()->create();

    $role = sigedCreateRole('administration-provinciale');

    UserRoleAssignment::create([
        'user_id' => $target->id,
        'role_id' => $role->id,
        'province_id' => $province->id,
        'is_primary' => true,
        'is_active' => true,
    ]);

    expect(fn () => app(
        \App\Services\UserRoleAssignmentService::class
    )->assign($actor, $target, [
        'role_id' => $role->id,
        'province_id' => $province->id,
        'is_primary' => false,
        'is_active' => true,
    ]))->toThrow(
        \Illuminate\Validation\ValidationException::class
    );

    expect(
        $target->roleAssignments()->count()
    )->toBe(1);
});



it('denies viewing assignments to a user with only a Spatie role', function () {
    $user = User::factory()->create();

    $user->assignRole(
        sigedCreateRole('administration-centrale')
    );

    expect($user->can('viewAny', UserRoleAssignment::class))
        ->toBeFalse();

    expect($user->can('create', UserRoleAssignment::class))
        ->toBeFalse();
});

it('denies viewing assignments to an inactive central assignment', function () {
    $user = sigedCreateActor(
        'administration-centrale',
        [],
        ['is_active' => false]
    );

    expect($user->can('viewAny', UserRoleAssignment::class))
        ->toBeFalse();

    expect($user->can('create', UserRoleAssignment::class))
        ->toBeFalse();
});

it('denies technical administrators access to nominative assignments', function () {
    $user = User::factory()->create();

    $user->assignRole(
        sigedCreateRole('admin-technique')
    );

    expect($user->can('viewAny', UserRoleAssignment::class))
        ->toBeFalse();

    expect($user->can('create', UserRoleAssignment::class))
        ->toBeFalse();
});


it('denies individual assignment access to a user with only a Spatie central role', function () {
    $actor = User::factory()->create();
    $actor->assignRole(sigedCreateRole('administration-centrale'));

    $target = User::factory()->create();

    $assignment = UserRoleAssignment::create([
        'user_id' => $target->id,
        'role_id' => sigedCreateRole('direction-etablissement')->id,
        'is_primary' => false,
        'is_active' => true,
    ]);

    expect($actor->can('view', $assignment))->toBeFalse();
    expect($actor->can('update', $assignment))->toBeFalse();
    expect($actor->can('deactivate', $assignment))->toBeFalse();
});

it('denies individual assignment access to an inactive central assignment', function () {
    $actor = sigedCreateActor(
        'administration-centrale',
        [],
        ['is_active' => false]
    );

    $target = User::factory()->create();

    $assignment = UserRoleAssignment::create([
        'user_id' => $target->id,
        'role_id' => sigedCreateRole('direction-etablissement')->id,
        'is_primary' => false,
        'is_active' => true,
    ]);

    expect($actor->can('view', $assignment))->toBeFalse();
    expect($actor->can('update', $assignment))->toBeFalse();
    expect($actor->can('deactivate', $assignment))->toBeFalse();
});


it('does not combine a subdivision assignment with another Spatie role to grant access outside its scope', function () {
    $province = sigedCreateProvince('90');

    $subdivisionA = sigedCreateSubdivision($province, '90');
    $subdivisionB = sigedCreateSubdivision($province, '91');

    // L'acteur est gestionnaire d'une seule sous-division.
    $actor = sigedCreateActor(
        'sous-division',
        ['education_subdivision_id' => $subdivisionA->id]
    );

    // Ce rôle Spatie ne doit pas étendre ses droits métier.
    $actor->assignRole(sigedCreateRole('administration-provinciale'));

    $target = User::factory()->create();

    // L'affectation cible appartient à une autre sous-division.
    $assignment = UserRoleAssignment::create([
        'user_id' => $target->id,
        'role_id' => sigedCreateRole('direction-etablissement')->id,
        'education_subdivision_id' => $subdivisionB->id,
        'is_primary' => false,
        'is_active' => true,
    ]);

    expect($actor->can('view', $assignment))->toBeFalse();
});

/*
|--------------------------------------------------------------------------
| 8. Agent de vérification : consultation selon le périmètre
|--------------------------------------------------------------------------
*/

it('allows a provincial verification agent to view assignments in its province', function () {
    $province = sigedCreateProvince('81');
    $subdivision = sigedCreateSubdivision($province, '81');
    $establishment = sigedCreateEstablishment($subdivision, '81');

    $actor = sigedCreateActor(
        'agent-verification',
        ['province_id' => $province->id]
    );

    $target = User::factory()->create();

    $assignment = UserRoleAssignment::create([
        'user_id' => $target->id,
        'role_id' => sigedCreateRole('direction-etablissement')->id,
        'establishment_id' => $establishment->id,
        'is_primary' => false,
        'is_active' => true,
    ]);

    expect($actor->can('view', $assignment))->toBeTrue();
});


it('allows a subdivision verification agent to view assignments in its subdivision', function () {
    $province = sigedCreateProvince('82');
    $subdivision = sigedCreateSubdivision($province, '82');
    $establishment = sigedCreateEstablishment($subdivision, '82');

    $actor = sigedCreateActor(
        'agent-verification',
        ['education_subdivision_id' => $subdivision->id]
    );

    $target = User::factory()->create();

    $assignment = UserRoleAssignment::create([
        'user_id' => $target->id,
        'role_id' => sigedCreateRole('direction-etablissement')->id,
        'establishment_id' => $establishment->id,
        'is_primary' => false,
        'is_active' => true,
    ]);

    expect($actor->can('view', $assignment))->toBeTrue();
});


it('allows an establishment verification agent to view assignments in its establishment', function () {
    $province = sigedCreateProvince('83');
    $subdivision = sigedCreateSubdivision($province, '83');
    $establishment = sigedCreateEstablishment($subdivision, '83');

    $actor = sigedCreateActor(
        'agent-verification',
        ['establishment_id' => $establishment->id]
    );

    $target = User::factory()->create();

    $assignment = UserRoleAssignment::create([
        'user_id' => $target->id,
        'role_id' => sigedCreateRole('direction-etablissement')->id,
        'establishment_id' => $establishment->id,
        'is_primary' => false,
        'is_active' => true,
    ]);

    expect($actor->can('view', $assignment))->toBeTrue();
});


it('denies a subdivision verification agent access to another subdivision', function () {
    $province = sigedCreateProvince('84');

    $subdivisionA = sigedCreateSubdivision($province, '84');
    $subdivisionB = sigedCreateSubdivision($province, '85');

    $establishmentB = sigedCreateEstablishment($subdivisionB, '85');

    $actor = sigedCreateActor(
        'agent-verification',
        ['education_subdivision_id' => $subdivisionA->id]
    );

    $target = User::factory()->create();

    $assignment = UserRoleAssignment::create([
        'user_id' => $target->id,
        'role_id' => sigedCreateRole('direction-etablissement')->id,
        'establishment_id' => $establishmentB->id,
        'is_primary' => false,
        'is_active' => true,
    ]);

    expect($actor->can('view', $assignment))->toBeFalse();
});


it('prevents verification agents from updating or deactivating assignments', function () {
    $province = sigedCreateProvince('86');
    $subdivision = sigedCreateSubdivision($province, '86');
    $establishment = sigedCreateEstablishment($subdivision, '86');

    $actor = sigedCreateActor(
        'agent-verification',
        ['province_id' => $province->id]
    );

    $target = User::factory()->create();

    $assignment = UserRoleAssignment::create([
        'user_id' => $target->id,
        'role_id' => sigedCreateRole('direction-etablissement')->id,
        'establishment_id' => $establishment->id,
        'is_primary' => false,
        'is_active' => true,
    ]);

    expect($actor->can('view', $assignment))->toBeTrue();
    expect($actor->can('update', $assignment))->toBeFalse();
    expect($actor->can('deactivate', $assignment))->toBeFalse();
});

/*
|--------------------------------------------------------------------------
| 9. Modification et désactivation : respect de la délégation des rôles
|--------------------------------------------------------------------------
*/

it('prevents provincial administration from managing another provincial administration assignment', function () {
    $province = sigedCreateProvince('91');

    $actor = sigedCreateActor(
        'administration-provinciale',
        ['province_id' => $province->id]
    );

    $target = User::factory()->create();

    $assignment = UserRoleAssignment::create([
        'user_id' => $target->id,
        'role_id' => sigedCreateRole('administration-provinciale')->id,
        'province_id' => $province->id,
        'is_primary' => false,
        'is_active' => true,
    ]);

    expect($actor->can('update', $assignment))->toBeFalse()
        ->and($actor->can('deactivate', $assignment))->toBeFalse();
});

it('prevents a subdivision from managing another subdivision assignment', function () {
    $province = sigedCreateProvince('92');
    $subdivision = sigedCreateSubdivision($province, '92');

    $actor = sigedCreateActor(
        'sous-division',
        ['education_subdivision_id' => $subdivision->id]
    );

    $target = User::factory()->create();

    $assignment = UserRoleAssignment::create([
        'user_id' => $target->id,
        'role_id' => sigedCreateRole('sous-division')->id,
        'education_subdivision_id' => $subdivision->id,
        'is_primary' => false,
        'is_active' => true,
    ]);

    expect($actor->can('update', $assignment))->toBeFalse()
        ->and($actor->can('deactivate', $assignment))->toBeFalse();
});

it('prevents an establishment direction from managing another establishment direction assignment', function () {
    $province = sigedCreateProvince('93');
    $subdivision = sigedCreateSubdivision($province, '93');
    $establishment = sigedCreateEstablishment($subdivision, '93');

    $actor = sigedCreateActor(
        'direction-etablissement',
        ['establishment_id' => $establishment->id]
    );

    $target = User::factory()->create();

    $assignment = UserRoleAssignment::create([
        'user_id' => $target->id,
        'role_id' => sigedCreateRole('direction-etablissement')->id,
        'establishment_id' => $establishment->id,
        'is_primary' => false,
        'is_active' => true,
    ]);

    expect($actor->can('update', $assignment))->toBeFalse()
        ->and($actor->can('deactivate', $assignment))->toBeFalse();
});


/*
|--------------------------------------------------------------------------
| 10. Modification et désactivation des affectations
|--------------------------------------------------------------------------
*/

it('updates assignment dates without changing its role or scope', function () {
    $actor = sigedCreateActor('administration-centrale');
    $target = User::factory()->create();
    $province = sigedCreateProvince('94');
    $role = sigedCreateRole('administration-provinciale');

    $assignment = UserRoleAssignment::create([
        'user_id' => $target->id,
        'role_id' => $role->id,
        'province_id' => $province->id,
        'starts_at' => '2026-01-01',
        'ends_at' => '2026-12-31',
        'is_primary' => false,
        'is_active' => true,
    ]);

    $updated = app(UserRoleAssignmentService::class)->update(
        $actor,
        $assignment,
        [
            'starts_at' => '2026-02-01',
            'ends_at' => '2027-01-31',
        ]
    );

    expect($updated->starts_at->toDateString())->toBe('2026-02-01')
        ->and($updated->ends_at->toDateString())->toBe('2027-01-31')
        ->and($updated->user_id)->toBe($target->id)
        ->and($updated->role_id)->toBe($role->id)
        ->and($updated->province_id)->toBe($province->id)
        ->and($updated->is_active)->toBeTrue();
});

it('rejects changes to immutable assignment fields', function () {
    $actor = sigedCreateActor('administration-centrale');
    $target = User::factory()->create();
    $province = sigedCreateProvince('95');
    $role = sigedCreateRole('administration-provinciale');

    $assignment = UserRoleAssignment::create([
        'user_id' => $target->id,
        'role_id' => $role->id,
        'province_id' => $province->id,
        'is_primary' => false,
        'is_active' => true,
    ]);

    $forbiddenChanges = [
        'user_id' => User::factory()->create()->id,
        'role_id' => sigedCreateRole('sous-division')->id,
        'province_id' => sigedCreateProvince('96')->id,
        'education_subdivision_id' => 1,
        'establishment_id' => 1,
        'is_active' => false,
    ];

    foreach ($forbiddenChanges as $field => $value) {
        expect(fn () => app(UserRoleAssignmentService::class)->update(
            $actor,
            $assignment,
            [$field => $value]
        ))->toThrow(ValidationException::class);
    }

    expect($assignment->fresh()->user_id)->toBe($target->id)
        ->and($assignment->fresh()->role_id)->toBe($role->id)
        ->and($assignment->fresh()->province_id)->toBe($province->id)
        ->and($assignment->fresh()->is_active)->toBeTrue();
});

it('rejects an invalid assignment date range during update', function () {
    $actor = sigedCreateActor('administration-centrale');
    $target = User::factory()->create();

    $assignment = UserRoleAssignment::create([
        'user_id' => $target->id,
        'role_id' => sigedCreateRole('administration-centrale')->id,
        'is_primary' => true,
        'is_active' => true,
        'starts_at' => '2026-01-01',
        'ends_at' => '2026-12-31',
    ]);

    expect(fn () => app(UserRoleAssignmentService::class)->update(
        $actor,
        $assignment,
        ['ends_at' => '2025-12-31']
    ))->toThrow(ValidationException::class);

    expect($assignment->fresh()->ends_at->toDateString())
        ->toBe('2026-12-31');
});

it('replaces the previous primary assignment when updating another assignment', function () {
    $actor = sigedCreateActor('administration-centrale');
    $target = User::factory()->create();

    $role = sigedCreateRole('administration-provinciale');
    $provinceA = sigedCreateProvince('97');
    $provinceB = sigedCreateProvince('98');

    $oldAssignment = UserRoleAssignment::create([
        'user_id' => $target->id,
        'role_id' => $role->id,
        'province_id' => $provinceA->id,
        'is_primary' => true,
        'is_active' => true,
    ]);

    $newAssignment = UserRoleAssignment::create([
        'user_id' => $target->id,
        'role_id' => $role->id,
        'province_id' => $provinceB->id,
        'is_primary' => false,
        'is_active' => true,
    ]);

    $updated = app(UserRoleAssignmentService::class)->update(
        $actor,
        $newAssignment,
        ['is_primary' => true]
    );

    expect($oldAssignment->fresh()->is_primary)->toBeFalse()
        ->and($updated->is_primary)->toBeTrue()
        ->and($target->roleAssignments()
            ->where('is_active', true)
            ->where('is_primary', true)
            ->count())->toBe(1);
});

it('deactivates an assignment without deleting its history', function () {
    $actor = sigedCreateActor('administration-centrale');
    $target = User::factory()->create();

    $assignment = UserRoleAssignment::create([
        'user_id' => $target->id,
        'role_id' => sigedCreateRole('administration-centrale')->id,
        'is_primary' => true,
        'is_active' => true,
    ]);

    $deactivated = app(UserRoleAssignmentService::class)->deactivate(
        $actor,
        $assignment
    );

    expect($deactivated->is_active)->toBeFalse()
        ->and($deactivated->is_primary)->toBeFalse()
        ->and(UserRoleAssignment::find($assignment->id))->not->toBeNull();
});

it('allows repeated deactivation without changing the assignment history', function () {
    $actor = sigedCreateActor('administration-centrale');
    $target = User::factory()->create();

    $assignment = UserRoleAssignment::create([
        'user_id' => $target->id,
        'role_id' => sigedCreateRole('administration-centrale')->id,
        'is_primary' => false,
        'is_active' => false,
    ]);

    $result = app(UserRoleAssignmentService::class)->deactivate(
        $actor,
        $assignment
    );

    expect($result->exists)->toBeTrue()
        ->and($result->is_active)->toBeFalse();
});

it('prevents unauthorized users from deactivating assignments', function () {
    $province = sigedCreateProvince('99');
    $subdivision = sigedCreateSubdivision($province, '99');
    $establishment = sigedCreateEstablishment($subdivision, '99');

    $actor = sigedCreateActor(
        'agent-verification',
        ['province_id' => $province->id]
    );

    $target = User::factory()->create();

    $assignment = UserRoleAssignment::create([
        'user_id' => $target->id,
        'role_id' => sigedCreateRole('direction-etablissement')->id,
        'establishment_id' => $establishment->id,
        'is_primary' => false,
        'is_active' => true,
    ]);

    expect(fn () => app(UserRoleAssignmentService::class)->deactivate(
        $actor,
        $assignment
    ))->toThrow(AuthorizationException::class);

    expect($assignment->fresh()->is_active)->toBeTrue();
});
