<?php

namespace App\Services;

use App\Models\BpppmnuEvent;
use App\Models\BpppmnuEventSession;
use Illuminate\Support\Facades\DB;

class BpppmnuReportService
{
    public function invitations(?BpppmnuEventSession $session = null)
    {
        return DB::table('bpppmnu_event_invitations as i')
            ->join('bpppmnu_events as e', 'e.id', '=', 'i.event_id')
            ->leftJoin('bpppmnu_event_attendances as a', function ($join) use ($session) {
                $join->on('a.event_id', '=', 'i.event_id')->on('a.user_id', '=', 'i.user_id');
                if ($session) {
                    $join->where('a.session_id', '=', $session->id);
                }
            });
    }

    /**
     * Rekap kehadiran. Untuk event bersesi, $session menentukan sesi yang
     * direkap; event tanpa sesi memakai jendela presensi tunggal.
     */
    public function recap(BpppmnuEvent $event, ?BpppmnuEventSession $session = null): array
    {
        $closeAt = $session?->attendance_close_at ?? $event->attendance_close_at;
        $rows = $this->invitations($session)->join('users as u', 'u.id', '=', 'i.user_id')
            ->where('i.event_id', $event->id)->orderBy('u.name')
            ->get(['u.name', 'u.nuist_id', 'u.ketugasan as jabatan', 'a.attended_at']);
        foreach ($rows as $row) {
            $row->status = $row->attended_at ? 'Hadir' : ($event->status === 'cancelled' ? 'Dibatalkan' : ($event->status === 'published' && now()->gt($closeAt) ? 'Tidak Hadir' : 'Belum Presensi'));
        }
        $total = $rows->count();
        $present = $rows->whereNotNull('attended_at')->count();

        $guestRows = $event->guestInvitations()->orderBy('name')->get()->map(function ($invitation) use ($event, $session, $closeAt) {
            $attendance = $invitation->attendance()->when($session, fn ($q) => $q->where('session_id', $session->id))->first();

            return (object) [
                'name' => $invitation->name,
                'nuist_id' => null,
                'jabatan' => $invitation->organization,
                'status' => $attendance ? 'Hadir' : ($event->status === 'cancelled' ? 'Dibatalkan' : ($event->status === 'published' && now()->gt($closeAt) ? 'Tidak Hadir' : 'Belum Presensi')),
                'attended_at' => $attendance?->attended_at,
                'participant_type' => 'Tamu',
            ];
        });
        // Preserve old guest attendance records created before guest invitations
        // became mandatory, so historical recap data is never hidden.
        $legacyGuestRows = $event->guestAttendances()->whereNull('guest_invitation_id')->when($session, fn ($q) => $q->where('session_id', $session->id))->orderBy('guest_name')->get()->map(fn ($attendance) => (object) [
            'name' => $attendance->guest_name,
            'nuist_id' => null,
            'jabatan' => $attendance->guest_organization,
            'status' => 'Hadir',
            'attended_at' => $attendance->attended_at,
            'participant_type' => 'Tamu',
        ]);
        $guestRows = $guestRows->concat($legacyGuestRows);
        foreach ($rows as $row) {
            $row->participant_type = 'Terdaftar';
        }

        return [
            'rows' => $rows->concat($guestRows),
            'total' => $total,
            'present' => $present,
            'remaining' => ($total - $present) + $guestRows->whereNull('attended_at')->count(),
            'percentage' => $total ? round($present / $total * 100, 1) : 0,
            'guests' => $guestRows->whereNotNull('attended_at')->count(),
            'guest_invited' => $event->guestInvitations()->count(),
            'total_present' => $present + $guestRows->whereNotNull('attended_at')->count(),
        ];
    }
}
