<?php

namespace App\Http\Controllers;

use App\Models\SmartEvent;
use App\Models\SmartEventActivity;
use App\Models\SmartEventDraw;
use App\Models\SmartEventPrize;
use App\Services\SmartEventDoorprizeService;
use Illuminate\Http\Request;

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

    private function ensureOperator(Request $request, SmartEvent $event): void
    {
        abort_unless($event->allows($request->user(), 'event.manage'), 403);
    }

    private function log(SmartEvent $event, string $action, array $metadata): void
    {
        SmartEventActivity::create(['event_id' => $event->id, 'user_id' => auth()->id(), 'action' => $action, 'subject_type' => $event::class, 'subject_id' => $event->id, 'metadata' => $metadata]);
    }
}
