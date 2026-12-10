<?php
namespace App\Services;

use App\Models\SmartEventWelcomeJob;
use Illuminate\Support\Facades\DB;

class SmartEventWelcomeQueueService
{
    public function claim(int $eventId, string $displayIdentifier): ?SmartEventWelcomeJob
    {
        return DB::transaction(function () use ($eventId, $displayIdentifier) {
            $this->recoverExpired($eventId);
            $job = SmartEventWelcomeJob::where('event_id', $eventId)->where('status', 'pending')->orderByDesc('priority')->orderBy('id')->lock('FOR UPDATE SKIP LOCKED')->first();
            if (! $job) return null;
            $token = bin2hex(random_bytes(32)); $job->update(['status' => 'playing', 'claimed_at' => now(), 'attempts' => $job->attempts + 1, 'claimed_by_display' => $displayIdentifier, 'claim_token_hash' => hash('sha256', $token)]);
            $job = $job->fresh('participant'); $job->claim_token = $token; return $job;
        }, 5);
    }

    public function acknowledge(SmartEventWelcomeJob $job, string $status, string $displayIdentifier, string $claimToken, ?string $reason = null): SmartEventWelcomeJob
    {
        abort_unless($job->status === 'playing' && $job->claimed_by_display === $displayIdentifier && hash_equals((string) $job->claim_token_hash, hash('sha256', $claimToken)), 409, 'Claim sudah tidak berlaku.'); abort_unless(in_array($status, ['completed', 'skipped', 'failed'], true), 422);
        $updates = ['status' => $status, 'completed_at' => now(), 'failure_reason' => $reason];
        if ($status === 'failed' && $job->attempts < 3) $updates = ['status' => 'pending', 'failure_reason' => $reason];
        $job->update($updates);
        return $job->fresh();
    }

    public function recoverExpired(int $eventId, int $leaseSeconds = 30): int
    {
        return SmartEventWelcomeJob::where('event_id', $eventId)->where('status', 'playing')->where('claimed_at', '<', now()->subSeconds($leaseSeconds))->update(['status' => 'pending', 'failure_reason' => 'claim_expired']);
    }
}
