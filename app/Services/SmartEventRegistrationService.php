<?php

namespace App\Services;

use App\Models\SmartEvent;
use App\Models\SmartEventDisplay;
use App\Models\SmartEventRegistration;
use App\Models\SmartEventSessionAttendance;
use App\Models\SmartEventVipNotification;
use App\Models\SmartEventWelcomeJob;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SmartEventRegistrationService
{
    /** Status event yang menerima presensi, beserta alasan penolakan untuk status lainnya. */
    private const CLOSED = [
        'draft' => 'Event belum diterbitkan.',
        'completed' => 'Event sudah selesai.',
        'archived' => 'Event ini sudah diarsipkan.',
    ];

    /**
     * Catat kedatangan, dan presensi sesi bila event memakai sesi. Relasi "sessionAttendance"
     * pada hasilnya berisi presensi sesi yang sedang dibuka, atau null bila event tanpa sesi.
     */
    public function register(Request $request, SmartEvent $event, array $data, ?SmartEventDisplay $scannedAt = null): SmartEventRegistration
    {
        [$registration, $attendance] = DB::transaction(function () use ($request, $event, $data) {
            $locked = SmartEvent::whereKey($event->id)->lockForUpdate()->firstOrFail();
            abort_if(isset(self::CLOSED[$locked->status]), 422, self::CLOSED[$locked->status] ?? '');

            $card = $locked->cards()->where('token_hash', hash('sha256', $data['token']))->lockForUpdate()->first();
            abort_unless($card && $card->status !== 'revoked', 422, 'QR kartu tidak valid atau sudah dicabut.');
            $participant = $card->participant()->lockForUpdate()->first();
            abort_unless($participant?->is_active, 422, 'Peserta tidak aktif.');

            $session = null;
            if ($locked->sessions()->exists()) {
                $session = $locked->activeSession();
                abort_unless($session, 422, 'Belum ada sesi presensi yang dibuka.');
            }

            $registration = $locked->registrations()->where('participant_id', $participant->id)->first();
            if (! $registration) {
                $distributed = $request->boolean('distributed');
                $registration = $locked->registrations()->create(['participant_id' => $participant->id, 'card_id' => $card->id, 'registered_at' => now(), 'distributed_at' => $distributed ? now() : null, 'registered_by' => $request->user()->id, 'device_identifier' => $data['device_identifier'] ?? null, 'method' => 'qr', 'status' => $distributed ? 'distributed' : 'registered', 'idempotency_key' => $data['idempotency_key'], 'metadata' => ['client_ip_hash' => hash_hmac('sha256', (string) $request->ip(), (string) config('app.key'))]]);
                if ($distributed) {
                    $card->update(['status' => 'distributed', 'distributed_at' => now()]);
                }
            }

            $attendance = $session ? SmartEventSessionAttendance::firstOrCreate(
                ['session_id' => $session->id, 'participant_id' => $participant->id],
                ['event_id' => $locked->id, 'registration_id' => $registration->id, 'attended_at' => now(), 'recorded_by' => $request->user()->id, 'device_identifier' => $data['device_identifier'] ?? null],
            )->setRelation('session', $session) : null;

            return [$registration, $attendance];
        }, 5);

        $registration->load('participant')->setRelation('sessionAttendance', $attendance);
        $this->announce($event, $registration, $attendance, $scannedAt);

        return $registration;
    }

    /** Antrean layar sambutan (sekali per sesi) dan pemberitahuan VIP (sekali saat pertama datang). */
    private function announce(SmartEvent $event, SmartEventRegistration $registration, ?SmartEventSessionAttendance $attendance, ?SmartEventDisplay $scannedAt): void
    {
        $participant = $registration->participant;
        $isNew = $attendance ? $attendance->wasRecentlyCreated : $registration->wasRecentlyCreated;

        if ($isNew && ! $participant->public_welcome_opt_out) {
            $screens = $event->displays()->where('is_active', true)->get();
            // Belum ada layar: satu antrean umum, diambil layar pertama yang cocok.
            $targets = $screens->isEmpty() ? [null] : $screens->filter(fn ($screen) => $screen->id !== $scannedAt?->id && $screen->shows($participant));
            $key = $attendance ? 'welcome-session-'.$attendance->id : 'welcome-'.$registration->id;
            foreach ($targets as $screen) {
                SmartEventWelcomeJob::firstOrCreate(
                    ['idempotency_key' => $screen ? $key.'-d'.$screen->id : $key],
                    ['event_id' => $event->id, 'display_id' => $screen?->id, 'registration_id' => $registration->id, 'participant_id' => $participant->id, 'session_id' => $attendance?->session_id, 'status' => 'pending', 'priority' => $participant->is_vip ? 100 : 0],
                );
            }
        }

        if ($registration->wasRecentlyCreated && $participant->is_vip) {
            SmartEventVipNotification::firstOrCreate(['event_id' => $event->id, 'registration_id' => $registration->id], ['participant_id' => $participant->id]);
        }
    }
}
