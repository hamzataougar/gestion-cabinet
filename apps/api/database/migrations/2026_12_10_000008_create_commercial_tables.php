<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Commercial Tabib Pro
// Généré depuis docs/database/schema.dbml. Les clés étrangères sont ajoutées dans la dernière migration.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plans', function (Blueprint $table) {
            $table->smallIncrements('id');
            $table->string('code', 40)->unique();
            $table->string('name', 100);
            $table->enum('type', ['license', 'annual_service', 'monthly_subscription', 'credit_pack', 'option']);
            $table->decimal('price', 12, 2);
            $table->tinyInteger('period_months')->nullable();
            $table->integer('credits')->nullable();
            $table->json('limits')->nullable();
            $table->boolean('is_active')->default(true);
        });
        Schema::create('licenses', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('cabinet_id');
            $table->unsignedSmallInteger('plan_id');
            $table->date('purchased_on');
            $table->decimal('price_paid', 12, 2);
            $table->smallInteger('max_practitioners');
            $table->unsignedBigInteger('billing_invoice_id')->nullable();
            $table->text('notes')->nullable();
            $table->timestamp('created_at')->nullable()->useCurrent();
        });
        Schema::create('service_contracts', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('cabinet_id');
            $table->unsignedSmallInteger('plan_id');
            $table->date('starts_on');
            $table->date('ends_on');
            $table->boolean('auto_renew')->default(false);
            $table->enum('status', ['active', 'grace', 'expired', 'cancelled'])->default('active');
            $table->dateTime('last_reminder_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'ends_on']);
        });
        Schema::create('billing_invoices', function (Blueprint $table) {
            $table->id();
            $table->string('number', 30)->unique();
            $table->unsignedBigInteger('cabinet_id');
            $table->date('issued_on');
            $table->date('due_on')->nullable();
            $table->decimal('total_excl_tax', 12, 2);
            $table->decimal('vat_rate', 4, 2)->default(20);
            $table->decimal('vat_amount', 12, 2);
            $table->decimal('total_incl_tax', 12, 2);
            $table->enum('status', ['draft', 'issued', 'paid', 'cancelled'])->default('draft');
            $table->dateTime('paid_at')->nullable();
            $table->enum('payment_method', ['cash', 'card', 'cheque', 'transfer', 'other'])->nullable();
            $table->string('payment_reference', 100)->nullable();
            $table->string('pdf_path', 255)->nullable();
            $table->timestamps();
        });
        Schema::create('billing_invoice_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('billing_invoice_id');
            $table->unsignedSmallInteger('plan_id')->nullable();
            $table->string('label', 255);
            $table->integer('quantity')->default(1);
            $table->decimal('unit_price', 12, 2);
            $table->decimal('total', 12, 2);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('billing_invoice_items');
        Schema::dropIfExists('billing_invoices');
        Schema::dropIfExists('service_contracts');
        Schema::dropIfExists('licenses');
        Schema::dropIfExists('plans');
    }
};
