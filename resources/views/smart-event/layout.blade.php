@extends('layouts.master')

@section('title', 'Smart Event')

@section('css')
<link rel="stylesheet" href="{{ asset('css/smart-event.css') }}?v={{ @filemtime(public_path('css/smart-event.css')) }}">
@endsection

@section('content')
@php
    // Diambil dari rute, bukan dari variabel view: $event bisa tertimpa perulangan di halaman daftar.
    $current = request()->route('event');
    $current = $current instanceof \App\Models\SmartEvent ? $current : null;

    // [izin, rute, pola aktif, ikon, label]
    $tabs = $current ? array_filter([
        ['event.manage', 'events.show', 'events.show|events.edit', 'bx-grid-alt', 'Ringkasan'],
        ['event.manage', 'sessions.index', 'sessions.*', 'bx-time', 'Sesi'],
        ['participants.manage', 'participants.index', 'participants.*', 'bx-group', 'Peserta'],
        ['event.manage', 'categories.index', 'categories.*', 'bx-purchase-tag', 'Kategori'],
        ['participants.manage', 'cards.index', 'cards.*', 'bx-id-card', 'Smart ID Card'],
        ['event.manage', 'access.index', 'access.*', 'bx-shield-quarter', 'Akses'],
        ['attendance.scan', 'registration.desk', 'registration.desk|registration.onsite', 'bx-qr-scan', 'Registrasi'],
        ['participants.manage', 'registration.monitor', 'registration.monitor', 'bx-list-check', 'Monitor'],
        ['participants.manage', 'attendance.dashboard', 'attendance.*', 'bx-user-check', 'Kehadiran'],
        ['display.manage', 'welcome.controller', 'welcome.controller', 'bx-volume-full', 'Sambutan'],
        ['display.manage', 'displays.index', 'displays.*', 'bx-desktop', 'Display'],
        ['protocol.manage', 'vip.index', 'vip.*', 'bx-star', 'Protokol VIP'],
    ], fn ($tab) => $tab[0] === 'attendance.scan' ? $current->allowsScanning(auth()->user()) : $current->allows(auth()->user(), $tab[0])) : [];
@endphp

@component('components.breadcrumb')
    @slot('li_1') Smart Event @endslot
    @slot('title') {{ $current?->name ?? (request()->routeIs('smart-event.dashboard') ? 'Dashboard Smart Event' : 'Kelola Event') }} @endslot
@endcomponent

<div class="row se-page">
    <div class="col-12">
        <div class="card se-shell">
            <nav class="se-tabs" aria-label="Navigasi Smart Event">
                <a href="{{ route('smart-event.dashboard') }}" class="{{ request()->routeIs('smart-event.dashboard') ? 'active' : '' }}"><i class="bx bx-home-circle" aria-hidden="true"></i>Dashboard</a>
                <a href="{{ route('smart-event.events.index') }}" class="{{ request()->routeIs('smart-event.events.index', 'smart-event.events.create') ? 'active' : '' }}"><i class="bx bx-calendar-event" aria-hidden="true"></i>Semua event</a>
                @if($tabs)<span class="se-tabs-divider" aria-hidden="true"></span>@endif
                @foreach($tabs as [, $route, $match, $icon, $text])
                    @php($active = request()->routeIs(...array_map(fn ($name) => 'smart-event.'.$name, explode('|', $match))))
                    <a href="{{ route('smart-event.'.$route, $current) }}" class="{{ $active ? 'active' : '' }}" @if($active) aria-current="page" @endif><i class="bx {{ $icon }}" aria-hidden="true"></i>{{ $text }}</a>
                @endforeach
            </nav>
            <div class="card-body se-content">
                @if(session('success'))<div class="alert alert-success mt-3" role="status">{{ session('success') }}</div>@endif
                @if($errors->any())<div class="alert alert-danger mt-3" role="alert">@foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>@endif
                @yield('smart-event-content')
            </div>
        </div>
    </div>
</div>
<script>
    // Di layar sempit tab digeser mendatar: tampilkan tab yang sedang aktif.
    const tabs = document.querySelector('.se-tabs'), activeTab = tabs.querySelector('a.active');
    if (activeTab && tabs.scrollWidth > tabs.clientWidth) tabs.scrollLeft = activeTab.offsetLeft - tabs.offsetLeft - 16;
</script>
@endsection
