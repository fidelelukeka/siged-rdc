<?php

namespace Database\Seeders;

use App\Models\AuditLog;
use App\Models\User;
use App\Models\UserRoleAssignment;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AuditLogSeeder extends Seeder
{
    /**
     * Comptes de démonstration utilisés pour les événements.
     */
    private array $accounts = [
        'central' => 'admin@siged-rdc.local',
        'provincial' => 'provincial@siged-rdc.local',
        'subdivision' => 'subdivision@siged-rdc.local',
        'direction' => 'direction@siged-rdc.local',
        'verification' => 'verification@siged-rdc.local',
        'technical' => 'technique@siged-rdc.local',
    ];

    public function run(): void
    {
        $created = 0;
        $skipped = 0;

        foreach ($this->events() as $event) {
            $user = User::where(
                'email',
                $this->accounts[$event['actor']]
            )->first();

            if (!$user) {
                $skipped++;
                continue;
            }

            $assignment = UserRoleAssignment::query()
                ->where('user_id', $user->id)
                ->where('is_active', true)
                ->where('is_primary', true)
                ->first();

            $scope = $this->resolveScope($assignment);

            // Clé d'idempotence : évite les doublons.
            $seedKey = 'siged-demo-' . $event['key'];

            $alreadyExists = DB::table('audit_logs')
                ->whereRaw(
                    "metadata->>'seed_key' = ?",
                    [$seedKey]
                )
                ->exists();

            if ($alreadyExists) {
                $skipped++;
                continue;
            }

            $audit = new AuditLog([
                // Identifiant interne numérique conservé par PostgreSQL.
                // UUID public distinct, généré pour chaque événement.
                'uuid' => (string) Str::uuid(),

                'actor_id' => $user->id,
                'actor_name' => $user->name,
                'actor_role' => $assignment
                    ? $assignment->role?->name
                    : $user->getRoleNames()->first(),

                'actor_role_assignment_id' => $assignment?->id,

                'category' => $event['category'],
                'action' => $event['action'],
                'description' => $event['description'],

                'auditable_type' => $event['auditable_type'] ?? null,
                'auditable_id' => $event['auditable_id'] ?? null,

                'old_values' => $event['old_values'] ?? null,
                'new_values' => $event['new_values'] ?? null,

                'province_id' => $scope['province_id'],
                'province_name' => $scope['province_name'],

                'education_subdivision_id' => $scope['subdivision_id'],
                'subdivision_name' => $scope['subdivision_name'],

                'establishment_id' => $scope['establishment_id'],
                'establishment_name' => $scope['establishment_name'],

                'result' => $event['result'],

                'ip_address' => $event['ip'],
                'user_agent' => 'SIGED-RDC Demo Seeder / Mozilla Firefox',
                'request_id' => (string) Str::uuid(),

                'metadata' => [
                    'seed_key' => $seedKey,
                    'environment' => 'demo',
                    'is_fictional' => true,
                    'module' => $event['module'],
                ],
            ]);

            $audit->created_at = now()
                ->subDays($event['days'])
                ->subHours($event['hours'] ?? 0);

            $audit->save();

            $created++;
        }

        $this->command?->info(
            "Journal d’audit : {$created} événement(s) généré(s), {$skipped} ignoré(s)."
        );
    }

    /**
     * Résoudre le périmètre historique de l'acteur.
     */
    private function resolveScope(
        ?UserRoleAssignment $assignment
    ): array {
        $scope = [
            'province_id' => null,
            'province_name' => null,
            'subdivision_id' => null,
            'subdivision_name' => null,
            'establishment_id' => null,
            'establishment_name' => null,
        ];

        if (!$assignment) {
            return $scope;
        }

        if ($assignment->province_id) {
            $province = DB::table('provinces')
                ->where('id', $assignment->province_id)
                ->first();

            $scope['province_id'] = $province?->id;
            $scope['province_name'] = $province?->name;
        }

        if ($assignment->education_subdivision_id) {
            $subdivision = DB::table('education_subdivisions')
                ->where('id', $assignment->education_subdivision_id)
                ->first();

            $scope['subdivision_id'] = $subdivision?->id;
            $scope['subdivision_name'] = $subdivision?->name;

            if ($subdivision) {
                $educationProvince = DB::table('education_provinces')
                    ->where('id', $subdivision->education_province_id)
                    ->first();

                if ($educationProvince?->province_id) {
                    $province = DB::table('provinces')
                        ->where('id', $educationProvince->province_id)
                        ->first();

                    $scope['province_id'] = $province?->id;
                    $scope['province_name'] = $province?->name;
                }
            }
        }

        if ($assignment->establishment_id) {
            $establishment = DB::table('establishments')
                ->where('id', $assignment->establishment_id)
                ->first();

            $scope['establishment_id'] = $establishment?->id;
            $scope['establishment_name'] = $establishment?->name;

            if ($establishment) {
                $subdivision = DB::table('education_subdivisions')
                    ->where('id', $establishment->education_subdivision_id)
                    ->first();

                if ($subdivision) {
                    $scope['subdivision_id'] = $subdivision->id;
                    $scope['subdivision_name'] = $subdivision->name;

                    $educationProvince = DB::table('education_provinces')
                        ->where('id', $subdivision->education_province_id)
                        ->first();

                    if ($educationProvince?->province_id) {
                        $province = DB::table('provinces')
                            ->where('id', $educationProvince->province_id)
                            ->first();

                        $scope['province_id'] = $province?->id;
                        $scope['province_name'] = $province?->name;
                    }
                }
            }
        }

        return $scope;
    }

    /**
     * Événements fictifs représentatifs du fonctionnement du SIGED-RDC.
     */
    private function events(): array
    {
        return [
            [
                'key' => 'user-created',
                'actor' => 'central',
                'category' => 'business',
                'action' => 'users.created',
                'description' => 'Création d’un nouveau compte utilisateur dans le SIGED-RDC.',
                'module' => 'users',
                'auditable_type' => User::class,
                'auditable_id' => 9001,
                'new_values' => [
                    'name' => 'Agent administratif démo',
                    'email' => 'agent.demo@siged-rdc.local',
                    'status' => 'active',
                ],
                'result' => 'success',
                'days' => 8,
                'ip' => '192.0.2.10',
            ],
            [
                'key' => 'assignment-created',
                'actor' => 'central',
                'category' => 'business',
                'action' => 'user_role_assignment.created',
                'description' => 'Attribution d’un rôle administratif à un utilisateur.',
                'module' => 'user-roles',
                'auditable_type' => UserRoleAssignment::class,
                'auditable_id' => 9002,
                'new_values' => [
                    'role' => 'administration-provinciale',
                    'status' => 'active',
                ],
                'result' => 'success',
                'days' => 7,
                'ip' => '192.0.2.10',
            ],
            [
                'key' => 'student-registered',
                'actor' => 'direction',
                'category' => 'business',
                'action' => 'students.registered',
                'description' => 'Enregistrement d’un nouvel élève dans un établissement scolaire.',
                'module' => 'students',
                'auditable_type' => 'App\\Models\\Student',
                'auditable_id' => 9101,
                'new_values' => [
                    'student_code' => 'SIGED-DEMO-2026-001',
                    'class' => '3e secondaire',
                    'academic_year' => '2026-2027',
                ],
                'result' => 'success',
                'days' => 6,
                'ip' => '192.0.2.20',
            ],
            [
                'key' => 'student-validated',
                'actor' => 'subdivision',
                'category' => 'business',
                'action' => 'students.approved',
                'description' => 'Validation hiérarchique d’un dossier scolaire.',
                'module' => 'validations',
                'auditable_type' => 'App\\Models\\Student',
                'auditable_id' => 9101,
                'old_values' => [
                    'validation_status' => 'pending',
                ],
                'new_values' => [
                    'validation_status' => 'approved',
                ],
                'result' => 'success',
                'days' => 5,
                'ip' => '192.0.2.30',
            ],
            [
                'key' => 'document-verified',
                'actor' => 'verification',
                'category' => 'business',
                'action' => 'document-verification.completed',
                'description' => 'Vérification d’un document scolaire soumis pour validation.',
                'module' => 'document-verification',
                'auditable_type' => 'App\\Models\\StudentDocument',
                'auditable_id' => 9201,
                'old_values' => [
                    'verification_status' => 'pending',
                ],
                'new_values' => [
                    'verification_status' => 'verified',
                ],
                'result' => 'success',
                'days' => 4,
                'ip' => '192.0.2.40',
            ],
            [
                'key' => 'bulletin-generated',
                'actor' => 'direction',
                'category' => 'business',
                'action' => 'bulletins.generated',
                'description' => 'Génération d’un bulletin scolaire pour un élève.',
                'module' => 'bulletins',
                'auditable_type' => 'App\\Models\\Bulletin',
                'auditable_id' => 9301,
                'new_values' => [
                    'academic_year' => '2026-2027',
                    'period' => 'Premier trimestre',
                    'status' => 'generated',
                ],
                'result' => 'success',
                'days' => 3,
                'ip' => '192.0.2.20',
            ],
            [
                'key' => 'report-exported',
                'actor' => 'provincial',
                'category' => 'business',
                'action' => 'reports.exported',
                'description' => 'Exportation d’un rapport statistique provincial.',
                'module' => 'reports',
                'auditable_type' => null,
                'auditable_id' => null,
                'new_values' => [
                    'format' => 'xlsx',
                    'report' => 'Statistiques des inscriptions',
                    'academic_year' => '2026-2027',
                ],
                'result' => 'success',
                'days' => 2,
                'ip' => '192.0.2.50',
            ],
            [
                'key' => 'unauthorized-access',
                'actor' => 'technical',
                'category' => 'security',
                'action' => 'access.denied',
                'description' => 'Tentative d’accès non autorisée à des données nominatives scolaires.',
                'module' => 'students',
                'auditable_type' => 'App\\Models\\Student',
                'auditable_id' => 9101,
                'result' => 'denied',
                'days' => 2,
                'ip' => '192.0.2.60',
            ],
            [
                'key' => 'role-assignment-denied',
                'actor' => 'direction',
                'category' => 'security',
                'action' => 'user_role_assignment.denied',
                'description' => 'Tentative de création d’une affectation dépassant les droits de délégation.',
                'module' => 'user-roles',
                'auditable_type' => UserRoleAssignment::class,
                'auditable_id' => null,
                'new_values' => [
                    'requested_role' => 'administration-centrale',
                ],
                'result' => 'denied',
                'days' => 1,
                'ip' => '192.0.2.20',
            ],
            [
                'key' => 'login-failed',
                'actor' => 'verification',
                'category' => 'security',
                'action' => 'authentication.failed',
                'description' => 'Échec fictif d’authentification lors d’une tentative de connexion.',
                'module' => 'authentication',
                'result' => 'failed',
                'days' => 1,
                'ip' => '192.0.2.70',
            ],
            [
                'key' => 'settings-updated',
                'actor' => 'technical',
                'category' => 'technical',
                'action' => 'system.settings.updated',
                'description' => 'Modification d’un paramètre technique de la plateforme.',
                'module' => 'system',
                'old_values' => [
                    'session_timeout' => 120,
                ],
                'new_values' => [
                    'session_timeout' => 90,
                ],
                'result' => 'success',
                'days' => 1,
                'ip' => '192.0.2.60',
            ],
            [
                'key' => 'backup-failed',
                'actor' => 'technical',
                'category' => 'technical',
                'action' => 'system.backup.failed',
                'description' => 'Échec fictif de la génération d’une sauvegarde technique.',
                'module' => 'system',
                'result' => 'failed',
                'days' => 0,
                'hours' => 3,
                'ip' => '192.0.2.60',
            ],
        ];
    }
}
