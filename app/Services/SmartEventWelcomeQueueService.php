<?php
namespace App\Services;

use App\Models\SmartEvent;
use App\Models\SmartEventActivity;
use App\Models\SmartEventRegistration;
use App\Models\SmartEventDisplay;
use App\Models\SmartEventWelcomeJob;
use Illuminate\Support\Facades\DB;

class SmartEventWelcomeQueueService
{
    /** Keadaan layar yang diatur operator: jeda dan mode tampilan. */
    public function state(SmartEvent $event): array
    {
        $mode = data_get($event->settings, 'welcome_mode');

        return [
            'paused' => (bool) data_get($event->settings, 'welcome_paused', false),
            'mode' => in_array($mode, ['idle', 'compact'], true) ? $mode : 'standard',
        ];
    }

    /** Pengaturan suara event digabung dengan pengaturan per layar. Tanpa layar utama, semua layar bersuara. */
    public function audioFor(SmartEvent $event, SmartEventDisplay $display): array
    {
        $isSpeaker = $display->is_audio_leader
            || ! $event->displays()->where('is_active', true)->where('is_audio_leader', true)->exists();

        return [
            'enabled' => $isSpeaker && ! $display->is_muted && ! data_get($event->settings, 'welcome_audio.mute', false),
            'volume' => (float) data_get($event->settings, 'welcome_audio.volume', 1) * (($display->volume ?? 100) / 100),
            'rate' => (float) data_get($event->settings, 'welcome_audio.speech_rate', 1),
        ];
    }

    public function operate(SmartEvent $event, string $action): ?SmartEventWelcomeJob
    {
        $state = $this->state($event);
        $playing = fn () => $event->welcomeJobs()->where('status', 'playing')->latest('claimed_at')->first();

        if ($action === 'skip') {
            // Nama yang sedang tampil, atau jika tidak ada, antrean berikutnya.
            $job = $playing() ?? $event->welcomeJobs()->where('status', 'pending')->orderByDesc('priority')->orderBy('id')->first();
            $job?->update(['status' => 'skipped', 'completed_at' => now()]);

            return $job;
        }

        if ($action === 'replay') {
            // Nama yang sedang tampil, atau yang terakhir selesai ditampilkan.
            $job = $playing() ?? $event->welcomeJobs()->where('status', 'completed')->latest('completed_at')->latest('id')->first();
            $job?->update(['status' => 'pending', 'attempts' => 0, 'completed_at' => null, 'claimed_at' => null, 'claimed_by_display' => null, 'claim_token_hash' => null]);

            return $job;
        }

        $changes = match ($action) {
            'pause' => ['welcome_paused' => true],
            'resume' => ['welcome_paused' => false, 'welcome_mode' => $state['mode'] === 'idle' ? 'standard' : $state['mode']],
            'idle' => ['welcome_mode' => 'idle'],
            'compact' => ['welcome_mode' => $state['mode'] === 'compact' ? 'standard' : 'compact'],
        };
        $event->update(['settings' => array_merge($event->settings ?: [], $changes)]);

        return null;
    }

    /** Catat presensi ganda atau gagal agar bisa ditampilkan di layar sambutan. */
    public function notice(SmartEvent $event, string $kind, ?SmartEventRegistration $registration = null): void
    {
        SmartEventActivity::create(['event_id' => $event->id, 'user_id' => auth()->id(), 'action' => 'registration.'.$kind, 'subject_type' => SmartEvent::class, 'subject_id' => $event->id, 'metadata' => ['registration_id' => $registration?->id]]);
    }

    /** Pemberitahuan terbaru dalam 10 detik terakhir. */
    public function latestNotice(SmartEvent $event): ?array
    {
        $activity = $event->activities()->whereIn('action', ['registration.duplicate', 'registration.failed'])->where('created_at', '>=', now()->subSeconds(10))->latest('id')->first();
        if (! $activity) {
            return null;
        }

        $kind = str_replace('registration.', '', $activity->action);
        $registration = $kind === 'duplicate' ? $event->registrations()->with('participant')->find(data_get($activity->metadata, 'registration_id')) : null;

        return [
            'id' => $activity->id,
            'kind' => $kind,
            'name' => $registration?->participant->called_name,
            'clips' => app(SmartEventVoiceService::class)->clips($event, $kind, $registration?->participant),
            'time' => $registration?->registered_at?->copy()->setTimezone($event->timezone ?: config('app.timezone'))->format('H:i'),
        ];
    }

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
