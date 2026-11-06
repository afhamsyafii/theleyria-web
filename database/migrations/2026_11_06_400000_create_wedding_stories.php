<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wedding_story_categories', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('slug')->unique();
            $t->text('description')->nullable();
            $t->integer('display_order')->default(0);
            $t->boolean('active')->default(true);
            $t->unsignedInteger('version')->default(1);
            $t->timestamps();
        });
        Schema::create('wedding_stories', function (Blueprint $t) {
            $t->id();
            $t->string('title');
            $t->string('slug')->unique();
            $t->string('subtitle', 500)->nullable();
            $t->string('author_display')->nullable();
            $t->text('excerpt')->nullable();
            $t->text('introduction')->nullable();
            $t->string('couple_names')->nullable();
            $t->string('venue')->nullable();
            $t->string('location')->nullable();
            $t->date('event_date')->nullable();
            foreach (['show_couple', 'show_venue', 'show_location', 'show_date', 'content_approved', 'featured'] as $field) {
                $t->boolean($field)->default(false);
            }
            $t->foreignId('category_id')->nullable()->constrained('wedding_story_categories')->restrictOnDelete();
            $t->foreignId('cover_id')->nullable()->constrained('media_assets')->restrictOnDelete();
            $t->foreignId('social_image_id')->nullable()->constrained('media_assets')->restrictOnDelete();
            $t->foreignId('portfolio_collection_id')->nullable()->constrained()->nullOnDelete();
            $t->string('video_url', 500)->nullable();
            $t->string('status')->default('draft');
            $t->timestamp('published_at')->nullable();
            $t->integer('display_order')->default(0);
            $t->unsignedInteger('version')->default(1);
            $t->string('seo_title')->nullable();
            $t->string('seo_description', 500)->nullable();
            $t->foreignId('author_id')->nullable()->constrained('users')->nullOnDelete();
            $t->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->index(['status', 'published_at']);
        });
        Schema::create('wedding_story_blocks', function (Blueprint $t) {
            $t->id();
            $t->foreignId('wedding_story_id')->constrained()->cascadeOnDelete();
            $t->unsignedInteger('position');
            $t->string('type');
            $t->unsignedSmallInteger('schema_version')->default(1);
            $t->json('data');
            $t->unique(['wedding_story_id', 'position']);
        });
        Schema::create('wedding_story_media', function (Blueprint $t) {
            $t->id();
            $t->foreignId('wedding_story_id')->constrained()->cascadeOnDelete();
            $t->foreignId('media_asset_id')->constrained()->restrictOnDelete();
            $t->unique(['wedding_story_id', 'media_asset_id']);
        });
        Schema::create('wedding_story_slugs', function (Blueprint $t) {
            $t->id();
            $t->string('slug')->unique();
            $t->foreignId('wedding_story_id')->nullable()->constrained()->nullOnDelete();
        });
        Schema::table('media_references', fn (Blueprint $t) => $t->foreignId('wedding_story_id')->nullable()->constrained()->restrictOnDelete());
    }

    public function down(): void
    {
        DB::table('media_references')->where('owner_type', 'story')->whereNotNull('wedding_story_id')->delete();
        Schema::table('media_references', fn (Blueprint $t) => $t->dropConstrainedForeignId('wedding_story_id'));
        foreach (['wedding_story_slugs', 'wedding_story_media', 'wedding_story_blocks', 'wedding_stories', 'wedding_story_categories'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
