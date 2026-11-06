<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('testimonials', function (Blueprint $t) {
            $t->id();
            $t->string('client_name');
            $t->string('partner_name')->nullable();
            $t->string('title');
            $t->text('review');
            $t->unsignedTinyInteger('rating')->nullable();
            $t->string('event_type')->nullable();
            $t->date('event_date')->nullable();
            $t->string('location')->nullable();
            foreach (['show_client_name', 'show_partner_name', 'show_event_type', 'show_event_date', 'show_location', 'show_client_photo', 'show_cover_photo', 'featured', 'content_approved'] as $field) {
                $t->boolean($field)->default(false);
            }
            $t->foreignId('client_photo_id')->nullable()->constrained('media_assets')->restrictOnDelete();
            $t->foreignId('cover_id')->nullable()->constrained('media_assets')->restrictOnDelete();
            $t->foreignId('portfolio_collection_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('wedding_story_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('service_id')->nullable()->constrained('offerings')->nullOnDelete();
            $t->foreignId('package_id')->nullable()->constrained('offerings')->nullOnDelete();
            $t->string('consent_status', 20)->default('not_recorded');
            $t->timestamp('consent_recorded_at')->nullable();
            $t->string('consent_reference', 1000)->nullable();
            $t->text('internal_notes')->nullable();
            $t->string('status', 20)->default('draft');
            $t->timestamp('published_at')->nullable();
            $t->unsignedInteger('display_order')->default(0);
            $t->unsignedInteger('version')->default(1);
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->index(['status', 'published_at']);
        });
        Schema::create('testimonial_media', function (Blueprint $t) {
            $t->id();
            $t->foreignId('testimonial_id')->constrained()->cascadeOnDelete();
            $t->foreignId('media_asset_id')->constrained()->restrictOnDelete();
            $t->string('slot', 20);
            $t->unique(['testimonial_id', 'slot']);
        });
        Schema::table('media_references', fn (Blueprint $t) => $t->foreignId('testimonial_id')->nullable()->constrained()->restrictOnDelete());
        Schema::create('faq_categories', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('slug', 180)->unique();
            $t->text('description')->nullable();
            $t->boolean('active')->default(true);
            $t->unsignedInteger('display_order')->default(0);
            $t->unsignedInteger('version')->default(1);
            $t->timestamps();
        });
        Schema::create('faqs', function (Blueprint $t) {
            $t->id();
            $t->ulid('public_key')->unique();
            $t->string('question', 500);
            $t->text('answer');
            $t->text('answer_text');
            $t->unsignedSmallInteger('answer_version')->default(1);
            $t->foreignId('category_id')->nullable()->constrained('faq_categories')->restrictOnDelete();
            $t->boolean('active')->default(false);
            $t->boolean('featured')->default(false);
            $t->boolean('content_approved')->default(false);
            $t->string('status', 20)->default('draft');
            $t->timestamp('published_at')->nullable();
            $t->unsignedInteger('display_order')->default(0);
            $t->unsignedInteger('version')->default(1);
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->index(['status', 'active', 'published_at']);
        });
        Schema::create('faq_placements', function (Blueprint $t) {
            $t->id();
            $t->foreignId('faq_id')->constrained()->cascadeOnDelete();
            // Retain a missing-owner marker rather than silently making an offering FAQ general.
            $t->foreignId('offering_id')->nullable()->constrained()->nullOnDelete();
            $t->unique(['faq_id', 'offering_id']);
        });
    }

    public function down(): void
    {
        DB::table('media_references')->where('owner_type', 'testimonial')->whereNotNull('testimonial_id')->delete();
        Schema::table('media_references', fn (Blueprint $t) => $t->dropConstrainedForeignId('testimonial_id'));
        foreach (['faq_placements', 'faqs', 'faq_categories', 'testimonial_media', 'testimonials'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
