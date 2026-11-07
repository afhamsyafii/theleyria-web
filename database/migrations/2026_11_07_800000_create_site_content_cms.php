<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('site_settings', function (Blueprint $t) {
            $t->id();
            $t->json('data');
            $t->unsignedInteger('version')->default(1);
            $t->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });
        DB::table('site_settings')->insert(['id' => 1, 'data' => '{}', 'version' => 1, 'created_at' => now(), 'updated_at' => now()]);
        Schema::create('content_pages', function (Blueprint $t) {
            $t->id();
            $t->string('key', 40)->unique();
            $t->unsignedInteger('version')->default(1);
            $t->timestamps();
        });
        Schema::create('content_revisions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('content_page_id')->constrained()->cascadeOnDelete();
            $t->unsignedInteger('number');
            $t->unsignedSmallInteger('schema_version')->default(1);
            $t->json('data');
            $t->date('effective_date')->nullable();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('approved_at')->nullable();
            $t->timestamps();
            $t->unique(['content_page_id', 'number']);
        });
        Schema::table('content_pages', fn (Blueprint $t) => $t->foreignId('published_revision_id')->nullable()->constrained('content_revisions')->restrictOnDelete());
        foreach (['home', 'about', 'experience', 'contact', 'portfolio', 'stories', 'services', 'packages', 'journal', 'faq', 'shared', 'privacy', 'terms', 'cookies'] as $key) {
            DB::table('content_pages')->insert(['key' => $key, 'created_at' => now(), 'updated_at' => now(), 'version' => 1]);
        }
        Schema::create('site_assets', function (Blueprint $t) {
            $t->id();
            $t->foreignId('site_setting_id')->nullable()->constrained('site_settings')->restrictOnDelete();
            $t->foreignId('content_revision_id')->nullable()->constrained('content_revisions')->cascadeOnDelete();
            $t->foreignId('media_asset_id')->constrained()->restrictOnDelete();
            $t->string('slot', 40);
            $t->unique(['site_setting_id', 'slot']);
            $t->unique(['content_revision_id', 'slot']);
        });
        Schema::table('media_references', function (Blueprint $t) {
            $t->foreignId('site_setting_id')->nullable()->constrained('site_settings')->restrictOnDelete();
            $t->foreignId('content_revision_id')->nullable()->constrained('content_revisions')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        DB::table('media_references')->where(fn ($q) => $q->whereNotNull('site_setting_id')->orWhereNotNull('content_revision_id'))->whereIn('owner_type', ['site_setting', 'page_revision'])->delete();
        Schema::table('media_references', function (Blueprint $t) {
            $t->dropConstrainedForeignId('site_setting_id');
            $t->dropConstrainedForeignId('content_revision_id');
        });
        Schema::dropIfExists('site_assets');
        Schema::table('content_pages', fn (Blueprint $t) => $t->dropConstrainedForeignId('published_revision_id'));
        Schema::dropIfExists('content_revisions');
        Schema::dropIfExists('content_pages');
        Schema::dropIfExists('site_settings');
    }
};
