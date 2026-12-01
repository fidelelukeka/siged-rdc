<?php

use App\Models\AuditLog;
use App\Models\Province;
use App\Models\User;
use App\Models\UserRoleAssignment;
use App\Services\AuditService;
use App\Services\UserRoleAssignmentService;
use Spatie\Permission\Models\Role;

function auditAssignmentCreateRole(string $name): Role
{
    return Role::firstOrCreate([
        'name' => $name,
        'guard_name' => 'web',
    ]);
}

function auditAssignmentCreateActor(): User
{
    $user = User::factory()->create();

    $role = auditAssignmentCreateRole('administration-centrale');

    $user->assignRole($role);

    UserRoleAssignment::create([
        'user_id' => $user->id,
        'role_id' => $role->id,
        'is_primary' => true,
        'is_active' => true,
    ]);

    return $user;
}

function auditAssignmentCreateProvince(string $suffix): Province
{
    return Province::create([
        'code' => "AUD-{$suffix}",
        'name' => "Province audit {$suffix}",
        'is_active' => true,
    ]);
}

it('records the creation of a role assignment', function () {
    $actor = auditAssignmentCreateActor();
    $target = User::factory()->create();

    $province = auditAssignmentCreateProvince('01');

    $role = auditAssignmentCreateRole('administration-provinciale');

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

    $event = AuditLog::query()
        ->where('action', 'user_role_assignment.created')
        ->where('auditable_id', $assignment->id)
        ->first();

    expect($event)->not->toBeNull()
        ->and($event->category)->toBe('business')
        ->and($event->result)->toBe('success')
        ->and($event->actor_id)->toBe($actor->id)
        ->and($event->new_values['role'])->toBe('administration-provinciale')
        ->and($event->new_values['province_id'])->toBe($province->id);
});

it('records the replacement of a previous primary assignment', function () {
    $actor = auditAssignmentCreateActor();
    $target = User::factory()->create();

    $oldProvince = auditAssignmentCreateProvince('02');
    $newProvince = auditAssignmentCreateProvince('03');

    $role = auditAssignmentCreateRole('administration-provinciale');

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

    $replacementEvent = AuditLog::query()
        ->where('action', 'user_role_assignment.primary_replaced')
        ->where('auditable_id', $oldAssignment->id)
        ->first();

    $creationEvent = AuditLog::query()
        ->where('action', 'user_role_assignment.created')
        ->where('auditable_id', $newAssignment->id)
        ->first();

    expect($oldAssignment->fresh()->is_primary)->toBeFalse()
        ->and($newAssignment->is_primary)->toBeTrue()
        ->and($replacementEvent)->not->toBeNull()
        ->and($replacementEvent->old_values['is_primary'])->toBeTrue()
        ->and($replacementEvent->new_values['is_primary'])->toBeFalse()
        ->and($creationEvent)->not->toBeNull();
});

it('records changes to an existing role assignment', function () {
    $actor = auditAssignmentCreateActor();
    $target = User::factory()->create();

    $province = auditAssignmentCreateProvince('04');

    $role = auditAssignmentCreateRole('administration-provinciale');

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

    $event = AuditLog::query()
        ->where('action', 'user_role_assignment.updated')
        ->where('auditable_id', $assignment->id)
        ->first();

    expect($updated->starts_at->toDateString())->toBe('2026-02-01')
        ->and($updated->ends_at->toDateString())->toBe('2027-01-31')
        ->and($event)->not->toBeNull()
        ->and($event->old_values['starts_at'])->toBe('2026-01-01')
        ->and($event->new_values['starts_at'])->toBe('2026-02-01');
});

it('records the deactivation of a role assignment', function () {
    $actor = auditAssignmentCreateActor();
    $target = User::factory()->create();

    $role = auditAssignmentCreateRole('administration-centrale');

    $assignment = UserRoleAssignment::create([
        'user_id' => $target->id,
        'role_id' => $role->id,
        'is_primary' => true,
        'is_active' => true,
    ]);

    $deactivated = app(UserRoleAssignmentService::class)->deactivate(
        $actor,
        $assignment
    );

    $event = AuditLog::query()
        ->where('action', 'user_role_assignment.deactivated')
        ->where('auditable_id', $assignment->id)
        ->first();

    expect($deactivated->is_active)->toBeFalse()
        ->and($deactivated->is_primary)->toBeFalse()
        ->and($event)->not->toBeNull()
        ->and($event->old_values['is_active'])->toBeTrue()
        ->and($event->new_values['is_active'])->toBeFalse();
});

it('rolls back the business operation when audit recording fails', function () {
    $actor = auditAssignmentCreateActor();
    $target = User::factory()->create();

    $province = auditAssignmentCreateProvince('05');

    $role = auditAssignmentCreateRole('administration-provinciale');

    $auditMock = Mockery::mock(AuditService::class);

    $auditMock->shouldReceive('record')
        ->once()
        ->andThrow(new RuntimeException('Audit storage failure.'));

    app()->instance(AuditService::class, $auditMock);

    expect(fn () => app(UserRoleAssignmentService::class)->assign(
        $actor,
        $target,
        [
            'role_id' => $role->id,
            'province_id' => $province->id,
            'is_primary' => true,
            'is_active' => true,
        ]
    ))->toThrow(RuntimeException::class);

    expect(UserRoleAssignment::query()
        ->where('user_id', $target->id)
        ->count())->toBe(0);
});