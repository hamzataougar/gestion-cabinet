<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Messages et rappels
// Généré depuis docs/database/schema.dbml. Les clés étrangères sont ajoutées dans la dernière migration.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('message_templates', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('cabinet_id')->nullable();
            $table->string('template_key', 60);
            $table->enum('channel', ['whatsapp', 'sms', 'email']);
            $table->char('locale', 2);
            $table->text('body');
            $table->string('provider_template_name', 100)->nullable();
            $table->timestamps();
            $table->unique(['cabinet_id', 'template_key', 'channel', 'locale'], 'message_templates_cabine_templa_channe_locale_un');
        });
        Schema::create('reminder_rules', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('cabinet_id');
            $table->enum('channel', ['whatsapp', 'sms', 'email']);
            $table->integer('minutes_before');
            $table->string('template_key', 60);
            $table->boolean('is_active')->default(true);
        });
        Schema::create('message_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('cabinet_id');
            $table->unsignedBigInteger('patient_id')->nullable();
            $table->unsignedBigInteger('appointment_id')->nullable();
            $table->enum('direction', ['outbound', 'inbound'])->default('outbound');
            $table->enum('channel', ['whatsapp', 'sms', 'email']);
            $table->string('recipient', 190);
            $table->string('template_key', 60)->nullable();
            $table->string('provider', 40);
            $table->string('provider_message_id', 120)->nullable();
            $table->enum('status', ['queued', 'sent', 'delivered', 'read', 'failed', 'received'])->default('queued');
            $table->string('error', 255)->nullable();
            $table->smallInteger('credits_used')->default(0);
            $table->dateTime('sent_at')->nullable();
            $table->dateTime('delivered_at')->nullable();
            $table->dateTime('read_at')->nullable();
            $table->timestamps();
            $table->index(['cabinet_id', 'created_at']);
            $table->index(['provider_message_id']);
        });
        Schema::create('credit_transactions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('cabinet_id');
            $table->enum('type', ['purchase', 'usage', 'refund', 'adjustment', 'bonus']);
            $table->integer('amount');
            $table->integer('balance_after');
            $table->unsignedBigInteger('message_log_id')->nullable();
            $table->unsignedBigInteger('billing_invoice_id')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamp('created_at')->nullable()->useCurrent();
            $table->index(['cabinet_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('credit_transactions');
        Schema::dropIfExists('message_logs');
        Schema::dropIfExists('reminder_rules');
        Schema::dropIfExists('message_templates');
    }
};
