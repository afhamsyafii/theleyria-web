<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_active')->default(true)->index();
            $table->boolean('password_setup_required')->default(false);
            $table->boolean('was_staff')->default(false)->index();
            $table->unsignedInteger('staff_version')->default(1);
            $table->unsignedInteger('auth_version')->default(1);
            $table->timestamp('last_login_at')->nullable();
        });
        DB::table('users')->whereNotNull('admin_role')
            ->orWhereIn('id', DB::table('audit_events')->select('actor_id')->whereNotNull('actor_id'))
            ->orWhereIn('id', DB::table('audit_events')->select('subject_id')->where('subject_type', 'User')->where('action', 'like', 'staff.%'))
            ->update(['was_staff' => true]);
        Schema::create('staff_security_locks', function (Blueprint $table) {
            $table->unsignedInteger('id')->primary();
        });
        DB::table('staff_security_locks')->insert(['id' => 1]);
    }

    public function down(): void
    {
        Schema::dropIfExists('staff_security_locks');
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['is_active']);
            $table->dropIndex(['was_staff']);
        });
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn(['is_active', 'password_setup_required', 'was_staff', 'staff_version', 'auth_version', 'last_login_at']));
    }
};
