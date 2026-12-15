@extends('layouts.app')

@section('title', 'Dashboard Koordinator')

@push('styles')
<style>
    /* === WELCOME & KPI CARDS === */
    .welcome-card {
        background: linear-gradient(135deg, #0ea5e9, #2563eb);
        color: white; border: none; border-radius: 1rem; overflow: hidden; position: relative;
        box-shadow: 0 10px 15px -3px rgba(14, 165, 233, 0.3);
    }
    .welcome-card::before {
        content: ''; position: absolute; top: -50%; right: -10%; width: 300px; height: 300px;
        background: radial-gradient(circle, rgba(255,255,255,0.2) 0%, rgba(255,255,255,0) 70%);
        border-radius: 50%;
    }

    .kpi-card {
        background-color: var(--element-bg); border: 1px solid var(--border-color);
        border-radius: 1rem; padding: 1.5rem; transition: transform 0.2s, box-shadow 0.2s;
        height: 100%; display: flex; align-items: center; box-shadow: var(--shadow-sm);
    }
    .kpi-card:hover { transform: translateY(-2px); box-shadow: var(--shadow-md); border-color: var(--primary-color); }
    .kpi-icon { width: 56px; height: 56px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 1.75rem; margin-right: 1rem; flex-shrink: 0; }

    /* === CHART & TABLE === */
    .chart-card { background-color: var(--element-bg); border: 1px solid var(--border-color); border-radius: 1rem; box-shadow: var(--shadow-sm); }
    .chart-header { border-bottom: 1px solid var(--border-color); padding: 1.25rem 1.5rem; }
    
    .table-monitoring thead th { 
        background-color: var(--element-bg-subtle); color: var(--text-secondary);
        font-size: 0.7rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; border-bottom: 1px solid var(--border-color);
        padding: 1rem;
    }
    .table-monitoring tbody td {
        padding: 1rem; vertical-align: middle; border-bottom: 1px solid var(--border-color);
    }
    
    .avatar-initials-sm {
        width: 28px; height: 28px; font-size: 0.7rem; font-weight: 700;
        background-color: var(--primary-color); color: white; border-radius: 50%;
        display: inline-flex; align-items: center; justify-content: center;
    }
    
    .progress-thin { height: 6px; border-radius: 10px; background-color: var(--hover-bg); }
    
    .text-adaptive { color: var(--bs-body-color); }
    .text-muted-adaptive { color: var(--text-secondary); }

    /* === ACCORDION STYLES === */
    .collapsible-header { cursor: pointer; transition: background 0.3s; }
    .collapsible-header:hover { background-color: var(--hover-bg); }
    .rotate-icon { transition: transform 0.3s ease; }
    .collapsed .rotate-icon { transform: rotate(-90deg); }
    
    /* === TABLE AUDIT STYLES (FROM GEMBALA) === */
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
    .accordion-item {
        background-color: var(--element-bg);
        border: 1px solid var(--border-color) !important;
        border-radius: 16px !important;
        overflow: hidden;
        margin-bottom: 1rem;
    }
    
    .scrollable-table-container {
    max-height: 450px; /* Atur tinggi maksimal sesuai kebutuhan */
    overflow-y: auto;
    position: relative;
    }
    
    /* Biar header tabel tetap kelihatan pas di-scroll (Sticky Header) */
    .scrollable-table-container thead th {
        position: sticky;
        top: 0;
        z-index: 10;
        background-color: var(--element-bg-subtle) !important;
    }     
</style>
@endpush

@section('konten')

    {{-- 1. WELCOME CARD --}}
    <div class="card welcome-card mb-4">
        <div class="card-body p-4 p-lg-5 d-flex flex-column flex-md-row align-items-md-center justify-content-between position-relative z-1">
            <div>
                <h2 class="fw-bold mb-1">Panel Koordinator</h2>
                <p class="mb-0 opacity-90">Halo <strong>{{ Auth::user()->name }}</strong>, berikut adalah laporan kinerja seluruh Komsel.</p>
            </div>
            <div class="d-none d-md-block"><i class="bi bi-bar-chart-steps fs-1 opacity-50"></i></div>
        </div>
    </div>

    {{-- 2. KPI CARDS --}}
    <div class="row g-4 mb-4">
        <div class="col-sm-6 col-xl-3">
            <div class="kpi-card">
                <div class="kpi-icon bg-warning bg-opacity-10 text-warning"><i class="bi bi-diagram-3-fill"></i></div>
                <div>
                    <div class="text-muted-adaptive small fw-bold text-uppercase letter-spacing-1">Total Komsel</div>
                    <div class="fs-3 fw-bold text-adaptive">{{ $totalKomsel }}</div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="kpi-card">
                <div class="kpi-icon bg-primary bg-opacity-10 text-primary"><i class="bi bi-people-fill"></i></div>
                <div>
                    <div class="text-muted-adaptive small fw-bold text-uppercase letter-spacing-1">Total Jiwa</div>
                    <div class="fs-3 fw-bold text-adaptive">{{ number_format($totalJemaat) }}</div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="kpi-card">
                <div class="kpi-icon bg-success bg-opacity-10 text-success"><i class="bi bi-person-badge-fill"></i></div>
                <div>
                    <div class="text-muted-adaptive small fw-bold text-uppercase letter-spacing-1">Leader Aktif</div>
                    <div class="fs-3 fw-bold text-adaptive">{{ $activeLeadersCount }}</div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="kpi-card">
                <div class="kpi-icon bg-info bg-opacity-10 text-info"><i class="bi bi-clipboard-data-fill"></i></div>
                <div>
                    <div class="text-muted-adaptive small fw-bold text-uppercase letter-spacing-1">Oikos Selesai</div>
                    <div class="fs-3 fw-bold text-adaptive">{{ $oikosStats->selesai ?? 0 }} <small class="fs-6 text-muted fw-normal">/ {{ $oikosStats->total ?? 0 }}</small></div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        {{-- 3. CHART (GLOBAL TREND) --}}
        <div class="col-lg-8">
            <div class="chart-card h-100 d-flex flex-column">
                <div class="chart-header d-flex justify-content-between align-items-center">
                    <h6 class="fw-bold text-adaptive mb-0">Tren Kehadiran Global</h6>
                    <span class="badge bg-primary bg-opacity-10 text-primary">4 Minggu Terakhir</span>
                </div>
                <div class="card-body p-4 flex-grow-1">
                    <div style="position: relative; height: 300px; width: 100%;">
                        <canvas id="coordChart"></canvas>
                    </div>
                </div>
            </div>
        </div>

        {{-- 4. QUICK STATUS --}}
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm h-100" style="background-color: var(--element-bg);">
                <div class="card-header bg-transparent border-bottom py-3">
                    <h6 class="fw-bold text-adaptive mb-0">Status OIKOS</h6>
                </div>
                <div class="card-body p-0">
                    <div class="list-group list-group-flush">
                        <div class="list-group-item d-flex justify-content-between align-items-center py-3">
                            <div class="d-flex align-items-center">
                                <div class="bg-warning bg-opacity-10 text-warning rounded-circle p-2 me-3"><i class="bi bi-hourglass-split"></i></div>
                                <span class="fw-medium text-adaptive">Sedang Proses</span>
                            </div>
                            <span class="fw-bold">{{ $oikosStats->proses ?? 0 }}</span>
                        </div>
                        <div class="list-group-item d-flex justify-content-between align-items-center py-3">
                            <div class="d-flex align-items-center">
                                <div class="bg-success bg-opacity-10 text-success rounded-circle p-2 me-3"><i class="bi bi-check2-circle"></i></div>
                                <span class="fw-medium text-adaptive">Selesai</span>
                            </div>
                            <span class="fw-bold">{{ $oikosStats->selesai ?? 0 }}</span>
                        </div>
                    </div>
                    
                    <div class="p-4 mt-2 border-top" style="border-color: var(--border-color)!important;">
                        <h6 class="text-muted-adaptive small fw-bold text-uppercase mb-3">Menu Cepat</h6>
                        <div class="d-grid gap-2">
                            <a href="{{ route('admin.komselAktif') }}" class="btn btn-outline-primary fw-bold"><i class="bi bi-eye me-2"></i>Monitor Detail Komsel</a>
                            <a href="{{ route('jadwal') }}" class="btn btn-outline-secondary fw-bold"><i class="bi bi-calendar-week me-2"></i>Lihat Semua Jadwal</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- NEW: MONITORING ULTAH & LAYANAN (SAME AS GEMBALA) --}}
    <h5 class="fw-bold text-adaptive mb-4 mt-5"><i class="bi bi-gift-fill me-2 text-danger"></i>Monitoring Ultah & Layanan Bulan Ini</h5>

    @php
        $currentDay = now()->day;
        $currentWeek = ceil($currentDay / 7);
        if($currentWeek > 4) $currentWeek = 4;
    @endphp

    <div class="accordion mb-4" id="accAudit">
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
                                        <td class="fw-bold text-adaptive">{{ $it->nama }}<div class="text-danger small">{{ $it->tgl_lahir }}</div></td>
                                        <td class="small text-adaptive">{{ $it->komsel }}</td>
                                        <td class="text-center">
                                            @if($it->visit_status == 'Selesai') <span class="badge bg-success rounded-pill px-3 py-2">SUDAH DILAYANI</span>
                                            @elseif($it->visit_status == 'Terjadwal' || $it->visit_status == 'Diproses') <span class="badge bg-warning text-dark rounded-pill px-3 py-2">PROSES</span>
                                            @else <span class="badge bg-danger rounded-pill px-3 py-2">BELUM/TIDAK</span> @endif
                                        </td>
                                        <td class="small fw-medium text-adaptive">{{ $it->pelayan }}</td>
                                        <td class="text-center">@if($it->is_visited) <button class="btn btn-sm btn-light border" onclick="alert('Catatan: {{ $it->catatan }}')"><i class="bi bi-eye"></i></button> @else <i class="bi bi-dash-circle opacity-25"></i> @endif</td>
                                    </tr>
                                    @empty
                                    <tr><td colspan="5" class="text-center py-4 text-muted small">Data kosong.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        @endfor
    </div>
    
    {{-- 5. DROPDOWN TABEL MONITORING KOMSEL --}}
    <div class="row mt-4">
        <div class="col-12">
            <div class="card border-0 shadow-sm overflow-hidden" style="background-color: var(--element-bg);">
                <div class="card-header bg-transparent border-bottom py-3 d-flex justify-content-between align-items-center collapsible-header collapsed" 
                     data-bs-toggle="collapse" data-bs-target="#collapseMonitoring" aria-expanded="false">
                    <h6 class="fw-bold text-adaptive mb-0">
                        <i class="bi bi-activity text-success me-2"></i>Monitoring Kesehatan Komsel
                    </h6>
                    <div class="d-flex align-items-center">
                        <button class="btn btn-sm btn-light border me-3 d-none d-md-inline-block"><i class="bi bi-download me-1"></i> Export</button>
                        <i class="bi bi-chevron-down rotate-icon"></i>
                    </div>
                </div>
                <div id="collapseMonitoring" class="collapse">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0 table-monitoring">
                            <thead>
                                <tr>
                                    <th class="ps-4">Nama Komsel</th>
                                    <th>Leader</th>
                                    <th class="text-center">Anggota</th>
                                    <th class="text-center">Rata2 Hadir</th>
                                    <th style="width: 25%;">Kesehatan</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($monitoringData as $data)
                                <tr>
                                    <td class="ps-4 fw-bold text-adaptive">{{ $data->nama }}</td>
                                    <td class="text-secondary small">
                                        <div class="d-flex align-items-center">
                                            <div class="avatar-initials-sm bg-secondary me-2">{{ $data->leader_initial }}</div>
                                            {{ $data->leader }}
                                        </div>
                                    </td>
                                    <td class="text-center text-adaptive">{{ $data->members }}</td>
                                    <td class="text-center fw-bold text-adaptive">{{ $data->avg_attendance }}</td>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <div class="progress flex-grow-1 progress-thin me-3">
                                                @php 
                                                    $color = 'bg-success';
                                                    if($data->rate < 50) $color = 'bg-danger';
                                                    elseif($data->rate < 75) $color = 'bg-warning';
                                                @endphp
                                                <div class="progress-bar {{ $color }}" role="progressbar" style="width: {{ $data->rate }}%"></div>
                                            </div>
                                            <span class="small fw-bold {{ str_replace('bg-', 'text-', $color) }}">{{ $data->rate }}%</span>
                                        </div>
                                    </td>
                                    <td class="text-end pe-4">
                                        <a href="#" class="btn btn-sm btn-light rounded-circle"><i class="bi bi-chevron-right"></i></a>
                                    </td>
                                </tr>
                                @empty
                                <tr><td colspan="6" class="text-center py-4 text-muted small">Belum ada data.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- 6. DROPDOWN TABEL DAFTAR TAMU MASUK --}}
    <div class="row mt-4 mb-5">
        <div class="col-12">
            <div class="card border-0 shadow-sm overflow-hidden" style="background-color: var(--element-bg);">
                <div class="card-header bg-transparent border-bottom py-3 d-flex justify-content-between align-items-center collapsible-header collapsed" 
                     data-bs-toggle="collapse" data-bs-target="#collapseTamu" aria-expanded="false">
                    <h6 class="fw-bold text-adaptive mb-0">
                        <i class="bi bi-people text-primary me-2"></i>Daftar Tamu Masuk (Seluruh Komsel)
                    </h6>
                    <i class="bi bi-chevron-down rotate-icon"></i>
                </div>
                <div id="collapseTamu" class="collapse">
                    <div class="scrollable-table-container"> 
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0 table-monitoring">
                                <thead>
                                    <tr>
                                        <th class="ps-4">Nama Tamu</th>
                                        <th>Komsel</th>
                                        <th>Lokasi Ibadah</th>
                                        <th class="text-center">Tanggal Masuk</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($daftarTamu as $tamu)
                                    <tr>
                                        <td class="ps-4 fw-bold text-adaptive">{{ $tamu->nama }}</td>
                                        <td><span class="badge bg-primary bg-opacity-10 text-primary">{{ $tamu->nama_komsel }}</span></td>
                                        <td class="small"><i class="bi bi-geo-alt-fill text-danger me-1"></i>{{ Str::limit($tamu->lokasi, 30) }}</td>
                                        <td class="text-center text-muted small">{{ \Carbon\Carbon::parse($tamu->tanggal_masuk)->format('d/m/Y') }}</td>
                                    </tr>
                                    @empty
                                    <tr><td colspan="5" class="text-center py-4 text-muted small">Belum ada tamu.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const ctx = document.getElementById('coordChart');
        if (ctx) {
            const primaryColor = getComputedStyle(document.documentElement).getPropertyValue('--primary-color').trim() || '#0ea5e9';
            const gridColor = getComputedStyle(document.documentElement).getPropertyValue('--border-color').trim();
            
            new Chart(ctx.getContext('2d'), {
                type: 'bar',
                data: {
                    labels: @json($attendanceChartLabels ?? []),
                    datasets: [{
                        label: 'Total Kehadiran Global',
                        data: @json($attendanceChartData ?? []),
                        backgroundColor: primaryColor,
                        borderRadius: 4,
                        barThickness: 30
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { display: false } },
                    scales: {
                        y: { beginAtZero: true, grid: { display: true, color: gridColor, drawBorder: false } },
                        x: { grid: { display: false } }
                    }
                }
            });
        }
    });
</script>
@endpush