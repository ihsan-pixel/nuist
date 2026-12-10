<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SmartEventImportReport extends Model
{
    protected $table = 'smart_event_import_reports';
    protected $fillable = ['event_id', 'user_id', 'filename', 'total_rows', 'created_rows', 'duplicate_rows', 'invalid_rows', 'errors'];
    protected $casts = ['errors' => 'array'];
    public function event() { return $this->belongsTo(SmartEvent::class, 'event_id'); }
}
