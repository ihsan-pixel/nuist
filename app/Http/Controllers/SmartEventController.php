<?php

namespace App\Http\Controllers;

use App\Models\SmartEvent;
use App\Models\SmartEventActivity;
use App\Models\SmartEventCard;
use App\Models\SmartEventCategory;
use App\Models\SmartEventParticipant;
use App\Models\SmartEventMembership;
use App\Models\User;
use App\Models\SmartEventRegistration;
use App\Models\SmartEventSessionAttendance;
use App\Models\SmartEventImportReport;
use App\Models\SmartEventWelcomeJob;
use App\Models\SmartEventVipNotification;
use App\Services\LogoQrService;
use App\Services\SmartEventParticipantNumberService;
use App\Services\SmartEventQrExcelService;
use App\Services\SmartEventRegistrationService;
use App\Services\SmartEventWelcomeQueueService;
use App\Models\SmartEventDisplay;
use App\Exports\SmartEventParticipantTemplateExport;
use App\Exports\SmartEventParticipantsExport;
use App\Exports\SmartEventCanvaExport;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Facades\Excel;

class SmartEventController extends Controller
{
    private const PERMISSION_ADMIN = 'event.manage';
    private const PERMISSION_PARTICIPANTS = 'participants.manage';

    public function dashboard(Request $request)
    {
        $events = $this->visibleEvents($request)->where('status', '!=', 'archived')->withCount(['participants', 'categories', 'cards'])->orderByDesc('start_at')->get();
        $active = $events->first(fn ($event) => in_array($event->status, ['published', 'ongoing'], true));

        return view('smart-event.dashboard', compact('events', 'active'));
    }

    public function index(Request $request)
    {
        $query = $this->visibleEvents($request)->withCount(['participants', 'cards']);
        // Event yang dihapus (arsip) hanya tampil bila dipilih.
        $request->filled('status') ? $query->where('status', $request->string('status')) : $query->where('status', '!=', 'archived');
        if ($request->filled('q')) $query->where(function ($q) use ($request) { $q->where('name', 'like', '%'.$request->string('q').'%')->orWhere('organizer', 'like', '%'.$request->string('q').'%'); });

        return view('smart-event.events.index', ['events' => $query->orderByDesc('start_at')->paginate(15)->withQueryString(), 'archivedCount' => $this->visibleEvents($request)->where('status', 'archived')->count()]);
    }

    public function create(Request $request) { abort_unless($request->user()->role === 'super_admin', 403); return view('smart-event.events.form', ['event' => new SmartEvent]); }

    public function store(Request $request)
    {
        abort_unless($request->user()->role === 'super_admin', 403);
        $event = $this->saveEvent($request, new SmartEvent);
        return redirect()->route('smart-event.events.show', $event)->with('success', 'Event berhasil dibuat sebagai draft.');
    }

    public function show(Request $request, SmartEvent $event)
    {
        $this->ensure($request, $event, self::PERMISSION_ADMIN);
        $event->loadCount(['participants', 'categories', 'cards']);
        $recent = $event->activities()->with('user')->latest()->limit(8)->get();
        return view('smart-event.events.show', compact('event', 'recent'));
    }

    public function edit(Request $request, SmartEvent $event)
    {
        $this->ensure($request, $event, self::PERMISSION_ADMIN);
        return view('smart-event.events.form', compact('event'));
    }

    public function update(Request $request, SmartEvent $event)
    {
        $this->ensure($request, $event, self::PERMISSION_ADMIN);
        $event = $this->saveEvent($request, $event);
        return redirect()->route('smart-event.events.show', $event)->with('success', 'Pengaturan event berhasil disimpan.');
    }

    public function status(Request $request, SmartEvent $event, string $status)
    {
        $this->ensure($request, $event, self::PERMISSION_ADMIN);
        abort_unless(in_array($status, ['published', 'ongoing', 'completed', 'archived'], true), 404);
        abort_if($event->status === 'archived', 422, 'Event yang sudah diarsipkan tidak dapat diubah.');
        if ($status === 'archived') $this->archive($event); else $event->update(['status' => $status]);
        $this->log($event, 'event.status_changed', ['from' => $event->getOriginal('status'), 'to' => $status]);
        return back()->with('success', 'Status event diperbarui.');
    }

    /** "Hapus" event: dipindahkan ke arsip, seluruh datanya tetap tersimpan. */
    public function destroy(Request $request, SmartEvent $event)
    {
        abort_unless($request->user()->role === 'super_admin', 403);
        if ($event->status !== 'archived') {
            $this->archive($event);
            $this->log($event, 'event.archived');
        }

        return redirect()->route('smart-event.events.index')->with('success', 'Event "'.$event->name.'" dihapus dari daftar aktif. Datanya tersimpan di Arsip.');
    }

    public function restore(Request $request, SmartEvent $event)
    {
        abort_unless($request->user()->role === 'super_admin', 403);
        abort_unless($event->status === 'archived', 422, 'Event ini tidak berada di arsip.');
        $settings = $event->settings ?: [];
        $status = $settings['archived_from'] ?? 'draft';
        unset($settings['archived_from']);
        $event->update(['status' => $status, 'settings' => $settings]);
        $this->log($event, 'event.restored', ['to' => $status]);

        return redirect()->route('smart-event.events.show', $event)->with('success', 'Event dipulihkan dari arsip.');
    }

    public function participants(Request $request, SmartEvent $event)
    {
        $this->ensure($request, $event, self::PERMISSION_PARTICIPANTS);
        $query = $event->participants()->with(['category', 'card']);
        if ($request->input('category_id') === 'none') $query->whereNull('category_id');
        elseif ($request->filled('category_id')) $query->where('category_id', $request->input('category_id'));
        foreach (['organization', 'is_vip'] as $filter) if ($request->filled($filter)) $query->where($filter, $request->input($filter));
        if ($request->filled('q')) $query->where(function ($q) use ($request) { $term = '%'.$request->string('q').'%'; $q->where('full_name', 'like', $term)->orWhere('participant_number', 'like', $term)->orWhere('organization', 'like', $term); });
        if ($request->filled('card_status')) $query->whereHas('card', fn ($q) => $q->where('status', $request->input('card_status')));
        return view('smart-event.participants.index', ['event' => $event, 'participants' => $query->orderBy('participant_number')->paginate(25)->withQueryString(), 'categories' => $event->categories()->withCount('participants')->orderBy('sort_order')->orderBy('name')->get(), 'totalParticipants' => $event->participants()->count(), 'uncategorized' => $event->participants()->whereNull('category_id')->count()]);
    }

