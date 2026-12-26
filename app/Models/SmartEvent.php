<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SmartEvent extends Model
{
    protected $table = 'smart_events';

    protected $fillable = [
        'name', 'slug', 'description', 'organizer', 'location_name', 'location_address',
        'timezone', 'start_at', 'end_at', 'status', 'logo_path', 'background_path',
        'tagline', 'settings', 'created_by',
    ];

    protected $casts = [
        'start_at' => 'datetime', 'end_at' => 'datetime', 'settings' => 'array',
    ];

    public function memberships(): HasMany { return $this->hasMany(SmartEventMembership::class, 'event_id'); }
    public function categories(): HasMany { return $this->hasMany(SmartEventCategory::class, 'event_id'); }
    public function participants(): HasMany { return $this->hasMany(SmartEventParticipant::class, 'event_id'); }
    public function cards(): HasMany { return $this->hasMany(SmartEventCard::class, 'event_id'); }
    public function activities(): HasMany { return $this->hasMany(SmartEventActivity::class, 'event_id'); }
    public function registrations(): HasMany { return $this->hasMany(SmartEventRegistration::class, 'event_id'); }
    public function welcomeJobs(): HasMany { return $this->hasMany(SmartEventWelcomeJob::class, 'event_id'); }
    public function sessions(): HasMany { return $this->hasMany(SmartEventSession::class, 'event_id'); }

    /** Sesi yang menerima presensi sekarang: pilihan manual panitia, atau sesuai jadwal. */
    public function activeSession(): ?SmartEventSession
    {
        $manual = data_get($this->settings, 'active_session_id');

        return ($manual ? $this->sessions()->find($manual) : null)
            ?? $this->sessions()->where('opens_at', '<=', now())->where('closes_at', '>=', now())->orderByDesc('opens_at')->first();
    }

    public function displays(): HasMany { return $this->hasMany(SmartEventDisplay::class, 'event_id'); }

    /** Boleh mencatat presensi: petugas presensi maupun pengelola peserta. */
    public function allowsScanning(User $user): bool
    {
        return $this->allows($user, 'attendance.scan') || $this->allows($user, 'participants.manage');
    }

    public function allows(User $user, string $permission): bool
    {
        if ($user->role === 'super_admin') return true;

        return $this->memberships()->where('user_id', $user->id)->where('is_active', true)
            ->whereJsonContains('permissions', $permission)->exists();
    }
}
