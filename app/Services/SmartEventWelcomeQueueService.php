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

    /** Pengaturan bunyi event digabung dengan sakelar bunyi tiap layar. */
    public function audioFor(SmartEvent $event, SmartEventDisplay $display): array
    {
        return [
            'enabled' => ! $display->is_muted && ! data_get($event->settings, 'welcome_audio.mute', false),
            'volume' => (float) data_get($event->settings, 'welcome_audio.volume', 1) * (($display->volume ?? 100) / 100),
        ];
    }

    /** Layar yang lama terputus tidak memutar ulang nama yang sudah basi. */
    public function dropStale(SmartEventDisplay $display, int $minutes = 5): void
    {
        $limit = now()->subMinutes($minutes);
        if ($display->last_seen_at?->gte($limit)) {
            return;
        }
        SmartEventWelcomeJob::where('display_id', $display->id)->where('status', 'pending')->where('created_at', '<', $limit)
            ->update(['status' => 'skipped', 'completed_at' => now(), 'failure_reason' => 'display_offline']);
    }

    /** Batalkan antrean sebuah layar; dengan daftar is_vip, hanya tamu di luar daftar itu. */
    public function clearDisplay(SmartEventDisplay $display, ?array $keepVipFlags = null): void
    {
        SmartEventWelcomeJob::where('display_id', $display->id)->whereIn('status', ['pending', 'playing'])
            ->when($keepVipFlags !== null, fn ($query) => $query->whereDoesntHave('participant', fn ($p) => $p->whereIn('is_vip', $keepVipFlags)))
            ->update(['status' => 'skipped', 'completed_at' => now()]);
    }

    public function operate(SmartEvent $event, string $action): ?SmartEventWelcomeJob
    {
        $state = $this->state($event);
        $playing = fn () => $event->welcomeJobs()->where('status', 'playing')->latest('claimed_at')->first();

        if ($action === 'skip') {
            // Nama yang sedang tampil, atau jika tidak ada, antrean berikutnya. Berlaku di semua layar.
            $job = $playing() ?? $event->welcomeJobs()->where('status', 'pending')->orderByDesc('priority')->orderBy('id')->first();
            if ($job) {
                $this->sameArrival($job)->whereIn('status', ['pending', 'playing'])->update(['status' => 'skipped', 'completed_at' => now()]);
            }

            return $job;
        }

        if ($action === 'replay') {
            // Nama yang sedang tampil, atau yang terakhir selesai ditampilkan.
            $job = $playing() ?? $event->welcomeJobs()->where('status', 'completed')->latest('completed_at')->latest('id')->first();
            if ($job) {
                $this->sameArrival($job)
                    ->where(fn ($query) => $query->whereNull('display_id')->orWhereHas('display', fn ($d) => $d->where('is_active', true)))
                    ->update(['status' => 'pending', 'attempts' => 0, 'completed_at' => null, 'claimed_at' => null, 'claimed_by_display' => null, 'claim_token_hash' => null]);
            }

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

    /** Antrean satu kedatangan yang sama di semua layar. */
    private function sameArrival(SmartEventWelcomeJob $job)
    {
        return SmartEventWelcomeJob::where('event_id', $job->event_id)->where('registration_id', $job->registration_id)->where('session_id', $job->session_id);
    }

    /** Catat presensi ganda atau gagal agar bisa ditampilkan di layar sambutan. */
    public function notice(SmartEvent $event, string $kind, ?SmartEventRegistration $registration = null): void
    {
        SmartEventActivity::create(['event_id' => $event->id, 'user_id' => auth()->id(), 'action' => 'registration.'.$kind, 'subject_type' => SmartEvent::class, 'subject_id' => $event->id, 'metadata' => ['registration_id' => $registration?->id, 'attended_at' => $registration?->sessionAttendance?->attended_at?->toIso8601String()]]);
    }

    /** Pemberitahuan terbaru dalam 10 detik terakhir. */
    public function latestNotice(SmartEvent $event, ?SmartEventDisplay $display = null): ?array
    {
        $activity = $event->activities()->whereIn('action', ['registration.duplicate', 'registration.failed'])->where('created_at', '>=', now()->subSeconds(10))->latest('id')->first();
        if (! $activity) {
            return null;
        }

        $kind = str_replace('registration.', '', $activity->action);
        $registration = $kind === 'duplicate' ? $event->registrations()->with('participant')->find(data_get($activity->metadata, 'registration_id')) : null;

        if ($registration && $display && ! $display->shows($registration->participant)) {
            return null;
        }

        return [
            'id' => $activity->id,
            'kind' => $kind,
            'name' => $registration?->participant->full_name,
            'time' => (($attended = data_get($activity->metadata, 'attended_at')) ? \Illuminate\Support\Carbon::parse($attended) : $registration?->registered_at?->copy())?->setTimezone($event->timezone ?: config('app.timezone'))->format('H:i'),
        ];
    }

    public function claim(int $eventId, string $displayIdentifier, ?SmartEventDisplay $display = null): ?SmartEventWelcomeJob
    {
        return DB::transaction(function () use ($eventId, $displayIdentifier, $display) {
            $this->recoverExpired($eventId);
            $job = SmartEventWelcomeJob::where('event_id', $eventId)->where('status', 'pending')
                ->when($display, fn ($query) => $query->where(fn ($q) => $q->where('display_id', $display->id)
                    ->orWhere(fn ($general) => $general->whereNull('display_id')->whereHas('participant', fn ($p) => $p->whereIn('is_vip', $display->vipFlags())))))
                ->orderByDesc('priority')->orderBy('id')->lock('FOR UPDATE SKIP LOCKED')->first();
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
