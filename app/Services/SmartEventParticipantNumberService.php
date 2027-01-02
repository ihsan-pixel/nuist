<?php

namespace App\Services;

use App\Models\SmartEvent;
use App\Models\SmartEventCategory;
use App\Models\SmartEventParticipant;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Nomor peserta mengikuti singkatan kategori: VIP-01, PAN-01 (Panitia), TU-01 (Tamu Undangan).
 * Dua digit; urutan ke-100 dan seterusnya memakai tiga digit.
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

    /**
     * Susun ulang semua nomor. Urutan yang sudah ada di kategorinya dipertahankan; yang nomornya
     * belum sesuai kategori menyusul menurut waktu dimasukkan (urutan file import).
     */
    public function renumber(SmartEvent $event): int
    {
        return DB::transaction(function () use ($event) {
            SmartEvent::whereKey($event->id)->lockForUpdate()->first();
            $participants = $event->participants()->with('category')->orderBy('id')->get()
                ->sortBy(fn ($participant) => $this->sequence($this->prefix($participant->category), $participant->participant_number) ?? PHP_INT_MAX)
                ->values();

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

    /**
     * Beri peserta nomor urut pilihan panitia. Bila nomor itu sudah dipakai:
     * "move" hanya memindahkan pemilik lamanya, "shift" memajukan 1 nomor itu dan yang menempel setelahnya.
     * Panggil di dalam transaksi. Mengembalikan jumlah peserta lain yang nomornya berubah.
     */
    public function place(SmartEvent $event, SmartEventParticipant $participant, ?SmartEventCategory $category, int $sequence, string $mode): int
    {
        SmartEvent::whereKey($event->id)->lockForUpdate()->first();
        $prefix = $this->prefix($category);
        $previous = (string) $participant->getOriginal('participant_number');

        // Nomor sementara dulu: peserta baru belum punya nomor, dan nomor yang bertukar tidak boleh bentrok.
        $participant->participant_number = 'TMP-'.Str::random(20);
        $participant->save();
        // Dicocokkan menurut angkanya, sehingga nomor lama VIP-005 tetap dianggap memakai urutan 5.
        $holders = $event->participants()->where('participant_number', 'like', $prefix.'-%')->whereKeyNot($participant->id)->get()
            ->keyBy(fn ($other) => $this->sequence($prefix, $other->participant_number) ?? 'lain-'.$other->id);
        $holder = fn (int $at) => $holders->get($at);

        $changes = [];
        if ($mode === 'shift') {
            // Berhenti di nomor kosong pertama, sehingga nomor di seberangnya tidak ikut berubah.
            for ($at = $sequence; $other = $holder($at); $at++) {
                $changes[$other->id] = [$other, $this->format($prefix, $at + 1)];
            }
        } elseif ($other = $holder($sequence)) {
            // Tukar dengan nomor lama bila satu kategori, selain itu pemilik lama ke urutan paling akhir.
            $from = $this->sequence($prefix, $previous);
            $swap = $from !== null && $from !== $sequence;
            $changes[$other->id] = [$other, $swap ? $this->format($prefix, $from) : $this->next($event, $category)];
        }
        $moved = count($changes);
        $changes[$participant->id] = [$participant, $this->format($prefix, $sequence)];

        foreach ($changes as $id => [$person]) {
            if ($id !== $participant->id) $person->update(['participant_number' => 'TMP-'.$id]);
        }
        foreach ($event->cards()->whereIn('participant_id', array_keys($changes))->get() as $card) {
            $suffix = preg_match('/-R\d+$/', $card->card_number, $match) ? $match[0] : '';
            $card->update(['card_number' => 'TMP-'.$card->id.$suffix]);
        }
        foreach ($changes as $id => [$person, $number]) {
            $person->update(['participant_number' => $number]);
            $this->syncCards($event, $id, $number);
        }

        return $moved;
    }

    private function sequence(string $prefix, ?string $number): ?int
    {
        return preg_match('/^'.preg_quote($prefix, '/').'-(\d+)$/', (string) $number, $match) ? (int) $match[1] : null;
    }

    private function format(string $prefix, int $sequence): string
    {
        return $prefix.'-'.str_pad((string) $sequence, 2, '0', STR_PAD_LEFT);
    }
}
