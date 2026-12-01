<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_role_assignments', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')
                ->constrained('users')
                ->cascadeOnDelete();

            $table->foreignId('role_id')
                ->constrained('roles')
                ->restrictOnDelete();

            // Périmètre administratif
            $table->foreignId('province_id')
                ->nullable()
                ->constrained('provinces')
                ->restrictOnDelete();

            $table->foreignId('education_subdivision_id')
                ->nullable()
                ->constrained('education_subdivisions')
                ->restrictOnDelete();

            $table->foreignId('establishment_id')
                ->nullable()
                ->constrained('establishments')
                ->restrictOnDelete();

            // Gestion de l'affectation
            $table->boolean('is_primary')->default(false);
            $table->boolean('is_active')->default(true);

            $table->date('starts_at')->nullable();
            $table->date('ends_at')->nullable();

            $table->timestamps();

            $table->index(['user_id', 'is_active']);
            $table->index(['role_id', 'is_active']);
            $table->index(['province_id', 'is_active']);
            $table->index([
                'education_subdivision_id',
                'is_active',
            ]);
            $table->index([
                'establishment_id',
                'is_active',
            ]);
        });

        // Une affectation possède un seul périmètre au maximum.
        // L'absence de périmètre correspond à une fonction globale.
        DB::statement("
            ALTER TABLE user_role_assignments
            ADD CONSTRAINT user_role_assignments_single_scope_check
            CHECK (
                (province_id IS NOT NULL)::integer +
                (education_subdivision_id IS NOT NULL)::integer +
                (establishment_id IS NOT NULL)::integer
                <= 1
            )
        ");

        // La date de fin ne peut pas précéder la date de début.
        DB::statement("
            ALTER TABLE user_role_assignments
            ADD CONSTRAINT user_role_assignments_valid_dates_check
            CHECK (
                ends_at IS NULL
                OR starts_at IS NULL
                OR ends_at >= starts_at
            )
        ");

        // Un seul rôle principal actif par utilisateur.
        DB::statement("
            CREATE UNIQUE INDEX user_role_assignments_one_primary_active
            ON user_role_assignments (user_id)
            WHERE is_primary = TRUE AND is_active = TRUE
        ");
    }

    public function down(): void
    {
        Schema::dropIfExists('user_role_assignments');
    }
};
