<?php

namespace App\Services;

use App\Models\SmartEvent;
use App\Models\SmartEventDraw;
use App\Models\SmartEventParticipant;
use App\Models\SmartEventPrize;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SmartEventDoorprizeService
{
    /** Data layar undian: hadiah, peserta aktif, dan pemenang. */
    public function state(SmartEvent $event): array
    {
        return [
            'prizes' => SmartEventPrize::where('event_id', $event->id)->orderBy('id')->get()
                ->map(fn ($prize) => ['id' => $prize->id, 'n' => $prize->name, 'q' => $prize->quantity])->all(),
            'people' => $event->participants()->where('is_active', true)->with('category')->withExists('registration')
                ->orderBy('participant_number')->get()->map(fn ($participant) => $this->person($participant))->all(),
            'winners' => SmartEventDraw::where('event_id', $event->id)->with(['participant.category'])->orderBy('id')->get()
                ->map(fn ($draw) => ['id' => $draw->id, 'prize' => $draw->prize_id, 'absent' => $draw->is_absent, 'person' => $this->person($draw->participant)])->all(),
        ];
    }

    /** Pemenang dipilih di server; layar hanya menampilkan animasinya. */
    public function draw(SmartEvent $event, int $prizeId, array $excludedCategories, bool $registeredOnly, ?int $userId): array
    {
        return DB::transaction(function () use ($event, $prizeId, $excludedCategories, $registeredOnly, $userId) {
            // Kunci event agar dua layar tidak mengundi bersamaan.
            SmartEvent::whereKey($event->id)->lockForUpdate()->first();
            $prize = SmartEventPrize::where('event_id', $event->id)->findOrFail($prizeId);
            if ($prize->draws()->where('is_absent', false)->count() >= $prize->quantity) {
                throw ValidationException::withMessages(['prize_id' => 'Hadiah ini sudah habis diundi.']);
            }

            $excluded = array_map('intval', $excludedCategories);
            $ids = $event->participants()->where('is_active', true)
                ->whereNotIn('id', SmartEventDraw::where('event_id', $event->id)->select('participant_id'))
                ->when($registeredOnly, fn ($query) => $query->has('registration'))
                // 0 = peserta tanpa kategori.
                ->when($excluded, fn ($query) => $query->where(fn ($inner) => $inner
                    ->whereNotIn(DB::raw('COALESCE(category_id, 0)'), $excluded)))
                ->pluck('id');
            if ($ids->isEmpty()) {
                throw ValidationException::withMessages(['prize_id' => 'Belum ada peserta yang bisa diundi.']);
            }

            $participant = SmartEventParticipant::with('category')->withExists('registration')->findOrFail($ids[random_int(0, $ids->count() - 1)]);
            SmartEventDraw::create(['event_id' => $event->id, 'prize_id' => $prize->id, 'participant_id' => $participant->id, 'drawn_by' => $userId]);

            return $this->person($participant);
        });
    }

    private function person(SmartEventParticipant $participant): array
    {
        return [
            'id' => $participant->id,
            // Selalu dua digit di layar undian, termasuk nomor lama yang belum disusun ulang (VIP-005 → VIP-05).
            'code' => preg_replace('/-0+(?=\d{2,}$)/', '-', (string) $participant->participant_number),
            'name' => $participant->full_name,
            'org' => (string) $participant->organization,
            'catId' => (int) $participant->category_id,
            'catName' => $participant->category?->name ?? 'Tanpa Kategori',
            'registered' => (bool) ($participant->registration_exists ?? false),
        ];
    }
}
