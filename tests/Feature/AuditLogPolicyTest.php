<?php

use App\Models\AuditLog;
use App\Models\EducationProvince;
use App\Models\EducationSubdivision;
use App\Models\Establishment;
use App\Models\Province;
use App\Models\User;
use App\Models\UserRoleAssignment;
use App\Policies\AuditLogPolicy;
use Illuminate\Support\Facades\Gate;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

function auditPolicyProvince(string $suffix): Province
{
    return Province::create([
        'code' => "AP-{$suffix}",
        'name' => "Province audit {$suffix}",
        'is_active' => true,
    ]);
}

function auditPolicySubdivision(Province $province, string $suffix): EducationSubdivision
{
    $educationProvince = EducationProvince::create([
        'province_id' => $province->id,
        'code' => "AEP-{$suffix}",
        'name' => "Province éducative audit {$suffix}",
        'is_active' => true,
    ]);

    return EducationSubdivision::create([
        'education_province_id' => $educationProvince->id,
        'code' => "ASD-{$suffix}",
        'name' => "Sous-division audit {$suffix}",
        'is_active' => true,
    ]);
}

function auditPolicyEstablishment(EducationSubdivision $subdivision, string $suffix): Establishment
{
    return Establishment::create([
        'code' => "AET-{$suffix}",
        'name' => "Établissement audit {$suffix}",
        'education_subdivision_id' => $subdivision->id,
        'connectivity_status' => 'to_confirm',
        'is_active' => true,
    ]);
}

