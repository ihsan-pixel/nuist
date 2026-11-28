<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\TenagaPendidik;
use App\Models\Siswa;
use App\Models\DpsMember;

class Madrasah extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'kabupaten',
        'alamat',
        'latitude',
        'longitude',
        'map_link',
        'logo',
        'polygon_koordinat',
        'polygon_koordinat_2',
        'enable_dual_polygon',
        'hari_kbm',
        'scod',
        'kode_bni',
        // Profile fields
        'tagline',
        'deskripsi_singkat',
        'tahun_berdiri',
        'sejarah',
        'akreditasi',
        'nilai_nilai',
        'visi',
        'misi',
        'keunggulan',
        'fasilitas',
        'jurusan',
        'prestasi',
        'program_unggulan',
        'ekstrakurikuler',
        'testimoni',
        'kepala_sekolah_nama',
        'kepala_sekolah_gelar',
        'kepala_sekolah_sambutan',
        'kepala_sekolah_foto',
        'jumlah_siswa',
        'jumlah_guru',
        'jumlah_jurusan',
        'jumlah_sarana',
        'galeri_foto',
        'video_profile',
        'telepon',
        'email',
        'website',
        'jam_operasional_buka',
        'jam_operasional_tutup',
        'brosur_pdf',
        'faq',
        'alur_pendaftaran',
    // PPDB Settings fields
    'ppdb_status',
        'ppdb_jadwal_buka',
        'ppdb_jadwal_tutup',
        'ppdb_kuota_total',
        'ppdb_jadwal_pengumuman',
        'ppdb_kuota_jurusan',
        'ppdb_jalur',
        'ppdb_biaya_pendaftaran',
        'ppdb_catatan_pengumuman',
    // Presensi schedule overrides
    'presensi_masuk_start',
    'presensi_masuk_end',
    'presensi_pulang_start',
    'presensi_pulang_end',
    'presensi_pulang_jumat',
    'presensi_pulang_sabtu',
    // Note: ppdb contact fields moved to ppdb_pendaftar table. Keep madrasah defaults elsewhere if needed.
    ];

    protected $casts = [
        'misi' => 'array',
        'keunggulan' => 'array',
        'fasilitas' => 'array',
        'jurusan' => 'array',
        'prestasi' => 'array',
        'program_unggulan' => 'array',
        'ekstrakurikuler' => 'array',
        'testimoni' => 'array',
        'galeri_foto' => 'array',
        'faq' => 'array',
        'alur_pendaftaran' => 'array',
        'tahun_berdiri' => 'integer',
        'jumlah_siswa' => 'integer',
        'jumlah_guru' => 'integer',
        'jumlah_jurusan' => 'integer',
        'jumlah_sarana' => 'integer',
        'ppdb_jadwal_buka' => 'datetime',
        'ppdb_jadwal_tutup' => 'datetime',
        'ppdb_jadwal_pengumuman' => 'datetime',
        'ppdb_kuota_jurusan' => 'array',
        'ppdb_jalur' => 'array',
    ];

    // Relasi: satu madrasah punya banyak admin
    public function admins()
    {
        return $this->hasMany(User::class, 'madrasah_id');
    }

    // Relasi: satu madrasah punya banyak tenaga pendidik (dari users table dengan role tenaga_pendidik)
    public function tenagaPendidikUsers()
    {
        return $this->hasMany(User::class, 'madrasah_id')->where('role', 'tenaga_pendidik');
    }

    // Relasi: satu madrasah punya banyak users
    public function users()
    {
        return $this->hasMany(User::class, 'madrasah_id');
    }

    public function sppOperatorRegistration()
    {
        return $this->hasOne(SppOperatorRegistration::class, 'madrasah_id');
    }

    public function siswas()
    {
        return $this->hasMany(Siswa::class, 'madrasah_id');
    }

    public function sppVaMasters()
    {
        return $this->hasMany(SppSiswaVaMaster::class, 'madrasah_id');
    }

    // Relasi lama ke TenagaPendidik model (jika masih diperlukan)
    public function tenagaPendidik()
    {
        return $this->hasMany(TenagaPendidik::class, 'madrasah_id');
    }

    // Relasi: satu madrasah belongs to satu yayasan
    public function yayasan()
    {
        return $this->belongsTo(Yayasan::class);
    }

    // Relasi: satu madrasah punya banyak teaching schedules
    public function teachingSchedules()
    {
        return $this->hasMany(TeachingSchedule::class, 'school_id');
    }

    public function teachingSchedulePeriods()
    {
        return $this->hasMany(TeachingSchedulePeriod::class, 'school_id');
    }

    // Relasi: satu madrasah punya banyak teaching attendances melalui teaching schedules
    public function teachingAttendances()
    {
        return $this->hasManyThrough(TeachingAttendance::class, TeachingSchedule::class, 'school_id', 'teaching_schedule_id');
    }

    public function academicCalendarEvents()
    {
        return $this->hasMany(AcademicCalendarEvent::class, 'school_id');
    }

    // Relasi: satu madrasah punya banyak data tenaga pendidik
    public function dataTenagaPendidik()
    {
        return $this->hasMany(DataTenagaPendidik::class);
    }

    // Relasi: satu madrasah punya banyak PPDB settings
    public function ppdbSettings()
    {
        return $this->hasMany(PPDBSetting::class, 'sekolah_id');
    }

    // Relasi: satu madrasah punya banyak anggota DPS
    public function dpsMembers()
    {
        return $this->hasMany(DpsMember::class, 'madrasah_id');
    }

    public function skYayasanRequests()
    {
        return $this->hasMany(SkYayasanRequest::class, 'madrasah_id');
    }

    public function skYayasanImportBatches()
    {
        return $this->hasMany(SkYayasanImportBatch::class, 'madrasah_id');
    }

    public function attendanceDevices()
    {
        return $this->hasMany(RegisteredAttendanceDevice::class, 'madrasah_id');
    }

    public function attendanceKioskLogs()
    {
        return $this->hasMany(AttendanceKioskLog::class, 'madrasah_id');
    }
}
