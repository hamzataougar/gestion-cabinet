<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Dossier médical
// Généré depuis docs/database/schema.dbml. Les clés étrangères sont ajoutées dans la dernière migration.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('consultations', function (Blueprint $table) {
            $table->id();
            $table->char('ulid', 26)->unique();
            $table->unsignedBigInteger('cabinet_id');
            $table->unsignedBigInteger('patient_id');
            $table->unsignedBigInteger('practitioner_id');
            $table->unsignedBigInteger('appointment_id')->nullable()->unique();
            $table->dateTime('started_at');
            $table->dateTime('ended_at')->nullable();
            $table->string('reason', 255)->nullable();
            $table->text('history')->nullable();
            $table->text('examination')->nullable();
            $table->text('diagnosis')->nullable();
            $table->json('diagnosis_codes')->nullable();
            $table->text('plan')->nullable();
            $table->text('private_note')->nullable();
            $table->enum('status', ['draft', 'signed'])->default('draft');
            $table->dateTime('signed_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['cabinet_id', 'patient_id', 'started_at']);
        });
        Schema::create('medical_histories', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('cabinet_id');
            $table->unsignedBigInteger('patient_id');
            $table->enum('type', ['medical', 'surgical', 'family', 'allergy', 'gyneco_obstetric', 'lifestyle']);
            $table->string('label', 200);
            $table->text('details')->nullable();
            $table->string('severity', 20)->nullable();
            $table->date('started_on')->nullable();
            $table->date('ended_on')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedBigInteger('recorded_by')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['cabinet_id', 'patient_id', 'type']);
        });
        Schema::create('vital_signs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('cabinet_id');
            $table->unsignedBigInteger('patient_id');
            $table->unsignedBigInteger('consultation_id')->nullable();
            $table->dateTime('measured_at');
            $table->decimal('weight_kg', 5, 2)->nullable();
            $table->decimal('height_cm', 5, 1)->nullable();
            $table->smallInteger('systolic')->nullable();
            $table->smallInteger('diastolic')->nullable();
            $table->smallInteger('heart_rate')->nullable();
            $table->decimal('temperature_c', 4, 1)->nullable();
            $table->tinyInteger('spo2')->nullable();
            $table->decimal('glycemia_g_l', 4, 2)->nullable();
            $table->decimal('head_circumference_cm', 4, 1)->nullable();
            $table->unsignedBigInteger('recorded_by')->nullable();
            $table->timestamp('created_at')->nullable()->useCurrent();
            $table->index(['cabinet_id', 'patient_id', 'measured_at']);
        });
        Schema::create('current_treatments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('cabinet_id');
            $table->unsignedBigInteger('patient_id');
            $table->unsignedInteger('drug_id')->nullable();
            $table->string('label', 200);
            $table->string('dosage', 200)->nullable();
            $table->date('started_on')->nullable();
            $table->date('ended_on')->nullable();
            $table->boolean('is_external')->default(false);
            $table->timestamps();
        });
        Schema::create('documents', function (Blueprint $table) {
            $table->id();
            $table->char('ulid', 26)->unique();
            $table->unsignedBigInteger('cabinet_id');
            $table->unsignedBigInteger('patient_id');
            $table->unsignedBigInteger('consultation_id')->nullable();
            $table->enum('type', ['lab_result', 'imaging', 'letter', 'report', 'other']);
            $table->string('title', 200);
            $table->date('document_date')->nullable();
            $table->string('disk', 30);
            $table->string('path', 255);
            $table->string('mime_type', 100);
            $table->bigInteger('size_bytes');
            $table->char('checksum', 64);
            $table->unsignedBigInteger('uploaded_by')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['cabinet_id', 'patient_id', 'document_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('documents');
        Schema::dropIfExists('current_treatments');
        Schema::dropIfExists('vital_signs');
        Schema::dropIfExists('medical_histories');
        Schema::dropIfExists('consultations');
    }
};
