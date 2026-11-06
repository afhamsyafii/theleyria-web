<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('enquiries', function (Blueprint $table) {
            $table->id();
            $table->string('full_name');
            $table->string('email');
            $table->string('phone', 40);
            $table->string('partner_name')->nullable();
            $table->date('event_date');
            $table->string('event_type');
            $table->string('venue');
            $table->string('service');
            $table->string('preferred_package')->nullable();
            $table->string('budget')->nullable();
            $table->string('referral')->nullable();
            $table->text('message');
            $table->timestamp('consented_at');
            $table->string('status')->default('new')->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('enquiries');
    }
};
