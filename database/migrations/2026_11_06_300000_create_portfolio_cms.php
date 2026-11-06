<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('portfolio_categories', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('slug')->unique();
            $t->text('description')->nullable();
            $t->integer('display_order')->default(0);
            $t->boolean('active')->default(true)->index();
            $t->unsignedInteger('version')->default(1);
            $t->timestamps();
        });
        Schema::create('portfolio_collections', function (Blueprint $t) {
            $t->id();
            $t->string('title');
            $t->string('slug')->unique();
            $t->foreignId('category_id')->nullable()->constrained('portfolio_categories')->restrictOnDelete();
            $t->text('description')->nullable();
            $t->text('introduction')->nullable();
            $t->string('location')->nullable();
            $t->string('venue')->nullable();
            $t->date('event_date')->nullable();
            $t->boolean('show_location')->default(false);
            $t->boolean('show_venue')->default(false);
            $t->boolean('show_date')->default(false);
            $t->foreignId('cover_id')->nullable()->constrained('media_assets')->restrictOnDelete();
            $t->foreignId('social_image_id')->nullable()->constrained('media_assets')->restrictOnDelete();
            $t->boolean('featured')->default(false);
            $t->integer('display_order')->default(0);
            $t->string('status')->default('draft');
            $t->timestamp('published_at')->nullable();
            $t->string('seo_title')->nullable();
            $t->string('seo_description', 500)->nullable();
            $t->unsignedInteger('version')->default(1);
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->index(['status', 'published_at']);
        });
        Schema::create('portfolio_images', function (Blueprint $t) {
            $t->id();
            $t->foreignId('portfolio_collection_id')->constrained()->cascadeOnDelete();
            $t->foreignId('media_asset_id')->constrained()->restrictOnDelete();
            $t->unsignedInteger('position');
            $t->text('caption')->nullable();
            $t->string('emphasis')->default('standard');
            $t->unique(['portfolio_collection_id', 'media_asset_id'], 'portfolio_image_unique');
            $t->unique(['portfolio_collection_id', 'position'], 'portfolio_position_unique');
        });
        Schema::create('portfolio_slugs', function (Blueprint $t) {
            $t->id();
            $t->string('slug')->unique();
            $t->foreignId('portfolio_collection_id')->nullable()->constrained()->nullOnDelete();
        });
        // A real owner foreign key complements the reusable reference registry.
        Schema::table('media_references', function (Blueprint $t) {
            $t->foreignId('portfolio_collection_id')->nullable()->constrained()->restrictOnDelete();
        });
    }

    public function down(): void
    {
        DB::table('media_references')->where('owner_type', 'portfolio')->whereNotNull('portfolio_collection_id')->delete();
        Schema::table('media_references', fn (Blueprint $t) => $t->dropConstrainedForeignId('portfolio_collection_id'));
        Schema::dropIfExists('portfolio_slugs');
        Schema::dropIfExists('portfolio_images');
        Schema::dropIfExists('portfolio_collections');
        Schema::dropIfExists('portfolio_categories');
    }
};
