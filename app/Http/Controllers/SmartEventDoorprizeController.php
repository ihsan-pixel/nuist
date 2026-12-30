<?php

namespace App\Http\Controllers;

use App\Models\SmartEvent;
use App\Models\SmartEventActivity;
use App\Models\SmartEventDraw;
use App\Models\SmartEventPrize;
use App\Services\SmartEventDoorprizeService;
use Illuminate\Http\Request;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class SmartEventDoorprizeController extends Controller
{
    public function __construct(private SmartEventDoorprizeService $doorprize) {}

    public function index(Request $request, SmartEvent $event)
    {
        $this->ensureOperator($request, $event);

        return view('smart-event.doorprize.index', ['event' => $event, 'state' => $this->doorprize->state($event)]);
    }

    public function state(Request $request, SmartEvent $event)
    {
        $this->ensureOperator($request, $event);

        return response()->json($this->doorprize->state($event));
    }

    public function savePrize(Request $request, SmartEvent $event)
    {
        $this->ensureOperator($request, $event);
        $data = $request->validate(['id' => ['nullable', 'integer'], 'name' => ['required', 'string', 'max:100'], 'quantity' => ['required', 'integer', 'min:1', 'max:1000']]);
        $prize = empty($data['id']) ? new SmartEventPrize(['event_id' => $event->id]) : SmartEventPrize::where('event_id', $event->id)->findOrFail($data['id']);
        $prize->fill(['name' => $data['name'], 'quantity' => $data['quantity']])->save();

        return response()->json($this->doorprize->state($event));
    }

    public function destroyPrize(Request $request, SmartEvent $event, int $prize)
    {
        $this->ensureOperator($request, $event);
        SmartEventPrize::where('event_id', $event->id)->findOrFail($prize)->delete();

        return response()->json($this->doorprize->state($event));
    }

    public function draw(Request $request, SmartEvent $event)
    {
        $this->ensureOperator($request, $event);
        $data = $request->validate(['prize_id' => ['required', 'integer'], 'exclude_categories' => ['array'], 'exclude_categories.*' => ['integer'], 'registered_only' => ['required', 'boolean']]);
        $winner = $this->doorprize->draw($event, $data['prize_id'], $data['exclude_categories'] ?? [], (bool) $data['registered_only'], $request->user()->id);
        $this->log($event, 'doorprize.drawn', ['participant_id' => $winner['id'], 'prize_id' => $data['prize_id']]);

        return response()->json(['winner' => $winner, 'state' => $this->doorprize->state($event)]);
    }

    public function absent(Request $request, SmartEvent $event, int $draw)
    {
        $this->ensureOperator($request, $event);
        SmartEventDraw::where('event_id', $event->id)->findOrFail($draw)->update(['is_absent' => true]);
        $this->log($event, 'doorprize.absent', ['draw_id' => $draw]);

        return response()->json($this->doorprize->state($event));
    }

    public function reset(Request $request, SmartEvent $event)
    {
        $this->ensureOperator($request, $event);
        $removed = SmartEventDraw::where('event_id', $event->id)->delete();
        $this->log($event, 'doorprize.reset', ['removed' => $removed]);

        return response()->json($this->doorprize->state($event));
    }

    /** Rekap untuk berita acara dan tanda terima hadiah. */
    public function export(Request $request, SmartEvent $event)
    {
        $this->ensureOperator($request, $event);
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet()->setTitle('Pemenang');
        $rows = [['No', 'Hadiah', 'Nomor Peserta', 'Nama', 'Lembaga', 'Waktu Diundi', 'Keterangan', 'Tanda Tangan']];
        $prizes = SmartEventPrize::where('event_id', $event->id)->pluck('name', 'id');
        foreach (SmartEventDraw::where('event_id', $event->id)->with('participant')->orderBy('id')->get() as $index => $draw) {
            $rows[] = [$index + 1, $prizes[$draw->prize_id] ?? 'Hadiah dihapus', $draw->participant->participant_number, $draw->participant->full_name,
                $draw->participant->organization, $draw->created_at->timezone($event->timezone ?: 'Asia/Jakarta')->format('d-m-Y H:i'), $draw->is_absent ? 'Tidak hadir' : 'Pemenang', ''];
        }
        // Semua sel ditulis sebagai teks agar isian seperti "=..." tidak dijalankan sebagai rumus.
        foreach ($rows as $row => $values) {
            foreach ($values as $column => $value) {
                $sheet->setCellValueExplicit(Coordinate::stringFromColumnIndex($column + 1).($row + 1), (string) $value, DataType::TYPE_STRING);
            }
        }
        $sheet->getStyle('A1:H1')->getFont()->setBold(true);
        $sheet->getStyle('A1:H'.count($rows))->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
        foreach (['A' => 6, 'B' => 24, 'C' => 16, 'D' => 34, 'E' => 34, 'F' => 18, 'G' => 14, 'H' => 24] as $column => $width) {
            $sheet->getColumnDimension($column)->setWidth($width);
        }

        return response()->streamDownload(fn () => (new Xlsx($spreadsheet))->save('php://output'), 'pemenang-doorprize-'.$event->slug.'.xlsx');
    }

    private function ensureOperator(Request $request, SmartEvent $event): void
    {
        abort_unless($event->allows($request->user(), 'event.manage'), 403);
    }

    private function log(SmartEvent $event, string $action, array $metadata): void
    {
        SmartEventActivity::create(['event_id' => $event->id, 'user_id' => auth()->id(), 'action' => $action, 'subject_type' => $event::class, 'subject_id' => $event->id, 'metadata' => $metadata]);
    }
}
