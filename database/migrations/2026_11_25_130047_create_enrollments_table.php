
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('enrollments', function (Blueprint $table) {
            $table->id();

            // Élève concerné
            $table->foreignId('student_id')
                ->constrained('students')
                ->restrictOnDelete();

            // Établissement d'accueil
            $table->foreignId('establishment_id')
                ->constrained('establishments')
                ->restrictOnDelete();

            // Références aux futures structures scolaires
            $table->unsignedBigInteger('school_year_id');
            $table->unsignedBigInteger('class_id')->nullable();

            // Informations sur l'inscription
            $table->date('enrollment_date');

            $table->string('enrollment_type', 30);

            // Brouillon, en attente, validée, rejetée ou annulée
            $table->string('status', 30)->default('draft');

            // Validation hiérarchique
            $table->foreignId('validated_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamp('validated_at')->nullable();

            $table->text('remarks')->nullable();

            $table->timestamps();

            // Index de recherche
            $table->index(
                ['student_id', 'school_year_id'],
                'enrollments_student_year_index'
            );

            $table->index(
                ['establishment_id', 'school_year_id'],
                'enrollments_establishment_year_index'
            );

            $table->index('class_id');
            $table->index('status');
            $table->index('enrollment_type');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('enrollments');
    }
};
