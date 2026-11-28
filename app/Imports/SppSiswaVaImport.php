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
    public function __construct(private ?Madrasah $madrasah, private ?int $createdBy = null, private bool $allSchools = false) {}
    public function collection(Collection $rows): void
    {
        foreach ($rows as $index => $row) {
            $line = $index + 2;
            $va = preg_replace('/\D+/', '', (string) ($row['va_number'] ?? ''));
            if ($va === '') continue;
            if (strlen($va) < 5) throw new \InvalidArgumentException("Baris {$line}: VA Number tidak valid.");
            $madrasah = $this->madrasah ?: Madrasah::where('scod', trim((string) ($row['scod'] ?? '')))->first();
            if (!$madrasah) throw new \InvalidArgumentException("Baris {$line}: SCOD sekolah tidak ditemukan.");
            $student = Siswa::where('madrasah_id', $madrasah->id)->whereKey((int) ($row['siswa_id'] ?? 0))->first();
            if (!$student && filled($row['nisn'] ?? null)) $student = Siswa::where('madrasah_id', $madrasah->id)->where('nisn', trim((string) $row['nisn']))->first();
            if (!$student && $this->allSchools) { $student = Siswa::create(['madrasah_id'=>$madrasah->id,'scod'=>$madrasah->scod,'nisn'=>trim((string)($row['nisn']??'')),'nama_lengkap'=>trim((string)($row['nama_siswa']??'')),'kelas'=>trim((string)($row['kelas']??'')),'email'=>trim((string)($row['email_siswa']??'')) ?: null,'no_hp'=>trim((string)($row['no_hp_siswa']??'')) ?: null,'nama_madrasah'=>$madrasah->name,'is_active'=>true]); }
            if (!$student) throw new \InvalidArgumentException("Baris {$line}: siswa tidak ditemukan pada sekolah ini.");
            $vaOwner = SppSiswaVaMaster::where('virtual_account', $va)->first();
            if ($vaOwner && ((int) $vaOwner->siswa_id !== (int) $student->id || (int) $vaOwner->madrasah_id !== (int) $madrasah->id)) {
                $ownerName = $vaOwner->siswa?->nama_lengkap ?: 'siswa lain';
                throw new \InvalidArgumentException("Baris {$line}: VA {$va} sudah digunakan oleh {$ownerName}. Gunakan nomor VA yang berbeda.");
            }
            SppSiswaVaMaster::updateOrCreate(['madrasah_id' => $madrasah->id, 'siswa_id' => $student->id], ['kode_bni' => $madrasah->kode_bni, 'virtual_account' => $va, 'created_by' => $this->createdBy]);
            $this->saved++;
        }
    }
}
