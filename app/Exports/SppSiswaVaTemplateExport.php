<?php
namespace App\Exports;

use App\Models\Madrasah;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;

class SppSiswaVaTemplateExport implements FromArray, WithHeadings, ShouldAutoSize
{
    public function __construct(private Madrasah $madrasah) {}
    public function headings(): array { return ['SISWA_ID', 'NISN', 'NAMA_SISWA', 'KELAS', 'SCOD', 'KODE_BNI', 'VA_NUMBER']; }
    public function array(): array
    {
        return $this->madrasah->siswas()->where('is_active', true)->orderBy('nama_lengkap')->get()->map(fn ($s) => [$s->id, $s->nisn, $s->nama_lengkap, $s->kelas, $this->madrasah->scod, $this->madrasah->kode_bni, ''])->all();
    }
}
