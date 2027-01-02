<?php

namespace App\Http\Controllers;

use App\Models\Holiday;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class HolidayController extends Controller
{
    /** Batas rentang sekali input, mencegah salah ketik tahun meliburkan berbulan-bulan. */
    private const MAX_RANGE_DAYS = 31;

    public function index(Request $request)
    {
        $currentYear = now('Asia/Jakarta')->year;
        $requestedYear = $request->query('year');
        $selectedYear = is_string($requestedYear) && preg_match('/^(\d{4}|all)$/', $requestedYear)
            ? $requestedYear
            : (string) $currentYear;

        $allHolidays = Holiday::query()->orderBy('date')->orderBy('id')->get();

        $years = $allHolidays
            ->map(fn (Holiday $holiday) => $holiday->date->year)
            ->push($currentYear)
            ->when($selectedYear !== 'all', fn ($years) => $years->push((int) $selectedYear))
            ->unique()
            ->sortDesc()
            ->values();

        $holidays = $selectedYear === 'all'
            ? $allHolidays
            : $allHolidays->filter(fn (Holiday $holiday) => $holiday->date->year === (int) $selectedYear)->values();

        return view('holidays.index', [
            'holidays' => $holidays,
            'years' => $years,
            'selectedYear' => $selectedYear,
            'typeOptions' => Holiday::typeOptions(),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $this->validatePayload($request);

        $start = Carbon::parse($validated['date']);
        $end = Carbon::parse($validated['end_date'] ?? $validated['date']);

        if ($start->diffInDays($end) >= self::MAX_RANGE_DAYS) {
            throw ValidationException::withMessages([
                'end_date' => 'Rentang hari libur maksimal ' . self::MAX_RANGE_DAYS . ' hari sekali input.',
            ]);
        }

        $this->ensureDatesAvailable($start, $end);

        $count = DB::transaction(function () use ($validated, $start, $end) {
            $count = 0;
            for ($date = $start->copy(); $date->lte($end); $date->addDay()) {
                Holiday::create([
                    'date' => $date->toDateString(),
                    'name' => $validated['name'],
                    'type' => $validated['type'],
                    'description' => $validated['description'] ?? null,
                    'is_active' => $validated['is_active'],
                ]);
                $count++;
            }

            return $count;
        });

        return redirect()
            ->route('holidays.index', ['year' => $start->year])
            ->with('success', $count . ' hari libur berhasil ditambahkan.');
    }

    public function update(Request $request, Holiday $holiday)
    {
        $validated = $this->validatePayload($request, $holiday);
        unset($validated['end_date']);

        $date = Carbon::parse($validated['date']);
        if (!$holiday->date->isSameDay($date) || $holiday->type !== $validated['type']) {
            $this->ensureDatesAvailable($date, $date, $holiday->id);
        }

        $validated['description'] = $validated['description'] ?? null;
        $holiday->update($validated);

        return redirect()
            ->route('holidays.index', ['year' => $date->year])
            ->with('success', 'Hari libur berhasil diperbarui.');
    }

    public function destroy(Holiday $holiday)
    {
        $year = $holiday->date->year;
        $holiday->delete();

        return redirect()
            ->route('holidays.index', ['year' => $year])
            ->with('success', 'Hari libur berhasil dihapus.');
    }

    private function validatePayload(Request $request, ?Holiday $holiday = null): array
    {
        // Jenis lama di luar daftar tetap boleh dipertahankan saat data diedit.
        $types = array_keys(Holiday::typeOptions());
        if ($holiday) {
            $types[] = $holiday->type;
        }

        return $request->validate([
            'date' => ['required', 'date_format:Y-m-d'],
            'end_date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:date'],
            'name' => ['required', 'string', 'max:191'],
            'type' => ['required', Rule::in($types)],
            'description' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['required', 'boolean'],
        ], [
            'date.required' => 'Tanggal wajib diisi.',
            'date.date_format' => 'Format tanggal tidak valid.',
            'end_date.date_format' => 'Format tanggal selesai tidak valid.',
            'end_date.after_or_equal' => 'Tanggal selesai tidak boleh sebelum tanggal mulai.',
            'name.required' => 'Nama hari libur wajib diisi.',
            'name.max' => 'Nama hari libur maksimal 191 karakter.',
            'type.required' => 'Jenis hari libur wajib dipilih.',
            'type.in' => 'Jenis hari libur tidak valid.',
            'description.max' => 'Keterangan maksimal 1000 karakter.',
        ]);
    }

    /** Satu tanggal hanya boleh punya satu data, supaya status aktif/nonaktifnya tidak ambigu. */
    private function ensureDatesAvailable(Carbon $start, Carbon $end, ?int $ignoreId = null): void
    {
        $existing = Holiday::query()
            ->whereDate('date', '>=', $start->toDateString())
            ->whereDate('date', '<=', $end->toDateString())
            ->when($ignoreId, fn ($query) => $query->whereKeyNot($ignoreId))
            ->orderBy('date')
            ->get();

        if ($existing->isNotEmpty()) {
            throw ValidationException::withMessages([
                'date' => 'Tanggal sudah terdaftar: ' . $existing
                    ->map(fn (Holiday $holiday) => $holiday->date->locale('id')->isoFormat('D MMMM YYYY') . ' (' . $holiday->name . ')')
                    ->implode(', ') . '.',
            ]);
        }
    }
}
