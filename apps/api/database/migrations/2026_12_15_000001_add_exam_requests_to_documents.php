<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Demandes d'imagerie et d'analyses, imprimées comme les certificats. */
return new class extends Migration
{
    private const BEFORE = ['certificate', 'sick_leave', 'referral_letter', 'other'];

    public function up(): void
    {
        foreach (['document_templates', 'generated_documents'] as $name) {
            Schema::table($name, fn (Blueprint $table) => $table->enum('type', [...self::BEFORE, 'imaging_request', 'lab_request'])->change());
        }
    }

    public function down(): void
    {
        foreach (['document_templates', 'generated_documents'] as $name) {
            Schema::table($name, fn (Blueprint $table) => $table->enum('type', self::BEFORE)->change());
        }
    }
};
