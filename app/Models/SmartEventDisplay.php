<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SmartEventDisplay extends Model
{
    public const AUDIENCES = ['vip' => 'VIP', 'regular' => 'Peserta'];
    public const SCAN_MODES = ['off' => 'Tanpa scan', 'usb' => 'Scanner USB', 'camera' => 'Kamera'];

    protected $table = 'smart_event_displays';

    protected $fillable = ['event_id', 'name', 'location', 'display_identifier', 'access_token_hash', 'mode', 'is_active', 'is_audio_leader', 'is_muted', 'volume', 'last_seen_at', 'settings'];

    protected $casts = ['is_active' => 'boolean', 'is_audio_leader' => 'boolean', 'is_muted' => 'boolean', 'last_seen_at' => 'datetime', 'settings' => 'array'];

    /** Jenis tamu yang ditampilkan layar ini. Tanpa pengaturan: semuanya. */
    public function audience(): array
    {
        return data_get($this->settings, 'audience') ?: array_keys(self::AUDIENCES);
    }

    public function audienceLabel(): string
    {
        return implode(' + ', array_intersect_key(self::AUDIENCES, array_flip($this->audience())));
    }

    public function shows(SmartEventParticipant $participant): bool
    {
        return in_array($participant->is_vip ? 'vip' : 'regular', $this->audience(), true);
    }

    /** Cara memindai kartu langsung di layar ini. */
    public function scanMode(): string
    {
        return data_get($this->settings, 'scan') ?: 'off';
    }

    public function showsAttendanceList(): bool
    {
        return (bool) data_get($this->settings, 'list', false);
    }

    /** Nilai is_vip yang boleh tampil di layar ini. */
    public function vipFlags(): array
    {
        return array_map(fn ($audience) => $audience === 'vip', $this->audience());
    }
}