    public function participantCreate(Request $request, SmartEvent $event)
    {
        $this->ensure($request, $event, self::PERMISSION_PARTICIPANTS);
        return view('smart-event.participants.form', ['event' => $event, 'participant' => new SmartEventParticipant, 'categories' => $event->categories()->orderBy('name')->get()]);
    }

    public function participantStore(Request $request, SmartEvent $event)
    {
        $this->ensure($request, $event, self::PERMISSION_PARTICIPANTS);
        $participant = $this->saveParticipant($request, $event, new SmartEventParticipant);
        return redirect()->route('smart-event.participants.index', $event)->with('success', trim('Peserta berhasil ditambahkan. '.session('number_note')));
    }

    public function participantEdit(Request $request, SmartEvent $event, SmartEventParticipant $participant)
    {
        $this->ensureParticipant($request, $event, $participant);
        return view('smart-event.participants.form', ['event' => $event, 'participant' => $participant, 'categories' => $event->categories()->orderBy('name')->get()]);
    }

    public function participantUpdate(Request $request, SmartEvent $event, SmartEventParticipant $participant)
    {
        $this->ensureParticipant($request, $event, $participant);
        $this->saveParticipant($request, $event, $participant);
        return redirect()->route('smart-event.participants.index', $event)->with('success', trim('Data peserta diperbarui. '.session('number_note')));
    }

    public function participantRenumber(Request $request, SmartEvent $event, SmartEventParticipantNumberService $numbers)
    {
        $this->ensure($request, $event, self::PERMISSION_ADMIN);
        $count = $numbers->renumber($event);
        $this->log($event, 'participants.renumbered', ['count' => $count]);
        return back()->with('success', "{$count} nomor peserta disusun ulang sesuai kategori.");
    }

    public function participantDestroy(Request $request, SmartEvent $event, SmartEventParticipant $participant)
    {
        $this->ensureParticipant($request, $event, $participant);
        // Kartu, registrasi, presensi sesi, antrean sambutan, dan data VIP ikut terhapus lewat cascade database.
        $metadata = ['participant_id' => $participant->id, 'participant_number' => $participant->participant_number, 'full_name' => $participant->full_name];
        DB::transaction(function () use ($event, $participant, $metadata) {
            $participant->delete();
            $this->log($event, 'participant.deleted', $metadata);
        });
        return back()->with('success', 'Peserta "'.$metadata['full_name'].'" berhasil dihapus.');
    }

    public function categories(Request $request, SmartEvent $event)
    {
        $this->ensure($request, $event, self::PERMISSION_ADMIN);
        return view('smart-event.categories.index', ['event' => $event, 'categories' => $event->categories()->withCount('participants')->orderBy('sort_order')->orderBy('name')->get()]);
    }

    public function access(Request $request, SmartEvent $event)
    {
        $this->ensure($request, $event, self::PERMISSION_ADMIN);
        return view('smart-event.access.index', ['event' => $event, 'memberships' => $event->memberships()->with('user')->where('is_active', true)->orderBy('role')->get(), 'users' => User::where('is_active', true)->orderBy('name')->limit(500)->get(), 'roles' => ['event_admin', 'registration', 'attendance', 'consumption', 'protocol', 'doorprize', 'display', 'viewer']]);
    }

    public function accessStore(Request $request, SmartEvent $event)
    {
        $this->ensure($request, $event, self::PERMISSION_ADMIN);
        $data = $request->validate(['user_id' => ['required', 'integer', Rule::exists('users', 'id')->where('is_active', true)], 'role' => ['required', Rule::in(['event_admin', 'registration', 'attendance', 'consumption', 'protocol', 'doorprize', 'display', 'viewer'])]]);
        abort_if($data['role'] === 'event_admin' && $request->user()->role !== 'super_admin', 403);
        $permissions = match ($data['role']) { 'event_admin' => ['event.manage', 'participants.manage', 'access.manage'], 'registration' => ['participants.manage'], 'attendance' => ['attendance.scan'], 'consumption' => ['consumption.scan'], 'protocol' => ['protocol.manage'], 'doorprize' => ['doorprize.manage'], 'display' => ['display.manage'], default => ['dashboard.view'] };
        SmartEventMembership::updateOrCreate(['event_id' => $event->id, 'user_id' => $data['user_id'], 'role' => $data['role']], ['permissions' => $permissions, 'is_active' => true]);
        $this->log($event, 'access.granted', ['user_id' => $data['user_id'], 'role' => $data['role']]); return back()->with('success', 'Akses event diberikan.');
    }

    public function accessRevoke(Request $request, SmartEvent $event, SmartEventMembership $membership)
    {
        $this->ensure($request, $event, self::PERMISSION_ADMIN); abort_unless($membership->event_id === $event->id, 404); $membership->update(['is_active' => false]); $this->log($event, 'access.revoked', ['user_id' => $membership->user_id, 'role' => $membership->role]); return back()->with('success', 'Akses event dicabut.');
    }

    public function categoryStore(Request $request, SmartEvent $event)
    {
        $this->ensure($request, $event, self::PERMISSION_ADMIN);
        $data = $request->validate(['name' => ['required', 'string', 'max:120', Rule::unique('smart_event_categories')->where('event_id', $event->id)], 'sort_order' => 'nullable|integer|min:0|max:999']);
        $event->categories()->create(['name' => trim($data['name']), 'sort_order' => $data['sort_order'] ?? 0]);
        $this->log($event, 'category.created');
        return back()->with('success', 'Kategori berhasil ditambahkan.');
    }

    public function categoryDestroy(Request $request, SmartEvent $event, SmartEventCategory $category)
    {
        $this->ensure($request, $event, self::PERMISSION_ADMIN); abort_unless($category->event_id === $event->id, 404); abort_if($category->participants()->exists(), 422, 'Kategori yang masih dipakai peserta tidak dapat dihapus.');
        $category->delete(); $this->log($event, 'category.deleted'); return back()->with('success', 'Kategori dihapus.');
    }

