<?php

namespace App\Http\Controllers;

use App\Models\SmartEvent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/** Logo penyelenggara dan sponsor yang tampil di layar sambutan, disimpan di settings.screen_logos. */
class SmartEventLogoController extends Controller
{
    private const MAX_LOGOS = 8;

    public function store(Request $request, SmartEvent $event)
    {
        $this->ensure($request, $event);
        $request->validate([
            'logos' => 'required|array|max:'.self::MAX_LOGOS,
            'logos.*' => 'file|mimes:png,jpg,jpeg,webp|max:2048|dimensions:max_width=5000,max_height=5000',
        ], [
            'logos.required' => 'Pilih minimal satu file logo.',
            'logos.*.mimes' => 'Logo harus berformat PNG, JPG, atau WEBP.',
            'logos.*.max' => 'Ukuran tiap logo maksimal 2 MB.',
        ]);

        $logos = $this->logos($event);
        $files = $request->file('logos');
        if (count($logos) + count($files) > self::MAX_LOGOS) {
            throw ValidationException::withMessages(['logos' => 'Maksimal '.self::MAX_LOGOS.' logo. Hapus salah satu dulu.']);
        }
        foreach ($files as $file) {
            $logos[] = $file->store('smart-events/logos/'.$event->id, 'public');
        }
        $this->save($event, $logos);

        return back()->with('success', 'Logo ditambahkan.');
    }

    public function destroy(Request $request, SmartEvent $event, int $index)
    {
        $this->ensure($request, $event);
        $logos = $this->logos($event);
        abort_unless(isset($logos[$index]), 404);
        Storage::disk('public')->delete($logos[$index]);
        unset($logos[$index]);
        $this->save($event, $logos);

        return back()->with('success', 'Logo dihapus.');
    }

    /** Geser satu logo ke urutan sebelumnya. */
    public function moveUp(Request $request, SmartEvent $event, int $index)
    {
        $this->ensure($request, $event);
        $logos = $this->logos($event);
        abort_unless($index > 0 && isset($logos[$index]), 404);
        [$logos[$index - 1], $logos[$index]] = [$logos[$index], $logos[$index - 1]];
        $this->save($event, $logos);

        return back();
    }

    private function logos(SmartEvent $event): array
    {
        return array_values(data_get($event->settings, 'screen_logos', []));
    }

    private function save(SmartEvent $event, array $logos): void
    {
        $event->update(['settings' => array_merge($event->settings ?: [], ['screen_logos' => array_values($logos)])]);
    }

    private function ensure(Request $request, SmartEvent $event): void
    {
        abort_unless($event->allows($request->user(), 'display.manage'), 403);
    }
}
