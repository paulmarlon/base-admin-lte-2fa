<?php

namespace App\Services;

use App\Models\AuthAuditLog;
use App\Models\AuthPeriod;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

class AuditLogger
{
    public static function log(
        string $event,
        ?int $targetUserId = null,
        array $metadata = [],
        ?string $channel = null,
        ?int $challengeId = null,
        ?int $periodId = null
    ): AuthAuditLog {
        /** @var User|null $actor */
        $actor = Auth::user();
        $request = request();

        $resolvedPeriodId = $periodId;
        if ($resolvedPeriodId === null && Schema::hasTable('auth_periods')) {
            $resolvedPeriodId = AuthPeriod::query()
                ->where('is_current', true)
                ->value('id');
        }

        $targetEmail = $metadata['target_email'] ?? null;
        if ($targetEmail === null && $targetUserId !== null) {
            $targetEmail = User::withTrashed()
                ->whereKey($targetUserId)
                ->value('email');
        }

        $enrichedMetadata = array_merge([
            'actor_id' => $actor?->id,
            'actor_email' => $actor?->email,
            'target_user_id' => $targetUserId,
            'target_email' => $targetEmail,
        ], $metadata);

        $resolvedChannel = $channel ?? ($request && $request->is('api/*') ? 'android' : 'web');

        return AuthAuditLog::query()->create([
            'user_id' => $targetUserId ?? $actor?->id,
            'period_id' => $resolvedPeriodId,
            'challenge_id' => $challengeId,
            'event' => $event,
            'channel' => $resolvedChannel,
            'ip_address' => $request?->ip(),
            'user_agent' => $request ? mb_substr((string) $request->userAgent(), 0, 255) : null,
            'metadata' => $enrichedMetadata,
        ]);
    }
}
