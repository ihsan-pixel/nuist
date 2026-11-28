<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SppSiswaVaMaster extends Model
{
    protected $fillable = ['madrasah_id', 'siswa_id', 'kode_bni', 'virtual_account', 'created_by'];
    public function siswa() { return $this->belongsTo(Siswa::class); }
    public function madrasah() { return $this->belongsTo(Madrasah::class); }
}