    public function importPreview(Request $request, SmartEvent $event)
    {
        $this->ensure($request, $event, self::PERMISSION_PARTICIPANTS);
        $request->validate(['file' => 'required|file|mimes:xlsx,xls,csv|max:5120']);
        $rows = Excel::toCollection(null, $request->file('file'))->first()->take(5000);
        $headers = collect($rows->first() ?? [])->map(fn ($v) => Str::of((string) $v)->lower()->replace([' ', '-', '.'], '_')->toString())->all();
        $required = ['full_name', 'organization', 'position', 'category', 'greeting_name', 'group_name', 'is_vip'];
        $missing = array_diff(['full_name'], $headers);
        if ($missing) return back()->withErrors(['file' => 'Kolom wajib tidak ditemukan: full_name.']);
        $preview = $rows->skip(1)->values()->map(function ($row, $index) use ($headers, $required) {
            $data = []; foreach ($headers as $i => $header) $data[$header] = trim((string) ($row[$i] ?? ''));
            $data += array_fill_keys($required, ''); $data['_row'] = $index + 2; $data['_error'] = $data['full_name'] === '' ? 'Nama wajib diisi.' : null; return $data;
        })->values();
        $request->session()->put('smart_event_import.'.$event->id, $preview->all());
        return view('smart-event.participants.import-preview', compact('event', 'preview'));
    }

    public function importConfirm(Request $request, SmartEvent $event)
    {
        $this->ensure($request, $event, self::PERMISSION_PARTICIPANTS);
        $rows = collect($request->session()->pull('smart_event_import.'.$event->id, [])); abort_if($rows->isEmpty(), 422, 'Preview import sudah kedaluwarsa.');
        $created = $duplicates = $invalid = 0; $errors = [];
        DB::transaction(function () use ($rows, $event, &$created, &$duplicates, &$invalid, &$errors) {
            $numbers = app(SmartEventParticipantNumberService::class);
            foreach ($rows as $row) {
                $name = trim((string) ($row['full_name'] ?? '')); if ($name === '') { $invalid++; $errors[] = ['row' => $row['_row'] ?? null, 'message' => 'Nama wajib diisi.']; continue; }
                $duplicate = $event->participants()->whereRaw('LOWER(full_name) = ?', [mb_strtolower($name)])->where(fn ($q) => ($row['organization'] ?? '') !== '' ? $q->where('organization', $row['organization']) : $q->whereNull('organization')->orWhere('organization', ''))->exists();
                if ($duplicate) { $duplicates++; continue; }
                $category = ! empty($row['category']) ? $event->categories()->firstOrCreate(['name' => trim($row['category'])]) : null;
                $event->participants()->create(['participant_number' => $numbers->next($event, $category), 'full_name' => $name, 'greeting_name' => $row['greeting_name'] ?: null, 'organization' => $row['organization'] ?: null, 'position' => $row['position'] ?: null, 'category_id' => $category?->id, 'group_name' => $row['group_name'] ?: null, 'is_vip' => in_array(mb_strtolower((string) ($row['is_vip'] ?? '')), ['1', 'true', 'yes', 'ya', 'vip'], true)]);
                $created++;
            }
        });
        $this->log($event, 'participants.imported', compact('created', 'duplicates', 'invalid'));
        $report = SmartEventImportReport::create(['event_id' => $event->id, 'user_id' => $request->user()->id, 'total_rows' => $rows->count(), 'created_rows' => $created, 'duplicate_rows' => $duplicates, 'invalid_rows' => $invalid, 'errors' => $errors]);
        return redirect()->route('smart-event.participants.index', $event)->with('success', "Import selesai: {$created} ditambahkan, {$duplicates} duplikat dilewati, {$invalid} baris invalid.")->with('import_report_id', $report->id);
    }

    public function importReport(Request $request, SmartEvent $event, SmartEventImportReport $report)
    {
        $this->ensure($request, $event, self::PERMISSION_PARTICIPANTS); abort_unless($report->event_id === $event->id, 404); return response()->json($report->only(['id', 'filename', 'total_rows', 'created_rows', 'duplicate_rows', 'invalid_rows', 'errors', 'created_at']));
    }

    public function template(Request $request, SmartEvent $event)
    {
        $this->ensure($request, $event, self::PERMISSION_PARTICIPANTS);
        return Excel::download(new SmartEventParticipantTemplateExport, 'smart-event-participants-template.xlsx');
    }

    public function templateCsv(Request $request, SmartEvent $event)
    {
        $this->ensure($request, $event, self::PERMISSION_PARTICIPANTS);
        return response("full_name,organization,position,category,greeting_name,group_name,is_vip\nNama Peserta,Instansi,Jabatan,Peserta,,Kelompok,0\n", 200, ['Content-Type' => 'text/csv; charset=UTF-8', 'Content-Disposition' => 'attachment; filename="smart-event-participants-template.csv"']);
    }

    public function exportParticipants(Request $request, SmartEvent $event)
    {
        $this->ensure($request, $event, self::PERMISSION_PARTICIPANTS);
        $rows = $event->participants()->with('category', 'card')->orderBy('full_name')->get();
        if ($request->boolean('xlsx')) return Excel::download(new SmartEventParticipantsExport($rows), 'smart-event-participants.xlsx');
        $stream = fopen('php://temp', 'r+'); fputcsv($stream, ['participant_number', 'full_name', 'greeting_name', 'organization', 'position', 'category', 'group_name', 'is_vip', 'status', 'card_status']);
        foreach ($rows as $p) fputcsv($stream, [$this->csv($p->participant_number), $this->csv($p->full_name), $this->csv($p->greeting_name), $this->csv($p->organization), $this->csv($p->position), $this->csv($p->category?->name), $this->csv($p->group_name), $p->is_vip ? '1' : '0', $p->status, $p->card?->status ?? 'not_generated']);
        rewind($stream); $content = stream_get_contents($stream); fclose($stream);
        return response($content, 200, ['Content-Type' => 'text/csv; charset=UTF-8', 'Content-Disposition' => 'attachment; filename="smart-event-participants.csv"']);
    }

    public function exportCanva(Request $request, SmartEvent $event)
    {
        $this->ensure($request, $event, self::PERMISSION_PARTICIPANTS); $rows = $event->participants()->with('category', 'card')->orderBy('full_name')->get();
        if ($request->boolean('xlsx')) return Excel::download(new SmartEventCanvaExport($rows), $event->slug.'-canva.xlsx');
        $stream = fopen('php://temp', 'r+'); fputcsv($stream, ['participant_number','full_name','greeting_name','organization','position','category','is_vip','card_number','qr_filename']); foreach ($rows as $p) fputcsv($stream, SmartEventCanvaExport::row($p)); rewind($stream); $content = stream_get_contents($stream); fclose($stream); return response($content, 200, ['Content-Type' => 'text/csv', 'Content-Disposition' => 'attachment; filename="'.$event->slug.'-canva.csv"']);
    }

