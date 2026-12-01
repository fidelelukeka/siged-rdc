<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionAssignmentSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        /*
         * Attribution des permissions selon la matrice
         * des acteurs et droits d'accès SIGED-RDC.
         *
         * syncPermissions() remplace les permissions
         * précédemment attribuées à chaque rôle.
         */

        $rolePermissions = [

            /*
             * 1. ADMINISTRATION CENTRALE
             *
             * Référentiels, gouvernance nationale,
             * supervision et validations relevant
             * de sa compétence.
             */
            'administration-centrale' => [

                // Établissements : C/L/M/V/A
                'establishments.view',
                'establishments.create',
                'establishments.update',
                'establishments.approve',
                'establishments.manage',

                // Dossiers élèves : L/M/V
                'students.view',
                'students.update',
                'students.approve',

                // Inscriptions : L/V
                'enrollments.view',
                'enrollments.approve',

                // Historique scolaire : L/V
                'school-history.view',
                'school-history.approve',

                // Classes / années : A/L/V
                'classes.view',
                'classes.approve',
                'classes.manage',

                // Résultats scolaires : L/V
                'grades.view',
                'grades.approve',

                // Bulletins / palmarès : L/V
                'bulletins.view',
                'bulletins.approve',

                // Attestations : L/V
                'attestations.view',
                'attestations.approve',

                // Transferts : L/V
                'transfers.view',
                'transfers.approve',

                // Vérification des documents : L/V
                'document-verification.view',
                'document-verification.approve',

                // Utilisateurs / rôles : A/L/M
                'users.view',
                'users.update',
                'users.manage',

                // Rapports : L/E
                'reports.view',
                'reports.export',

                // Audit : L habilité
                'audit.view',
            ],

            /*
             * 2. ADMINISTRATION PROVINCIALE
             *
             * Contrôle et suivi des établissements
             * de sa province.
             */
            'administration-provinciale' => [

                // Établissements : L/M/S/V
                'establishments.view',
                'establishments.update',
                'establishments.submit',
                'establishments.approve',

                // Dossiers élèves : L/S/V
                'students.view',
                'students.submit',
                'students.approve',

                // Inscriptions : L/S/V
                'enrollments.view',
                'enrollments.submit',
                'enrollments.approve',

                // Historique scolaire : L/S/V
                'school-history.view',
                'school-history.submit',
                'school-history.approve',

                // Classes / années : L/M/S
                'classes.view',
                'classes.update',
                'classes.submit',

                // Résultats : L/S/V
                'grades.view',
                'grades.submit',
                'grades.approve',

                // Bulletins / palmarès : L/S/V
                'bulletins.view',
                'bulletins.submit',
                'bulletins.approve',

                // Attestations : L/S/V
                'attestations.view',
                'attestations.submit',
                'attestations.approve',

                // Transferts : L/S/V
                'transfers.view',
                'transfers.submit',
                'transfers.approve',

                // Vérification des documents : L/S/V
                'document-verification.view',
                'document-verification.submit',
                'document-verification.approve',

                // Utilisateurs / rôles : A limitée
                'users.manage',

                // Rapports : L/E
                'reports.view',
                'reports.export',

                // Audit : L limité
                'audit.view',
            ],

            /*
             * 3. SOUS-DIVISION / SERVICE LOCAL
             *
             * Contrôle et suivi des établissements
             * de son ressort.
             */
            'sous-division' => [

                // Établissements : L/M/S
                'establishments.view',
                'establishments.update',
                'establishments.submit',

                // Dossiers élèves : L/S/V
                'students.view',
                'students.submit',
                'students.approve',

                // Inscriptions : L/S/V
                'enrollments.view',
                'enrollments.submit',
                'enrollments.approve',

                // Historique scolaire : L/S/V
                'school-history.view',
                'school-history.submit',
                'school-history.approve',

                // Classes / années : L/M/S
                'classes.view',
                'classes.update',
                'classes.submit',

                // Résultats : L/S/V
                'grades.view',
                'grades.submit',
                'grades.approve',

                // Bulletins / palmarès : L/S/V
                'bulletins.view',
                'bulletins.submit',
                'bulletins.approve',

                // Attestations : L/S/V
                'attestations.view',
                'attestations.submit',
                'attestations.approve',

                // Transferts : L/S/V
                'transfers.view',
                'transfers.submit',
                'transfers.approve',

                // Vérification des documents : L/S/V
                'document-verification.view',
                'document-verification.submit',
                'document-verification.approve',

                // Utilisateurs / rôles : A limitée
                'users.manage',

                // Rapports : L/E
                'reports.view',
                'reports.export',

                // Audit : L limité
                'audit.view',
            ],

            /*
             * 4. DIRECTION D'ÉTABLISSEMENT
             *
             * Saisie et gestion des dossiers des élèves,
             * des classes, des résultats et des documents.
             */
            'direction-etablissement' => [

                // Établissements : L/M
                'establishments.view',
                'establishments.update',

                // Dossiers élèves : C/L/M/S
                'students.view',
                'students.create',
                'students.update',
                'students.submit',

                // Inscriptions : C/L/M/S
                'enrollments.view',
                'enrollments.create',
                'enrollments.update',
                'enrollments.submit',

                // Historique scolaire : C/L/M/S
                'school-history.view',
                'school-history.create',
                'school-history.update',
                'school-history.submit',

                // Classes / années : C/L/M/S
                'classes.view',
                'classes.create',
                'classes.update',
                'classes.submit',

                // Résultats scolaires : C/L/M/S
                'grades.view',
                'grades.create',
                'grades.update',
                'grades.submit',

                // Bulletins / palmarès : C/L/M/S
                'bulletins.view',
                'bulletins.create',
                'bulletins.update',
                'bulletins.submit',

                // Attestations : C/L/M/S
                'attestations.view',
                'attestations.create',
                'attestations.update',
                'attestations.submit',

                // Transferts : C/L/M/S
                'transfers.view',
                'transfers.create',
                'transfers.update',
                'transfers.submit',

                // Vérification des documents : L/S
                'document-verification.view',
                'document-verification.submit',

                // Utilisateurs / rôles : A limitée
                'users.manage',

                // Rapports : L/E
                'reports.view',
                'reports.export',

                // Audit : L limité
                'audit.view',
            ],

            /*
             * 5. AGENT DE VÉRIFICATION
             *
             * Accès limité aux données nécessaires
             * à sa mission de vérification.
             */
            'agent-verification' => [

                // Établissements : L
                'establishments.view',

                // Dossiers élèves : L limité
                'students.view',

                // Inscriptions : L limité
                'enrollments.view',

                // Historique scolaire : L limité
                'school-history.view',

                // Résultats scolaires : L limité
                'grades.view',

                // Bulletins / palmarès : L limité
                'bulletins.view',

                // Attestations : L limité
                'attestations.view',

                // Transferts : L limité
                'transfers.view',

                // Vérification des documents : C/L/S/R
                'document-verification.view',
                'document-verification.create',
                'document-verification.submit',
                'document-verification.reject',

                // Rapports : L limité
                'reports.view',

                // Audit : L limité
                'audit.view',
            ],

            /*
             * 6. ADMINISTRATEUR TECHNIQUE
             *
             * Administration technique uniquement.
             * Aucune consultation ordinaire des dossiers
             * scolaires nominatifs.
             */
            'admin-technique' => [

                'system.settings.manage',
                'system.monitor',
                'system.backup',
                'system.maintenance',
                'system.logs.view',
                'reports.technical.view',
            ],
        ];

        foreach ($rolePermissions as $roleName => $permissions) {

            $role = Role::findByName($roleName, 'web');

            $role->syncPermissions($permissions);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
