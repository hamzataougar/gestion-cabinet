<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Sécurité et traçabilité
// Généré depuis docs/database/schema.dbml. Les clés étrangères sont ajoutées dans la dernière migration.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('cabinet_id')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->enum('action', ['view', 'create', 'update', 'delete', 'export', 'print', 'login', 'login_failed']);
            $table->string('subject_type', 60)->nullable();
            $table->bigInteger('subject_id')->nullable();
            $table->unsignedBigInteger('patient_id')->nullable();
            $table->json('changes')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->timestamp('created_at')->nullable()->useCurrent();
            $table->index(['cabinet_id', 'patient_id', 'created_at']);
            $table->index(['cabinet_id', 'user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
    }
};
