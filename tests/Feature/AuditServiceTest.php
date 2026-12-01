<?php

use App\Models\AuditLog;
use App\Models\EducationProvince;
use App\Models\EducationSubdivision;
use App\Models\Province;
use App\Models\User;
use App\Models\UserRoleAssignment;
use App\Services\AuditService;
use Spatie\Permission\Models\Role;

function auditTestActor(string $roleName, array $scope = []): User
{
    $user = User::factory()->create();

    $role = Role::firstOrCreate([
        'name' => $roleName,
        'guard_name' => 'web',
    ]);

    UserRoleAssignment::create([
        'user_id' => $user->id,
        'role_id' => $role->id,
        'province_id' => $scope['province_id'] ?? null,
        'education_subdivision_id' => $scope['education_subdivision_id'] ?? null,
        'establishment_id' => $scope['establishment_id'] ?? null,
        'is_primary' => true,
        'is_active' => true,
        'starts_at' => null,
        'ends_at' => null,
    ]);

    return $user;
}

it('records a successful business audit event', function () {
    $actor = auditTestActor('administration-centrale');

    $audit = app(AuditService::class)->record([
        'category' => 'business',
        'action' => 'student.created',
        'description' => 'Création du dossier de l’élève.',
        'new_values' => [
            'name' => 'Jean',
            'status' => 'pending',
        ],
    ], $actor);

    expect($audit)->toBeInstanceOf(AuditLog::class)
        ->and($audit->exists)->toBeTrue()
        ->and($audit->actor_id)->toBe($actor->id)
        ->and($audit->actor_name)->toBe($actor->name)
        ->and($audit->actor_role)->toBe('administration-centrale')
        ->and($audit->category)->toBe('business')
        ->and($audit->action)->toBe('student.created')
        ->and($audit->result)->toBe('success')
        ->and($audit->new_values)->toBe([
            'name' => 'Jean',
            'status' => 'pending',
        ]);
});

it('records the historical province and subdivision of the actor', function () {
    $province = Province::create([
        'code' => 'P-AUDIT',
        'name' => 'Sud-Kivu',
        'is_active' => true,
    ]);

    $educationProvince = EducationProvince::create([
        'province_id' => $province->id,
        'code' => 'EP-AUDIT',
        'name' => 'Province éducative Sud-Kivu',
        'is_active' => true,
    ]);

    $subdivision = EducationSubdivision::create([
        'education_province_id' => $educationProvince->id,
        'code' => 'SD-AUDIT',
        'name' => 'Sous-division Uvira',
        'is_active' => true,
    ]);

    $actor = auditTestActor('sous-division', [
        'education_subdivision_id' => $subdivision->id,
    ]);

    $audit = app(AuditService::class)->record([
        'category' => 'business',
        'action' => 'student.updated',
    ], $actor);

    expect($audit->province_id)->toBe($province->id)
        ->and($audit->province_name)->toBe('Sud-Kivu')
        ->and($audit->education_subdivision_id)->toBe($subdivision->id)
        ->and($audit->subdivision_name)->toBe('Sous-division Uvira');
});

it('records denied operations as security events', function () {
    $actor = auditTestActor('agent-verification');

    $audit = app(AuditService::class)->recordDenied([
        'action' => 'student.access',
        'description' => 'Accès non autorisé au dossier.',
    ], $actor);

    expect($audit->category)->toBe('security')
        ->and($audit->result)->toBe('denied')
        ->and($audit->actor_id)->toBe($actor->id);
});

it('records failed operations with the specified category', function () {
    $actor = auditTestActor('administration-centrale');

    $audit = app(AuditService::class)->recordFailed([
        'category' => 'technical',
        'action' => 'backup.failed',
        'description' => 'Échec de sauvegarde.',
    ], $actor);

    expect($audit->category)->toBe('technical')
        ->and($audit->result)->toBe('failed');
});

it('removes sensitive information recursively from audit values', function () {
    $actor = auditTestActor('administration-centrale');

    $audit = app(AuditService::class)->record([
        'category' => 'security',
        'action' => 'user.updated',
        'new_values' => [
            'name' => 'Jean',
            'password' => 'secret-password',
            'two_factor_secret' => 'secret-2fa',
            'profile' => [
                'email' => 'jean@example.org',
                'access_token' => 'sensitive-token',
            ],
        ],
        'metadata' => [
            'source' => 'web',
            'authorization' => 'Bearer sensitive-token',
        ],
    ], $actor);

    expect($audit->new_values)->toBe([
        'name' => 'Jean',
        'profile' => [
            'email' => 'jean@example.org',
        ],
    ])->and($audit->metadata)->toBe([
        'source' => 'web',
    ]);
});

it('prevents modification and deletion of existing audit events', function () {
    $actor = auditTestActor('administration-centrale');

    $audit = app(AuditService::class)->record([
        'category' => 'business',
        'action' => 'student.created',
    ], $actor);

    expect(fn () => $audit->update([
        'description' => 'Modification interdite',
    ]))->toThrow(LogicException::class);

    expect(fn () => $audit->delete())
        ->toThrow(LogicException::class);

    expect(AuditLog::query()->whereKey($audit->id)->exists())->toBeTrue();
});

it('generates a valid request identifier', function () {
    $actor = auditTestActor('administration-centrale');

    $audit = app(AuditService::class)->record([
        'category' => 'security',
        'action' => 'user.login',
    ], $actor);

    expect($audit->request_id)->not->toBeNull()
        ->and($audit->request_id)->toMatch(
            '/^[0-9a-f]{8}-[0-9a-f]{4}-[1-8][0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i'
        );
});

