<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithHeadings;
use PhpOffice\PhpSpreadsheet\Cell\StringValueBinder;

class SmartEventParticipantTemplateExport extends StringValueBinder implements FromArray, WithCustomValueBinder, WithHeadings, ShouldAutoSize
{
    public function headings(): array { return ['full_name', 'organization', 'position', 'category', 'greeting_name', 'group_name', 'is_vip']; }
    public function array(): array { return [['Nama Peserta', 'Instansi Contoh', 'Jabatan', 'Peserta', 'Yang Kami Hormati', 'Kelompok', '0']]; }
}
