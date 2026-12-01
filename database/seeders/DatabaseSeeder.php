<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\UserRoleAssignment;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class DatabaseSeeder extends Seeder
{
    /**
     * Création des comptes et affectations de démonstration SIGED-RDC.
     */
    public function run(): void
    {
        // 1. Créer les rôles et les permissions avant les utilisateurs.
        $this->call([
            RolePermissionSeeder::class,
            RolePermissionAssignmentSeeder::class,
            AuditLogSeeder::class,
        ]);

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        DB::transaction(function () {
            // 2. Créer les données géographiques de démonstration.
            $provinceId = $this->createDemoProvince();

            $subdivisionId = $this->createDemoSubdivision(
                $provinceId
            );

            $establishmentId = $this->createDemoEstablishment(
                $subdivisionId
            );

            // 3. Définir les six comptes SIGED-RDC.
            $accounts = [
                [
                    'name' => 'Administrateur central',
                    'email' => 'admin@siged-rdc.local',
                    'role' => 'administration-centrale',
                    'scope_column' => null,
                    'scope_id' => null,
                ],
                [
                    'name' => 'Administrateur provincial',
                    'email' => 'provincial@siged-rdc.local',
                    'role' => 'administration-provinciale',
                    'scope_column' => 'province_id',
                    'scope_id' => $provinceId,
                ],
                [
                    'name' => 'Responsable de sous-division',
                    'email' => 'subdivision@siged-rdc.local',
                    'role' => 'sous-division',
                    'scope_column' => 'education_subdivision_id',
                    'scope_id' => $subdivisionId,
                ],
                [
                    'name' => 'Directeur d’établissement',
                    'email' => 'direction@siged-rdc.local',
                    'role' => 'direction-etablissement',
                    'scope_column' => 'establishment_id',
                    'scope_id' => $establishmentId,
                ],
                [
                    'name' => 'Agent de vérification',
                    'email' => 'verification@siged-rdc.local',
                    'role' => 'agent-verification',
                    'scope_column' => 'establishment_id',
                    'scope_id' => $establishmentId,
                ],
                [
                    'name' => 'Administrateur technique',
                    'email' => 'technique@siged-rdc.local',
                    'role' => 'admin-technique',
                    'scope_column' => null,
                    'scope_id' => null,
                ],
            ];

            // 4. Créer les utilisateurs, leurs rôles et leurs affectations.
            foreach ($accounts as $account) {
                $user = User::updateOrCreate(
                    ['email' => $account['email']],
                    [
                        'name' => $account['name'],
                        'email_verified_at' => now(),
                        'password' => Hash::make('SIGED@2026'),
                    ]
                );

                // Attribution du rôle Spatie.
                $user->syncRoles([$account['role']]);

                $role = Role::findByName($account['role'], 'web');

                // Préparer un périmètre unique.
                $scope = [
                    'province_id' => null,
                    'education_subdivision_id' => null,
                    'establishment_id' => null,
                ];

                if ($account['scope_column'] !== null) {
                    $scope[$account['scope_column']] = $account['scope_id'];
                }

                // Éviter plusieurs affectations principales actives.
                UserRoleAssignment::query()
                    ->where('user_id', $user->id)
                    ->where('is_active', true)
                    ->where('is_primary', true)
                    ->update(['is_primary' => false]);

                // Créer ou actualiser l'affectation.
                UserRoleAssignment::updateOrCreate(
                    [
                        'user_id' => $user->id,
                        'role_id' => $role->id,
                        ...$scope,
                    ],
                    [
                        'is_primary' => true,
                        'is_active' => true,
                        'starts_at' => null,
                        'ends_at' => null,
                    ]
                );
            }
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->command?->info(
            'Les six comptes SIGED-RDC et leurs affectations ont été créés ou actualisés.'
        );

        $this->command?->warn(
            'Mot de passe initial commun : SIGED@2026 (développement uniquement).'
        );
    }

    /**
     * Créer ou retrouver la province de démonstration.
     */
    private function createDemoProvince(): int
    {
        DB::table('provinces')->updateOrInsert(
            ['code' => 'SIGED-DEMO-PROV'],
            [
                'name' => 'Province de démonstration SIGED',
                'is_active' => true,
                'updated_at' => now(),
                'created_at' => now(),
            ]
        );

        return (int) DB::table('provinces')
            ->where('code', 'SIGED-DEMO-PROV')
            ->value('id');
    }

    /**
     * Créer ou retrouver la province éducationnelle et la sous-division.
     */
    private function createDemoSubdivision(int $provinceId): int
    {
        DB::table('education_provinces')->updateOrInsert(
            ['code' => 'SIGED-DEMO-EDU'],
            [
                'province_id' => $provinceId,
                'name' => 'Province éducationnelle de démonstration',
                'is_active' => true,
                'updated_at' => now(),
                'created_at' => now(),
            ]
        );

        $educationProvinceId = (int) DB::table('education_provinces')
            ->where('code', 'SIGED-DEMO-EDU')
            ->value('id');

        DB::table('education_subdivisions')->updateOrInsert(
            ['code' => 'SIGED-DEMO-SUB'],
            [
                'education_province_id' => $educationProvinceId,
                'name' => 'Sous-division de démonstration',
                'is_active' => true,
                'updated_at' => now(),
                'created_at' => now(),
            ]
        );

        return (int) DB::table('education_subdivisions')
            ->where('code', 'SIGED-DEMO-SUB')
            ->value('id');
    }

    /**
     * Créer ou retrouver l'établissement de démonstration.
     */
    private function createDemoEstablishment(int $subdivisionId): int
    {
        DB::table('establishments')->updateOrInsert(
            ['code' => 'SIGED-DEMO-ETAB'],
            [
                'name' => 'Établissement de démonstration SIGED',
                'type' => 'Secondaire',
                'regime' => 'Public',
                'status' => 'Actif',
                'education_subdivision_id' => $subdivisionId,
                'education_pool_id' => null,
                'administrative_area_id' => null,
                'connectivity_status' => 'to_confirm',
                'is_active' => true,
                'updated_at' => now(),
                'created_at' => now(),
            ]
        );

        return (int) DB::table('establishments')
            ->where('code', 'SIGED-DEMO-ETAB')
            ->value('id');
    }
}
