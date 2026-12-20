<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Site du médecin
// Généré depuis docs/database/schema.dbml. Les clés étrangères sont ajoutées dans la dernière migration.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sites', function (Blueprint $table) {
            $table->id();
            $table->char('ulid', 26)->unique();
            $table->unsignedBigInteger('cabinet_id')->unique();
            $table->unsignedSmallInteger('site_template_id');
            $table->enum('status', ['draft', 'published', 'suspended'])->default('draft');
            $table->json('locales');
            $table->char('default_locale', 2)->default('fr');
            $table->json('theme');
            $table->unsignedBigInteger('logo_media_id')->nullable();
            $table->unsignedBigInteger('favicon_media_id')->nullable();
            $table->string('seo_title', 70)->nullable();
            $table->string('seo_description', 170)->nullable();
            $table->string('google_business_url', 255)->nullable();
            $table->unsignedBigInteger('current_version_id')->nullable();
            $table->dateTime('published_at')->nullable();
            $table->timestamps();
        });
        Schema::create('site_domains', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('site_id');
            $table->string('hostname', 190)->unique();
            $table->enum('type', ['subdomain', 'custom']);
            $table->boolean('is_primary')->default(false);
            $table->char('verification_token', 32)->nullable();
            $table->dateTime('verified_at')->nullable();
            $table->enum('ssl_status', ['pending', 'active', 'failed'])->default('pending');
            $table->dateTime('ssl_checked_at')->nullable();
            $table->timestamps();
        });
        Schema::create('site_pages', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('site_id');
            $table->enum('type', ['home', 'about', 'services', 'team', 'blog_index', 'contact', 'custom']);
            $table->string('slug', 120);
            $table->string('title_fr', 150);
            $table->string('title_ar', 150)->nullable();
            $table->string('seo_title', 70)->nullable();
            $table->string('seo_description', 170)->nullable();
            $table->boolean('in_menu')->default(true);
            $table->smallInteger('sort_order')->default(0);
            $table->boolean('is_published')->default(true);
            $table->timestamps();
            $table->unique(['site_id', 'slug']);
        });
        Schema::create('site_blocks', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('site_page_id');
            $table->string('type', 40);
            $table->json('content');
            $table->json('settings')->nullable();
            $table->smallInteger('sort_order')->default(0);
            $table->boolean('is_visible')->default(true);
            $table->timestamps();
            $table->index(['site_page_id', 'sort_order']);
        });
        Schema::create('site_versions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('site_id');
            $table->integer('version');
            $table->json('snapshot');
            $table->unsignedBigInteger('published_by')->nullable();
            $table->dateTime('published_at');
            $table->unique(['site_id', 'version']);
        });
        Schema::create('media', function (Blueprint $table) {
            $table->id();
            $table->char('ulid', 26)->unique();
            $table->unsignedBigInteger('cabinet_id');
            $table->string('disk', 30);
            $table->string('path', 255);
            $table->string('mime_type', 100);
            $table->bigInteger('size_bytes');
            $table->smallInteger('width')->nullable();
            $table->smallInteger('height')->nullable();
            $table->string('alt_fr', 255)->nullable();
            $table->string('alt_ar', 255)->nullable();
            $table->unsignedBigInteger('uploaded_by')->nullable();
            $table->timestamp('created_at')->nullable()->useCurrent();
            $table->softDeletes();
        });
        Schema::create('post_categories', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('cabinet_id');
            $table->string('name_fr', 80);
            $table->string('name_ar', 80)->nullable();
            $table->string('slug', 100);
            $table->unique(['cabinet_id', 'slug']);
        });
        Schema::create('posts', function (Blueprint $table) {
            $table->id();
            $table->char('ulid', 26)->unique();
            $table->unsignedBigInteger('cabinet_id');
            $table->unsignedBigInteger('author_id')->nullable();
            $table->unsignedBigInteger('post_category_id')->nullable();
            $table->char('locale', 2)->default('fr');
            $table->string('title', 200);
            $table->string('slug', 220);
            $table->string('excerpt', 300)->nullable();
            $table->longText('body');
            $table->unsignedBigInteger('cover_media_id')->nullable();
            $table->tinyInteger('reading_minutes')->nullable();
            $table->enum('status', ['draft', 'published'])->default('draft');
            $table->dateTime('published_at')->nullable();
            $table->string('seo_title', 70)->nullable();
            $table->string('seo_description', 170)->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['cabinet_id', 'locale', 'slug']);
            $table->index(['cabinet_id', 'status', 'published_at']);
        });
        Schema::create('faqs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('cabinet_id');
            $table->string('question_fr', 255);
            $table->text('answer_fr');
            $table->string('question_ar', 255)->nullable();
            $table->text('answer_ar')->nullable();
            $table->smallInteger('sort_order')->default(0);
            $table->boolean('is_published')->default(true);
        });
        Schema::create('contact_messages', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('cabinet_id');
            $table->unsignedBigInteger('site_id');
            $table->string('name', 150);
            $table->string('email', 190)->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('subject', 150)->nullable();
            $table->text('message');
            $table->enum('status', ['new', 'read', 'archived'])->default('new');
            $table->char('ip_hash', 64)->nullable();
            $table->unsignedBigInteger('read_by')->nullable();
            $table->dateTime('read_at')->nullable();
            $table->timestamp('created_at')->nullable()->useCurrent();
            $table->index(['cabinet_id', 'status', 'created_at']);
        });
        Schema::create('site_analytics_daily', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('site_id');
            $table->date('date');
            $table->integer('page_views')->default(0);
            $table->integer('visitors')->default(0);
            $table->integer('booking_started')->default(0);
            $table->integer('booking_completed')->default(0);
            $table->integer('phone_clicks')->default(0);
            $table->integer('whatsapp_clicks')->default(0);
            $table->unique(['site_id', 'date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('site_analytics_daily');
        Schema::dropIfExists('contact_messages');
        Schema::dropIfExists('faqs');
        Schema::dropIfExists('posts');
        Schema::dropIfExists('post_categories');
        Schema::dropIfExists('media');
        Schema::dropIfExists('site_versions');
        Schema::dropIfExists('site_blocks');
        Schema::dropIfExists('site_pages');
        Schema::dropIfExists('site_domains');
        Schema::dropIfExists('sites');
    }
};
