<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable implements MustVerifyEmail
{
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'gelar',
        'email',
        'password',
        'role',
        'nuist_id',
        'tempat_lahir',
        'tanggal_lahir',
        'no_hp',
        'kartanu',
        'nip',
        'nuptk',
        'npk',
        'madrasah_id',
        'pendidikan_terakhir',
        'tahun_lulus',
        'program_studi',
        'status_kepegawaian_id',
        'tmt',
        'masa_kerja',
        'ketugasan',
        'mengajar',
        'avatar',
        'face_data',
        'face_id',
        'face_registered_at',
        'face_verification_required',
        'alamat',
        'pemenuhan_beban_kerja_lain',
        'madrasah_id_tambahan',
        'password_changed',
        'is_active',
        'last_seen',
        'jabatan',
        'instansi_asal',
        'is_bpppmnu_member',
        'bpppmnu_jabatan',
        'bpppmnu_instansi_asal',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'tanggal_lahir' => 'date',
        'tmt' => 'date',
        'email_verified_at' => 'datetime',
        'last_seen' => 'datetime',
        'face_registered_at' => 'datetime',
        'face_verification_required' => 'boolean',
        'is_active' => 'boolean',
        'is_bpppmnu_member' => 'boolean',
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($user) {
            if (empty($user->nuist_id)) {
                $user->nuist_id = str_pad(mt_rand(0, 999999), 6, '0', STR_PAD_LEFT);
            }

            if (empty($user->qr_token) && Schema::hasColumn('users', 'qr_token')) {
                $user->qr_token = static::generateQrToken();
            }
        });
    }

    /**
     * Token acak untuk QR identitas, format NU-XXXX-XXXX-XXXX (tanpa karakter yang mudah tertukar).
     */
    public static function generateQrToken(): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

        do {
            $chars = '';
            for ($i = 0; $i < 12; $i++) {
                $chars .= $alphabet[random_int(0, strlen($alphabet) - 1)];
            }
            $token = 'NU-' . implode('-', str_split($chars, 4));
        } while (static::query()->where('qr_token', $token)->exists());

        return $token;
    }

    public function getNamaDenganGelarAttribute(): string
    {
        $name = trim((string) $this->name);
        $gelar = trim((string) $this->gelar);

        if ($gelar === '') {
            return $name;
        }

        $normalizedDegree = preg_replace('/[^a-z0-9]+/', '', Str::lower(Str::ascii($gelar))) ?? '';
        $degreePattern = implode('[^a-z0-9]*', array_map(
            fn (string $character) => preg_quote($character, '/'),
            str_split($normalizedDegree)
        ));
        $asciiName = Str::lower(Str::ascii($name));

        if ($normalizedDegree !== '' && preg_match('/(?:^|[\s,])'.$degreePattern.'[^a-z0-9]*$/i', $asciiName)) {
            return $name;
        }

        return $name === '' ? $gelar : $name.', '.$gelar;
    }

    // Existing code...

    public function statusKepegawaian()
    {
        return $this->belongsTo(StatusKepegawaian::class, 'status_kepegawaian_id');
    }

    /**
     * Jabatan bimbingan konseling tidak dihitung sebagai beban jurnal mengajar.
     */
    public function isExcludedFromTeachingJournal(): bool
    {
        $jobTitle = mb_strtolower(trim(implode(' ', array_filter([
            $this->mengajar,
            $this->jabatan,
            $this->ketugasan,
        ]))));

        return $jobTitle !== '' && (bool) preg_match(
            '/(?:guru\s*bk|guru\s*bimbingan|bimbingan\s*(?:dan|&)?\s*konseling|konseling)/u',
            $jobTitle
        );
    }

    public function madrasah()
    {
        return $this->belongsTo(Madrasah::class, 'madrasah_id');
    }

    public function madrasahTambahan()
    {
        return $this->belongsTo(Madrasah::class, 'madrasah_id_tambahan');
    }

    public function gtkPendataan()
    {
        return $this->hasOne(GtkPendataan::class, 'user_id');
    }

    public function gtkDocuments()
    {
        return $this->hasMany(GtkDocument::class, 'user_id');
    }

    public function mgmpMemberships()
    {
        return $this->hasMany(MgmpMember::class, 'user_id');
    }

    public function simfoni()
    {
        return $this->hasOne(Simfoni::class, 'user_id');
    }

    public function bpppmnuInvitations()
    {
        return $this->hasMany(BpppmnuEventInvitation::class);
    }

    public function bpppmnuMember()
    {
        return $this->hasOne(BpppmnuMember::class);
    }

    public function bpppmnuAttendances()
    {
        return $this->hasMany(BpppmnuEventAttendance::class);
    }

    public function presensis()
    {
        return $this->hasMany(\App\Models\Presensi::class, 'user_id');
    }

    public function pushDeviceTokens()
    {
        return $this->hasMany(PushDeviceToken::class, 'user_id');
    }

    public function registeredAttendanceDevices()
    {
        return $this->hasMany(RegisteredAttendanceDevice::class, 'registered_by');
    }

    public function recordedPresensis()
    {
        return $this->hasMany(\App\Models\Presensi::class, 'recorded_by_user_id');
    }

    public function attendanceKioskLogsAsOperator()
    {
        return $this->hasMany(AttendanceKioskLog::class, 'operator_user_id');
    }

    public function attendanceKioskLogsAsTarget()
    {
        return $this->hasMany(AttendanceKioskLog::class, 'target_user_id');
    }

    public function approvedSppOperatorRegistration()
    {
        return $this->hasOne(SppOperatorRegistration::class, 'approved_user_id');
    }

    public function biometricProfiles()
    {
        return $this->hasMany(BiometricProfile::class);
    }

    public function decodedFaceData(): mixed
    {
        $rawValue = $this->getRawOriginal('face_data');

        if ($rawValue === null || $rawValue === '') {
            return null;
        }

        if (is_array($rawValue)) {
            return $rawValue;
        }

        if (! is_string($rawValue)) {
            return $this->face_data;
        }

        try {
            $decrypted = Crypt::decryptString($rawValue);
            $decoded = json_decode($decrypted, true);

            return json_last_error() === JSON_ERROR_NONE ? $decoded : $decrypted;
        } catch (\Throwable) {
            $decoded = json_decode($rawValue, true);

            return json_last_error() === JSON_ERROR_NONE ? $decoded : $rawValue;
        }
    }

    public function hasFaceEnrollment(): bool
    {
        return ! empty($this->face_registered_at) && ! empty($this->decodedFaceData());
    }

    public function skYayasanRequestsAsEmployee()
    {
        return $this->hasMany(SkYayasanRequest::class, 'employee_id');
    }

    public function skYayasanRequestsAsSubmitter()
    {
        return $this->hasMany(SkYayasanRequest::class, 'submitted_by');
    }

    public function skYayasanRequestsAsReviewer()
    {
        return $this->hasMany(SkYayasanRequest::class, 'reviewed_by');
    }

    public function skYayasanDocumentsAsGenerator()
    {
        return $this->hasMany(SkYayasanDocument::class, 'generated_by');
    }

    public function skYayasanDocumentsAsPublisher()
    {
        return $this->hasMany(SkYayasanDocument::class, 'published_by');
    }

    public function skYayasanImportBatchesAsUploader()
    {
        return $this->hasMany(SkYayasanImportBatch::class, 'uploaded_by');
    }

    public function skYayasanImportBatchesAsReviewer()
    {
        return $this->hasMany(SkYayasanImportBatch::class, 'reviewed_by');
    }

    public function skYayasanImportRows()
    {
        return $this->hasMany(SkYayasanImportRow::class, 'matched_user_id');
    }

    public function skYayasanEmployeeData()
    {
        return $this->hasOne(SkYayasanEmployeeData::class, 'user_id');
    }

    public function faceEnrollmentSessions()
    {
        return $this->hasMany(FaceEnrollmentSession::class);
    }
}
