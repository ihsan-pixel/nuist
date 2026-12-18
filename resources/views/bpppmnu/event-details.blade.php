<dl>
@foreach(['type'=>'Jenis kegiatan','organizer'=>'Penyelenggara','location_name'=>'Lokasi'] as $field => $label)
@if($event->$field)<dt>{{ $label }}</dt><dd class="bpp-detail">{{ $event->$field }}</dd>@endif
@endforeach
<dt>Waktu kegiatan (WIB)</dt><dd>{{ $event->start_at->format('d-m-Y H:i') }} – {{ $event->end_at->format('d-m-Y H:i') }}</dd>
<dt>Periode presensi (WIB)</dt><dd>{{ $event->attendance_open_at->format('d-m-Y H:i') }} – {{ $event->attendance_close_at->format('d-m-Y H:i') }}</dd>
@if($event->relationLoaded('sessions') ? $event->sessions->isNotEmpty() : $event->sessions()->exists())
<dt>Sesi presensi (WIB)</dt><dd>@foreach(($event->relationLoaded('sessions') ? $event->sessions : $event->sessions()->get()) as $item)<div>{{ $item->title }}: {{ $item->start_at->format('d-m-Y H:i') }} – {{ $item->end_at->format('H:i') }} <span class="text-muted small">(presensi {{ $item->attendance_open_at->format('H:i') }}–{{ $item->attendance_close_at->format('H:i') }})</span></div>@endforeach</dd>
@endif
@if($event->meeting_url)<dt>Link alamat/lokasi kegiatan</dt><dd><a href="{{ $event->meeting_url }}" target="_blank" rel="noopener noreferrer">Buka lokasi kegiatan</a></dd>@endif
</dl>
