<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Réservation en ligne : le patient a-t-il prouvé que le numéro est le sien ? (null = sans objet) */
    public function up(): void
    {
        Schema::table('appointments', fn (Blueprint $t) => $t->boolean('phone_verified')->nullable()->after('patient_message'));
    }

    public function down(): void
    {
        Schema::table('appointments', fn (Blueprint $t) => $t->dropColumn('phone_verified'));
    }
};
