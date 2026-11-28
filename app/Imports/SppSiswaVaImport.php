<?php
namespace App\Imports;

use App\Models\Madrasah;
use App\Models\Siswa;
use App\Models\SppSiswaVaMaster;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class SppSiswaVaImport implements ToCollection, WithHeadingRow
{
    public int $saved = 0;
    public function __construct(private Madrasah $madrasah, private ?int $createdBy = null) {}
    public function collection(Collection $rows): void
    {
        foreach ($rows as $index => $row) {
            $line = $index + 2;
            $va = preg_replace('/\D+/', '', (string) ($row['va_number'] ?? ''));
            if ($va === '') continue;
            if (strlen($va) < 5) throw new \InvalidArgumentException("Baris {$line}: VA Number tidak valid.");
            $student = Siswa::where('madrasah_id', $this->madrasah->id)->whereKey((int) ($row['siswa_id'] ?? 0))->first();
            if (!$student && filled($row['nisn'] ?? null)) $student = Siswa::where('madrasah_id', $this->madrasah->id)->where('nisn', trim((string) $row['nisn']))->first();
            if (!$student) throw new \InvalidArgumentException("Baris {$line}: siswa tidak ditemukan pada sekolah ini.");
            SppSiswaVaMaster::updateOrCreate(['madrasah_id' => $this->madrasah->id, 'siswa_id' => $student->id], ['kode_bni' => $this->madrasah->kode_bni, 'virtual_account' => $va, 'created_by' => $this->createdBy]);
            $this->saved++;
        }
    }
}
