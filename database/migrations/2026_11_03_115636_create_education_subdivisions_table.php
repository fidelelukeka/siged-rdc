<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('education_subdivisions', function (Blueprint $table) {
            $table->id();

            $table->foreignId('education_province_id')
                ->constrained('education_provinces')
                ->restrictOnDelete();

            $table->string('code', 30)->unique();
            $table->string('name', 150);

            $table->boolean('is_active')->default(true);

            $table->timestamps();
            $table->softDeletes();

            $table->index(['education_province_id', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('education_subdivisions');
    }
};