    public function generateCards(Request $request, SmartEvent $event)
    {
        $this->ensure($request, $event, self::PERMISSION_PARTICIPANTS);
        $created = 0; DB::transaction(function () use ($event, &$created) { foreach ($event->participants()->whereDoesntHave('card')->where('is_active', true)->lockForUpdate()->get() as $participant) { $raw = bin2hex(random_bytes(32)); $event->cards()->create(['participant_id' => $participant->id, 'card_number' => $participant->participant_number, 'token_hash' => hash('sha256', $raw), 'raw_token' => $raw]); $created++; } });
        $this->log($event, 'cards.generated', ['count' => $created]); return back()->with('success', "{$created} kartu berhasil dibuat.");
    }

    public function cardStatus(Request $request, SmartEvent $event, SmartEventCard $card, string $status)
    {
        $this->ensure($request, $event, self::PERMISSION_PARTICIPANTS); abort_unless($card->event_id === $event->id, 404); abort_unless(in_array($status, ['printed', 'distributed'], true), 404); abort_if($card->status === 'revoked', 422, 'Kartu sudah dicabut.');
        $card->update([$status === 'printed' ? 'printed_at' : 'distributed_at' => now(), 'status' => $status]); $this->log($event, 'card.'.$status, ['card_id' => $card->id]); return back()->with('success', 'Status kartu diperbarui.');
    }

    public function cardUndistribute(Request $request, SmartEvent $event, SmartEventCard $card)
    {
        $this->ensure($request, $event, self::PERMISSION_PARTICIPANTS); abort_unless($card->event_id === $event->id, 404); abort_unless($card->status === 'distributed', 422, 'Kartu ini belum ditandai dibagikan.');
        DB::transaction(function () use ($event, $card) {
            $card->update(['status' => $card->printed_at ? 'printed' : 'generated', 'distributed_at' => null]);
            // Kehadiran tetap tercatat; hanya tanda "dibagikan" yang dibatalkan.
            $event->registrations()->where('card_id', $card->id)->whereNotNull('distributed_at')->update(['status' => 'registered', 'distributed_at' => null]);
            $this->log($event, 'card.undistributed', ['card_id' => $card->id]);
        });
        return back()->with('success', 'Status "dibagikan" dibatalkan.');
    }

    public function cardRevoke(Request $request, SmartEvent $event, SmartEventCard $card)
    {
        $this->ensure($request, $event, self::PERMISSION_PARTICIPANTS); abort_unless($card->event_id === $event->id, 404); $card->update(['status' => 'revoked', 'revoked_at' => now()]); $this->log($event, 'card.revoked', ['card_id' => $card->id]); return back()->with('success', 'Token kartu dicabut.');
    }

    public function cardReplace(Request $request, SmartEvent $event, SmartEventCard $card)
    {
        $this->ensure($request, $event, self::PERMISSION_PARTICIPANTS); abort_unless($card->event_id === $event->id, 404);
        $replacement = DB::transaction(function () use ($event, $card) { $card->update(['status' => 'revoked', 'revoked_at' => now()]); $raw = bin2hex(random_bytes(32)); $replacement = $event->cards()->create(['participant_id' => $card->participant_id, 'card_number' => $card->card_number.'-R'.($event->cards()->where('participant_id', $card->participant_id)->count()), 'token_hash' => hash('sha256', $raw), 'raw_token' => $raw]); $card->update(['replaced_by_id' => $replacement->id]); return $replacement; });
        $this->log($event, 'card.replaced', ['old_card_id' => $card->id, 'new_card_id' => $replacement->id]); return back()->with('success', 'Kartu baru diterbitkan; token lama tidak berlaku.');
    }

    public function qr(Request $request, SmartEvent $event, SmartEventCard $card)
    {
        $this->ensure($request, $event, self::PERMISSION_PARTICIPANTS); abort_unless($card->event_id === $event->id && $card->status !== 'revoked', 404);
        return response($this->qrSvg($event, $card), 200, ['Content-Type' => 'image/svg+xml', 'Cache-Control' => 'private, no-store']);
    }

    public function cardCheck(Request $request, SmartEvent $event)
    {
        $this->ensure($request, $event, self::PERMISSION_PARTICIPANTS);
        return view('smart-event.cards.check', compact('event'));
    }

    /** Tes QR: hanya membaca data, tidak mencatat kehadiran. */
    public function cardCheckLookup(Request $request, SmartEvent $event)
    {
        $this->ensure($request, $event, self::PERMISSION_PARTICIPANTS);
        $token = (string) $request->input('token');
        $card = $token === '' ? null : $event->cards()->with('participant.category')->where('token_hash', hash('sha256', $token))->first();
        if (! $card) return response()->json(['message' => 'QR tidak dikenali di event ini.'], 404);
        $participant = $card->participant;
        return response()->json(['name' => $participant->full_name, 'number' => $card->card_number, 'category' => $participant->category?->name, 'organization' => $participant->organization, 'position' => $participant->position, 'revoked' => $card->status === 'revoked']);
    }

    public function cardQrExcel(Request $request, SmartEvent $event, SmartEventQrExcelService $excel)
    {
        $this->ensure($request, $event, self::PERMISSION_PARTICIPANTS);
        $cards = $event->cards()->with('participant.category')->where('status', '!=', 'revoked')->orderBy('card_number')->get();
        abort_if($cards->isEmpty(), 422, 'Belum ada kartu. Klik "Generate kartu yang belum ada" terlebih dahulu.');
        $file = $excel->build($event, $cards, fn (SmartEventCard $card) => $this->qrPayload($event, $card));
        return response()->download($file, Str::slug($event->name).'-qr.xlsx')->deleteFileAfterSend(true);
    }

    public function cards(Request $request, SmartEvent $event)
    {
        $this->ensure($request, $event, self::PERMISSION_PARTICIPANTS);
        $query = $event->cards()->with('participant.category');
        if ($request->filled('q')) $query->whereHas('participant', fn ($q) => $q->where('full_name', 'like', '%'.$request->string('q').'%')->orWhere('participant_number', 'like', '%'.$request->string('q').'%'));
        if ($request->filled('status')) $query->where('status', $request->string('status'));
        return view('smart-event.cards.index', ['event' => $event, 'cards' => $query->latest()->paginate(30)->withQueryString()]);
    }

    public function cardHistory(Request $request, SmartEvent $event, SmartEventCard $card)
    {
        $this->ensure($request, $event, self::PERMISSION_PARTICIPANTS); abort_unless($card->event_id === $event->id, 404);
        $history = $event->activities()->with('user')->whereIn('action', ['cards.generated','card.printed','card.distributed','card.revoked','card.replaced'])->where(function ($q) use ($card) { $q->whereJsonContains('metadata->card_id', $card->id)->orWhereJsonContains('metadata->old_card_id', $card->id)->orWhereJsonContains('metadata->new_card_id', $card->id); })->latest()->get();
        return view('smart-event.cards.history', compact('event', 'card', 'history'));
    }

