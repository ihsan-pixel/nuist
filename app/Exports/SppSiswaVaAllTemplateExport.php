<?php
namespace App\Exports;
use App\Models\Madrasah;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
class SppSiswaVaAllTemplateExport implements FromArray, WithHeadings, ShouldAutoSize
{
    public function headings(): array { return ['SISWA_ID','SCOD','NAMA_SEKOLAH','NISN','NAMA_SISWA','KELAS','EMAIL_SISWA','NO_HP_SISWA','KODE_BNI','VA_NUMBER']; }
    public function array(): array { return Madrasah::with(['siswas' => fn ($q) => $q->where('is_active', true)->orderBy('nama_lengkap')])->orderByRaw("CASE WHEN scod IS NULL OR scod = '' THEN 1 ELSE 0 END")->orderByRaw('CAST(scod AS UNSIGNED)')->orderBy('scod')->get()->flatMap(fn ($m) => $m->siswas->map(fn ($s) => [$s->id,$m->scod,$m->name,$s->nisn,$s->nama_lengkap,$s->kelas,$s->email,$s->no_hp,$m->kode_bni,'']))->all(); }
}
