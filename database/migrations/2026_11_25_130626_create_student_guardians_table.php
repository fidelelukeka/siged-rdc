
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('student_guardians', function (Blueprint $table) {
            $table->id();

            // Élève concerné
            $table->foreignId('student_id')
                ->constrained('students')
                ->restrictOnDelete();

            // Identité du parent ou tuteur
            $table->string('last_name', 100);
            $table->string('first_name', 100);
            $table->string('middle_name', 100)->nullable();

            // Relation avec l'élève
            $table->string('relationship', 30);

            // Coordonnées
            $table->string('phone', 30)->nullable();
            $table->string('alternative_phone', 30)->nullable();
            $table->string('email', 150)->nullable();
            $table->string('address', 255)->nullable();

            // Responsabilités
            $table->boolean('is_primary')->default(false);
            $table->boolean('is_emergency_contact')->default(false);
            $table->boolean('is_legal_guardian')->default(false);

            // Informations complémentaires
            $table->string('occupation', 150)->nullable();
            $table->text('remarks')->nullable();

            $table->timestamps();

            // Index de recherche
            $table->index(
                ['student_id', 'relationship'],
                'student_guardians_student_relationship_index'
            );

            $table->index('phone');
            $table->index('last_name');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_guardians');
    }
};
