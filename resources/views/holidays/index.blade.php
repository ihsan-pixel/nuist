@extends('layouts.master')

@section('title', 'Hari Libur')

@section('css')
<link href="{{ asset('build/libs/datatables.net-bs4/css/dataTables.bootstrap4.min.css') }}" rel="stylesheet" type="text/css" />
@endsection

@section('content')
@component('components.breadcrumb')
    @slot('li_1') Kalender Akademik @endslot
    @slot('title') Hari Libur @endslot
@endcomponent

@php
    $editingId = old('_holiday_id');
    $isEditing = filled($editingId);
@endphp

<div class="row">
    <div class="col-12">
        @if(session('success'))
            <div class="alert alert-success" role="status">{{ session('success') }}</div>
        @endif

        <div class="card">
            <div class="card-body">
                <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3 mb-3">
                    <div>
                        <h4 class="card-title mb-1">Daftar Hari Libur</h4>
                        <p class="text-muted mb-0">
                            Berlaku untuk semua sekolah. Pada tanggal libur aktif, guru tidak wajib presensi dan mengajar, kecuali petugas piket yang disetujui.
                        </p>
                    </div>
                    <button type="button" class="btn btn-primary flex-shrink-0" data-bs-toggle="modal" data-bs-target="#holidayModal" data-holiday-create>
                        <i class="bx bx-plus"></i> Tambah Hari Libur
                    </button>
                </div>

                <div class="alert alert-info">
                    <i class="bx bx-info-circle me-1"></i>
                    Perubahan langsung memengaruhi presensi, jurnal mengajar, dan laporan, termasuk rekap untuk tanggal yang sudah lewat.
                </div>

                <form method="GET" action="{{ route('holidays.index') }}" class="row g-2 align-items-end mb-3">
                    <div class="col-8 col-md-4 col-lg-3">
                        <label class="form-label" for="year">Tahun</label>
                        <select name="year" id="year" class="form-select">
                            <option value="all" @selected($selectedYear === 'all')>Semua tahun</option>
                            @foreach($years as $year)
                                <option value="{{ $year }}" @selected($selectedYear === (string) $year)>{{ $year }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-auto">
                        <button type="submit" class="btn btn-outline-primary">Terapkan</button>
                    </div>
                </form>

                @if($holidays->isEmpty())
                    <div class="text-center py-5">
                        <i class="bx bx-calendar-x display-5 text-muted"></i>
                        <h5 class="mt-3 mb-2">Belum ada hari libur{{ $selectedYear === 'all' ? '' : ' untuk tahun ' . $selectedYear }}</h5>
                        <p class="text-muted mb-0">Tambahkan hari libur agar presensi dan laporan menyesuaikan.</p>
                    </div>
                @else
                    <div class="table-responsive">
                        <table id="holidays-table" class="table table-bordered align-middle w-100">
                            <thead class="table-light">
                                <tr>
                                    <th>Tanggal</th>
                                    <th>Hari</th>
                                    <th>Nama Hari Libur</th>
                                    <th>Jenis</th>
                                    <th>Status</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($holidays as $holiday)
                                    @php $dateLabel = $holiday->date->locale('id')->isoFormat('D MMMM YYYY'); @endphp
                                    <tr>
                                        <td class="text-nowrap" data-order="{{ $holiday->date->format('Y-m-d') }}">{{ $dateLabel }}</td>
                                        <td>{{ $holiday->date->locale('id')->isoFormat('dddd') }}</td>
                                        <td>
                                            <div class="fw-semibold">{{ $holiday->name }}</div>
                                            @if($holiday->description)
                                                <small class="text-muted">{{ \Illuminate\Support\Str::limit($holiday->description, 110) }}</small>
                                            @endif
                                        </td>
                                        <td><span class="badge bg-info-subtle text-info border border-info-subtle">{{ $holiday->type_label }}</span></td>
                                        <td>
                                            <span class="badge {{ $holiday->is_active ? 'bg-success' : 'bg-secondary' }}">{{ $holiday->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                                        </td>
                                        <td class="text-nowrap">
                                            <button
                                                type="button"
                                                class="btn btn-sm btn-outline-primary"
                                                data-bs-toggle="modal"
                                                data-bs-target="#holidayModal"
                                                data-holiday="{{ json_encode([
                                                    'id' => $holiday->id,
                                                    'date' => $holiday->date->format('Y-m-d'),
                                                    'name' => $holiday->name,
                                                    'type' => $holiday->type,
                                                    'type_label' => $holiday->type_label,
                                                    'description' => $holiday->description,
                                                    'is_active' => $holiday->is_active,
                                                ]) }}"
                                                aria-label="Edit {{ $holiday->name }}, {{ $dateLabel }}"
                                            >Edit</button>
                                            <form
                                                action="{{ route('holidays.destroy', $holiday) }}"
                                                method="POST"
                                                class="d-inline"
                                                data-confirm="Hapus {{ $holiday->name }} ({{ $dateLabel }})? Tanggal ini akan kembali dihitung sebagai hari biasa."
                                            >
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-outline-danger" aria-label="Hapus {{ $holiday->name }}, {{ $dateLabel }}">Hapus</button>
                                            </form>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="holidayModal" tabindex="-1" aria-labelledby="holidayModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-scrollable">
        <form
            id="holidayForm"
            class="modal-content"
            method="POST"
            action="{{ $isEditing ? route('holidays.update', $editingId) : route('holidays.store') }}"
            data-store-url="{{ route('holidays.store') }}"
            data-update-url="{{ route('holidays.update', '__ID__') }}"
        >
            @csrf
            <input type="hidden" name="_method" value="PUT" id="holidayMethod" @disabled(!$isEditing)>
            <input type="hidden" name="_holiday_id" id="holidayId" value="{{ $editingId }}">
            <div class="modal-header">
                <h5 class="modal-title" id="holidayModalTitle">{{ $isEditing ? 'Edit Hari Libur' : 'Tambah Hari Libur' }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-sm-6">
                        <label class="form-label" for="holidayDate">Tanggal</label>
                        <input type="date" name="date" id="holidayDate" class="form-control @error('date') is-invalid @enderror" value="{{ old('date') }}" required>
                        @error('date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-sm-6 {{ $isEditing ? 'd-none' : '' }}" id="holidayEndDateGroup">
                        <label class="form-label" for="holidayEndDate">Sampai tanggal <span class="text-muted">(opsional)</span></label>
                        <input type="date" name="end_date" id="holidayEndDate" class="form-control @error('end_date') is-invalid @enderror" value="{{ old('end_date') }}" @disabled($isEditing)>
                        @error('end_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        <div class="form-text">Isi untuk libur beberapa hari berurutan.</div>
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="holidayName">Nama Hari Libur</label>
                        <input type="text" name="name" id="holidayName" maxlength="191" class="form-control @error('name') is-invalid @enderror" value="{{ old('name') }}" placeholder="Contoh: Hari Raya Idul Fitri" required>
                        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="holidayType">Jenis</label>
                        <select name="type" id="holidayType" class="form-select @error('type') is-invalid @enderror" required>
                            @foreach($typeOptions as $value => $label)
                                <option value="{{ $value }}" @selected(old('type', 'national') === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('type')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="holidayDescription">Keterangan <span class="text-muted">(opsional)</span></label>
                        <textarea name="description" id="holidayDescription" rows="2" maxlength="1000" class="form-control @error('description') is-invalid @enderror">{{ old('description') }}</textarea>
                        @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12">
                        <input type="hidden" name="is_active" value="0">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" role="switch" id="holidayActive" name="is_active" value="1" @checked(old('is_active', '1') === '1')>
                            <label class="form-check-label" for="holidayActive">Aktif (dihitung sebagai hari libur)</label>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan</button>
            </div>
        </form>
    </div>
</div>
@endsection

@section('script')
<script src="{{ asset('build/libs/datatables.net/js/jquery.dataTables.min.js') }}"></script>
<script src="{{ asset('build/libs/datatables.net-bs4/js/dataTables.bootstrap4.min.js') }}"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const modal = document.getElementById('holidayModal');
    const form = document.getElementById('holidayForm');
    const byId = (id) => document.getElementById(id);

    function fillForm(holiday) {
        const isEdit = holiday !== null;
        form.querySelectorAll('.is-invalid').forEach((field) => field.classList.remove('is-invalid'));
        form.action = isEdit ? form.dataset.updateUrl.replace('__ID__', holiday.id) : form.dataset.storeUrl;
        byId('holidayMethod').disabled = !isEdit;
        byId('holidayId').value = isEdit ? holiday.id : '';
        byId('holidayModalTitle').textContent = isEdit ? 'Edit Hari Libur' : 'Tambah Hari Libur';
        byId('holidayEndDateGroup').classList.toggle('d-none', isEdit);
        byId('holidayEndDate').disabled = isEdit;
        byId('holidayEndDate').value = '';
        byId('holidayDate').value = isEdit ? holiday.date : '';
        byId('holidayName').value = isEdit ? holiday.name : '';
        byId('holidayDescription').value = isEdit ? (holiday.description || '') : '';
        byId('holidayActive').checked = isEdit ? holiday.is_active : true;

        // Pertahankan jenis lama yang tidak ada di daftar pilihan.
        const type = byId('holidayType');
        type.querySelectorAll('[data-legacy]').forEach((option) => option.remove());
        const value = isEdit ? holiday.type : 'national';
        if (![...type.options].some((option) => option.value === value)) {
            const option = new Option(holiday.type_label, value);
            option.dataset.legacy = '1';
            type.add(option);
        }
        type.value = value;
    }

    modal.addEventListener('show.bs.modal', function (event) {
        const trigger = event.relatedTarget;
        if (!trigger) return; // dibuka ulang karena validasi gagal: isian lama dipertahankan
        fillForm(trigger.dataset.holiday ? JSON.parse(trigger.dataset.holiday) : null);
    });

    document.addEventListener('submit', function (event) {
        const message = event.target.dataset.confirm;
        if (message && !window.confirm(message)) event.preventDefault();
    });

    if (byId('holidays-table')) {
        $('#holidays-table').DataTable({
            autoWidth: false,
            order: [[0, 'asc']],
            pageLength: 25,
            columnDefs: [{ targets: 5, orderable: false, searchable: false }],
            language: {
                search: 'Cari:',
                lengthMenu: 'Tampilkan _MENU_ data',
                info: 'Menampilkan _START_–_END_ dari _TOTAL_ data',
                infoEmpty: 'Tidak ada data',
                infoFiltered: '(disaring dari _MAX_ data)',
                zeroRecords: 'Data tidak ditemukan',
                paginate: { previous: 'Sebelumnya', next: 'Berikutnya' }
            }
        });
    }

    @if($errors->any())
        bootstrap.Modal.getOrCreateInstance(modal).show();
    @endif
});
</script>
@endsection
