<?php

namespace App\Http\Controllers;

use App\Models\Madrasah;
use App\Models\Siswa;
use App\Models\SppSiswaVaMaster;
use App\Exports\SppSiswaVaTemplateExport;
use App\Exports\SppSiswaVaAllTemplateExport;
use App\Imports\SppSiswaVaImport;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SppSiswaVaController extends Controller
{
    public function index(Request $request)
    {
        $user = auth()->user();
        if ($user->role === 'super_admin') {
            $schools = Madrasah::query()
                ->withCount(['siswas as active_students_count' => fn ($q) => $q->where('is_active', true)])
                ->withCount(['sppVaMasters as active_va_count'])
                ->orderByRaw("CASE WHEN scod IS NULL OR scod = '' THEN 1 ELSE 0 END")
                ->orderByRaw('CAST(scod AS UNSIGNED)')->orderBy('scod')->orderBy('name')->get();
            return view('spp-siswa.va-schools', compact('schools'));
        }
        $restricted = in_array($user->role, ['admin_spp', 'admin'], true);
        $madrasahId = $restricted ? (int) $user->madrasah_id : $request->integer('madrasah_id');
        $madrasahs = $restricted
            ? Madrasah::whereKey($user->madrasah_id)->get()
            : Madrasah::orderByRaw("CASE WHEN scod IS NULL OR scod = '' THEN 1 ELSE 0 END")
                ->orderByRaw('CAST(scod AS UNSIGNED)')
                ->orderBy('scod')
                ->orderBy('name')
                ->get();
        $students = Siswa::where('madrasah_id', $madrasahId)->where('is_active', true)->orderBy('nama_lengkap')->get();
        $vas = SppSiswaVaMaster::with(['siswa', 'madrasah'])->when($madrasahId, fn ($q) => $q->where('madrasah_id', $madrasahId))->latest()->paginate(20)->withQueryString();
        return view('spp-siswa.va-number', compact('madrasahs', 'students', 'vas', 'madrasahId', 'restricted'));
    }

    public function schoolDetail(Madrasah $madrasah)
    {
        $user = auth()->user();
        abort_if(in_array($user->role, ['admin_spp', 'admin'], true) && (int) $user->madrasah_id !== (int) $madrasah->id, 403);
        $students = Siswa::where('madrasah_id', $madrasah->id)->where('is_active', true)->with('sppVaMasters')->orderBy('nama_lengkap')->paginate(25);
        return view('spp-siswa.va-school-detail', compact('madrasah', 'students'));
    }

    public function downloadTemplate(Madrasah $madrasah): BinaryFileResponse
    {
        abort_unless(auth()->user()->role === 'super_admin', 403);
        abort_if(auth()->user()->role === 'admin_spp' && (int) auth()->user()->madrasah_id !== (int) $madrasah->id, 403);
        return Excel::download(new SppSiswaVaTemplateExport($madrasah), 'template-va-'.$madrasah->scod.'.xlsx');
    }

    public function importSchool(Request $request, Madrasah $madrasah)
    {
        abort_unless(auth()->user()->role === 'super_admin', 403);
        abort_if(in_array(auth()->user()->role, ['admin_spp', 'admin'], true) && (int) auth()->user()->madrasah_id !== (int) $madrasah->id, 403);
        $validated = $request->validate(['file' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:5120']]);
        $import = new SppSiswaVaImport($madrasah, auth()->id());
        try { Excel::import($import, $validated['file']); } catch (\Throwable $e) { return back()->withErrors(['file' => $e->getMessage()]); }
        $message = "{$import->saved} VA siswa berhasil diimpor.";
        if ($import->skipped > 0) $message .= " {$import->skipped} VA duplikat dilewati.";
        return back()->with('success', $message);
    }

    public function downloadAllTemplate(): BinaryFileResponse
    {
        abort_unless(auth()->user()->role === 'super_admin', 403);
        return Excel::download(new SppSiswaVaAllTemplateExport(), 'template-va-semua-sekolah.xlsx');
    }

    public function importAll(Request $request)
    {
        abort_unless(auth()->user()->role === 'super_admin', 403);
        $validated = $request->validate(['file' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:10240']]);
        $import = new SppSiswaVaImport(null, auth()->id(), true);
        try { Excel::import($import, $validated['file']); } catch (\Throwable $e) { return back()->withErrors(['file' => $e->getMessage()]); }
        $message = "{$import->saved} VA berhasil diimpor dan data siswa baru otomatis ditambahkan.";
        if ($import->skipped > 0) $message .= " {$import->skipped} VA duplikat dilewati.";
        return back()->with('success', $message);
    }

    public function inputPage()
    {
        abort_unless(auth()->user()->role === 'super_admin', 403);
        $restricted = false; $madrasahId = null;
        $madrasahs = Madrasah::orderByRaw("CASE WHEN scod IS NULL OR scod = '' THEN 1 ELSE 0 END")->orderByRaw('CAST(scod AS UNSIGNED)')->orderBy('scod')->orderBy('name')->get();
        $students = Siswa::where('is_active', true)->orderBy('madrasah_id')->orderBy('nama_lengkap')->get();
        $vas = SppSiswaVaMaster::with(['siswa', 'madrasah'])->latest()->paginate(20);
        return view('spp-siswa.va-number', compact('madrasahs', 'students', 'vas', 'madrasahId', 'restricted'));
    }

    public function store(Request $request)
    {
        $user = auth()->user();
        $restricted = in_array($user->role, ['admin_spp', 'admin'], true);
        $validated = $request->validate([
            'madrasah_id' => ['required', 'integer', $restricted ? Rule::in([$user->madrasah_id]) : Rule::exists('madrasahs', 'id')],
            'siswa_id' => ['required', 'integer', Rule::exists('siswa', 'id')],
            'kode_bni' => ['nullable', 'string', 'max:30'],
            'virtual_account' => ['required', 'string', 'max:30', 'regex:/^[0-9]+$/', 'unique:spp_siswa_va_masters,virtual_account'],
        ]);
        abort_unless(Siswa::whereKey($validated['siswa_id'])->where('madrasah_id', $validated['madrasah_id'])->exists(), 422, 'Siswa tidak sesuai dengan madrasah.');
        SppSiswaVaMaster::updateOrCreate(['madrasah_id' => $validated['madrasah_id'], 'siswa_id' => $validated['siswa_id']], $validated + ['created_by' => auth()->id()]);
        return back()->with('success', 'VA siswa berhasil disimpan. Nomor tagihan dan nominal belum diproses.');
    }

    public function destroy(SppSiswaVaMaster $va)
    {
        $user = auth()->user();
        abort_if(in_array($user->role, ['admin_spp', 'admin'], true) && (int) $va->madrasah_id !== (int) $user->madrasah_id, 403);
        $va->delete();
        return back()->with('success', 'VA siswa berhasil dihapus.');
    }

    public function storeSchoolBniCode(Request $request)
    {
        abort_unless(auth()->user()->role === 'super_admin', 403);
        $validated = $request->validate(['madrasah_id' => ['required', 'exists:madrasahs,id'], 'kode_bni' => ['required', 'digits_between:5,6']]);
        Madrasah::whereKey($validated['madrasah_id'])->update(['kode_bni' => $validated['kode_bni']]);
        return back()->with('success', 'Kode BNI sekolah berhasil disimpan.');
    }
}