    public function cardQrZip(Request $request, SmartEvent $event)
    {
        $this->ensure($request, $event, self::PERMISSION_PARTICIPANTS);
        abort_unless(class_exists(\ZipArchive::class), 503, 'ZIP extension tidak tersedia pada server.');
        $path = tempnam(sys_get_temp_dir(), 'smart-event-qr-'); $zip = new \ZipArchive; $zip->open($path, \ZipArchive::CREATE | \ZipArchive::OVERWRITE);
        foreach ($event->cards()->with('participant')->where('status', '!=', 'revoked')->get() as $card) $zip->addFromString($card->participant->participant_number.'.svg', $this->qrSvg($event, $card));
        $zip->close();
        return response()->download($path, Str::slug($event->name).'-qr.zip')->deleteFileAfterSend(true);
    }

    public function registrationDesk(Request $request, SmartEvent $event)
    {
        abort_unless($event->allowsScanning($request->user()), 403);
        $query = $event->participants()->with(['category', 'card', 'registration']);
        if ($request->filled('q')) $query->where(function ($q) use ($request) { $term = '%'.$request->string('q').'%'; $q->where('full_name', 'like', $term)->orWhere('participant_number', 'like', $term)->orWhere('organization', 'like', $term); });
        return view('smart-event.registration.desk', ['event' => $event, 'welcome' => app(SmartEventWelcomeQueueService::class)->state($event), 'hasSessions' => $event->sessions()->exists(), 'activeSession' => $event->activeSession(), 'participants' => $query->orderBy('full_name')->paginate(30)->withQueryString()]);
    }

    /** Layar penuh untuk HP di dudukan: peserta memindai kartunya sendiri. */
    public function registrationKiosk(Request $request, SmartEvent $event)
    {
        abort_unless($event->allowsScanning($request->user()), 403);
        return view('smart-event.registration.kiosk', ['event' => $event, 'activeSession' => $event->activeSession()]);
    }

    public function registrationMonitor(Request $request, SmartEvent $event)
    {
        $this->ensure($request, $event, 'participants.manage');
        $participants = $event->participants()->with('category');
        if ($request->filled('q')) $participants->where(fn ($q) => $q->where('full_name', 'like', '%'.$request->string('q').'%')->orWhere('organization', 'like', '%'.$request->string('q').'%'));
        $total = $event->participants()->count(); $arrived = $event->registrations()->count();
        $stats = ['total' => $total, 'arrived' => $arrived, 'pending' => max(0, $total - $arrived), 'percentage' => $total ? round($arrived / $total * 100, 1) : 0, 'printed' => $event->cards()->where('status', '!=', 'generated')->where('status', '!=', 'revoked')->count(), 'distributed' => $event->cards()->where('status', 'distributed')->count(), 'vip_arrived' => $event->registrations()->whereHas('participant', fn ($q) => $q->where('is_vip', true))->count(), 'vip_pending' => $event->participants()->where('is_vip', true)->whereDoesntHave('registration')->count()];
        $categories = $event->participants()->with('category')->get()->groupBy(fn ($p) => $p->category?->name ?: 'Tanpa kategori')->map(fn ($items) => ['total' => $items->count(), 'arrived' => $items->filter(fn ($p) => $p->registration)->count()]);
        $organizations = $event->participants()->select('organization')->selectRaw('COUNT(*) total')->whereNotNull('organization')->groupBy('organization')->orderByDesc('total')->limit(30)->get();
        $recent = $event->registrations()->with(['participant', 'operator'])->latest('registered_at')->limit(20)->get();
        if ($request->boolean('export')) { $csv = "participant_number,full_name,organization,is_vip,arrival_status,registered_at\n"; foreach ($participants->with('registration')->orderBy('full_name')->get() as $p) $csv .= implode(',', array_map(fn ($v) => '"'.str_replace('"', '""', $this->csv($v)).'"', [$p->participant_number, $p->full_name, $p->organization, $p->is_vip ? '1' : '0', $p->registration ? 'arrived' : 'pending', $p->registration?->registered_at?->toIso8601String()]))."\n"; return response($csv, 200, ['Content-Type' => 'text/csv', 'Content-Disposition' => 'attachment; filename="'.$event->slug.'-registration-monitor.csv"']); }
        if ($request->expectsJson()) { $after=(int)$request->input('after',0); $items=$event->registrations()->with('participant')->where('id','>',$after)->orderBy('id')->limit(50)->get(); return response()->json(['data'=>$items,'next_cursor'=>$items->max('id'),'last_updated'=>now()->toIso8601String()]); }
        return view('smart-event.registration.monitor', compact('event', 'stats', 'categories', 'organizations', 'recent'));
    }

    public function welcomeQueue(Request $request, SmartEvent $event)
    {
        $this->ensure($request, $event, 'display.manage');
        $jobs = $event->welcomeJobs()->with('participant')->whereIn('status', ['pending','playing'])->orderByDesc('priority')->orderBy('id')->limit(50)->get();
        return response()->json(['data' => $jobs, 'last_id' => $jobs->max('id'), 'updated_at' => now()->toIso8601String()]);
    }

    public function displayHeartbeat(Request $request, SmartEvent $event, SmartEventDisplay $display)
    {
        abort_unless($display->event_id === $event->id && $display->is_active, 404); abort_unless(hash_equals($display->access_token_hash, hash('sha256', (string) $request->bearerToken())), 403); $display->update(['last_seen_at' => now()]); return response()->json(['ok' => true, 'display' => $display->only(['id','name','mode','is_audio_leader'])]);
    }

    public function displayRegister(Request $request, SmartEvent $event)
    {
        $this->ensure($request, $event, 'display.manage'); $data=$request->validate(['name'=>'required|string|max:120','location'=>'nullable|string|max:120','display_identifier'=>'required|string|max:120']); $token=bin2hex(random_bytes(32)); $display=SmartEventDisplay::create(['event_id'=>$event->id,'name'=>$data['name'],'location'=>$data['location']??null,'display_identifier'=>$data['display_identifier'],'access_token_hash'=>hash('sha256',$token)]); $this->log($event,'display.paired',['display_id'=>$display->id]); return response()->json(['display'=>$display->only(['id','name','location','display_identifier']),'pairing_token'=>$token]);
    }

