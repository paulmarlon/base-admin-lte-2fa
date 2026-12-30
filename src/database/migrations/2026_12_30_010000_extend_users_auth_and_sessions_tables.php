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
            $table->string('name', 150)->change();
            $table->string('email', 190)->change();
            $table->string('phone_e164', 20)->nullable()->after('email_verified_at');
            $table->timestamp('phone_verified_at')->nullable()->after('phone_e164');
            $table->string('status', 20)->default('active')->after('password');
            $table->boolean('two_factor_enabled')->default(false)->after('status');
            $table->string('two_factor_method', 20)->nullable()->after('two_factor_enabled');
            $table->text('two_factor_secret')->nullable()->after('two_factor_method');
            $table->timestamp('two_factor_confirmed_at')->nullable()->after('two_factor_secret');
            $table->timestamp('last_login_at')->nullable()->after('two_factor_confirmed_at');
            $table->string('last_login_ip', 45)->nullable()->after('last_login_at');
            $table->softDeletes();
        });

        DB::statement('ALTER TABLE users DROP CONSTRAINT IF EXISTS users_email_unique');
        DB::statement("CREATE INDEX IF NOT EXISTS idx_users_status ON users (status)");
        DB::statement("CREATE UNIQUE INDEX IF NOT EXISTS uq_users_phone_active ON users (phone_e164) WHERE phone_e164 IS NOT NULL AND deleted_at IS NULL");
        DB::statement("CREATE UNIQUE INDEX IF NOT EXISTS uq_users_email_lower ON users (LOWER(email)) WHERE deleted_at IS NULL");
        DB::statement("ALTER TABLE users ADD CONSTRAINT chk_users_phone_e164_format CHECK (phone_e164 IS NULL OR phone_e164 ~ '^\\+[1-9][0-9]{6,14}$')");
        DB::statement("ALTER TABLE users ADD CONSTRAINT chk_users_status CHECK (status IN ('active', 'pending_verification', 'suspended', 'locked'))");
        DB::statement("ALTER TABLE users ADD CONSTRAINT chk_users_two_factor_method CHECK (two_factor_method IS NULL OR two_factor_method IN ('totp', 'android_push', 'phone_otp', 'email_otp'))");

        Schema::table('password_reset_tokens', function (Blueprint $table) {
            $table->string('email', 190)->change();
            $table->timestamp('expires_at')->default(DB::raw("NOW() + INTERVAL '60 minutes'"))->after('token');
            $table->timestamp('used_at')->nullable()->after('expires_at');
            $table->timestamp('created_at')->useCurrent()->change();
        });

        DB::statement("CREATE INDEX IF NOT EXISTS idx_prt_email_expires ON password_reset_tokens (email, expires_at)");
        DB::statement("CREATE INDEX IF NOT EXISTS idx_prt_expires_at ON password_reset_tokens (expires_at)");

        Schema::table('sessions', function (Blueprint $table) {
            $table->timestamp('two_factor_passed_at')->nullable()->after('payload');
        });

        DB::statement("CREATE INDEX IF NOT EXISTS idx_sessions_user_id ON sessions (user_id)");
        DB::statement("CREATE INDEX IF NOT EXISTS idx_sessions_last_activity ON sessions (last_activity)");
        DB::statement("ALTER TABLE sessions ADD CONSTRAINT fk_sessions_user_id FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE SET NULL");
    }

    public function down(): void
    {
        DB::statement("ALTER TABLE sessions DROP CONSTRAINT IF EXISTS fk_sessions_user_id");
        DB::statement("DROP INDEX IF EXISTS idx_sessions_last_activity");
        DB::statement("DROP INDEX IF EXISTS idx_sessions_user_id");

        Schema::table('sessions', function (Blueprint $table) {
            $table->dropColumn('two_factor_passed_at');
        });

        DB::statement("DROP INDEX IF EXISTS idx_prt_expires_at");
        DB::statement("DROP INDEX IF EXISTS idx_prt_email_expires");

        Schema::table('password_reset_tokens', function (Blueprint $table) {
            $table->dropColumn(['expires_at', 'used_at']);
        });

        DB::statement("ALTER TABLE users DROP CONSTRAINT IF EXISTS chk_users_two_factor_method");
        DB::statement("ALTER TABLE users DROP CONSTRAINT IF EXISTS chk_users_status");
        DB::statement("ALTER TABLE users DROP CONSTRAINT IF EXISTS chk_users_phone_e164_format");
        DB::statement("DROP INDEX IF EXISTS uq_users_email_lower");
        DB::statement("DROP INDEX IF EXISTS uq_users_phone_active");
        DB::statement("DROP INDEX IF EXISTS idx_users_status");

        Schema::table('users', function (Blueprint $table) {
            $table->dropSoftDeletes();
            $table->dropColumn([
                'phone_e164',
                'phone_verified_at',
                'status',
                'two_factor_enabled',
                'two_factor_method',
                'two_factor_secret',
                'two_factor_confirmed_at',
                'last_login_at',
                'last_login_ip',
            ]);
            $table->unique('email');
        });
    }
};
