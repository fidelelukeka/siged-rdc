
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('student_transfers', function (Blueprint $table) {
            $table->id();

            // Élève concerné
            $table->foreignId('student_id')
                ->constrained('students')
                ->restrictOnDelete();

            // Établissements concernés
            $table->foreignId('source_establishment_id')
                ->constrained('establishments')
                ->restrictOnDelete();

            $table->foreignId('destination_establishment_id')
                ->constrained('establishments')
                ->restrictOnDelete();

            // Inscriptions concernées
            $table->foreignId('source_enrollment_id')
                ->constrained('enrollments')
                ->restrictOnDelete();

            $table->foreignId('destination_enrollment_id')
                ->nullable()
                ->constrained('enrollments')
                ->restrictOnDelete();

            // Dates du transfert
            $table->date('transfer_date');
            $table->date('effective_date')->nullable();

            // Motif
            $table->text('reason')->nullable();

            // État du transfert
            $table->string('status', 30)->default('pending');

            // Demandeur
            $table->foreignId('requested_by')
                ->constrained('users')
                ->restrictOnDelete();

            // Approbation
            $table->foreignId('approved_by')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete();

            $table->timestamp('approved_at')->nullable();

            // Rejet
            $table->foreignId('rejected_by')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete();

            $table->timestamp('rejected_at')->nullable();

            // Observations de décision
            $table->text('decision_remarks')->nullable();

            $table->timestamps();

            // Index de recherche
            $table->index('student_id');
            $table->index('source_establishment_id');
            $table->index('destination_establishment_id');
            $table->index('status');
            $table->index('transfer_date');

            $table->index(
                ['student_id', 'status'],
                'student_transfers_student_status_index'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_transfers');
    }
};