    public function displayRevoke(Request $request, SmartEvent $event, SmartEventDisplay $display)
    { $this->ensure($request,$event,'display.manage'); abort_unless($display->event_id===$event->id,404); $display->update(['is_active'=>false,'access_token_hash'=>hash('sha256',bin2hex(random_bytes(32)))]); app(SmartEventWelcomeQueueService::class)->clearDisplay($display); $this->log($event,'display.revoked',['display_id'=>$display->id]); return back(); }

    public function displayClaim(Request $request, SmartEvent $event)
    {
        $display = $this->displayFromToken($request, $event);
        $queue = app(SmartEventWelcomeQueueService::class);
        $state = $queue->state($event);
        $held = $state['paused'] || $state['mode'] === 'idle';
        $job = $held ? null : $queue->claim($event->id, $display->display_identifier, $display);

        return response()->json(['job' => $job, 'claim_token' => $job?->claim_token, 'job_session' => $job?->session_id ? $event->sessions()->find($job->session_id)?->name : null, 'session' => $event->activeSession()?->name, 'display' => $display->only(['id', 'name']) + ['scan' => $display->scanMode(), 'list' => $display->showsAttendanceList()], 'can_scan' => $event->allowsScanning($request->user()), 'state' => $state, 'audio' => $queue->audioFor($event, $display), 'notice' => $held ? null : $queue->latestNotice($event, $display)]);
    }

    /** Daftar hadir yang tampil di samping layar sambutan, mengikuti jenis tamu layar dan sesi berjalan. */
    public function displayAttendees(Request $request, SmartEvent $event)
    {
        $display = $this->displayFromToken($request, $event);
        abort_unless($display->showsAttendanceList(), 403);

        $flags = $display->vipFlags();
        $audience = fn ($query) => $query->whereIn('is_vip', $flags);
        $hasSessions = $event->sessions()->exists();
        $session = $hasSessions ? $event->activeSession() : null;
        [$query, $column] = $hasSessions
            // Di luar jam sesi, presensi semua sesi tetap ditampilkan.
            ? [SmartEventSessionAttendance::where('event_id', $event->id)->when($session, fn ($q) => $q->where('session_id', $session->id))->with('session'), 'attended_at']
            : [SmartEventRegistration::where('event_id', $event->id), 'registered_at'];
        $query->whereHas('participant', $audience);
        $timezone = $event->timezone ?: config('app.timezone');

        // Yang menolak tampil di layar tetap dihitung hadir, tetapi namanya tidak disebut.
        $items = (clone $query)->whereHas('participant', fn ($p) => $p->where('public_welcome_opt_out', false))
            ->with('participant')->orderByDesc($column)->orderByDesc('id')->limit(200)->get();

        return response()->json([
            'session' => $session?->name,
            'closed' => $hasSessions && ! $session,
            'arrived' => (clone $query)->distinct()->count('participant_id'),
            'total' => $event->participants()->where('is_active', true)->whereIn('is_vip', $flags)->count(),
            'items' => $items->map(fn ($item) => [
                'name' => $item->participant->full_name,
                'organization' => $item->participant->organization,
                'vip' => (bool) $item->participant->is_vip,
                'session' => $hasSessions ? $item->session?->name : null,
                'time' => ($at = $item->{$column}->copy()->setTimezone($timezone))->format($at->isSameDay(now($timezone)) ? 'H:i' : 'd/m H:i'),
            ]),
        ]);
    }

    public function displayAcknowledge(Request $request, SmartEvent $event, SmartEventWelcomeJob $job)
    { $display=$this->displayFromToken($request,$event); $data=$request->validate(['status'=>'required|in:completed,skipped,failed','claim_token'=>'required|string|size:64','reason'=>'nullable|string|max:500']); $updated=app(SmartEventWelcomeQueueService::class)->acknowledge($job,$data['status'],$display->display_identifier,$data['claim_token'],$data['reason']??null); return response()->json(['ok'=>true,'job'=>$updated]); }

    public function welcome(Request $request, SmartEvent $event) { return view('smart-event.welcome.screen',compact('event')); }

    public function displays(Request $request, SmartEvent $event) { $this->ensure($request,$event,'display.manage'); return view('smart-event.display.index',['event'=>$event,'displays'=>$event->displays()->latest()->get()]); }
    public function displayRotate(Request $request, SmartEvent $event, SmartEventDisplay $display) { $this->ensure($request,$event,'display.manage'); abort_unless($display->event_id===$event->id,404); $token=bin2hex(random_bytes(32)); $display->update(['access_token_hash'=>hash('sha256',$token)]); $this->log($event,'display.token_rotated',['display_id'=>$display->id]); return response()->json(['pairing_token'=>$token]); }
    /** Pembagian layar: siapa yang ditampilkan dan apakah layar berbunyi. Khusus super admin. */
    public function displaySettings(Request $request, SmartEvent $event, SmartEventDisplay $display)
    {
        abort_unless($request->user()->role === 'super_admin', 403);
        abort_unless($display->event_id === $event->id, 404);
        $data = $request->validate(
            ['audience' => 'required|array|min:1', 'audience.*' => Rule::in(array_keys(SmartEventDisplay::AUDIENCES)), 'sound' => 'nullable|boolean', 'scan' => ['nullable', Rule::in(array_keys(SmartEventDisplay::SCAN_MODES))], 'list' => 'nullable|boolean'],
            ['audience.required' => 'Pilih minimal satu jenis tamu untuk layar ini.'],
        );
        $display->update(['settings' => array_merge($display->settings ?: [], ['audience' => array_values($data['audience']), 'scan' => $data['scan'] ?? 'off', 'list' => $request->boolean('list')]), 'is_muted' => ! $request->boolean('sound')]);
        app(SmartEventWelcomeQueueService::class)->clearDisplay($display, $display->vipFlags());
        $this->log($event, 'display.settings_updated', ['display_id' => $display->id, 'audience' => $data['audience'], 'sound' => $request->boolean('sound')]);

        return back()->with('success', 'Pengaturan layar "'.$display->name.'" disimpan.');
    }

