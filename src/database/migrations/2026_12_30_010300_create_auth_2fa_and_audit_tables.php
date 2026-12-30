<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_devices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('device_uuid', 100);
            $table->string('device_name', 120);
            $table->string('platform', 20)->default('android');
            $table->text('push_token')->nullable();
            $table->text('public_key')->nullable();
            $table->boolean('is_trusted')->default(false);
            $table->timestamp('verified_at')->nullable();
            $table->timestamp('last_seen_at')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'device_uuid'], 'uq_user_devices_uuid');
            $table->index(['user_id', 'revoked_at'], 'idx_user_devices_active');
        });

        DB::statement("ALTER TABLE user_devices ADD CONSTRAINT chk_user_devices_platform CHECK (platform IN ('android', 'ios', 'web'))");

        Schema::create('auth_challenges', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('device_id')->nullable()->constrained('user_devices')->nullOnDelete();
            $table->string('channel', 20);
            $table->string('purpose', 30);
            $table->string('code_hash', 255)->nullable();
            $table->string('status', 20)->default('pending');
            $table->smallInteger('attempts')->default(0);
            $table->smallInteger('max_attempts')->default(5);
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->timestamp('expires_at');
            $table->timestamp('resolved_at')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['user_id', 'status', 'expires_at'], 'idx_challenges_user_status');
            $table->index('device_id', 'idx_challenges_device');
        });

        DB::statement("ALTER TABLE auth_challenges ADD CONSTRAINT chk_challenges_channel CHECK (channel IN ('android_push', 'phone_otp', 'totp', 'email_otp'))");
        DB::statement("ALTER TABLE auth_challenges ADD CONSTRAINT chk_challenges_purpose CHECK (purpose IN ('login_2fa', 'phone_verify', 'recovery', 'enable_2fa'))");
        DB::statement("ALTER TABLE auth_challenges ADD CONSTRAINT chk_challenges_status CHECK (status IN ('pending', 'approved', 'rejected', 'expired', 'consumed'))");
        DB::statement("ALTER TABLE auth_challenges ADD CONSTRAINT chk_challenges_attempts_bounds CHECK (max_attempts > 0 AND attempts >= 0 AND attempts <= max_attempts)");

        Schema::create('auth_recovery_codes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('code_hash', 255);
            $table->timestamp('used_at')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['user_id', 'used_at'], 'idx_recovery_codes_user_unused');
        });

        Schema::create('auth_audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('period_id')->nullable()->constrained('auth_periods')->nullOnDelete();
            $table->foreignId('challenge_id')->nullable()->constrained('auth_challenges')->nullOnDelete();
            $table->string('event', 50);
            $table->string('channel', 20)->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->jsonb('metadata')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['user_id', 'created_at'], 'idx_audit_user_time');
            $table->index(['event', 'created_at'], 'idx_audit_event_time');
            $table->index(['period_id', 'created_at'], 'idx_audit_period_time');
        });

        DB::statement("ALTER TABLE auth_audit_logs ADD CONSTRAINT chk_audit_channel CHECK (channel IS NULL OR channel IN ('web', 'android', 'phone_otp', 'email'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('auth_audit_logs');
        Schema::dropIfExists('auth_recovery_codes');
        Schema::dropIfExists('auth_challenges');
        Schema::dropIfExists('user_devices');
    }
};
