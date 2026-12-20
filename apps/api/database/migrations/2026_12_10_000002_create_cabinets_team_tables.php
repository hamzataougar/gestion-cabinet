<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Comptes, cabinets, équipe
// Généré depuis docs/database/schema.dbml. Les clés étrangères sont ajoutées dans la dernière migration.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cabinets', function (Blueprint $table) {
            $table->id();
            $table->char('ulid', 26)->unique();
            $table->string('name', 150);
            $table->string('slug', 80)->unique();
            $table->string('legal_name', 150)->nullable();
            $table->string('ice', 20)->nullable();
            $table->string('address', 255)->nullable();
            $table->unsignedInteger('city_id')->nullable();
            $table->string('postal_code', 10)->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('whatsapp_phone', 30)->nullable();
            $table->string('email', 190)->nullable();
            $table->decimal('latitude', 9, 6)->nullable();
            $table->decimal('longitude', 9, 6)->nullable();
            $table->string('logo_path', 255)->nullable();
            $table->string('timezone', 40)->default('Africa/Casablanca');
            $table->char('default_locale', 2)->default('fr');
            $table->enum('status', ['trial', 'active', 'suspended', 'archived'])->default('trial');
            $table->dateTime('trial_ends_at')->nullable();
            $table->integer('message_credit_balance')->default(0);
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('cabinet_settings', function (Blueprint $table) {
            $table->unsignedBigInteger('cabinet_id')->primary();
            $table->smallInteger('slot_minutes')->default(15);
            $table->string('invoice_prefix', 10)->default('F');
            $table->integer('invoice_next_number')->default(1);
            $table->json('prescription_layout')->nullable();
            $table->json('settings')->nullable();
            $table->timestamp('updated_at')->nullable()->useCurrent()->useCurrentOnUpdate();
        });
        Schema::create('cabinet_user', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('cabinet_id');
            $table->unsignedBigInteger('user_id');
            $table->string('job_title', 80)->nullable();
            $table->boolean('is_owner')->default(false);
            $table->enum('status', ['invited', 'active', 'disabled'])->default('invited');
            $table->dateTime('joined_at')->nullable();
            $table->timestamps();
            $table->unique(['cabinet_id', 'user_id']);
        });
        Schema::create('invitations', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('cabinet_id');
            $table->string('email', 190);
            $table->string('role', 40);
            $table->char('token_hash', 64)->unique();
            $table->unsignedBigInteger('invited_by')->nullable();
            $table->dateTime('expires_at');
            $table->dateTime('accepted_at')->nullable();
            $table->timestamp('created_at')->nullable()->useCurrent();
        });
        Schema::create('practitioners', function (Blueprint $table) {
            $table->id();
            $table->char('ulid', 26)->unique();
            $table->unsignedBigInteger('cabinet_id');
            $table->unsignedBigInteger('user_id')->nullable();
            $table->unsignedSmallInteger('specialty_id')->nullable();
            $table->string('title', 10)->default('Dr');
            $table->string('first_name', 80);
            $table->string('last_name', 80);
            $table->string('inpe', 20)->nullable();
            $table->string('order_number', 30)->nullable();
            $table->string('signature_path', 255)->nullable();
            $table->string('stamp_path', 255)->nullable();
            $table->char('agenda_color', 7)->nullable();
            $table->decimal('default_fee', 12, 2)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['cabinet_id', 'user_id']);
        });
        Schema::create('practitioner_profiles', function (Blueprint $table) {
            $table->unsignedBigInteger('practitioner_id')->primary();
            $table->string('photo_path', 255)->nullable();
            $table->text('bio_fr')->nullable();
            $table->text('bio_ar')->nullable();
            $table->json('education')->nullable();
            $table->json('languages')->nullable();
            $table->timestamp('updated_at')->nullable()->useCurrent()->useCurrentOnUpdate();
        });
        Schema::create('practitioner_insurer', function (Blueprint $table) {
            $table->unsignedBigInteger('practitioner_id');
            $table->unsignedSmallInteger('insurer_id');
            $table->primary(['practitioner_id', 'insurer_id']);
        });
        Schema::create('services', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('cabinet_id');
            $table->string('name_fr', 150);
            $table->string('name_ar', 150)->nullable();
            $table->text('description_fr')->nullable();
            $table->text('description_ar')->nullable();
            $table->boolean('is_public')->default(true);
            $table->smallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('practitioner_service', function (Blueprint $table) {
            $table->unsignedBigInteger('practitioner_id');
            $table->unsignedBigInteger('service_id');
            $table->primary(['practitioner_id', 'service_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('practitioner_service');
        Schema::dropIfExists('services');
        Schema::dropIfExists('practitioner_insurer');
        Schema::dropIfExists('practitioner_profiles');
        Schema::dropIfExists('practitioners');
        Schema::dropIfExists('invitations');
        Schema::dropIfExists('cabinet_user');
        Schema::dropIfExists('cabinet_settings');
        Schema::dropIfExists('cabinets');
    }
};
