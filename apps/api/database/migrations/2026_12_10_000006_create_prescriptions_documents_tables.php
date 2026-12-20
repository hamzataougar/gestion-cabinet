<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Ordonnances et documents
// Généré depuis docs/database/schema.dbml. Les clés étrangères sont ajoutées dans la dernière migration.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('prescriptions', function (Blueprint $table) {
            $table->id();
            $table->char('ulid', 26)->unique();
            $table->unsignedBigInteger('cabinet_id');
            $table->unsignedBigInteger('patient_id');
            $table->unsignedBigInteger('practitioner_id');
            $table->unsignedBigInteger('consultation_id')->nullable();
            $table->date('issued_on');
            $table->text('notes')->nullable();
            $table->enum('status', ['draft', 'issued', 'cancelled'])->default('draft');
            $table->char('verification_code', 12)->nullable()->unique();
            $table->string('pdf_path', 255)->nullable();
            $table->dateTime('sent_at')->nullable();
            $table->enum('sent_via', ['whatsapp', 'sms', 'email'])->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['cabinet_id', 'patient_id', 'issued_on']);
        });
        Schema::create('prescription_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('prescription_id');
            $table->unsignedInteger('drug_id')->nullable();
            $table->string('drug_label', 255);
            $table->string('dosage', 255)->nullable();
            $table->smallInteger('duration_days')->nullable();
            $table->string('quantity', 50)->nullable();
            $table->string('instructions', 500)->nullable();
            $table->boolean('is_substitutable')->default(true);
            $table->smallInteger('sort_order')->default(0);
        });
        Schema::create('prescription_templates', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('cabinet_id');
            $table->unsignedBigInteger('practitioner_id')->nullable();
            $table->string('name', 150);
            $table->json('items');
            $table->timestamps();
        });
        Schema::create('document_templates', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('cabinet_id')->nullable();
            $table->enum('type', ['certificate', 'sick_leave', 'referral_letter', 'other']);
            $table->string('name', 150);
            $table->char('locale', 2)->default('fr');
            $table->longText('body');
            $table->timestamps();
        });
        Schema::create('generated_documents', function (Blueprint $table) {
            $table->id();
            $table->char('ulid', 26)->unique();
            $table->unsignedBigInteger('cabinet_id');
            $table->unsignedBigInteger('patient_id');
            $table->unsignedBigInteger('practitioner_id');
            $table->unsignedBigInteger('consultation_id')->nullable();
            $table->unsignedBigInteger('document_template_id')->nullable();
            $table->enum('type', ['certificate', 'sick_leave', 'referral_letter', 'other']);
            $table->longText('content');
            $table->date('issued_on');
            $table->char('verification_code', 12)->nullable()->unique();
            $table->string('pdf_path', 255)->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('generated_documents');
        Schema::dropIfExists('document_templates');
        Schema::dropIfExists('prescription_templates');
        Schema::dropIfExists('prescription_items');
        Schema::dropIfExists('prescriptions');
    }
};
