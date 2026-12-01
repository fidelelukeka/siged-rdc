<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('establishments', function (Blueprint $table) {
            $table->id();
            
            // Identification
            $table->string('code', 50)->unique();
            $table->string('name', 200);

            $table->string('type', 50)->nullable();
            $table->string('regime', 50)->nullable();
            $table->string('status', 50)->nullable();

            $table->unsignedSmallInteger('creation_year')->nullable();

            // Rattachement éducatif
            $table->foreignId('education_subdivision_id')
                ->constrained('education_subdivisions')
                ->restrictOnDelete();

            $table->foreignId('education_pool_id')
                ->nullable()
                ->constrained('education_pools')
                ->restrictOnDelete();

            // Localisation géographique
            $table->foreignId('administrative_area_id')
                ->nullable()
                ->constrained('administrative_areas')
                ->restrictOnDelete();

            $table->string('address')->nullable();

            // Géolocalisation
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();

            $table->decimal('location_accuracy_meters', 10, 2)
                ->nullable();

            $table->timestamp('location_verified_at')->nullable();

            // Connectivité
            $table->string('connectivity_status', 30)
                ->default('to_confirm');
            // regular, intermittent, offline, to_confirm

            // Coordonnées de contact
            $table->string('phone', 30)->nullable();
            $table->string('email')->nullable();

            $table->boolean('is_active')->default(true);

            $table->timestamps();
            $table->softDeletes();

            $table->index([
                'education_subdivision_id',
                'is_active',
            ]);

            $table->index([
                'education_pool_id',
                'is_active',
            ]);

            $table->index([
                'administrative_area_id',
            ]);

            $table->index([
                'connectivity_status',
            ]);

            $table->foreign(
                ['education_pool_id', 'education_subdivision_id'],
                'establishments_pool_subdivision_fk')
                ->references(['id', 'education_subdivision_id'])
                ->on('education_pools')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('establishments');
    }
};
