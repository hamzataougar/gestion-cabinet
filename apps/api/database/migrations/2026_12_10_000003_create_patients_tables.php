<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Patients
// Généré depuis docs/database/schema.dbml. Les clés étrangères sont ajoutées dans la dernière migration.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('patients', function (Blueprint $table) {
            $table->id();
            $table->char('ulid', 26)->unique();
            $table->unsignedBigInteger('cabinet_id');
            $table->string('file_number', 20);
            $table->string('first_name', 80);
            $table->string('last_name', 80);
            $table->string('first_name_ar', 80)->nullable();
            $table->string('last_name_ar', 80)->nullable();
            $table->enum('sex', ['male', 'female'])->nullable();
            $table->date('birth_date')->nullable();
            $table->text('cin')->nullable();
            $table->char('cin_hash', 64)->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('phone_secondary', 30)->nullable();
            $table->string('email', 190)->nullable();
            $table->char('preferred_locale', 2)->default('fr');
            $table->string('address', 255)->nullable();
            $table->unsignedInteger('city_id')->nullable();
            $table->string('profession', 100)->nullable();
            $table->string('blood_group', 3)->nullable();
            $table->string('emergency_contact_name', 150)->nullable();
            $table->string('emergency_contact_phone', 30)->nullable();
            $table->string('referring_doctor', 150)->nullable();
            $table->text('notes')->nullable();
            $table->enum('source', ['desk', 'phone', 'online', 'whatsapp'])->default('desk');
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['cabinet_id', 'file_number']);
            $table->unique(['cabinet_id', 'id']);
            $table->index(['cabinet_id', 'last_name', 'first_name']);
            $table->index(['cabinet_id', 'phone']);
            $table->index(['cabinet_id', 'cin_hash']);
            $table->fullText(['first_name', 'last_name', 'first_name_ar', 'last_name_ar'], 'patients_first__last_n_first__last_n_fu');
        });
        Schema::create('patient_insurances', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('cabinet_id');
            $table->unsignedBigInteger('patient_id');
            $table->unsignedSmallInteger('insurer_id');
            $table->string('membership_number', 50)->nullable();
            $table->string('relation', 20)->default('self');
            $table->string('insured_name', 150)->nullable();
            $table->date('valid_until')->nullable();
            $table->boolean('is_primary')->default(true);
            $table->timestamps();
        });
        Schema::create('consents', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('cabinet_id');
            $table->unsignedBigInteger('patient_id');
            $table->enum('type', ['data_processing', 'whatsapp', 'sms', 'email']);
            $table->dateTime('given_at');
            $table->dateTime('withdrawn_at')->nullable();
            $table->string('collected_via', 30)->nullable();
            $table->string('proof', 255)->nullable();
            $table->timestamp('created_at')->nullable()->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('consents');
        Schema::dropIfExists('patient_insurances');
        Schema::dropIfExists('patients');
    }
};
