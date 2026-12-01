
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('student_documents', function (Blueprint $table) {
            $table->id();

            // Élève concerné
            $table->foreignId('student_id')
                ->constrained('students')
                ->restrictOnDelete();

            // Identification du document
            $table->string('document_type', 50);
            $table->string('document_number', 100)->nullable();
            $table->string('title', 150);
            $table->text('description')->nullable();

            // Fichier stocké dans un espace privé
            $table->string('file_path', 255);
            $table->string('original_filename', 255);
            $table->string('mime_type', 100);
            $table->unsignedBigInteger('file_size');

            // Informations de délivrance
            $table->string('issued_by', 150)->nullable();
            $table->date('issued_at')->nullable();
            $table->date('expires_at')->nullable();

            // Vérification administrative
            $table->string('verification_status', 30)
                ->default('pending');

            $table->foreignId('verified_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamp('verified_at')->nullable();
            $table->text('verification_remarks')->nullable();

            $table->timestamps();

            // Index
            $table->index(
                ['student_id', 'document_type'],
                'student_documents_student_type_index'
            );

            $table->index('verification_status');
            $table->index('verified_by');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_documents');
    }
};
