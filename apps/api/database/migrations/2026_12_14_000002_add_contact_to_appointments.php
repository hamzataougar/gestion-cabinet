<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Liste d'appels du secrétariat : résultat du dernier contact avec le patient. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('appointments', function (Blueprint $table) {
            // to_notify (changement à annoncer), message_sent, no_answer, confirmed, cancelled ; vide : à contacter la veille.
            $table->string('contact_status', 20)->nullable()->after('phone_verified');
            $table->dateTime('contacted_at')->nullable()->after('contact_status');
            $table->foreignId('contacted_by')->nullable()->after('contacted_at')->constrained('users')->nullOnDelete();
            $table->unsignedTinyInteger('contact_attempts')->default(0)->after('contacted_by');
        });
    }

    public function down(): void
    {
        Schema::table('appointments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('contacted_by');
            $table->dropColumn(['contact_status', 'contacted_at', 'contact_attempts']);
        });
    }
};
