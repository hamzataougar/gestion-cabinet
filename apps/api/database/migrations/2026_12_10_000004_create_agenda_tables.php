<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Agenda
// Généré depuis docs/database/schema.dbml. Les clés étrangères sont ajoutées dans la dernière migration.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('appointment_types', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('cabinet_id');
            $table->unsignedBigInteger('practitioner_id')->nullable();
            $table->string('name_fr', 120);
            $table->string('name_ar', 120)->nullable();
            $table->smallInteger('duration_minutes')->default(20);
            $table->char('color', 7)->nullable();
            $table->decimal('default_price', 12, 2)->nullable();
            $table->boolean('is_bookable_online')->default(false);
            $table->boolean('new_patients_only')->default(false);
            $table->smallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
        Schema::create('schedules', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('cabinet_id');
            $table->unsignedBigInteger('practitioner_id');
            $table->tinyInteger('weekday');
            $table->time('start_time');
            $table->time('end_time');
            $table->date('valid_from')->nullable();
            $table->date('valid_until')->nullable();
            $table->timestamps();
            $table->index(['practitioner_id', 'weekday']);
        });
        Schema::create('schedule_exceptions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('cabinet_id');
            $table->unsignedBigInteger('practitioner_id')->nullable();
            $table->enum('type', ['holiday', 'absence', 'training', 'extra_opening']);
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->string('reason', 255)->nullable();
            $table->timestamps();
            $table->index(['cabinet_id', 'starts_at', 'ends_at']);
        });
        Schema::create('online_booking_settings', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('cabinet_id');
            $table->unsignedBigInteger('practitioner_id')->unique();
            $table->boolean('is_enabled')->default(false);
            $table->boolean('requires_confirmation')->default(true);
            $table->smallInteger('min_notice_hours')->default(2);
            $table->smallInteger('max_days_ahead')->default(30);
            $table->smallInteger('cancellation_deadline_hours')->default(24);
            $table->boolean('allow_new_patients')->default(true);
            $table->text('message_fr')->nullable();
            $table->text('message_ar')->nullable();
            $table->timestamp('updated_at')->nullable()->useCurrent()->useCurrentOnUpdate();
        });
        Schema::create('appointments', function (Blueprint $table) {
            $table->id();
            $table->char('ulid', 26)->unique();
            $table->unsignedBigInteger('cabinet_id');
            $table->unsignedBigInteger('practitioner_id');
            $table->unsignedBigInteger('patient_id');
            $table->unsignedBigInteger('appointment_type_id')->nullable();
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->enum('status', ['pending', 'confirmed', 'arrived', 'in_consultation', 'done', 'no_show', 'cancelled'])->default('pending');
            $table->enum('source', ['desk', 'phone', 'online', 'whatsapp'])->default('desk');
            $table->boolean('is_urgent')->default(false);
            $table->string('patient_message', 500)->nullable();
            $table->text('internal_note')->nullable();
            $table->dateTime('checked_in_at')->nullable();
            $table->dateTime('started_at')->nullable();
            $table->dateTime('completed_at')->nullable();
            $table->dateTime('cancelled_at')->nullable();
            $table->enum('cancelled_by', ['patient', 'cabinet', 'system'])->nullable();
            $table->string('cancellation_reason', 255)->nullable();
            $table->unsignedBigInteger('rescheduled_from_id')->nullable();
            $table->unsignedBigInteger('booked_by')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['cabinet_id', 'practitioner_id', 'starts_at']);
            $table->index(['cabinet_id', 'patient_id', 'starts_at']);
            $table->index(['cabinet_id', 'status', 'starts_at']);
        });
        Schema::create('phone_verifications', function (Blueprint $table) {
            $table->id();
            $table->string('phone', 30);
            $table->char('code_hash', 64);
            $table->tinyInteger('attempts')->default(0);
            $table->dateTime('expires_at');
            $table->dateTime('verified_at')->nullable();
            $table->timestamp('created_at')->nullable()->useCurrent();
            $table->index(['phone', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('phone_verifications');
        Schema::dropIfExists('appointments');
        Schema::dropIfExists('online_booking_settings');
        Schema::dropIfExists('schedule_exceptions');
        Schema::dropIfExists('schedules');
        Schema::dropIfExists('appointment_types');
    }
};
