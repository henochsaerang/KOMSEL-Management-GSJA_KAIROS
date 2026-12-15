@extends('layouts.app')

@section('title', 'Dasbor Statistik')

@push('styles')
<style>
    body { background-color: var(--bs-body-bg); color: var(--bs-body-color); }
    .kpi-card { background-color: var(--element-bg); border: 1px solid var(--border-color); border-radius: 1rem; padding: 1.5rem; height: 100%; display: flex; align-items: center; box-shadow: var(--shadow-sm); }
    .kpi-icon { width: 56px; height: 56px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 1.75rem; margin-right: 1.25rem; flex-shrink: 0; }
    .kpi-label { font-size: 0.75rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; color: var(--text-secondary); margin-bottom: 0.25rem; }
    .kpi-value { font-size: 1.75rem; font-weight: 800; color: var(--bs-body-color); line-height: 1.2; }
    .kpi-subtext { font-size: 0.75rem; color: var(--text-secondary); margin-top: 0.25rem; }
    .chart-card { background-color: var(--element-bg); border: 1px solid var(--border-color); border-radius: 1rem; box-shadow: var(--shadow-sm); height: 100%; overflow: hidden; margin-bottom: 1.5rem; }
    .chart-header { padding: 1.25rem 1.5rem; border-bottom: 1px solid var(--border-color); display: flex; justify-content: space-between; align-items: center; }
    .chart-title { font-size: 1rem; font-weight: 700; color: var(--bs-body-color); margin: 0; }
    .filter-bar { background-color: var(--element-bg); border: 1px solid var(--border-color); border-radius: 1rem; padding: 1rem 1.5rem; margin-bottom: 2rem; box-shadow: var(--shadow-sm); display: flex; flex-wrap: wrap; align-items: center; gap: 1rem; }
    .form-select { background-color: var(--input-bg); border-color: var(--border-color); color: var(--bs-body-color); border-radius: 0.75rem; height: 42px; font-size: 0.9rem; }
    .btn-filter { border-radius: 0.75rem; height: 42px; }
    
    /* PERBAIKAN: Jaga ikon agar tidak terlempar/hilang dengan inline-flex */
    .nav-pills .nav-link { 
        border-radius: 50rem; 
        font-weight: 600; 
        padding: 0.5rem 1.5rem; 
        color: var(--text-secondary); 
        margin-right: 0.5rem; 
        border: 1px solid transparent; 
        display: inline-flex; 
        align-items: center; 
        white-space: nowrap; 
    }
    .nav-pills .nav-link.active { background-color: var(--primary-color); color: #fff; box-shadow: 0 4px 10px rgba(var(--bs-primary-rgb), 0.3); }
    .nav-pills .nav-link:hover:not(.active) { border-color: var(--border-color); background-color: var(--element-bg); }
    .nav-pills .nav-link i { display: inline-flex !important; visibility: visible !important; }
    
    /* Tambahan style untuk Switcher */
    .btn-group-sm .btn { font-weight: 600; font-size: 0.8rem; padding: 0.4rem 1rem; }

    /* CSS Vanilla Calendar yang menyesuaikan mode malam */
    .calendar-grid { display: grid; grid-template-columns: repeat(7, 1fr); gap: 5px; text-align: center; }
    .cal-header { font-weight: bold; font-size: 0.8rem; color: var(--text-secondary); padding-bottom: 5px; }
    .cal-day { padding: 10px 5px; border-radius: 8px; cursor: pointer; border: 1px solid transparent; position: relative; font-weight: 500; font-size: 0.9rem; transition: 0.2s; color: var(--bs-body-color); }
    .cal-day:hover:not(:empty) { background-color: var(--border-color); }
    .cal-day.has-data::after { content: ''; display: block; width: 6px; height: 6px; background-color: #198754; border-radius: 50%; position: absolute; bottom: 4px; left: 50%; transform: translateX(-50%); }
    .cal-day.active { background-color: var(--primary-color) !important; color: white !important; box-shadow: 0 4px 8px rgba(0,0,0,0.1); }
    .cal-day.active.has-data::after { background-color: white; }
</style>
@endpush

@section('konten')
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3">
        <div>
            <h3 class="fw-bold text-body mb-1">Analisis Data</h3>
            <p class="text-secondary mb-0 small">Laporan statistik terintegrasi untuk evaluasi pelayanan</p>
        </div>
    </div>

    <div class="filter-bar">
        <div class="d-flex align-items-center text-body fw-bold me-auto"><i class="bi bi-funnel-fill me-2 text-primary"></i> Periode Laporan:</div>
        <form action="{{ route('statistik') }}" method="GET" class="d-flex flex-wrap align-items-center gap-2 flex-grow-1 justify-content-end" id="mainFilterForm">
            
            <div class="d-flex gap-2 me-2">
                <button type="button" class="btn btn-sm {{ request('range', 'bulan') == 'bulan' ? 'btn-primary text-white shadow-sm' : 'btn-outline-primary' }} rounded-pill fw-bold filter-mode-btn" data-mode="bulan">Bulan</button>
                <button type="button" class="btn btn-sm {{ request('range') == 'tahun' ? 'btn-primary text-white shadow-sm' : 'btn-outline-primary' }} rounded-pill fw-bold filter-mode-btn" data-mode="tahun">Tahun</button>
            </div>

            <input type="hidden" name="range" id="mainRangeInput" value="{{ request('range', 'bulan') }}">

            <select name="month" id="monthSelect" class="form-select shadow-none rounded-pill" style="width: 160px; {{ request('range') == 'tahun' ? 'display: none;' : '' }}">
                @foreach ($months as $num => $name)
                    <option value="{{ $num }}" {{ $selectedMonth == $num ? 'selected' : '' }}>{{ $name }}</option>
                @endforeach
            </select>
            
            <select name="year" id="yearSelect" class="form-select shadow-none rounded-pill" style="width: 120px;">
                @foreach ($years as $year)
                    <option value="{{ $year }}" {{ $selectedYear == $year ? 'selected' : '' }}>{{ $year }}</option>
                @endforeach
            </select>
        </form>
    </div>

    <ul class="nav nav-pills flex-wrap mb-4" id="statistikTabs" role="tablist">
        <li class="nav-item" role="presentation">
            <button class="nav-link active" id="ibadah-tab" data-bs-toggle="pill" data-bs-target="#ibadah" type="button" role="tab" aria-selected="true">
                <i class="bi bi-calendar-check me-2"></i> IBADAH KOMSEL
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" id="oikos-tab" data-bs-toggle="pill" data-bs-target="#oikos" type="button" role="tab" aria-selected="false">
                <i class="bi bi-house-heart me-2"></i> DATA OIKOS
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" id="kunjungan-tab" data-bs-toggle="pill" data-bs-target="#kunjungan" type="button" role="tab" aria-selected="false">
                <i class="bi bi-person-walking me-2"></i> KUNJUNGAN
            </button>
        </li>
    </ul>

    <div class="tab-content" id="statistikTabsContent">
        
        <div class="tab-pane fade show active" id="ibadah" role="tabpanel" aria-labelledby="ibadah-tab">
            <div class="row g-4 mb-4">
                <!-- PERBAIKAN: Responsif Grid iPad & Desktop -->
                <div class="col-12 col-md-6 col-xl-3">
                    <div class="kpi-card">
                        <div class="kpi-icon bg-primary bg-opacity-10 text-primary"><i class="bi bi-calendar-check-fill"></i></div>
                        <div><div class="kpi-label">Selesai</div><div class="kpi-value">{{ $schedulesTerlaksana ?? 0 }}</div><div class="kpi-subtext">Dari {{ $totalSchedules ?? 0 }} jadwal</div></div>
                    </div>
                </div>
                <div class="col-12 col-md-6 col-xl-3">
                    <div class="kpi-card">
                        <div class="kpi-icon bg-info bg-opacity-10 text-info"><i class="bi bi-people-fill"></i></div>
                        <div><div class="kpi-label">Hadir</div><div class="kpi-value">{{ $grandTotalAttendance ?? 0 }}</div><div class="kpi-subtext">Anggota + Tamu</div></div>
                    </div>
                </div>
                <div class="col-12 col-md-6 col-xl-3">
                    <div class="kpi-card">
                        <div class="kpi-icon bg-warning bg-opacity-10 text-warning"><i class="bi bi-person-plus-fill"></i></div>
                        <div><div class="kpi-label">Tamu</div><div class="kpi-value">{{ $totalGuestAttendance ?? 0 }}</div><div class="kpi-subtext">Partisipasi Eksternal</div></div>
                    </div>
                </div>
                <div class="col-12 col-md-6 col-xl-3">
                    <div class="kpi-card">
                        <div class="kpi-icon bg-success bg-opacity-10 text-success"><i class="bi bi-trophy-fill"></i></div>
                        <div style="min-width: 0; width: 100%;"><div class="kpi-label">Komsel Aktif</div><div class="kpi-value text-truncate" style="font-size: 1.4rem;">{{ $komselTeraktif ?? '-' }}</div></div>
                    </div>
                </div>
                
                {{-- CARD RATA-RATA KEHADIRAN GLOBAL (SUPER ADMIN ONLY) --}}
                @if(session('is_super_admin'))
                <div class="col-12 col-md-6 col-lg-3 mb-4">
                    <div class="card shadow-sm border-0 h-100" style="background: var(--element-bg); border-radius: 16px; border: 1px solid var(--border-color) !important;">
                        <div class="card-body p-4 d-flex align-items-center">
                            <div class="bg-primary bg-opacity-10 text-primary rounded-circle d-flex align-items-center justify-content-center me-3" style="width: 56px; height: 56px; flex-shrink: 0;">
                                <i class="bi bi-people-fill fs-3"></i>
                            </div>
                            <div>
                                <p class="text-secondary small fw-bold text-uppercase mb-1" style="letter-spacing: 0.5px;">Rata-Rata Global</p>
                                <h3 class="fw-bold mb-0 text-adaptive" style="color: var(--bs-body-color);">
                                    {{ $rataRataKehadiranGlobal }} <span class="fs-6 text-secondary fw-normal">Jiwa / Ibadah</span>
                                </h3>
                            </div>
                        </div>
                    </div>
                </div>
                @endif
            </div>

            <!-- PERBAIKAN BARU: Accordion Keuangan Persembahan Kalender -->
            <div class="accordion mb-4 shadow-sm" id="accordionKeuangan" style="border-radius: 1rem; overflow: hidden;">
                <div class="accordion-item border-0">
                    <h2 class="accordion-header" id="headingKeuangan">
                        <button class="accordion-button collapsed fw-bold d-flex justify-content-between align-items-center" type="button" data-bs-toggle="collapse" data-bs-target="#collapseKeuangan" aria-expanded="false" aria-controls="collapseKeuangan" style="background-color: var(--element-bg); color: var(--bs-body-color);">
                            <span class="d-flex align-items-center"><i class="bi bi-wallet2 me-3 fs-4 text-success"></i> Total Uang Persembahan</span>
                            <span class="ms-auto me-3 fs-5 text-success fw-bolder" id="totalPersembahanText">Rp {{ number_format($totalPersembahan ?? 0, 0, ',', '.') }}</span>
                        </button>
                    </h2>
                    <div id="collapseKeuangan" class="accordion-collapse collapse" aria-labelledby="headingKeuangan" data-bs-parent="#accordionKeuangan">
                        <div class="accordion-body px-3 py-4" style="background-color: var(--bs-body-bg);">
                            <div class="row">
                                <div class="col-12 col-lg-8 mx-auto">
                                    <div class="card border-0 shadow-sm rounded-4 p-3" style="background-color: var(--element-bg);">
                                        <div class="d-flex justify-content-between align-items-center mb-3">
                                            <button class="btn btn-sm rounded-circle d-flex align-items-center justify-content-center" id="calPrev" style="background-color: var(--border-color); color: var(--bs-body-color); width: 32px; height: 32px;"><i class="bi bi-chevron-left"></i></button>
                                            <h6 class="mb-0 fw-bold text-primary" id="calMonthYear">Bulan Tahun</h6>
                                            <button class="btn btn-sm rounded-circle d-flex align-items-center justify-content-center" id="calNext" style="background-color: var(--border-color); color: var(--bs-body-color); width: 32px; height: 32px;"><i class="bi bi-chevron-right"></i></button>
                                        </div>
                                        <div class="calendar-grid text-muted mb-2 border-bottom" style="border-color: var(--border-color) !important;">
                                            <div class="cal-header">Min</div><div class="cal-header">Sen</div><div class="cal-header">Sel</div>
                                            <div class="cal-header">Rab</div><div class="cal-header">Kam</div><div class="cal-header">Jum</div><div class="cal-header">Sab</div>
                                        </div>
                                        <div class="calendar-grid" id="calDays"></div>
                                        <div id="calDetailBox" class="mt-3 p-3 bg-primary bg-opacity-10 rounded-3 border border-primary border-opacity-25 d-none transition-all"></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row g-4">
                <!-- PERBAIKAN: Chart menjadi full width pada ukuran layar Tablet -->
                <div class="col-12 col-xl-6">
                    <div class="chart-card">
                        <div class="chart-header d-flex flex-wrap justify-content-between align-items-center gap-3">
                            <h5 class="chart-title"><i class="bi bi-bar-chart-steps me-2 text-success"></i> Kehadiran Komsel</h5>
                            <div class="d-flex gap-2" id="komselRangeSwitcher">
                                <button type="button" class="btn btn-sm btn-outline-success rounded-pill fw-bold" data-range="minggu">Minggu</button>
                                <button type="button" class="btn btn-sm btn-success rounded-pill fw-bold text-white shadow-sm" data-range="bulan">Bulan</button>
                                <button type="button" class="btn btn-sm btn-outline-success rounded-pill fw-bold" data-range="tahun">Tahun</button>
                            </div>
                        </div>
                        <div class="chart-body p-3"><div style="height: 300px;"><canvas id="komselChart"></canvas></div></div>
                    </div>
                </div>
                <div class="col-12 col-xl-6">
                    <div class="chart-card">
                        <div class="chart-header"><h5 class="chart-title"><i class="bi bi-graph-up me-2 text-info"></i> Tren Harian</h5></div>
                        <div class="chart-body p-3"><div style="height: 300px;"><canvas id="trendChart"></canvas></div></div>
                    </div>
                </div>
            </div>
        </div>

        <div class="tab-pane fade" id="oikos" role="tabpanel" aria-labelledby="oikos-tab">
            <div class="row g-4 mb-4">
                <div class="col-12 col-md-6 col-xl-3">
                    <div class="kpi-card">
                        <div class="kpi-icon bg-secondary bg-opacity-10 text-secondary"><i class="bi bi-bullseye"></i></div>
                        <div><div class="kpi-label">Total Target</div><div class="kpi-value">{{ $totalOikos ?? 0 }}</div></div>
                    </div>
                </div>
                <div class="col-12 col-md-6 col-xl-3">
                    <div class="kpi-card">
                        <div class="kpi-icon bg-success bg-opacity-10 text-success"><i class="bi bi-check-circle-fill"></i></div>
                        <div><div class="kpi-label text-success">Selesai</div><div class="kpi-value text-success">{{ $oikosSelesai ?? 0 }}</div></div>
                    </div>
                </div>
                <div class="col-12 col-md-6 col-xl-3">
                    <div class="kpi-card">
                        <div class="kpi-icon bg-info bg-opacity-10 text-info"><i class="bi bi-hourglass-split"></i></div>
                        <div><div class="kpi-label text-info">Proses</div><div class="kpi-value text-info">{{ $oikosProses ?? 0 }}</div></div>
                    </div>
                </div>
                <div class="col-12 col-md-6 col-xl-3">
                    <div class="kpi-card">
                        <div class="kpi-icon bg-danger bg-opacity-10 text-danger"><i class="bi bi-x-circle-fill"></i></div>
                        <div><div class="kpi-label text-danger">Gagal</div><div class="kpi-value text-danger">{{ $oikosGagal ?? 0 }}</div></div>
                    </div>
                </div>
            </div>
            
            <div class="row g-4">
                <div class="col-12 col-xl-6">
                    <div class="chart-card">
                        <div class="chart-header"><h5 class="chart-title"><i class="bi bi-pie-chart-fill me-2 text-danger"></i> Analisis Status OIKOS</h5></div>
                        <div class="chart-body p-3"><div style="height: 300px;"><canvas id="oikosChart"></canvas></div></div>
                    </div>
                </div>
            </div>
        </div>

        <div class="tab-pane fade" id="kunjungan" role="tabpanel" aria-labelledby="kunjungan-tab">
            <div class="row g-4 mb-4">
                <div class="col-12 col-md-6 col-xl-3">
                    <div class="kpi-card">
                        <div class="kpi-icon bg-primary bg-opacity-10 text-primary"><i class="bi bi-person-walking"></i></div>
                        <div><div class="kpi-label">Total Kunjungan</div><div class="kpi-value">{{ $totalKunjungan ?? 0 }}</div></div>
                    </div>
                </div>
                <div class="col-12 col-md-6 col-xl-3">
                    <div class="kpi-card">
                        <div class="kpi-icon bg-success bg-opacity-10 text-success"><i class="bi bi-check-circle-fill"></i></div>
                        <div><div class="kpi-label text-success">Selesai/Di-ACC</div><div class="kpi-value text-success">{{ $kunjunganSelesai ?? 0 }}</div></div>
                    </div>
                </div>
                <div class="col-12 col-md-6 col-xl-3">
                    <div class="kpi-card">
                        <div class="kpi-icon bg-info bg-opacity-10 text-info"><i class="bi bi-hourglass-split"></i></div>
                        <div><div class="kpi-label text-info">Proses/Terjadwal</div><div class="kpi-value text-info">{{ $kunjunganProses ?? 0 }}</div></div>
                    </div>
                </div>
                <div class="col-12 col-md-6 col-xl-3">
                    <div class="kpi-card">
                        <div class="kpi-icon bg-danger bg-opacity-10 text-danger"><i class="bi bi-x-circle-fill"></i></div>
                        <div><div class="kpi-label text-danger">Batal</div><div class="kpi-value text-danger">{{ $kunjunganBatal ?? 0 }}</div></div>
                    </div>
                </div>
            </div>
            
            <div class="row g-4">
                <div class="col-12 col-xl-6">
                    <div class="chart-card">
                        <div class="chart-header"><h5 class="chart-title"><i class="bi bi-pie-chart-fill me-2 text-primary"></i> Status Kunjungan</h5></div>
                        <div class="chart-body p-3"><div style="height: 300px;"><canvas id="kunjunganChart"></canvas></div></div>
                    </div>
                </div>
                <div class="col-12 col-xl-6">
                    <div class="chart-card">
                        <div class="chart-header d-flex flex-wrap justify-content-between align-items-center gap-3">
                            <h5 class="chart-title"><i class="bi bi-people-fill me-2 text-warning"></i> Jemaat Sering Dikunjungi</h5>
                            <div class="d-flex gap-2" id="kunjunganRangeSwitcher">
                                <button type="button" class="btn btn-sm btn-outline-warning rounded-pill fw-bold" data-range="minggu">Minggu</button>
                                <button type="button" class="btn btn-sm btn-warning rounded-pill fw-bold text-white shadow-sm" data-range="bulan">Bulan</button>
                                <button type="button" class="btn btn-sm btn-outline-warning rounded-pill fw-bold" data-range="tahun">Tahun</button>
                            </div>
                        </div>
                        <div class="chart-body p-0">
                            <div class="table-responsive">
                                <table class="table table-hover align-middle mb-0" style="font-size: 0.85rem;">
                                    <thead class="bg-light">
                                        <tr>
                                            <th class="ps-3 border-0 py-3 text-secondary" style="font-weight: 700;">NAMA JEMAAT</th>
                                            <th class="border-0 py-3 text-secondary" style="font-weight: 700;">KOMSEL</th>
                                            <th class="text-center border-0 py-3 text-secondary" style="font-weight: 700;">TOTAL</th>
                                        </tr>
                                    </thead>
                                    <tbody id="topVisitedTableBody">
                                        @forelse($topVisitedMembers ?? [] as $item)
                                            <tr>
                                                <td class="ps-3 py-3 fw-bold text-body">{{ $item['nama'] }}</td>
                                                <td class="py-3 text-secondary">{{ $item['komsel'] }}</td>
                                                <td class="text-center py-3">
                                                    <span class="badge rounded-pill bg-primary bg-opacity-10 text-primary px-3 py-2" style="font-size: 0.85rem;">
                                                        {{ $item['total_kunjungan'] }}x
                                                    </span>
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="3" class="text-center py-5 text-muted small">
                                                    <i class="bi bi-inbox fs-2 d-block mb-2"></i>
                                                    Tidak ada data kunjungan ditemukan.
                                                </td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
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
        const getCssVar = (name) => getComputedStyle(document.documentElement).getPropertyValue(name).trim();

        let rawKomselData = @json($attendanceByKomsel ?? []);
        let komselLabels = @json($komselChartLabels ?? []);
        let komselScores = @json($komselChartData ?? []);
        let komselDetails = komselLabels.map(k => ({ p: rawKomselData[k]?.pertemuan ?? 0, h: rawKomselData[k]?.persentase ?? 0 }));
        
        let komselChartInstance = null; 

        // 1. Chart Komsel (Bar Horizontal)
        const ctxKomsel = document.getElementById('komselChart');
        if (ctxKomsel && komselLabels.length > 0) {
            komselChartInstance = new Chart(ctxKomsel.getContext('2d'), {
                type: 'bar',
                data: { labels: komselLabels, datasets: [{ label: 'Keaktifan', data: komselScores, backgroundColor: '#10b98180', borderColor: '#10b981', borderWidth: 1 }] },
                options: {
                    responsive: true, maintainAspectRatio: false, indexAxis: 'y',
                    plugins: { 
                        legend: { display: false },
                        tooltip: { callbacks: { label: (ctx) => ` ${komselDetails[ctx.dataIndex].p}x Ibadah | ${komselDetails[ctx.dataIndex].h} Rata-rata Hadir` } }
                    },
                    scales: {
                        x: { beginAtZero: true, grid: { color: getCssVar('--border-color') } },
                        y: { grid: { display: false } }
                    }
                }
            });
        }

        // ==========================================
        // LOGIKA AJAX UNTUK SWITCHER KOMSEL CHART
        // ==========================================
        const switcherButtons = document.querySelectorAll('#komselRangeSwitcher button');
        
        switcherButtons.forEach(button => {
            button.addEventListener('click', async function() {
                switcherButtons.forEach(btn => {
                    btn.classList.remove('btn-success', 'text-white', 'shadow-sm');
                    btn.classList.add('btn-outline-success');
                });
                this.classList.remove('btn-outline-success');
                this.classList.add('btn-success', 'text-white', 'shadow-sm');

                const range = this.getAttribute('data-range');
                const month = document.querySelector('select[name="month"]').value;
                const year = document.querySelector('select[name="year"]').value;

                try {
                    const response = await fetch(`{{ route('statistik') }}?month=${month}&year=${year}&range=${range}`, {
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'application/json'
                        }
                    });

                    if (!response.ok) throw new Error('Jaringan bermasalah');

                    const data = await response.json();
                    
                    if(komselChartInstance && data.komselChartLabels) {
                        komselChartInstance.data.labels = data.komselChartLabels;
                        komselChartInstance.data.datasets[0].data = data.komselChartData;

                        komselDetails = data.komselChartLabels.map(k => ({
                            p: data.attendanceByKomsel[k]?.pertemuan ?? 0, 
                            h: data.attendanceByKomsel[k]?.persentase ?? 0
                        }));

                        komselChartInstance.update();
                    }
                } catch (error) {
                    console.error('Gagal mengambil data range komsel:', error);
                }
            });
        });

        // 2. Chart Trend Harian
        const ctxTrend = document.getElementById('trendChart');
        if (ctxTrend) {
            new Chart(ctxTrend.getContext('2d'), {
                type: 'line',
                data: { labels: @json($attendanceTrendLabels ?? []), datasets: [{ label: 'Total Hadir', data: @json($attendanceTrendData ?? []), backgroundColor: getCssVar('--primary-color') + '20', borderColor: getCssVar('--primary-color'), fill: true, tension: 0.4 }] },
                options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } } }
            });
        }

        // 3. Chart OIKOS
        const ctxOikos = document.getElementById('oikosChart');
        if (ctxOikos) {
            new Chart(ctxOikos.getContext('2d'), {
                type: 'doughnut',
                data: { labels: ['Selesai', 'Proses', 'Gagal'], datasets: [{ data: [{{ $oikosSelesai ?? 0 }}, {{ $oikosProses ?? 0 }}, {{ $oikosGagal ?? 0 }}], backgroundColor: ['#198754', '#0dcaf0', '#dc3545'] }] },
                options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom' } } }
            });
        }

        // 4. Chart Kunjungan
        const ctxKunjungan = document.getElementById('kunjunganChart');
        if (ctxKunjungan) {
            new Chart(ctxKunjungan.getContext('2d'), {
                type: 'doughnut',
                data: { labels: ['Selesai', 'Proses', 'Batal'], datasets: [{ data: [{{ $kunjunganSelesai ?? 0 }}, {{ $kunjunganProses ?? 0 }}, {{ $kunjunganBatal ?? 0 }}], backgroundColor: ['#198754', '#0dcaf0', '#dc3545'] }] },
                options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom' } } }
            });
        }

        // ==========================================
        // 5. LOGIKA AJAX UNTUK SWITCHER TABEL KUNJUNGAN
        // ==========================================
        const kunjunganButtons = document.querySelectorAll('#kunjunganRangeSwitcher button');
        const topVisitedTableBody = document.getElementById('topVisitedTableBody');
        
        if (kunjunganButtons && topVisitedTableBody) {
            kunjunganButtons.forEach(button => {
                button.addEventListener('click', async function() {
                    kunjunganButtons.forEach(btn => {
                        btn.classList.remove('btn-warning', 'text-white', 'shadow-sm');
                        btn.classList.add('btn-outline-warning');
                    });
                    this.classList.remove('btn-outline-warning');
                    this.classList.add('btn-warning', 'text-white', 'shadow-sm');

                    const range = this.getAttribute('data-range');
                    const month = document.querySelector('select[name="month"]').value;
                    const year = document.querySelector('select[name="year"]').value;

                    try {
                        const response = await fetch(`{{ route('statistik') }}?month=${month}&year=${year}&range=${range}`, {
                            headers: {
                                'X-Requested-With': 'XMLHttpRequest',
                                'Accept': 'application/json'
                            }
                        });

                        if (response.ok) {
                            const data = await response.json();
                            
                            topVisitedTableBody.innerHTML = data.topVisitedMembers.length > 0 
                                ? data.topVisitedMembers.map(item => `
                                    <tr>
                                        <td class="ps-3 py-3 fw-bold text-body">${item.nama}</td>
                                        <td class="py-3 text-secondary">${item.komsel}</td>
                                        <td class="text-center py-3">
                                            <span class="badge rounded-pill bg-primary bg-opacity-10 text-primary px-3 py-2" style="font-size: 0.85rem;">
                                                ${item.total_kunjungan}x
                                            </span>
                                        </td>
                                    </tr>`).join('')
                                : `<tr><td colspan="3" class="text-center py-5 text-muted small"><i class="bi bi-inbox fs-2 d-block mb-2"></i> Tidak ada data kunjungan ditemukan.</td></tr>`;
                        }
                    } catch (error) {
                        console.error('Gagal mengambil data kunjungan:', error);
                    }
                });
            });
        }

        // ==========================================
        // 6. LOGIKA AUTO-SUBMIT MAIN FILTER BAR
        // ==========================================
        const mainFilterForm = document.getElementById('mainFilterForm');
        const monthSelect = document.getElementById('monthSelect');
        const yearSelect = document.getElementById('yearSelect');
        const mainRangeInput = document.getElementById('mainRangeInput');
        const filterModeBtns = document.querySelectorAll('.filter-mode-btn');

        if (monthSelect) monthSelect.addEventListener('change', () => mainFilterForm.submit());
        if (yearSelect) yearSelect.addEventListener('change', () => mainFilterForm.submit());

        filterModeBtns.forEach(btn => {
            btn.addEventListener('click', function() {
                mainRangeInput.value = this.getAttribute('data-mode');
                mainFilterForm.submit();
            });
        });

        // ==========================================
        // 7. LOGIKA KALENDER KEUANGAN PERSEMBAHAN
        // ==========================================
        let kalenderData = @json($kalenderPersembahan ?? []);
        let currentCalMonth = parseInt(monthSelect ? monthSelect.value : new Date().getMonth() + 1);
        let currentCalYear = parseInt(yearSelect ? yearSelect.value : new Date().getFullYear());
        const monthNames = ["", "Januari", "Februari", "Maret", "April", "Mei", "Juni", "Juli", "Agustus", "September", "Oktober", "November", "Desember"];

        function formatRupiah(angka) {
            return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(angka);
        }

        function renderCalendar(month, year, data) {
            const grid = document.getElementById('calDays');
            const title = document.getElementById('calMonthYear');
            const detailBox = document.getElementById('calDetailBox');
            if(!grid || !title || !detailBox) return;

            grid.innerHTML = '';
            detailBox.classList.add('d-none');
            title.innerText = `${monthNames[month]} ${year}`;

            const firstDay = new Date(year, month - 1, 1).getDay();
            const daysInMonth = new Date(year, month, 0).getDate();

            for (let i = 0; i < firstDay; i++) {
                grid.innerHTML += `<div></div>`;
            }

            for (let day = 1; day <= daysInMonth; day++) {
                const dateStr = `${year}-${String(month).padStart(2, '0')}-${String(day).padStart(2, '0')}`;
                const hasData = data[dateStr] ? true : false;
                
                const dayDiv = document.createElement('div');
                dayDiv.className = `cal-day ${hasData ? 'has-data' : ''}`;
                dayDiv.innerText = day;
                
                dayDiv.addEventListener('click', () => {
                    document.querySelectorAll('.cal-day').forEach(el => el.classList.remove('active'));
                    dayDiv.classList.add('active');
                    
                    if (hasData) {
                        let detailHtml = `<h6 class="fw-bold mb-2 text-success"><i class="bi bi-check-circle-fill me-1"></i> Persembahan ${day} ${monthNames[month]} ${year}</h6>`;
                        detailHtml += `<ul class="list-group list-group-flush rounded" style="border: 1px solid var(--border-color); background-color: var(--element-bg);">`;
                        let totalDay = 0;
                        data[dateStr].forEach(item => {
                            detailHtml += `<li class="list-group-item d-flex justify-content-between align-items-center bg-transparent px-3 py-2" style="font-size:0.85rem; border-color: var(--border-color); color: var(--bs-body-color);">
                                <span>${item.komsel}</span>
                                <span class="fw-bold">${formatRupiah(item.persembahan)}</span>
                            </li>`;
                            totalDay += parseFloat(item.persembahan);
                        });
                        detailHtml += `<li class="list-group-item d-flex justify-content-between align-items-center px-3 py-2 mt-1" style="font-size:0.85rem; border: none; background-color: var(--border-color); color: var(--bs-body-color);">
                            <span class="fw-bold">Total Hari Ini</span>
                            <span class="fw-bold text-success">${formatRupiah(totalDay)}</span>
                        </li>`;
                        detailHtml += `</ul>`;
                        detailBox.innerHTML = detailHtml;
                        detailBox.classList.remove('d-none');
                    } else {
                        detailBox.innerHTML = `<div class="text-center text-muted small py-2"><i class="bi bi-inbox mb-1 d-block fs-5"></i> Tidak ada data persembahan di tanggal ini.</div>`;
                        detailBox.classList.remove('d-none');
                    }
                });
                grid.appendChild(dayDiv);
            }
        }

        renderCalendar(currentCalMonth, currentCalYear, kalenderData);

        async function fetchCalendarData(m, y) {
            try {
                const btnTotal = document.getElementById('totalPersembahanText');
                if(btnTotal) btnTotal.innerHTML = '<span class="spinner-border spinner-border-sm"></span>';
                
                const response = await fetch(`{{ route('statistik') }}?month=${m}&year=${y}&range=bulan`, {
                    headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
                });
                if (!response.ok) throw new Error('Jaringan bermasalah');
                const data = await response.json();
                
                kalenderData = data.kalenderPersembahan || {};
                if(btnTotal) btnTotal.innerText = formatRupiah(data.totalPersembahan || 0);
                renderCalendar(m, y, kalenderData);
            } catch (e) {
                console.error('Gagal fetch data kalender:', e);
            }
        }

        document.getElementById('calPrev')?.addEventListener('click', async () => {
            currentCalMonth--;
            if(currentCalMonth < 1) { currentCalMonth = 12; currentCalYear--; }
            await fetchCalendarData(currentCalMonth, currentCalYear);
        });
        
        document.getElementById('calNext')?.addEventListener('click', async () => {
            currentCalMonth++;
            if(currentCalMonth > 12) { currentCalMonth = 1; currentCalYear++; }
            await fetchCalendarData(currentCalMonth, currentCalYear);
        });
    });
</script>
@endpush