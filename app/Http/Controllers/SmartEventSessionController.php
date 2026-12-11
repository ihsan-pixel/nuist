<?php

namespace App\Http\Controllers;

use App\Models\SmartEvent;
use App\Models\SmartEventActivity;
use App\Models\SmartEventSession;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/** Sesi presensi sebuah event: jadwal, buka manual, dan rekap kehadiran per sesi. */
class SmartEventSessionController extends Controller
{
    public function index(Request $request, SmartEvent $event)
    {
        $this->ensure($request, $event);

        return view('smart-event.sessions.index', [
            'event' => $event,
            'sessions' => $event->sessions()->withCount('attendances')->orderBy('opens_at')->get(),
            'active' => $event->activeSession(),
            'manual' => (bool) data_get($event->settings, 'active_session_id'),
            'total' => $event->participants()->count(),
            'timezone' => $event->timezone ?: config('app.timezone'),
        ]);
    }

    public function store(Request $request, SmartEvent $event)
    {
        $this->ensure($request, $event);
        $session = $event->sessions()->create($this->validated($request, $event));
        $this->log($event, 'session.created', $session);

        return back()->with('success', 'Sesi "'.$session->name.'" ditambahkan.');
    }

    public function update(Request $request, SmartEvent $event, SmartEventSession $session)
    {
        $this->ensure($request, $event, $session);
        $session->update($this->validated($request, $event));
        $this->log($event, 'session.updated', $session);

        return back()->with('success', 'Sesi "'.$session->name.'" disimpan.');
    }

    public function destroy(Request $request, SmartEvent $event, SmartEventSession $session)
    {
        $this->ensure($request, $event, $session);
        if ($session->attendances()->exists()) {
            return back()->withErrors(['session' => 'Sesi yang sudah memiliki presensi tidak bisa dihapus.']);
        }
        $this->log($event, 'session.deleted', $session);
        if ((int) data_get($event->settings, 'active_session_id') === $session->id) {
            $this->setActive($event, null);
        }
        $session->delete();

        return back()->with('success', 'Sesi dihapus.');
    }

    /** Pakai sesi ini sekarang, mengabaikan jadwal. */
    public function activate(Request $request, SmartEvent $event, SmartEventSession $session)
    {
        $this->ensure($request, $event, $session);
        $this->setActive($event, $session->id);
        $this->log($event, 'session.activated', $session);

        return back()->with('success', 'Presensi sekarang masuk ke sesi "'.$session->name.'".');
    }

    public function automatic(Request $request, SmartEvent $event)
    {
        $this->ensure($request, $event);
        $this->setActive($event, null);

        return back()->with('success', 'Sesi kembali mengikuti jadwal.');
    }

    /** Rekap: satu baris per peserta, satu kolom per sesi berisi waktu presensinya. */
    public function export(Request $request, SmartEvent $event)
    {
        $this->ensure($request, $event);
        $timezone = $event->timezone ?: config('app.timezone');
        $sessions = $event->sessions()->with('attendances')->orderBy('opens_at')->get();
        $times = $sessions->map(fn ($session) => $session->attendances->keyBy('participant_id'));
        $participants = $event->participants()->orderBy('participant_number')->get();

        return response()->streamDownload(function () use ($sessions, $times, $participants, $timezone) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // Agar Excel membaca huruf dengan benar.
            // Cegah isi sel dijalankan sebagai rumus oleh Excel.
            $safe = fn (array $row) => array_map(fn ($value) => preg_match('/^[=+\-@]/', (string) $value) ? "'".$value : $value, $row);
            $headings = $sessions->map(fn ($s) => $s->name.' ('.$s->opens_at->copy()->setTimezone($timezone)->format('d/m').')')->all();
            fputcsv($out, $safe(['Nomor', 'Nama', 'Instansi', 'Jabatan', ...$headings, 'Jumlah hadir']));
            foreach ($participants as $participant) {
                $cells = $times->map(fn ($attended) => $attended->get($participant->id)?->attended_at->copy()->setTimezone($timezone)->format('d/m/Y H:i') ?? '-')->all();
                $count = $times->filter(fn ($attended) => $attended->has($participant->id))->count();
                fputcsv($out, $safe([$participant->participant_number, $participant->full_name, $participant->organization, $participant->position, ...$cells, $count]));
            }
            fclose($out);
        }, $event->slug.'-rekap-sesi.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function validated(Request $request, SmartEvent $event): array
    {
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'date' => 'required|date_format:Y-m-d',
            'opens' => 'required|date_format:H:i',
            'closes' => 'required|date_format:H:i|after:opens',
        ], ['closes.after' => 'Jam tutup harus setelah jam buka.'], ['name' => 'nama sesi', 'date' => 'tanggal', 'opens' => 'jam buka', 'closes' => 'jam tutup']);

        // Jam diisi menurut zona waktu event, disimpan menurut zona waktu aplikasi.
        $at = fn (string $time) => Carbon::parse($data['date'].' '.$time, $event->timezone ?: config('app.timezone'))->setTimezone(config('app.timezone'));

        return ['name' => $data['name'], 'opens_at' => $at($data['opens']), 'closes_at' => $at($data['closes'])];
    }

    private function setActive(SmartEvent $event, ?int $sessionId): void
    {
        $event->update(['settings' => array_merge($event->settings ?: [], ['active_session_id' => $sessionId])]);
    }

    private function log(SmartEvent $event, string $action, SmartEventSession $session): void
    {
        SmartEventActivity::create(['event_id' => $event->id, 'user_id' => auth()->id(), 'action' => $action, 'subject_type' => SmartEvent::class, 'subject_id' => $event->id, 'metadata' => ['session_id' => $session->id, 'name' => $session->name]]);
    }

    private function ensure(Request $request, SmartEvent $event, ?SmartEventSession $session = null): void
    {
        abort_unless($event->allows($request->user(), 'event.manage'), 403);
        abort_if($session && $session->event_id !== $event->id, 404);
    }
}