    public function attendance(Request $request, SmartEvent $event) { $this->ensure($request,$event,'participants.manage'); $total=$event->participants()->count();$arrived=$event->registrations()->count();$stats=['total'=>$total,'arrived'=>$arrived,'pending'=>max(0,$total-$arrived),'percentage'=>$total?round($arrived/$total*100,1):0,'vip_arrived'=>$event->registrations()->whereHas('participant',fn($q)=>$q->where('is_vip',true))->count(),'vip_pending'=>$event->participants()->where('is_vip',true)->whereDoesntHave('registration')->count()];$recent=$event->registrations()->with('participant')->latest('registered_at')->limit(20)->get();$queue=$event->welcomeJobs()->whereIn('status',['pending','playing'])->get(['registration_id','session_id'])->unique(fn($j)=>$j->registration_id.'-'.$j->session_id)->count();$displays=$event->displays()->latest()->get();return view('smart-event.attendance.index',compact('event','stats','recent','queue','displays'));}
    public function welcomeController(Request $request, SmartEvent $event) { $this->ensure($request,$event,'display.manage'); $queue=$event->welcomeJobs()->with(['participant','display'])->whereIn('status',['pending','playing'])->orderByDesc('priority')->orderBy('id')->get(); $displays=$event->displays()->where('is_active',true)->latest()->get(); $state=app(SmartEventWelcomeQueueService::class)->state($event); return view('smart-event.welcome.controller',compact('event','queue','displays','state')); }
    public function welcomeAction(Request $request, SmartEvent $event, string $action)
    {
        $this->ensure($request, $event, 'display.manage');
        abort_unless(in_array($action, ['pause', 'resume', 'skip', 'replay', 'idle', 'compact'], true), 404);
        $job = app(SmartEventWelcomeQueueService::class)->operate($event, $action);
        $this->log($event, 'welcome.operator_'.$action, ['job_id' => $job?->id]);

        return back();
    }

    public function welcomeAudioSettings(Request $request, SmartEvent $event) { $this->ensure($request,$event,'display.manage'); $data=$request->validate(['mute'=>'nullable|boolean','volume'=>'nullable|numeric|min:0|max:1']); $event->update(['settings'=>array_merge($event->settings?:[],['welcome_audio'=>['mute'=>$request->boolean('mute'),'volume'=>(float)($data['volume']??1)]])]); $this->log($event,'welcome.audio_settings_updated'); return back(); }
    public function vipProtocol(Request $request, SmartEvent $event) { $this->ensure($request,$event,'protocol.manage'); $items=$event->participants()->where('is_vip',true)->with(['registration','category'])->get()->map(function($p)use($event){$protocol=\App\Models\SmartEventVipProtocol::firstOrCreate(['event_id'=>$event->id,'participant_id'=>$p->id]);return compact('p','protocol');}); $notifications=SmartEventVipNotification::where('event_id',$event->id)->with('participant')->latest()->get(); return view('smart-event.vip.index',compact('event','items','notifications')); }
    public function vipUpdate(Request $request, SmartEvent $event, \App\Models\SmartEventVipProtocol $protocol) { $this->ensure($request,$event,'protocol.manage'); abort_unless($protocol->event_id===$event->id,404); $data=$request->validate(['status'=>'required|in:not_arrived,arrived,awaiting_escort,escorting,completed','internal_notes'=>'nullable|string|max:2000']); $protocol->update($data); $this->log($event,'vip.protocol_updated',['participant_id'=>$protocol->participant_id,'status'=>$data['status']]); return back(); }
    public function vipAcknowledge(Request $request, SmartEvent $event, SmartEventVipNotification $notification) { $this->ensure($request,$event,'protocol.manage'); abort_unless($notification->event_id===$event->id,404); $notification->update(['read_at'=>now(),'acknowledged_by'=>$request->user()->id]); $this->log($event,'vip.notification_acknowledged',['notification_id'=>$notification->id]); return back(); }

    public function onsiteCreate(Request $request, SmartEvent $event)
    {
        $this->ensure($request, $event, 'participants.manage');
        return view('smart-event.registration.onsite', ['event' => $event, 'categories' => $event->categories()->where('is_active', true)->orderBy('name')->get()]);
    }

    public function onsiteStore(Request $request, SmartEvent $event)
    {
        $this->ensure($request, $event, 'participants.manage');
        $data = $request->validate(['full_name' => 'required|string|max:255', 'greeting_name' => 'nullable|string|max:255', 'organization' => 'nullable|string|max:255', 'position' => 'nullable|string|max:255', 'category_id' => ['nullable', 'integer', Rule::exists('smart_event_categories', 'id')->where('event_id', $event->id)], 'is_vip' => 'nullable|boolean']);
        abort_if($event->participants()->whereRaw('LOWER(full_name) = ?', [mb_strtolower(trim($data['full_name']))])->where('organization', $data['organization'] ?? null)->exists(), 422, 'Peserta dengan nama dan instansi serupa sudah terdaftar.');
        $participant = $this->saveParticipant($request->merge(['is_active' => true]), $event, new SmartEventParticipant);
        $raw = bin2hex(random_bytes(32)); $card = $event->cards()->create(['participant_id' => $participant->id, 'card_number' => $participant->participant_number, 'token_hash' => hash('sha256', $raw), 'raw_token' => $raw]);
        $this->log($event, 'participant.onsite_registered', ['participant_id' => $participant->id, 'card_id' => $card->id, 'source' => 'onsite']);
        return redirect()->route('smart-event.cards.qr', [$event, $card])->with('success', 'Peserta onsite terdaftar dan QR berhasil dibuat.');
    }

    public function register(Request $request, SmartEvent $event)
    {
        abort_unless($event->allowsScanning($request->user()), 403);
        $data = $request->validate(['token' => 'required|string|size:64', 'idempotency_key' => 'required|string|max:80', 'device_identifier' => 'nullable|string|max:120', 'distributed' => 'nullable|boolean', 'display_token' => 'nullable|string|size:64']);
        // Scan dari layar sambutan: hasilnya langsung tampil di layar itu sendiri.
        $screen = null;
        if (! empty($data['display_token'])) {
            $screen = $event->displays()->where('is_active', true)->where('access_token_hash', hash('sha256', $data['display_token']))->first();
            abort_unless($screen && $screen->scanMode() !== 'off', 403, 'Scan belum diizinkan di layar ini.');
        }
        $welcome = app(SmartEventWelcomeQueueService::class);
        try {
            $registration = app(SmartEventRegistrationService::class)->register($request, $event, $data, $screen);
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $exception) {
            if ($exception->getStatusCode() === 422 && ! $screen) {
                $welcome->notice($event, 'failed');
            }
            throw $exception;
        }
        if (! $screen && ! ($registration->sessionAttendance ?? $registration)->wasRecentlyCreated && ! $registration->participant->public_welcome_opt_out) {
            $welcome->notice($event, 'duplicate', $registration);
        }
        $attendance = $registration->sessionAttendance;
        $duplicate = ! ($attendance ?? $registration)->wasRecentlyCreated;

        return response()->json(['ok' => true, 'duplicate' => $duplicate, 'session' => $attendance?->session->name, 'on_screen' => ! $registration->participant->public_welcome_opt_out, 'name' => $registration->participant->full_name, 'participant_number' => $registration->participant->participant_number, 'vip' => (bool) $registration->participant->is_vip, 'organization' => $registration->participant->organization, 'position' => $registration->participant->position, 'status' => $registration->status, 'registered_at' => $registration->registered_at?->format('d M Y H:i:s')]);
    }

