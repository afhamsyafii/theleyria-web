<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('offering_categories', function (Blueprint $t) {
            $t->id();
            $t->string('kind', 20);
            $t->string('name');
            $t->string('slug', 180);
            $t->text('description')->nullable();
            $t->unsignedInteger('display_order')->default(0);
            $t->boolean('active')->default(true);
            $t->unsignedInteger('version')->default(1);
            $t->timestamps();
            $t->unique(['kind', 'slug']);
        });
        Schema::create('offerings', function (Blueprint $t) {
            $t->id();
            $t->string('kind', 20);
            $t->string('name');
            $t->string('slug', 180);
            $t->foreignId('category_id')->nullable()->constrained('offering_categories')->restrictOnDelete();
            $t->text('excerpt')->nullable();
            $t->text('description')->nullable();
            $t->text('notes')->nullable();
            $t->foreignId('cover_id')->nullable()->constrained('media_assets')->restrictOnDelete();
            $t->string('coverage_duration')->nullable();
            $t->unsignedSmallInteger('photographer_count')->nullable();
            $t->unsignedSmallInteger('cinematographer_count')->nullable();
            $t->decimal('base_price', 10, 2)->nullable();
            $t->string('currency', 3)->default('MYR');
            $t->string('price_mode', 20)->default('quotation');
            $t->boolean('featured')->default(false);
            $t->boolean('most_popular')->default(false);
            $t->boolean('content_approved')->default(false);
            $t->unsignedInteger('display_order')->default(0);
            $t->string('status', 20)->default('draft');
            $t->timestamp('published_at')->nullable();
            $t->string('seo_title')->nullable();
            $t->string('seo_description', 500)->nullable();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $t->unsignedInteger('version')->default(1);
            $t->timestamps();
            $t->unique(['kind', 'slug']);
            $t->index(['kind', 'status', 'published_at']);
        });
        Schema::create('offering_images', function (Blueprint $t) {
            $t->id();
            $t->foreignId('offering_id')->constrained()->cascadeOnDelete();
            $t->foreignId('media_asset_id')->constrained()->restrictOnDelete();
            $t->unsignedInteger('position');
            $t->text('caption')->nullable();
            $t->unique(['offering_id', 'position']);
            $t->unique(['offering_id', 'media_asset_id']);
        });
        Schema::create('offering_features', function (Blueprint $t) {
            $t->id();
            $t->foreignId('offering_id')->constrained()->cascadeOnDelete();
            $t->string('group', 20);
            $t->string('label', 500);
            $t->unsignedInteger('position');
            $t->unique(['offering_id', 'group', 'position']);
        });
        Schema::create('offering_slugs', function (Blueprint $t) {
            $t->id();
            $t->string('kind', 20);
            $t->string('slug', 180);
            $t->foreignId('offering_id')->nullable()->constrained()->nullOnDelete();
            $t->unique(['kind', 'slug']);
        });
        Schema::create('package_addons', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->text('description')->nullable();
            $t->decimal('price', 10, 2)->nullable();
            $t->string('currency', 3)->default('MYR');
            $t->boolean('show_price')->default(false);
            $t->boolean('active')->default(false);
            $t->unsignedInteger('display_order')->default(0);
            $t->unsignedInteger('version')->default(1);
            $t->timestamps();
        });
        Schema::create('offering_addons', function (Blueprint $t) {
            $t->foreignId('offering_id')->constrained()->cascadeOnDelete();
            $t->foreignId('package_addon_id')->constrained()->restrictOnDelete();
            $t->primary(['offering_id', 'package_addon_id']);
        });
        Schema::create('offering_services', function (Blueprint $t) {
            $t->foreignId('package_id')->constrained('offerings')->cascadeOnDelete();
            $t->foreignId('service_id')->constrained('offerings')->cascadeOnDelete();
            $t->primary(['package_id', 'service_id']);
        });
        foreach (['portfolio' => 'portfolio_collections', 'story' => 'wedding_stories'] as $type => $table) {
            Schema::create($type === 'story' ? 'offering_stories' : 'offering_portfolios', function (Blueprint $t) use ($type, $table) {
                $t->foreignId('offering_id')->constrained()->cascadeOnDelete();
                $t->foreignId($type.'_id')->constrained($table)->cascadeOnDelete();
                $t->primary(['offering_id', $type.'_id']);
            });
        }
        Schema::table('media_references', fn (Blueprint $t) => $t->foreignId('offering_id')->nullable()->constrained()->restrictOnDelete());
        Schema::table('enquiries', function (Blueprint $t) {
            $t->foreignId('service_id')->nullable()->constrained('offerings')->nullOnDelete();
            $t->foreignId('package_id')->nullable()->constrained('offerings')->nullOnDelete();
            $t->json('offering_snapshot')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('enquiries', function (Blueprint $t) {
            $t->dropConstrainedForeignId('service_id');
            $t->dropConstrainedForeignId('package_id');
            $t->dropColumn('offering_snapshot');
        });
        DB::table('media_references')->whereIn('owner_type', ['service', 'package'])->whereNotNull('offering_id')->delete();
        Schema::table('media_references', fn (Blueprint $t) => $t->dropConstrainedForeignId('offering_id'));
        foreach (['offering_stories', 'offering_portfolios', 'offering_services', 'offering_addons', 'package_addons', 'offering_slugs', 'offering_features', 'offering_images', 'offerings', 'offering_categories'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
