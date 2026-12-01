<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create("audit_logs", function (Blueprint $table) {
            $table->id();

            // Identifiant public unique, distinct de la clé primaire.
            $table->uuid('uuid')->unique();

            // Identité historique de l'acteur.
            // Aucune clé étrangère vers users.
            $table->unsignedBigInteger("actor_id")->nullable();
            $table->string("actor_name")->nullable();
            $table->string("actor_role")->nullable();
            $table->unsignedBigInteger("actor_role_assignment_id")->nullable();

            // Nature de l'événement.
            $table->string("category", 30);
            $table->string("action", 100);
            $table->string("description", 500)->nullable();

            // Ressource concernée.
            $table->string("auditable_type")->nullable();
            $table->unsignedBigInteger("auditable_id")->nullable();

            // Valeurs avant et après.
            $table->jsonb("old_values")->nullable();
            $table->jsonb("new_values")->nullable();

            // Photographie historique du périmètre.
            $table->unsignedBigInteger("province_id")->nullable();
            $table->string("province_name")->nullable();

            $table->unsignedBigInteger("education_subdivision_id")->nullable();
            $table->string("subdivision_name")->nullable();

            $table->unsignedBigInteger("establishment_id")->nullable();
            $table->string("establishment_name")->nullable();

            // Résultat de l'opération.
            $table->string("result", 20)->default("success");

            // Contexte technique.
            $table->string("ip_address", 45)->nullable();
            $table->text("user_agent")->nullable();
            $table->uuid("request_id")->nullable();

            // Métadonnées complémentaires non sensibles.
            $table->jsonb("metadata")->nullable();

            // Événement immuable : uniquement created_at.
            $table->timestampTz("created_at")->useCurrent();

            // Index de consultation.
            $table->index(["actor_id", "created_at"]);
            $table->index(["category", "created_at"]);
            $table->index(["action", "created_at"]);
            $table->index(["result", "created_at"]);
            $table->index(["province_id", "created_at"]);
            $table->index(["education_subdivision_id", "created_at"]);
            $table->index(["establishment_id", "created_at"]);
            $table->index(["auditable_type", "auditable_id"]);
            $table->index("request_id");
        });

        // Contrôle des catégories d'événements.
        DB::statement("
            ALTER TABLE audit_logs
            ADD CONSTRAINT audit_logs_category_check
            CHECK (category IN ('business', 'security', 'technical'))
        ");

        // Contrôle des résultats.
        DB::statement("
            ALTER TABLE audit_logs
            ADD CONSTRAINT audit_logs_result_check
            CHECK (result IN ('success', 'denied', 'failed'))
        ");

        // Cohérence des informations de périmètre.
        // Un établissement peut être associé à une sous-division
        // et à une province dans la photographie historique.
    }

    public function down(): void
    {
        Schema::dropIfExists("audit_logs");
    }
};
