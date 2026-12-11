<?php

namespace App\Services;

use App\Models\SmartEvent;
use App\Models\SmartEventParticipant;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * Suara rekaman (mis. dari ElevenLabs). Satu pengumuman terdiri dari kalimat pembuka lalu rekaman nama.
 * Pembuka yang belum diunggah dibacakan browser, sehingga rekaman nama tetap diputar.
 */
class SmartEventVoiceService
{
    /** jenis => [label, teks yang disarankan, apakah diikuti nama] */
    public const PHRASES = [
        'success' => ['Presensi berhasil', 'Presensi berhasil, atas nama', true],
        'vip' => ['Tamu VIP', 'Selamat datang, tamu kehormatan,', true],
        'duplicate' => ['Sudah presensi', 'Presensi sudah dilakukan, atas nama', true],
        'failed' => ['Presensi gagal', 'Presensi belum berhasil. Silakan menuju meja registrasi.', false],
    ];

    /**
     * Potongan berurutan: alamat MP3 (diawali "/"), atau teks pembuka yang dibacakan browser.
     * Kosong bila rekaman yang diperlukan belum ada, sehingga seluruh kalimat dibacakan browser.
     *
     * @return string[]
     */
    public function clips(SmartEvent $event, string $kind, ?SmartEventParticipant $participant = null): array
    {
        [, $text, $needsName] = self::PHRASES[$kind];
        $phrase = data_get($event->settings, 'voice_clips.'.$kind);
        $phrase = $phrase ? '/storage/'.$phrase : null;

        if (! $needsName) {
            return $phrase ? [$phrase] : [];
        }

        return $participant?->name_audio_path ? [$phrase ?? $text, $participant->name_audio_url] : [];
    }

    public function savePhrase(SmartEvent $event, string $kind, ?UploadedFile $file): void
    {
        $settings = $event->settings ?: [];
        $this->remove(data_get($settings, 'voice_clips.'.$kind));
        data_set($settings, 'voice_clips.'.$kind, $file?->store($this->folder($event), 'public'));
        $event->update(['settings' => $settings]);
    }

    public function saveName(SmartEvent $event, SmartEventParticipant $participant, ?UploadedFile $file): void
    {
        $this->remove($participant->name_audio_path);
        $participant->update(['name_audio_path' => $file?->store($this->folder($event), 'public')]);
    }

    /** Cocokkan nama file dengan nomor peserta, tanpa memedulikan tanda baca dan huruf besar. */
    public function findByFileName(SmartEvent $event, string $fileName): ?SmartEventParticipant
    {
        $key = fn (string $value) => preg_replace('/[^a-z0-9]/', '', mb_strtolower($value));
        $target = $key(pathinfo($fileName, PATHINFO_FILENAME));

        return $target === '' ? null : $event->participants()->get()->first(fn ($participant) => $key((string) $participant->participant_number) === $target);
    }

    private function folder(SmartEvent $event): string
    {
        return 'smart-events/voice/'.$event->id;
    }

    private function remove(?string $path): void
    {
        if ($path) {
            Storage::disk('public')->delete($path);
        }
    }
}
