<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('media_assets', function (Blueprint $table) {
            $table->id();
            $table->uuid('storage_key')->unique();
            $table->string('original_name');
            $table->string('title');
            $table->string('alt_text', 500)->default('');
            $table->text('caption')->nullable();
            $table->string('mime_type', 50);
            $table->unsignedBigInteger('byte_size');
            $table->unsignedInteger('width');
            $table->unsignedInteger('height');
            $table->char('sha256', 64)->index();
            $table->json('variants');
            $table->boolean('client_approved')->default(false)->index();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('media_references', function (Blueprint $table) {
            $table->id();
            $table->foreignId('media_asset_id')->constrained()->restrictOnDelete();
            $table->string('owner_type', 50);
            $table->unsignedBigInteger('owner_id');
            $table->string('slot', 80);
            $table->timestamps();
            $table->unique(['media_asset_id', 'owner_type', 'owner_id', 'slot'], 'media_reference_unique');
            $table->index(['owner_type', 'owner_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('media_references');
        Schema::dropIfExists('media_assets');
    }
};
