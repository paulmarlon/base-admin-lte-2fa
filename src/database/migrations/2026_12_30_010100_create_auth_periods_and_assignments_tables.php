<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('auth_periods', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40);
            $table->string('name', 120);
            $table->timestamp('starts_at');
            $table->timestamp('ends_at');
            $table->string('status', 20)->default('draft');
            $table->boolean('is_current')->default(false);
            $table->timestamp('closed_at')->nullable();
            $table->foreignId('closed_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        DB::statement("CREATE UNIQUE INDEX uq_auth_periods_code ON auth_periods (code)");
        DB::statement("CREATE INDEX idx_auth_periods_status ON auth_periods (status)");
        DB::statement("CREATE UNIQUE INDEX uq_auth_periods_single_current ON auth_periods (is_current) WHERE is_current = true");
        DB::statement("ALTER TABLE auth_periods ADD CONSTRAINT chk_auth_periods_status CHECK (status IN ('draft', 'active', 'closed', 'archived'))");

        Schema::create('user_period_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('period_id')->constrained('auth_periods')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('period_status', 20)->default('active');
            $table->string('role_name', 50)->nullable();
            $table->timestamp('enrolled_at');
            $table->timestamp('reset_at')->nullable();
            $table->foreignId('reset_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('notes', 255)->nullable();
            $table->timestamps();

            $table->unique(['period_id', 'user_id'], 'uq_user_period');
            $table->index(['user_id', 'period_status'], 'idx_upa_user_status');
        });

        DB::statement("ALTER TABLE user_period_assignments ADD CONSTRAINT chk_upa_period_status CHECK (period_status IN ('active', 'suspended', 'reset_soft_deleted', 'closed'))");

        Schema::create('period_role_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('period_id')->constrained('auth_periods')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('role_id')->constrained('roles')->cascadeOnDelete();
            $table->foreignId('assigned_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('assigned_at');
            $table->timestamp('revoked_at')->nullable();
            $table->foreignId('revoked_by_user_id')->nullable()->constrained('users')->nullOnDelete();

            $table->index(['period_id', 'user_id', 'role_id', 'revoked_at'], 'idx_pra_period_user_role');
            $table->index(['period_id', 'role_id'], 'idx_pra_period_role');
        });

        DB::statement("CREATE UNIQUE INDEX uq_pra_active_assignment ON period_role_assignments (period_id, user_id, role_id) WHERE revoked_at IS NULL");
    }

    public function down(): void
    {
        Schema::dropIfExists('period_role_assignments');
        Schema::dropIfExists('user_period_assignments');
        Schema::dropIfExists('auth_periods');
    }
};
