<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        /*
         * Permissions centralisées de SIGED-RDC.
         *
         * Convention :
         * view    = Lire (L)
         * create  = Créer (C)
         * update  = Modifier (M)
         * submit  = Soumettre (S)
         * approve = Valider (V)
         * reject  = Rejeter / retourner (R)
         * export  = Exporter (E)
         * manage  = Administrer (A)
         */

        $permissions = [

            // 1. Établissements
            'establishments.view',
            'establishments.create',
            'establishments.update',
            'establishments.submit',
            'establishments.approve',
            'establishments.manage',

            // 2. Dossiers des élèves
            'students.view',
            'students.create',
            'students.update',
            'students.submit',
            'students.approve',

            // 3. Inscriptions
            'enrollments.view',
            'enrollments.create',
            'enrollments.update',
            'enrollments.submit',
            'enrollments.approve',

            // 4. Historique scolaire
            'school-history.view',
            'school-history.create',
            'school-history.update',
            'school-history.submit',
            'school-history.approve',

            // 5. Classes et années scolaires
            'classes.view',
            'classes.create',
            'classes.update',
            'classes.submit',
            'classes.approve',
            'classes.manage',

            // 6. Résultats scolaires
            'grades.view',
            'grades.create',
            'grades.update',
            'grades.submit',
            'grades.approve',

            // 7. Bulletins et palmarès
            'bulletins.view',
            'bulletins.create',
            'bulletins.update',
            'bulletins.submit',
            'bulletins.approve',
            'bulletins.export',

            // 8. Attestations
            'attestations.view',
            'attestations.create',
            'attestations.update',
            'attestations.submit',
            'attestations.approve',
            'attestations.export',

            // 9. Transferts
            'transfers.view',
            'transfers.create',
            'transfers.update',
            'transfers.submit',
            'transfers.approve',

            // 10. Vérification des documents
            'document-verification.view',
            'document-verification.create',
            'document-verification.submit',
            'document-verification.approve',
            'document-verification.reject',

            // 11. Utilisateurs et rôles
            'users.view',
            'users.create',
            'users.update',
            'users.manage',

            // 12. Rapports et statistiques
            'reports.view',
            'reports.export',
            'reports.technical.view',

            // 13. Journaux d'audit
            'audit.view',

            // 14. Administration technique
            'system.settings.manage',
            'system.monitor',
            'system.backup',
            'system.maintenance',
            'system.logs.view',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate([
                'name' => $permission,
                'guard_name' => 'web',
            ]);
        }

        /*
         * Les six profils de référence de la matrice validée.
         */
        $roles = [
            'administration-centrale',
            'administration-provinciale',
            'sous-division',
            'direction-etablissement',
            'agent-verification',
            'admin-technique',
        ];

        foreach ($roles as $roleName) {
            Role::firstOrCreate([
                'name' => $roleName,
                'guard_name' => 'web',
            ]);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
