<?php

namespace App\Services;

use App\Models\BpppmnuEvent;
use App\Models\BpppmnuEventGuestInvitation;
use App\Models\BpppmnuEventInvitation;
use App\Models\BpppmnuEventSession;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class BpppmnuAttendanceService
{
    public const INVALID_QR = 'QR presensi tidak valid atau sudah tidak berlaku.';

    public function issue(BpppmnuEvent $event): string
    {
        return DB::transaction(function () use ($event) {
            $event = BpppmnuEvent::whereKey($event->id)->lockForUpdate()->firstOrFail();
            $this->check($event->status === 'published' && now()->lte($event->attendance_close_at), 'QR hanya tersedia untuk kegiatan terbit yang belum ditutup.');
            $event->qrTokens()->whereNull('revoked_at')->update(['revoked_at' => now()]);

            return $this->createToken($event);
        });
    }

    public function activeToken(BpppmnuEvent $event): array
    {
        return DB::transaction(function () use ($event) {
            $event = BpppmnuEvent::whereKey($event->id)->lockForUpdate()->firstOrFail();
            $this->check($event->status === 'published' && now()->lte($event->attendance_close_at), 'QR hanya tersedia untuk kegiatan terbit yang belum ditutup.');

            $qr = $event->qrTokens()->whereNull('claimed_at')->whereNull('revoked_at')
                ->where('expires_at', '>=', now())->latest('id')->first();

            if (! $qr || ! $qr->raw_token) {
                $event->qrTokens()->whereNull('claimed_at')->whereNull('revoked_at')->update(['revoked_at' => now()]);
                $raw = $this->createToken($event);
                $qr = $event->qrTokens()->where('token_hash', hash('sha256', $raw))->firstOrFail();
            }

            return ['token' => $qr->raw_token, 'version' => (string) $qr->id];
        }, 3);
    }

    /**
     * Tentukan sesi presensi yang berlaku saat ini. Event tanpa sesi memakai
     * satu jendela presensi sehingga mengembalikan null.
     */
    public function resolveSession(BpppmnuEvent $event, ?int $sessionId = null): ?BpppmnuEventSession
    {
        $sessions = $event->sessions()->get();
        if ($sessions->isEmpty()) {
            return null;
        }
        if ($sessionId) {
            $session = $sessions->firstWhere('id', $sessionId);
            $this->check($session !== null, 'Sesi presensi tidak ditemukan pada kegiatan ini.');
            $this->check(now()->gte($session->attendance_open_at), 'Presensi sesi "'.$session->title.'" belum dibuka.');
            $this->check(now()->lte($session->attendance_close_at), 'Presensi sesi "'.$session->title.'" telah ditutup.');

            return $session;
        }
        $open = $sessions->filter(fn ($session) => $session->isOpen())->values();
        $this->check($open->isNotEmpty(), 'Tidak ada sesi presensi yang sedang dibuka.');
        $this->check($open->count() === 1, 'Beberapa sesi sedang dibuka. Pilih sesi presensi terlebih dahulu.');

        return $open->first();
    }

    /** Sesi yang sedang dibuka bila tepat satu; selain itu null (dipakai untuk tampilan saja). */
    public function openSessionOrNull(BpppmnuEvent $event): ?BpppmnuEventSession
    {
        $open = $event->sessions()->get()->filter(fn ($session) => $session->isOpen())->values();

        return $open->count() === 1 ? $open->first() : null;
    }

    private function checkWindow(BpppmnuEvent $event, ?BpppmnuEventSession $session): void
    {
        $open = $session?->attendance_open_at ?? $event->attendance_open_at;
        $close = $session?->attendance_close_at ?? $event->attendance_close_at;
        $this->check(now()->gte($open), 'Presensi kegiatan belum dibuka.');
        $this->check(now()->lte($close), 'Waktu presensi kegiatan telah berakhir.');
    }

    private function capacityReached(BpppmnuEvent $event, ?BpppmnuEventSession $session): bool
    {
        $registered = $event->attendances()->where('session_id', $session?->id)->count();
        $guests = $event->guestAttendances()->where('session_id', $session?->id)->count();

        return (bool) $event->capacity && ($registered + $guests) >= $event->capacity;
    }

    public function claimPublicToken(string $token): ?BpppmnuEvent
    {
        if (! preg_match('/^[a-f0-9]{64}$/', $token)) {
            return null;
        }

        $tokenHash = hash('sha256', $token);
        $eventId = \App\Models\BpppmnuEventQrToken::where('token_hash', $tokenHash)->value('event_id');
        if (! $eventId) {
            return null;
        }

        return DB::transaction(function () use ($eventId, $tokenHash) {
            // Keep the same lock order as issue(), revoke(), and attendance writes.
            $event = BpppmnuEvent::whereKey($eventId)->lockForUpdate()->first();
            $qr = \App\Models\BpppmnuEventQrToken::where('token_hash', $tokenHash)->lockForUpdate()->first();
            if (! $qr || $qr->revoked_at || $qr->claimed_at || now()->gt($qr->expires_at)) {
                return null;
            }

            if (! $event || $event->status !== 'published' || now()->lt($event->attendance_open_at) || now()->gt($event->attendance_close_at)) {
                return null;
            }

            $qr->update(['claimed_at' => now()]);
            $this->createToken($event);

            return $event;
        }, 3);
    }

    public function record(User $user, BpppmnuEvent $event, string $token, ?float $latitude = null, ?float $longitude = null, ?int $sessionId = null): array
    {
        abort_unless(
            $user->is_active !== false
            && in_array($user->role, ['pengurus_bpppmnu', 'tenaga_pendidik'], true)
            && ($user->role === 'pengurus_bpppmnu' || $user->bpppmnuMember?->is_active === true),
            403
        );

        return DB::transaction(function () use ($user, $event, $token, $latitude, $longitude, $sessionId) {
            // Every mutation locks the event first, serializing scan, revoke, and admin changes.
            $event = BpppmnuEvent::whereKey($event->id)->lockForUpdate()->firstOrFail();
            $this->check($event->invitations()->where('user_id', $user->id)->exists(), 'Anda tidak terdaftar sebagai peserta kegiatan ini.');
            $this->check($event->status !== 'cancelled', 'Kegiatan telah dibatalkan.');
            $this->check($event->status === 'published', self::INVALID_QR);
            $qr = $event->qrTokens()->where('token_hash', hash('sha256', $token))->first();
            $this->check($qr && ! $qr->revoked_at, self::INVALID_QR);
            $session = $this->resolveSession($event, $sessionId);
            $this->checkWindow($event, $session);
            $this->check(now()->lte($qr->expires_at), self::INVALID_QR);
            if ($event->location_validation_enabled) {
                $this->check($event->latitude !== null && $event->longitude !== null && $latitude !== null && $longitude !== null, 'Lokasi kegiatan atau GPS perangkat belum tersedia. Aktifkan GPS lalu coba lagi.');
                $distance = 6371000 * 2 * asin(sqrt(pow(sin(deg2rad($latitude - $event->latitude) / 2), 2) + cos(deg2rad($event->latitude)) * cos(deg2rad($latitude)) * pow(sin(deg2rad($longitude - $event->longitude) / 2), 2)));
                $this->check($distance <= $event->location_radius_meters, 'Presensi ditolak. Anda berada '.round($distance).' meter dari lokasi kegiatan (batas '.$event->location_radius_meters.' meter).');
            }
            $existing = $event->attendances()->where('user_id', $user->id)->where('session_id', $session?->id)->first();
            if ($existing) {
                return ['attendance' => $existing, 'duplicate' => true];
            }
            $attendance = $event->attendances()->create(['user_id' => $user->id, 'session_id' => $session?->id, 'attended_at' => now(), 'method' => 'qr']);

            return ['attendance' => $attendance, 'duplicate' => false];
        }, 3);
    }

    public function recordMember(User $member, BpppmnuEvent $event, ?int $sessionId = null): array
    {
        abort_unless($member->is_active !== false, 403);

        return DB::transaction(function () use ($member, $event, $sessionId) {
            $event = BpppmnuEvent::whereKey($event->id)->lockForUpdate()->firstOrFail();
            $this->check($event->invitations()->where('user_id', $member->id)->exists(), 'Pengguna tidak terdaftar sebagai peserta kegiatan ini.');
            $this->check($event->status === 'published', 'Kegiatan belum diterbitkan.');
            $session = $this->resolveSession($event, $sessionId);
            $this->checkWindow($event, $session);
            $existing = $event->attendances()->where('user_id', $member->id)->where('session_id', $session?->id)->first();
            if ($existing) {
                return ['attendance' => $existing, 'duplicate' => true];
            }
            $attendance = $event->attendances()->create(['user_id' => $member->id, 'session_id' => $session?->id, 'attended_at' => now(), 'method' => 'barcode']);

            return ['attendance' => $attendance, 'duplicate' => false];
        }, 3);
    }

    public function eventForPublicToken(string $token): ?BpppmnuEvent
    {
        if (! preg_match('/^[a-f0-9]{64}$/', $token)) {
            return null;
        }

        return BpppmnuEvent::whereHas('qrTokens', function ($query) use ($token) {
            $query->where('token_hash', hash('sha256', $token))
                ->whereNull('claimed_at')
                ->whereNull('revoked_at');
        })->first();
    }

    public function eventForClaimedPublicToken(string $token): ?BpppmnuEvent
    {
        if (! preg_match('/^[a-f0-9]{64}$/', $token)) {
            return null;
        }

        return BpppmnuEvent::whereHas('qrTokens', function ($query) use ($token) {
            $query->where('token_hash', hash('sha256', $token))
                ->whereNotNull('claimed_at')->whereNull('revoked_at')
                ->where('expires_at', '>=', now());
        })->first();
    }

    public function recordPublicRegistered(BpppmnuEventInvitation $invitation, BpppmnuEvent $event, string $token, ?float $latitude = null, ?float $longitude = null, ?int $sessionId = null): array
    {
        return DB::transaction(function () use ($invitation, $event, $token, $latitude, $longitude, $sessionId) {
            $event = BpppmnuEvent::whereKey($event->id)->lockForUpdate()->firstOrFail();
            $session = $this->validatePublicEvent($event, $token, $sessionId);
            $this->check($event->allowsRegisteredAttendance(), 'Agenda ini tidak menerima peserta terdaftar.');
            $this->check($invitation->event_id === $event->id && $invitation->user?->is_active !== false, 'Nama peserta tidak terdaftar pada agenda ini.');
            $existing = $event->attendances()->where('user_id', $invitation->user_id)->where('session_id', $session?->id)->first();
            if ($existing) {
                return ['attendance' => $existing, 'duplicate' => true];
            }
            $this->check(! $this->capacityReached($event, $session), 'Kapasitas peserta kegiatan sudah penuh.');
            $this->validateLocation($event, $latitude, $longitude);
            $attendance = $event->attendances()->create([
                'user_id' => $invitation->user_id,
                'session_id' => $session?->id,
                'attended_at' => now(),
                'method' => 'public_qr_registered',
            ]);

            return ['attendance' => $attendance, 'duplicate' => false];
        }, 3);
    }

    public function recordPublicGuestInvitation(BpppmnuEventGuestInvitation $invitation, BpppmnuEvent $event, string $token, array $data, Request $request): array
    {
        return DB::transaction(function () use ($invitation, $event, $token, $data, $request) {
            $sessionId = isset($data['session_id']) ? (int) $data['session_id'] : null;
            $event = BpppmnuEvent::whereKey($event->id)->lockForUpdate()->firstOrFail();
            $session = $this->validatePublicEvent($event, $token, $sessionId);
            $this->check($event->allowsGuestAttendance(), 'Agenda ini tidak menerima peserta tamu.');
            $this->check($invitation->event_id === $event->id, 'Nama tamu tidak terdaftar pada agenda ini.');

            $existing = $event->guestAttendances()->where('guest_invitation_id', $invitation->id)->where('session_id', $session?->id)->first();
            if ($existing) {
                return ['attendance' => $existing, 'duplicate' => true];
            }

            $this->check(! $this->capacityReached($event, $session), 'Kapasitas peserta kegiatan sudah penuh.');

            $distance = $this->validateLocation($event, $data['latitude'] ?? null, $data['longitude'] ?? null);
            $fingerprint = hash('sha256', $event->id.'|'.($session?->id ?? 0).'|'.$data['nonce']);
            $attendance = $event->guestAttendances()->create([
                'guest_invitation_id' => $invitation->id,
                'session_id' => $session?->id,
                'guest_name' => $invitation->name,
                'guest_phone' => $invitation->phone,
                'guest_organization' => $invitation->organization,
                'attended_at' => now(),
                'method' => 'public_qr_guest',
                'confirmation_code' => Str::upper(Str::random(12)),
                'request_fingerprint' => $fingerprint,
                'ip_hash' => $request->ip() ? hash_hmac('sha256', $request->ip(), (string) config('app.key')) : null,
                'user_agent' => Str::limit((string) $request->userAgent(), 500, ''),
                'latitude' => $data['latitude'] ?? null,
                'longitude' => $data['longitude'] ?? null,
                'distance_meters' => $distance,
            ]);

            return ['attendance' => $attendance, 'duplicate' => false];
        }, 3);
    }

    private function validatePublicEvent(BpppmnuEvent $event, string $token, ?int $sessionId = null): ?BpppmnuEventSession
    {
        $this->check($event->status === 'published', self::INVALID_QR);
        $qr = $event->qrTokens()->where('token_hash', hash('sha256', $token))->first();
        $this->check($qr && ! $qr->revoked_at && now()->lte($qr->expires_at), self::INVALID_QR);
        $session = $this->resolveSession($event, $sessionId);
        $this->checkWindow($event, $session);

        return $session;
    }

    private function validateLocation(BpppmnuEvent $event, ?float $latitude, ?float $longitude): ?int
    {
        if (! $event->location_validation_enabled) {
            return null;
        }
        $this->check($event->latitude !== null && $event->longitude !== null && $latitude !== null && $longitude !== null, 'Lokasi kegiatan atau GPS perangkat belum tersedia. Aktifkan GPS lalu coba lagi.');
        $distance = 6371000 * 2 * asin(sqrt(pow(sin(deg2rad($latitude - $event->latitude) / 2), 2) + cos(deg2rad($event->latitude)) * cos(deg2rad($latitude)) * pow(sin(deg2rad($longitude - $event->longitude) / 2), 2)));
        $this->check($distance <= $event->location_radius_meters, 'Presensi ditolak. Anda berada '.round($distance).' meter dari lokasi kegiatan (batas '.$event->location_radius_meters.' meter).');

        return (int) round($distance);
    }

    private function createToken(BpppmnuEvent $event): string
    {
        $raw = bin2hex(random_bytes(32));
        $event->qrTokens()->create([
            'token_hash' => hash('sha256', $raw),
            'raw_token' => $raw,
            'expires_at' => $event->attendance_close_at,
        ]);

        return $raw;
    }

    private function check(bool $condition, string $message): void
    {
        if (! $condition) {
            throw ValidationException::withMessages(['qr' => $message]);
        }
    }
}
