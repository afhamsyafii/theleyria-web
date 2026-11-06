<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('journal_categories', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('slug', 180)->unique();
            $t->text('description')->nullable();
            $t->boolean('active')->default(true);
            $t->unsignedInteger('display_order')->default(0);
            $t->unsignedInteger('version')->default(1);
            $t->timestamps();
        });
        Schema::create('journal_articles', function (Blueprint $t) {
            $t->id();
            $t->string('title');
            $t->string('slug', 180)->unique();
            $t->string('subtitle', 500)->nullable();
            $t->text('excerpt')->nullable();
            $t->foreignId('category_id')->nullable()->constrained('journal_categories')->restrictOnDelete();
            $t->foreignId('cover_id')->nullable()->constrained('media_assets')->restrictOnDelete();
            $t->foreignId('social_image_id')->nullable()->constrained('media_assets')->restrictOnDelete();
            $t->string('public_author')->nullable();
            $t->text('author_bio')->nullable();
            $t->boolean('author_approved')->default(false);
            $t->boolean('content_approved')->default(false);
            $t->string('review_status', 20)->default('not_reviewed');
            $t->boolean('featured')->default(false);
            $t->unsignedInteger('display_order')->default(0);
            $t->unsignedInteger('reading_minutes')->default(1);
            $t->longText('search_text')->nullable();
            $t->string('status', 20)->default('draft');
            $t->timestamp('published_at')->nullable();
            $t->string('seo_title')->nullable();
            $t->string('seo_description', 500)->nullable();
            $t->string('target_reader', 500)->nullable();
            $t->text('editorial_summary')->nullable();
            $t->text('suggested_links')->nullable();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $t->unsignedInteger('version')->default(1);
            $t->timestamps();
            $t->index(['status', 'published_at']);
        });
        Schema::create('journal_blocks', function (Blueprint $t) {
            $t->id();
            $t->foreignId('journal_article_id')->constrained()->cascadeOnDelete();
            $t->unsignedInteger('position');
            $t->string('type', 30);
            $t->unsignedSmallInteger('schema_version')->default(1);
            $t->json('data');
            $t->unique(['journal_article_id', 'position']);
        });
        Schema::create('journal_media', function (Blueprint $t) {
            $t->id();
            $t->foreignId('journal_article_id')->constrained()->cascadeOnDelete();
            $t->foreignId('media_asset_id')->constrained()->restrictOnDelete();
            $t->unique(['journal_article_id', 'media_asset_id']);
        });
        Schema::create('journal_slugs', function (Blueprint $t) {
            $t->id();
            $t->string('slug', 180)->unique();
            $t->foreignId('journal_article_id')->nullable()->constrained()->nullOnDelete();
        });
        Schema::create('journal_relations', function (Blueprint $t) {
            $t->id();
            $t->foreignId('journal_article_id')->constrained()->cascadeOnDelete();
            $t->string('slot', 40);
            $t->string('kind', 20);
            $t->unsignedBigInteger('target_id');
            $t->foreignId('offering_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('portfolio_collection_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('wedding_story_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('related_article_id')->nullable()->constrained('journal_articles')->nullOnDelete();
            $t->unique(['journal_article_id', 'slot']);
        });
        Schema::table('media_references', fn (Blueprint $t) => $t->foreignId('journal_article_id')->nullable()->constrained()->restrictOnDelete());
    }

    public function down(): void
    {
        DB::table('media_references')->where('owner_type', 'journal')->whereNotNull('journal_article_id')->delete();
        Schema::table('media_references', fn (Blueprint $t) => $t->dropConstrainedForeignId('journal_article_id'));
        foreach (['journal_relations', 'journal_slugs', 'journal_media', 'journal_blocks', 'journal_articles', 'journal_categories'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