    private function saveEvent(Request $request, SmartEvent $event): SmartEvent
    {
        $data = $request->validate(['name' => 'required|string|max:255', 'description' => 'nullable|string|max:5000', 'organizer' => 'nullable|string|max:255', 'location_name' => 'nullable|string|max:255', 'location_address' => 'nullable|string|max:2000', 'timezone' => 'required|string|max:64', 'start_at' => 'nullable|date', 'end_at' => 'nullable|date|after_or_equal:start_at', 'tagline' => 'nullable|string|max:255', 'logo' => 'nullable|file|mimes:png,jpg,jpeg,webp|max:2048|dimensions:max_width=5000,max_height=5000', 'background' => 'nullable|file|mimes:png,jpg,jpeg,webp|max:5120|dimensions:max_width=8000,max_height=8000']);
        if ($event->exists) $this->ensure($request, $event, self::PERMISSION_ADMIN);
        $data['slug'] = $event->slug ?: Str::slug($data['name']).'-'.Str::lower(Str::random(6)); unset($data['logo'], $data['background']);
        foreach (['logo' => 'logo_path', 'background' => 'background_path'] as $input => $column) if ($request->hasFile($input)) $data[$column] = $request->file($input)->store('smart-events/'.$data['slug'], 'public');
        if (! $event->exists) { $data['created_by'] = $request->user()->id; $data['status'] = 'draft'; }
        $event->fill($data); $event->save(); $this->log($event, $event->wasRecentlyCreated ? 'event.created' : 'event.updated');
        return $event;
    }

    private function saveParticipant(Request $request, SmartEvent $event, SmartEventParticipant $participant): SmartEventParticipant
    {
        $data = $request->validate(['full_name' => 'required|string|max:255', 'greeting_name' => 'nullable|string|max:255', 'organization' => 'nullable|string|max:255', 'position' => 'nullable|string|max:255', 'category_id' => ['nullable', 'integer', Rule::exists('smart_event_categories', 'id')->where('event_id', $event->id)], 'group_name' => 'nullable|string|max:255', 'is_vip' => 'nullable|boolean', 'is_active' => 'nullable|boolean', 'public_welcome_opt_out' => 'nullable|boolean', 'number_seq' => 'nullable|integer|min:1|max:9999', 'number_mode' => 'nullable|in:move,shift']);
        $sequence = isset($data['number_seq']) ? (int) $data['number_seq'] : null; $mode = $data['number_mode'] ?? 'move'; unset($data['number_seq'], $data['number_mode']);
        $this->ensure($request, $event, self::PERMISSION_PARTICIPANTS); $data['is_vip'] = $request->boolean('is_vip'); $data['public_welcome_opt_out'] = $request->boolean('public_welcome_opt_out'); $data['is_active'] = $request->boolean('is_active', true); $participant->fill($data); $participant->event_id = $event->id;
        // Nomor baru saat peserta dibuat atau pindah kategori, kecuali panitia mengisi nomor urut sendiri.
        $moved = 0;
        DB::transaction(function () use ($event, $participant, $sequence, $mode, &$moved) {
            if ($sequence !== null) {
                $category = $participant->category_id ? $event->categories()->find($participant->category_id) : null;
                $moved = app(SmartEventParticipantNumberService::class)->place($event, $participant, $category, $sequence, $mode);
                return;
            }
            $renumber = ! $participant->exists || $participant->isDirty('category_id');
            $numbers = app(SmartEventParticipantNumberService::class);
            if ($renumber) $participant->participant_number = $numbers->next($event, $participant->category_id ? $event->categories()->find($participant->category_id) : null);
            $participant->save();
            if ($renumber) $numbers->syncCards($event, $participant->id, $participant->participant_number);
        });
        $this->log($event, $participant->wasRecentlyCreated ? 'participant.created' : 'participant.updated', ['participant_id' => $participant->id, 'participant_number' => $participant->participant_number, 'others_renumbered' => $moved]);
        if ($sequence !== null) session()->flash('number_note', "Nomor peserta: {$participant->participant_number}.".($moved ? " {$moved} peserta lain ikut berganti nomor — cetak ulang kartunya bila sudah dicetak." : ''));
        return $participant;
    }

    private function archive(SmartEvent $event): void
    {
        // Status semula disimpan agar bisa dikembalikan saat dipulihkan.
        $event->update(['status' => 'archived', 'settings' => array_merge($event->settings ?: [], ['archived_from' => $event->status])]);
    }

    private function visibleEvents(Request $request) { return SmartEvent::query()->where(function ($q) use ($request) { if ($request->user()->role !== 'super_admin') $q->whereHas('memberships', fn ($m) => $m->where('user_id', $request->user()->id)->where('is_active', true)); }); }
    private function ensure(Request $request, SmartEvent $event, string $permission): void { abort_unless($event->allows($request->user(), $permission), 403); }
    private function ensureParticipant(Request $request, SmartEvent $event, SmartEventParticipant $participant): void { abort_unless($participant->event_id === $event->id, 404); $this->ensure($request, $event, self::PERMISSION_PARTICIPANTS); }
    private function log(SmartEvent $event, string $action, array $metadata = []): void { SmartEventActivity::create(['event_id' => $event->id, 'user_id' => auth()->id(), 'action' => $action, 'subject_type' => $event::class, 'subject_id' => $event->id, 'metadata' => $metadata]); }
    private function csv(?string $value): string { $value = (string) $value; return preg_match('/^[=+\-@]/', $value) ? "'".$value : $value; }
    private function qrSvg(SmartEvent $event, SmartEventCard $card): string
    {
        return app(LogoQrService::class)->svg($this->qrPayload($event, $card), 1024);
    }
    private function qrPayload(SmartEvent $event, SmartEventCard $card): string
    {
        return json_encode(['type' => 'smart_event', 'event_id' => $event->id, 'token' => $card->raw_token]);
    }
    private function displayFromToken(Request $request, SmartEvent $event): SmartEventDisplay { $token=(string)$request->bearerToken(); abort_unless($token!=='',401); $display=$event->displays()->where('is_active',true)->where('access_token_hash',hash('sha256',$token))->first(); abort_unless($display,403); app(SmartEventWelcomeQueueService::class)->dropStale($display); $display->update(['last_seen_at'=>now()]); return $display; }
}
