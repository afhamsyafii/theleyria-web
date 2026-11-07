<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('communication_settings', function (Blueprint $t) {
            $t->id();
            $t->json('data');
            $t->unsignedInteger('version')->default(1);
            $t->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });
        DB::table('communication_settings')->insert(['id' => 1, 'data' => json_encode(['enabled' => false, 'in_app' => true, 'acknowledgements' => false, 'staff_alerts' => false, 'booking_confirmations' => false, 'booking_releases' => false, 'staff_reminders' => false, 'reminder_lead_days' => 1]), 'version' => 1, 'created_at' => now(), 'updated_at' => now()]);
        Schema::create('email_templates', function (Blueprint $t) {
            $t->id();
            $t->string('key', 50)->unique();
            $t->string('name');
            $t->boolean('enabled')->default(false);
            $t->unsignedInteger('version')->default(1);
            $t->timestamps();
        });
        Schema::create('email_template_revisions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('email_template_id')->constrained()->cascadeOnDelete();
            $t->unsignedInteger('number');
            $t->unsignedSmallInteger('schema_version')->default(1);
            $t->string('subject', 255);
            $t->text('body');
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('approved_at')->nullable();
            $t->timestamps();
            $t->unique(['email_template_id', 'number']);
        });
        Schema::table('email_templates', fn (Blueprint $t) => $t->foreignId('published_revision_id')->nullable()->constrained('email_template_revisions')->restrictOnDelete());
        foreach (['enquiry_ack' => 'Enquiry acknowledgement', 'new_enquiry' => 'New enquiry staff alert', 'booking_confirmation' => 'Booking confirmation', 'booking_release' => 'Booking release', 'manual_followup' => 'Manual enquiry follow-up', 'quotation_cover' => 'Quotation cover message', 'staff_reminder' => 'Staff follow-up reminder'] as $key => $name) {
            DB::table('email_templates')->insert(['key' => $key, 'name' => $name, 'enabled' => false, 'version' => 1, 'created_at' => now(), 'updated_at' => now()]);
        }
        Schema::table('enquiries', fn (Blueprint $t) => $t->unsignedInteger('communication_version')->default(0));
        Schema::table('calendar_entries', fn (Blueprint $t) => $t->unsignedInteger('communication_version')->default(0));
        Schema::create('communication_events', function (Blueprint $t) {
            $t->id();
            $t->string('key', 255)->unique();
            $t->string('kind', 50);
            $t->foreignId('enquiry_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('calendar_entry_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $t->unsignedInteger('generation')->nullable();
            $t->json('data');
            $t->boolean('cancelled')->default(false);
            $t->timestamps();
        });
        Schema::create('communication_deliveries', function (Blueprint $t) {
            $t->id();
            $t->foreignId('communication_event_id')->constrained()->cascadeOnDelete();
            $t->foreignId('email_template_revision_id')->constrained()->restrictOnDelete();
            $t->foreignId('enquiry_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('recipient_user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $t->foreignId('confirmed_by')->nullable()->constrained('users')->nullOnDelete();
            $t->string('idempotency_key', 64)->unique();
            $t->string('kind', 50);
            $t->string('recipient_mask', 255);
            $t->string('recipient_hash', 64);
            $t->longText('payload')->nullable();
            $t->json('guard');
            $t->string('status', 20)->default('pending');
            $t->unsignedInteger('version')->default(1);
            $t->unsignedInteger('attempts')->default(0);
            $t->timestamp('confirmed_at')->nullable();
            $t->timestamp('next_attempt_at')->nullable();
            $t->timestamp('attempted_at')->nullable();
            $t->timestamp('accepted_at')->nullable();
            $t->timestamp('expires_at');
            $t->string('error_category', 30)->nullable();
            $t->uuid('claim_token')->nullable();
            $t->string('transport', 80)->nullable();
            $t->boolean('simulation')->default(false);
            $t->timestamps();
            $t->index(['status', 'next_attempt_at']);
            $t->index(['enquiry_id', 'created_at']);
        });
        Schema::create('communication_attempts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('communication_delivery_id')->constrained()->cascadeOnDelete();
            $t->unsignedInteger('number');
            $t->uuid('token')->unique();
            $t->string('status', 20);
            $t->string('error_category', 30)->nullable();
            $t->string('provider_id', 255)->nullable();
            $t->timestamp('started_at');
            $t->timestamp('ended_at')->nullable();
            $t->unique(['communication_delivery_id', 'number']);
        });
        Schema::create('notification_preferences', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $t->json('data');
            $t->unsignedInteger('version')->default(1);
            $t->timestamps();
        });
        Schema::create('notifications', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->string('type');
            $t->morphs('notifiable');
            $t->text('data');
            $t->timestamp('read_at')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notifications');
        Schema::dropIfExists('notification_preferences');
        Schema::dropIfExists('communication_attempts');
        Schema::dropIfExists('communication_deliveries');
        Schema::dropIfExists('communication_events');
        Schema::table('email_templates', fn (Blueprint $t) => $t->dropConstrainedForeignId('published_revision_id'));
        Schema::dropIfExists('email_template_revisions');
        Schema::dropIfExists('email_templates');
        Schema::dropIfExists('communication_settings');
        Schema::table('enquiries', fn (Blueprint $t) => $t->dropColumn('communication_version'));
        Schema::table('calendar_entries',fn (Blueprint $t) => $t->dropColumn('communication_version'));
    }
};
