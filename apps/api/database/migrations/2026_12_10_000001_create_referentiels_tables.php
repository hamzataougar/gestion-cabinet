<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Référentiels communs
// Généré depuis docs/database/schema.dbml. Les clés étrangères sont ajoutées dans la dernière migration.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('regions', function (Blueprint $table) {
            $table->smallIncrements('id');
            $table->string('name_fr', 100);
            $table->string('name_ar', 100);
        });
        Schema::create('cities', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedSmallInteger('region_id');
            $table->string('name_fr', 100);
            $table->string('name_ar', 100);
            $table->index(['region_id', 'name_fr']);
        });
        Schema::create('specialties', function (Blueprint $table) {
            $table->smallIncrements('id');
            $table->string('code', 40)->unique();
            $table->string('name_fr', 120);
            $table->string('name_ar', 120);
        });
        Schema::create('insurers', function (Blueprint $table) {
            $table->smallIncrements('id');
            $table->string('code', 30)->unique();
            $table->string('name', 150);
            $table->string('kind', 30);
            $table->boolean('is_active')->default(true);
        });
        Schema::create('drugs', function (Blueprint $table) {
            $table->increments('id');
            $table->string('official_code', 40)->nullable()->unique();
            $table->string('name', 200);
            $table->string('dci', 200)->nullable();
            $table->string('dosage', 100)->nullable();
            $table->string('form', 100)->nullable();
            $table->string('presentation', 150)->nullable();
            $table->decimal('public_price', 12, 2)->nullable();
            $table->boolean('is_reimbursable')->nullable();
            $table->string('laboratory', 150)->nullable();
            $table->boolean('is_active')->default(true);
            $table->string('source_version', 40)->nullable();
            $table->fullText(['name', 'dci']);
            $table->index(['dci']);
        });
        Schema::create('site_templates', function (Blueprint $table) {
            $table->smallIncrements('id');
            $table->string('code', 40)->unique();
            $table->string('name', 100);
            $table->json('default_theme');
            $table->json('default_pages');
            $table->boolean('is_active')->default(true);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('site_templates');
        Schema::dropIfExists('drugs');
        Schema::dropIfExists('insurers');
        Schema::dropIfExists('specialties');
        Schema::dropIfExists('cities');
        Schema::dropIfExists('regions');
    }
};
