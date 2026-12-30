<?php

namespace App\Services;

use App\Models\SmartEvent;
use App\Models\SmartEventCategory;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Nomor peserta mengikuti singkatan kategori: VIP-001, PAN-001 (Panitia), TU-001 (Tamu Undangan).
 * Satu kata diambil tiga huruf pertama, beberapa kata diambil huruf depannya. Tanpa kategori: SE.
 */
class SmartEventParticipantNumberService
{
    public function prefix(?SmartEventCategory $category): string
    {
        $words = array_values(array_filter(explode('-', Str::slug((string) $category?->name))));
        $short = count($words) > 1
            ? implode('', array_map(fn (string $word) => $word[0], $words))
            : substr($words[0] ?? '', 0, 3);

        return Str::upper(substr($short, 0, 20)) ?: 'SE';
    }

    /** Panggil di dalam transaksi bersama penyimpanan peserta agar nomor tidak bentrok. */
    public function next(SmartEvent $event, ?SmartEventCategory $category): string
    {
        SmartEvent::whereKey($event->id)->lockForUpdate()->first();
        $prefix = $this->prefix($category);
        $pattern = '/^'.preg_quote($prefix, '/').'-(\d+)(-R\d+)?$/';
        $last = $event->participants()->where('participant_number', 'like', $prefix.'-%')->pluck('participant_number')
            ->merge($event->cards()->where('card_number', 'like', $prefix.'-%')->pluck('card_number'))
            ->map(fn ($number) => preg_match($pattern, $number, $match) ? (int) $match[1] : 0)
            ->max();

        return $this->format($prefix, (int) $last + 1);
    }

    /** Ganti nomor peserta beserta nomor kartunya. Token QR tidak berubah. */
    public function syncCards(SmartEvent $event, int $participantId, string $number): void
    {
        foreach ($event->cards()->where('participant_id', $participantId)->get() as $card) {
            $suffix = preg_match('/-R\d+$/', $card->card_number, $match) ? $match[0] : '';
            $card->update(['card_number' => $number.$suffix]);
        }
    }

    /** Susun ulang semua nomor, berurutan sesuai waktu peserta dimasukkan (urutan file import). */
    public function renumber(SmartEvent $event): int
    {
        return DB::transaction(function () use ($event) {
            SmartEvent::whereKey($event->id)->lockForUpdate()->first();
            $participants = $event->participants()->with('category')->orderBy('id')->get();

            // Nomor sementara dulu supaya tidak melanggar unique saat nomor saling bertukar.
            foreach ($participants as $participant) {
                $participant->update(['participant_number' => 'TMP-'.$participant->id]);
            }
            foreach ($event->cards()->get() as $card) {
                $suffix = preg_match('/-R\d+$/', $card->card_number, $match) ? $match[0] : '';
                $card->update(['card_number' => 'TMP-'.$card->id.$suffix]);
            }

            $sequence = [];
            foreach ($participants as $participant) {
                $prefix = $this->prefix($participant->category);
                $sequence[$prefix] = ($sequence[$prefix] ?? 0) + 1;
                $number = $this->format($prefix, $sequence[$prefix]);
                $participant->update(['participant_number' => $number]);
                $this->syncCards($event, $participant->id, $number);
            }

            return $participants->count();
        });
    }

    private function format(string $prefix, int $sequence): string
    {
        return $prefix.'-'.str_pad((string) $sequence, 3, '0', STR_PAD_LEFT);
    }
}
