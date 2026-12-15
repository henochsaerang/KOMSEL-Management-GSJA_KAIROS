@extends('layouts.app')

@section('title', 'Dashboard Partners')

@section('konten')
<div class="container-fluid py-4">
    
    {{-- WELCOME BANNER --}}
    <div class="row mb-4">
        <div class="col-12">
            <div class="card border-0 shadow-sm overflow-hidden" style="background: linear-gradient(87deg, #5e72e4 0, #825ee4 100%); border-radius: 1rem;">
                <div class="card-body p-4 text-white d-flex align-items-center justify-content-between">
                    <div>
                        <h3 class="mb-1 fw-bold">Shalom, {{ Auth::user()->name }}!</h3>
                        <p class="mb-0 opacity-8">Selamat melayani di komsel. Berikut ringkasan pelayanan Anda.</p>
                    </div>
                    <div class="d-none d-md-block opacity-50">
                        <i class="bi bi-people-fill display-3"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- STATISTIK CARDS --}}
    <div class="row g-4 mb-4">
        
        {{-- CARD 1: TOTAL ANGGOTA --}}
        <div class="col-xl-4 col-md-6">
            <div class="card border-0 shadow-sm h-100" style="border-radius: 1rem; background: var(--element-bg);">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-uppercase text-muted fw-bold mb-2 small ls-1">Anggota Komsel</h6>
                            <span class="h2 font-weight-bold mb-0 text-body">{{ $totalAnggota }}</span>
                            <span class="text-muted small ms-2">Jiwa</span>
                        </div>
                        <div class="icon icon-shape bg-primary text-white rounded-circle shadow p-3 d-flex align-items-center justify-content-center" style="width: 50px; height: 50px;">
                            <i class="bi bi-people fs-4"></i>
                        </div>
                    </div>
                    <div class="mt-3">
                        <a href="{{ route('daftarKomsel') }}" class="small text-primary fw-bold text-decoration-none stretched-link">
                            Lihat Detail <i class="bi bi-arrow-right ms-1"></i>
                        </a>
                    </div>
                </div>
            </div>
        </div>

        {{-- CARD 2: KUNJUNGAN BULAN INI --}}
        <div class="col-xl-4 col-md-6">
            <div class="card border-0 shadow-sm h-100" style="border-radius: 1rem; background: var(--element-bg);">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-uppercase text-muted fw-bold mb-2 small ls-1">Kunjungan (Bulan Ini)</h6>
                            <span class="h2 font-weight-bold mb-0 text-body">{{ $kunjunganBulanIni }}</span>
                            <span class="text-muted small ms-2">Kali</span>
                        </div>
                        <div class="icon icon-shape bg-success text-white rounded-circle shadow p-3 d-flex align-items-center justify-content-center" style="width: 50px; height: 50px;">
                            <i class="bi bi-person-walking fs-4"></i>
                        </div>
                    </div>
                    <div class="mt-3">
                        <a href="{{ route('kunjungan') }}" class="small text-success fw-bold text-decoration-none stretched-link">
                            Jadwalkan Baru <i class="bi bi-arrow-right ms-1"></i>
                        </a>
                    </div>
                </div>
            </div>
        </div>

        {{-- CARD 3: JADWAL KOMSEL --}}
        <div class="col-xl-4 col-md-12">
            <div class="card border-0 shadow-sm h-100" style="border-radius: 1rem; background: var(--element-bg);">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-uppercase text-muted fw-bold mb-2 small ls-1">Jadwal Terdekat</h6>
                            @if($nextSchedule)
                                <h4 class="font-weight-bold mb-0 text-body">{{ \Carbon\Carbon::parse($nextSchedule->time)->format('l, d M') }}</h4>
                                <small class="text-muted">{{ \Carbon\Carbon::parse($nextSchedule->time)->format('H:i') }} WITA</small>
                            @else
                                <span class="h5 font-weight-bold mb-0 text-body">-</span>
                                <div class="text-muted small">Belum ada jadwal</div>
                            @endif
                        </div>
                        <div class="icon icon-shape bg-warning text-white rounded-circle shadow p-3 d-flex align-items-center justify-content-center" style="width: 50px; height: 50px;">
                            <i class="bi bi-calendar-event fs-4"></i>
                        </div>
                    </div>
                    <div class="mt-3">
                        <a href="{{ route('jadwal') }}" class="small text-warning fw-bold text-decoration-none stretched-link">
                            Atur Jadwal <i class="bi bi-arrow-right ms-1"></i>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- QUICK ACTIONS --}}
    <h5 class="fw-bold mb-3 text-body">Aksi Cepat</h5>
    <div class="row g-3">
        <div class="col-6 col-md-3">
            <a href="{{ route('kunjungan.create') }}" class="btn btn-outline-primary w-100 py-3 rounded-4 border-2 fw-bold h-100 d-flex flex-column align-items-center justify-content-center gap-2">
                <i class="bi bi-clipboard-plus fs-2"></i>
                <span>Catat Kunjungan</span>
            </a>
        </div>
        <div class="col-6 col-md-3">
            <a href="{{ route('daftarKomsel') }}" class="btn btn-outline-info w-100 py-3 rounded-4 border-2 fw-bold h-100 d-flex flex-column align-items-center justify-content-center gap-2">
                <i class="bi bi-people fs-2"></i>
                <span>Data Anggota</span>
            </a>
        </div>
        {{-- Tambahkan menu OIKOS atau lainnya sesuai kebutuhan --}}
    </div>

</div>
@endsection