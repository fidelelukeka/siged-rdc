<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('students', function (Blueprint $table) {
            $table->id();

            // Identifiant unique de l'élève dans SIGED
            $table->string('student_code', 30)->unique();

            // Informations d'identité
            $table->string('last_name', 100);
            $table->string('first_name', 100);
            $table->string('middle_name', 100)->nullable();

            // Informations d'état civil
            $table->string('gender', 20)->nullable();
            $table->date('date_of_birth')->nullable();
            $table->string('place_of_birth', 150)->nullable();
            $table->string('nationality', 100)->nullable();

            $table->timestamps();

            // Index pour faciliter les recherches
            $table->index(
                ['last_name', 'first_name'],
                'students_name_index'
            );

            $table->index('date_of_birth');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('students');
    }
};
