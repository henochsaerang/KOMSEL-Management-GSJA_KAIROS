@extends('layouts.app')

@section('title', 'Panel Eksekutif Gembala')

@push('styles')
<style>
    /* DARK MODE COMPATIBLE */
    body { background-color: var(--bs-body-bg); }

    /* === STAT CARD === */
    .stat-card {
        border: 1px solid var(--border-color); border-radius: 16px;
        background-color: var(--element-bg); height: 100%;
        transition: transform 0.2s; box-shadow: var(--shadow-sm);
    }
    .stat-card:hover { transform: translateY(-3px); box-shadow: var(--shadow-md); }

    /* === PERSONEL CARD DENGAN RADIUS === */
    .personnel-card {
        background-color: var(--element-bg); border: 1px solid var(--border-color);
        border-radius: 16px; overflow: hidden; margin-bottom: 1.5rem;
    }
    .personnel-header {
        padding: 1rem 1.25rem; border-bottom: 1px solid var(--border-color);
        font-weight: 700; text-transform: uppercase; font-size: 0.85rem;
    }
    .personnel-list {
        flex-grow: 1; overflow-y: auto; max-height: 400px;
    }
    .personnel-item {
        padding: 0.8rem 1.25rem; border-bottom: 1px solid var(--border-color);
        display: flex; align-items: center; gap: 12px;
    }
    .personnel-item:last-child { border-bottom: none; }
    
    .avatar-xs {
        width: 32px; height: 32px; border-radius: 50%;
        display: flex; align-items: center; justify-content: center;
        font-weight: 700; font-size: 0.8rem; color: white;
    }

    .coord-card {
        background: linear-gradient(135deg, #4f46e5 0%, #4338ca 100%);
        color: white; border: none; border-radius: 16px;
        padding: 2rem; position: relative; overflow: hidden;
        box-shadow: 0 10px 20px -5px rgba(79, 70, 229, 0.4);
    }

    /* === TABLE AUDIT DENGAN BORDER RADIUS 16PX & GARIS TEGAS === */
    .table-audit-wrapper {
        border: 1px solid var(--border-color);
        border-radius: 16px; 
        overflow: hidden;
        background-color: var(--element-bg);
    }
    .table-audit { width: 100%; margin-bottom: 0; border-collapse: collapse; }
    .table-audit th, .table-audit td { 
        border: 1px solid var(--border-color) !important; 
        padding: 12px 15px;
    }
    .table-audit thead th { 
        background-color: var(--element-bg-subtle); 
        font-size: 0.7rem; color: var(--text-secondary);
        text-transform: uppercase; letter-spacing: 0.5px;
    }

    /* Accordion Style Radius 16px */
    .accordion-item {
        background-color: var(--element-bg);
        border: 1px solid var(--border-color) !important;
        border-radius: 16px !important;
        overflow: hidden;
        margin-bottom: 1rem;
    }
    .accordion-button:not(.collapsed) {
        background-color: var(--element-bg-subtle);
        color: var(--bs-primary);
    }
</style>
@endpush

@section('konten')
<div class="container-fluid px-0 pb-5">
    
    <div class="d-flex justify-content-between align-items-center mb-5">
        <div>
            <h2 class="fw-bold text-body mb-1">Dashboard Eksekutif</h2>
            <p class="text-secondary mb-0">Gembala <span class="text-primary fw-bold">{{ Auth::user()->name }}</span></p>
        </div>
        <span class="badge bg-dark rounded-pill border border-secondary px-3 py-2">Super Admin Access</span>
    </div>

    {{-- STATS SECTION --}}
    <div class="row g-4 mb-5">
        <div class="col-md-3">
            <div class="card stat-card p-4">
                <h6 class="small fw-bold text-secondary text-uppercase mb-2">Total Jiwa</h6>
                <h3 class="fw-bold mb-0 text-body">{{ number_format($totalJemaat) }}</h3>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card stat-card p-4">
                <h6 class="small fw-bold text-secondary text-uppercase mb-2">Komsel Aktif</h6>
                <h3 class="fw-bold mb-0 text-body">{{ number_format($totalKomsel) }}</h3>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card stat-card p-4">
                <h6 class="small fw-bold text-secondary text-uppercase mb-2">Leaders</h6>
                <h3 class="fw-bold mb-0 text-body">{{ number_format($totalLeaders) }}</h3>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card stat-card p-4">
                <h6 class="small fw-bold text-secondary text-uppercase mb-2">Oikos</h6>
                <h3 class="fw-bold mb-0 text-body">{{ $oikosStats->total ?? 0 }}</h3>
            </div>
        </div>
    </div>

    {{-- STRUKTUR ORGANISASI --}}
    <h5 class="fw-bold text-body mb-4"><i class="bi bi-diagram-2-fill me-2 text-primary"></i>Struktur Pelayanan</h5>

    <div class="row g-4 mb-5">
        <div class="col-12">
            @if($coordinator)
                <div class="coord-card d-flex flex-column flex-md-row align-items-center gap-4">
                    <div class="bg-white bg-opacity-25 p-1 rounded-circle">
                        <div class="bg-white text-primary rounded-circle d-flex align-items-center justify-content-center fw-bold fs-2" style="width: 80px; height: 80px;">{{ substr($coordinator->nama, 0, 1) }}</div>
                    </div>
                    <div class="text-center text-md-start z-1">
                        <div class="badge bg-warning text-dark fw-bold mb-2">Koordinator Utama</div>
                        <h3 class="fw-bold mb-1">{{ $coordinator->nama }}</h3>
                        <p class="mb-0 opacity-75">{{ $coordinator->email ?? '-' }}</p>
                    </div>
                </div>
            @endif
        </div>

        <div class="col-lg-4">
            <div class="personnel-card">
                <div class="personnel-header bg-primary bg-opacity-10 text-primary">Leaders ({{ $leaders->count() }})</div>
                <div class="personnel-list">
                    @foreach($leaders as $l)
                    <div class="personnel-item">
                        <div class="avatar-xs bg-primary">{{ substr($l->nama, 0, 1) }}</div>
                        <div class="fw-bold text-adaptive">{{ $l->nama }}</div>
                    </div>
                    @endforeach
                </div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="personnel-card">
                <div class="personnel-header bg-success bg-opacity-10 text-success">Partners ({{ $partners->count() }})</div>
                <div class="personnel-list">
                    @foreach($partners as $p)
                    <div class="personnel-item">
                        <div class="avatar-xs bg-success">{{ substr($p->nama, 0, 1) }}</div>
                        <div class="fw-bold text-adaptive">{{ $p->nama }}</div>
                    </div>
                    @endforeach
                </div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="personnel-card">
                <div class="personnel-header bg-info bg-opacity-10 text-info">OTR ({{ $otr->count() }})</div>
                <div class="personnel-list">
                    @foreach($otr as $o)
                    <div class="personnel-item">
                        <div class="avatar-xs bg-info">{{ substr($o->nama, 0, 1) }}</div>
                        <div class="fw-bold text-adaptive">{{ $o->nama }}</div>
                    </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    {{-- MONITORING SECTION --}}
    <h5 class="fw-bold text-body mb-4"><i class="bi bi-gift-fill me-2 text-danger"></i>Monitoring Ultah & Layanan Bulan Ini</h5>

    @php
        $currentDay = now()->day;
        $currentWeek = ceil($currentDay / 7);
        if($currentWeek > 4) $currentWeek = 4;
    @endphp

    <div class="accordion" id="accAudit">
        @for($m = 1; $m <= 4; $m++)
            @php
                $sD = ($m - 1) * 7 + 1; $eD = $m * 7; if($m == 4) $eD = 31;
                $list = $birthdayAudit->filter(fn($j) => \Carbon\Carbon::parse($j->tgl_lahir)->day >= $sD && \Carbon\Carbon::parse($j->tgl_lahir)->day <= $eD);
                $isOpen = ($m == $currentWeek) ? 'show' : '';
                $isCollapsed = ($m == $currentWeek) ? '' : 'collapsed';
            @endphp
            <div class="accordion-item shadow-sm border-0">
                <h2 class="accordion-header">
                    <button class="accordion-button {{ $isCollapsed }} fw-bold py-3" type="button" data-bs-toggle="collapse" data-bs-target="#week{{ $m }}">
                        Minggu Ke-{{ $m }} @if($m == $currentWeek) <span class="badge bg-primary ms-2">Minggu Berjalan</span> @endif
                        <span class="ms-auto me-3 badge bg-secondary bg-opacity-10 text-secondary border small">{{ $list->count() }} Jemaat</span>
                    </button>
                </h2>
                <div id="week{{ $m }}" class="accordion-collapse collapse {{ $isOpen }}" data-bs-parent="#accAudit">
                    <div class="accordion-body p-3">
                        <div class="table-audit-wrapper">
                            <table class="table table-audit align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th>Jemaat</th>
                                        <th>Komsel</th>
                                        <th class="text-center">Status</th>
                                        <th>Pelayan (PIC)</th>
                                        <th class="text-center">Detail</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($list as $it)
                                    <tr>
                                        <td class="fw-bold">{{ $it->nama }}<div class="text-danger small">{{ $it->tgl_lahir }}</div></td>
                                        <td class="small">{{ $it->komsel }}</td>
                                        <td class="text-center">
                                            @if($it->visit_status == 'Selesai') <span class="badge bg-success rounded-pill px-3 py-2">SUDAH DILAYANI</span>
                                            @elseif($it->visit_status == 'Terjadwal' || $it->visit_status == 'Diproses') <span class="badge bg-warning text-dark rounded-pill px-3 py-2">PROSES</span>
                                            @else <span class="badge bg-danger rounded-pill px-3 py-2">BELUM/TIDAK</span> @endif
                                        </td>
                                        <td class="small fw-medium">{{ $it->pelayan }}</td>
                                        <td class="text-center">@if($it->is_visited) <button class="btn btn-sm btn-light border" onclick="alert('Catatan: {{ $it->catatan }}')"><i class="bi bi-eye"></i></button> @else <i class="bi bi-dash-circle opacity-25"></i> @endif</td>
                                    </tr>
                                    @empty
                                    <tr><td colspan="5" class="text-center py-4">Data kosong.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        @endfor
    </div>
</div>
@endsection