<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Facturation du cabinet
// Généré depuis docs/database/schema.dbml. Les clés étrangères sont ajoutées dans la dernière migration.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('acts', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('cabinet_id');
            $table->string('code', 30)->nullable();
            $table->string('nomenclature_code', 30)->nullable();
            $table->string('name', 200);
            $table->decimal('price', 12, 2);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->char('ulid', 26)->unique();
            $table->unsignedBigInteger('cabinet_id');
            $table->string('number', 30);
            $table->unsignedBigInteger('patient_id');
            $table->unsignedBigInteger('practitioner_id')->nullable();
            $table->unsignedBigInteger('appointment_id')->nullable();
            $table->unsignedBigInteger('consultation_id')->nullable();
            $table->unsignedSmallInteger('insurer_id')->nullable();
            $table->date('issued_on');
            $table->date('due_on')->nullable();
            $table->decimal('subtotal', 12, 2);
            $table->decimal('discount_amount', 12, 2)->default(0);
            $table->decimal('total', 12, 2);
            $table->decimal('amount_paid', 12, 2)->default(0);
            $table->enum('status', ['draft', 'issued', 'partially_paid', 'paid', 'cancelled'])->default('draft');
            $table->text('notes')->nullable();
            $table->string('pdf_path', 255)->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['cabinet_id', 'number']);
            $table->index(['cabinet_id', 'status', 'issued_on']);
            $table->index(['cabinet_id', 'patient_id']);
        });
        Schema::create('invoice_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('invoice_id');
            $table->unsignedBigInteger('act_id')->nullable();
            $table->string('label', 255);
            $table->decimal('quantity', 8, 2)->default(1);
            $table->decimal('unit_price', 12, 2);
            $table->decimal('discount', 12, 2)->default(0);
            $table->decimal('total', 12, 2);
            $table->smallInteger('sort_order')->default(0);
        });
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('cabinet_id');
            $table->unsignedBigInteger('invoice_id');
            $table->decimal('amount', 12, 2);
            $table->enum('method', ['cash', 'card', 'cheque', 'transfer', 'other']);
            $table->dateTime('paid_at');
            $table->string('reference', 100)->nullable();
            $table->unsignedBigInteger('received_by')->nullable();
            $table->unsignedBigInteger('daily_closing_id')->nullable();
            $table->timestamp('created_at')->nullable()->useCurrent();
            $table->index(['cabinet_id', 'paid_at']);
        });
        Schema::create('daily_closings', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('cabinet_id');
            $table->date('date');
            $table->decimal('expected_cash', 12, 2);
            $table->decimal('counted_cash', 12, 2)->nullable();
            $table->json('totals_by_method');
            $table->unsignedBigInteger('closed_by')->nullable();
            $table->dateTime('closed_at')->nullable();
            $table->text('notes')->nullable();
            $table->unique(['cabinet_id', 'date']);
        });
        Schema::create('amo_claims', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('cabinet_id');
            $table->unsignedBigInteger('patient_id');
            $table->unsignedBigInteger('patient_insurance_id')->nullable();
            $table->unsignedBigInteger('invoice_id')->nullable();
            $table->unsignedBigInteger('consultation_id')->nullable();
            $table->json('form_data');
            $table->string('pdf_path', 255)->nullable();
            $table->string('status', 20)->default('prepared');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('amo_claims');
        Schema::dropIfExists('daily_closings');
        Schema::dropIfExists('payments');
        Schema::dropIfExists('invoice_items');
        Schema::dropIfExists('invoices');
        Schema::dropIfExists('acts');
    }
};
