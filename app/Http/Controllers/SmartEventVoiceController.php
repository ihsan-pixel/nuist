<?php

namespace App\Http\Controllers;

use App\Models\SmartEvent;
use App\Models\SmartEventParticipant;
use App\Services\SmartEventVoiceService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SmartEventVoiceController extends Controller
{
    private const AUDIO_RULES = ['file', 'mimes:mp3,mpga', 'max:2048'];

    public function __construct(private SmartEventVoiceService $voice) {}

    public function index(Request $request, SmartEvent $event)
    {
        $this->authorizeVoice($request, $event);
        $participants = $event->participants()->orderBy('participant_number');
        if ($request->filled('q')) {
            $term = '%'.$request->string('q').'%';
            $participants->where(fn ($q) => $q->where('full_name', 'like', $term)->orWhere('participant_number', 'like', $term));
        }

        return view('smart-event.voice.index', [
            'event' => $event,
            'participants' => $participants->paginate(30)->withQueryString(),
            'phrases' => SmartEventVoiceService::PHRASES,
            'withoutAudio' => $event->participants()->whereNull('name_audio_path')->count(),
        ]);
    }

    public function phrase(Request $request, SmartEvent $event, string $kind)
    {
        $this->authorizeVoice($request, $event);
        abort_unless(array_key_exists($kind, SmartEventVoiceService::PHRASES), 404);
        $request->validate(['audio' => [Rule::requiredIf(! $request->boolean('remove')), ...self::AUDIO_RULES]]);
        $this->voice->savePhrase($event, $kind, $request->boolean('remove') ? null : $request->file('audio'));

        return back()->with('success', 'Suara kalimat pembuka disimpan.');
    }

    public function participant(Request $request, SmartEvent $event, SmartEventParticipant $participant)
    {
        $this->authorizeVoice($request, $event);
        abort_unless($participant->event_id === $event->id, 404);
        $request->validate(['audio' => [Rule::requiredIf(! $request->boolean('remove')), ...self::AUDIO_RULES]]);
        $this->voice->saveName($event, $participant, $request->boolean('remove') ? null : $request->file('audio'));

        return back()->with('success', 'Rekaman nama '.$participant->full_name.' disimpan.');
    }

    /** Satu file per permintaan, agar ratusan file tidak terbentur batas unggah PHP. */
    public function bulk(Request $request, SmartEvent $event)
    {
        $this->authorizeVoice($request, $event);
        $request->validate(['audio' => ['required', ...self::AUDIO_RULES]]);
        $file = $request->file('audio');
        $participant = $this->voice->findByFileName($event, $file->getClientOriginalName());
        if (! $participant) {
            return response()->json(['message' => 'Tidak ada peserta dengan nomor sesuai nama file.'], 422);
        }
        $this->voice->saveName($event, $participant, $file);

        return response()->json(['name' => $participant->full_name]);
    }

    public function texts(Request $request, SmartEvent $event)
    {
        $this->authorizeVoice($request, $event);
        $rows = $event->participants()->orderBy('participant_number')->get()->map(fn ($p) => [$p->participant_number.'.mp3', $p->called_name]);

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['nama_file', 'teks_untuk_dibacakan']);
            foreach ($rows as $row) {
                // Cegah isi sel dijalankan sebagai rumus oleh Excel.
                fputcsv($out, array_map(fn ($value) => preg_match('/^[=+\-@]/', (string) $value) ? "'".$value : $value, $row));
            }
            fclose($out);
        }, $event->slug.'-teks-suara.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function authorizeVoice(Request $request, SmartEvent $event): void
    {
        abort_unless($event->allows($request->user(), 'participants.manage'), 403);
    }
}