function auditPolicyActor(
    string $roleName,
    array $scope = [],
    array $dates = [],
    bool $withPermission = true
): User {
    $user = User::factory()->create();

    $role = Role::firstOrCreate([
        'name' => $roleName,
        'guard_name' => 'web',
    ]);

    if ($withPermission) {
        $permission = Permission::firstOrCreate([
            'name' => 'audit.view',
            'guard_name' => 'web',
        ]);

        $role->givePermissionTo($permission);
    }

    $user->assignRole($role);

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

function auditPolicyLog(array $scope = []): AuditLog
{
    return AuditLog::create([
        'category' => 'business',
        'action' => 'test.event',
        'result' => 'success',
        'province_id' => $scope['province_id'] ?? null,
        'education_subdivision_id' => $scope['education_subdivision_id'] ?? null,
        'establishment_id' => $scope['establishment_id'] ?? null,
    ]);
}

it('discovers the policy and authorizes the five eligible profiles', function () {
    expect(Gate::getPolicyFor(AuditLog::class))
        ->toBeInstanceOf(AuditLogPolicy::class);

    $province = auditPolicyProvince('01');
    $subdivision = auditPolicySubdivision($province, '01');
    $establishment = auditPolicyEstablishment($subdivision, '01');

    $actors = [
        auditPolicyActor('administration-centrale'),
        auditPolicyActor('administration-provinciale', ['province_id' => $province->id]),
        auditPolicyActor('sous-division', ['education_subdivision_id' => $subdivision->id]),
        auditPolicyActor('direction-etablissement', ['establishment_id' => $establishment->id]),
        auditPolicyActor('agent-verification', ['establishment_id' => $establishment->id]),
    ];

    foreach ($actors as $actor) {
        expect(Gate::forUser($actor)->allows('viewAny', AuditLog::class))->toBeTrue();
    }
});

it('denies technical administrators and users without audit permission', function () {
    $province = auditPolicyProvince('02');

    $technical = auditPolicyActor('admin-technique');
    $withoutPermission = auditPolicyActor(
        'administration-provinciale',
        ['province_id' => $province->id],
        [],
        false
    );

    expect(Gate::forUser($technical)->allows('viewAny', AuditLog::class))->toBeFalse();
    expect(Gate::forUser($withoutPermission)->allows('viewAny', AuditLog::class))->toBeFalse();
});

it('denies inactive future and expired assignments', function () {
    $province = auditPolicyProvince('03');

    $actors = [
        auditPolicyActor('administration-provinciale', ['province_id' => $province->id], [
            'is_active' => false,
        ]),
        auditPolicyActor('administration-provinciale', ['province_id' => $province->id], [
            'starts_at' => today()->addDay()->toDateString(),
        ]),
        auditPolicyActor('administration-provinciale', ['province_id' => $province->id], [
            'ends_at' => today()->subDay()->toDateString(),
        ]),
    ];

    foreach ($actors as $actor) {
        expect(Gate::forUser($actor)->allows('viewAny', AuditLog::class))->toBeFalse();
    }
});

it('allows global central administration to see scoped and unscoped events', function () {
    $province = auditPolicyProvince('04');
    $central = auditPolicyActor('administration-centrale');

    $scoped = auditPolicyLog(['province_id' => $province->id]);
    $unscoped = auditPolicyLog();

    $ids = app(AuditLogPolicy::class)
        ->scopeVisibleTo(AuditLog::query(), $central)
        ->pluck('id')
        ->all();

    expect($ids)->toContain($scoped->id, $unscoped->id);
});

it('limits provincial administration to its province', function () {
    $provinceA = auditPolicyProvince('05A');
    $provinceB = auditPolicyProvince('05B');
    $actor = auditPolicyActor('administration-provinciale', [
        'province_id' => $provinceA->id,
    ]);

    $inside = auditPolicyLog(['province_id' => $provinceA->id]);
    $outside = auditPolicyLog(['province_id' => $provinceB->id]);
    $unscoped = auditPolicyLog();

    $ids = app(AuditLogPolicy::class)
        ->scopeVisibleTo(AuditLog::query(), $actor)
        ->pluck('id')
        ->all();

    expect($ids)->toContain($inside->id)
        ->not->toContain($outside->id)
        ->not->toContain($unscoped->id);
});

it('limits subdivision administration to its subdivision', function () {
    $province = auditPolicyProvince('06');
    $subdivisionA = auditPolicySubdivision($province, '06A');
    $subdivisionB = auditPolicySubdivision($province, '06B');

    $actor = auditPolicyActor('sous-division', [
        'education_subdivision_id' => $subdivisionA->id,
    ]);

    $inside = auditPolicyLog(['education_subdivision_id' => $subdivisionA->id]);
    $outside = auditPolicyLog(['education_subdivision_id' => $subdivisionB->id]);

    $ids = app(AuditLogPolicy::class)
        ->scopeVisibleTo(AuditLog::query(), $actor)
        ->pluck('id')
        ->all();

    expect($ids)->toContain($inside->id)->not->toContain($outside->id);
});

it('limits establishment direction to its establishment', function () {
    $province = auditPolicyProvince('07');
    $subdivision = auditPolicySubdivision($province, '07');
    $establishmentA = auditPolicyEstablishment($subdivision, '07A');
    $establishmentB = auditPolicyEstablishment($subdivision, '07B');

    $actor = auditPolicyActor('direction-etablissement', [
        'establishment_id' => $establishmentA->id,
    ]);

    $inside = auditPolicyLog(['establishment_id' => $establishmentA->id]);
    $outside = auditPolicyLog(['establishment_id' => $establishmentB->id]);

    $ids = app(AuditLogPolicy::class)
        ->scopeVisibleTo(AuditLog::query(), $actor)
        ->pluck('id')
        ->all();

    expect($ids)->toContain($inside->id)->not->toContain($outside->id);
});

it('limits verification agents to their most precise assigned scope', function () {
    $province = auditPolicyProvince('08');
    $subdivision = auditPolicySubdivision($province, '08');
    $establishmentA = auditPolicyEstablishment($subdivision, '08A');
    $establishmentB = auditPolicyEstablishment($subdivision, '08B');

    $actor = auditPolicyActor('agent-verification', [
        // 'province_id' => $province->id,
        // 'education_subdivision_id' => $subdivision->id,
        'establishment_id' => $establishmentA->id,
    ]);

    $inside = auditPolicyLog(['establishment_id' => $establishmentA->id]);
    $otherEstablishment = auditPolicyLog(['establishment_id' => $establishmentB->id]);
    $subdivisionOnly = auditPolicyLog(['education_subdivision_id' => $subdivision->id]);

    $ids = app(AuditLogPolicy::class)
        ->scopeVisibleTo(AuditLog::query(), $actor)
        ->pluck('id')
        ->all();

    expect($ids)->toContain($inside->id)
        ->not->toContain($otherEstablishment->id)
        ->not->toContain($subdivisionOnly->id);
});

it('denies direct access to an event outside the users scope', function () {
    $provinceA = auditPolicyProvince('09A');
    $provinceB = auditPolicyProvince('09B');

    $actor = auditPolicyActor('administration-provinciale', [
        'province_id' => $provinceA->id,
    ]);

    $outside = auditPolicyLog(['province_id' => $provinceB->id]);

    expect(Gate::forUser($actor)->allows('view', $outside))->toBeFalse();
});
