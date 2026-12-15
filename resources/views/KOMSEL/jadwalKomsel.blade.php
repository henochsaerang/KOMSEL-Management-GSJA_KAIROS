@extends('layouts.app')

@section('title', 'Jadwal Ibadah KOMSEL')

@push('styles')
<style>
    /* === LAYOUT & BACKGROUND === */
    body { background-color: var(--bs-body-bg); }

    /* === MODERN SEARCH & FILTER === */
    .top-toolbar {
        background: transparent;
        padding-bottom: 1.5rem;
    }
    
    .search-wrapper {
        background: var(--element-bg);
        border: 1px solid var(--border-color);
        border-radius: 12px;
        padding: 0.5rem 1rem;
        box-shadow: var(--shadow-sm);
        transition: all 0.2s ease;
        width: 100%;
        max-width: 320px;
        display: flex;
        align-items: center;
    }
    .search-wrapper input {
        color: var(--bs-body-color);
    }
    .search-wrapper i {
        color: var(--text-secondary);
    }
    .search-wrapper:focus-within {
        border-color: var(--primary-color);
        box-shadow: 0 0 0 4px rgba(79, 70, 229, 0.1);
    }
    
    /* === FILTER TABS === */
    .filter-nav-container {
        background-color: var(--hover-bg);
        padding: 4px;
        border-radius: 12px;
        display: inline-flex;
        position: relative;
        border: 1px solid var(--border-color);
    }
    .filter-nav-btn {
        border: none;
        background: transparent;
        color: var(--text-secondary);
        font-weight: 600;
        font-size: 0.85rem;
        padding: 6px 16px;
        border-radius: 8px;
        cursor: pointer;
        z-index: 2;
        position: relative;
        transition: color 0.2s ease;
    }
    .filter-nav-btn.active { color: #fff; }
    .filter-slider {
        position: absolute;
        top: 4px; bottom: 4px; left: 4px;
        background: var(--primary-color);
        border-radius: 8px;
        z-index: 1;
        transition: transform 0.2s cubic-bezier(0.4, 0, 0.2, 1), width 0.2s ease;
        box-shadow: 0 1px 3px rgba(0,0,0,0.1);
    }

    /* === SCHEDULE CARD LIST STYLE === */
    .schedule-card {
        background: var(--element-bg);
        border-radius: 16px;
        padding: 1.25rem;
        margin-bottom: 1rem;
        border: 1px solid var(--border-color);
        box-shadow: var(--shadow-sm);
        transition: transform 0.2s ease, box-shadow 0.2s ease;
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 1rem;
    }
    .schedule-card:hover {
        transform: translateY(-2px);
        box-shadow: var(--shadow-md);
        border-color: var(--border-color);
    }

    /* Time Box */
    .time-box {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        background-color: var(--element-bg-subtle);
        border-radius: 12px;
        padding: 0.75rem 1rem;
        min-width: 90px;
        border: 1px solid var(--border-color);
    }
    .time-hour { font-size: 1.25rem; font-weight: 800; color: var(--bs-body-color); line-height: 1; }
    .time-day { font-size: 0.7rem; font-weight: 700; text-transform: uppercase; color: var(--text-secondary); margin-top: 4px; letter-spacing: 0.5px; }

    /* Info Section */
    .info-section { flex: 1; min-width: 200px; }
    .komsel-title { font-size: 1.1rem; font-weight: 700; color: var(--bs-body-color); margin-bottom: 0.25rem; }
    .location-badge {
        display: inline-flex; align-items: center;
        font-size: 0.85rem; color: var(--text-secondary);
        background: var(--element-bg-subtle);
        padding: 4px 10px; border-radius: 6px;
        border: 1px solid var(--border-color);
    }

    /* Status Badge */
    .status-dot-badge {
        display: inline-flex; align-items: center;
        padding: 6px 12px; border-radius: 9999px;
        font-size: 0.75rem; font-weight: 600;
        text-transform: uppercase; letter-spacing: 0.5px;
    }
    .status-dot-badge::before {
        content: ''; display: inline-block;
        width: 8px; height: 8px; border-radius: 50%;
        margin-right: 8px;
        background-color: currentColor;
    }
    /* Colors remain mostly same but use rgba for better blend */
    .status-Menunggu { background: rgba(255, 237, 213, 0.2); color: #ea580c; border: 1px solid rgba(255, 237, 213, 0.5); }
    .status-Berlangsung { background: rgba(219, 234, 254, 0.2); color: #2563eb; border: 1px solid rgba(219, 234, 254, 0.5); }
    .status-Selesai { background: rgba(220, 252, 231, 0.2); color: #15803d; border: 1px solid rgba(220, 252, 231, 0.5); }
    .status-Gagal { background: rgba(254, 226, 226, 0.2); color: #b91c1c; border: 1px solid rgba(254, 226, 226, 0.5); }

    /* Financial Warning Badge */
    .finance-warning {
        font-size: 0.7rem;
        background: rgba(239, 68, 68, 0.1);
        color: #ef4444;
        border: 1px solid rgba(239, 68, 68, 0.2);
        padding: 4px 8px;
        border-radius: 6px;
        font-weight: 700;
        display: inline-flex;
        align-items: center;
        gap: 4px;
        margin-top: 5px;
    }

    /* Actions */
    .action-group { display: flex; gap: 0.5rem; }
    .btn-icon {
        width: 36px; height: 36px;
        display: flex; align-items: center; justify-content: center;
        border-radius: 10px; 
        border: 1px solid var(--border-color);
        color: var(--text-secondary); 
        background: var(--element-bg);
        transition: all 0.2s;
    }
    .btn-icon:hover { background: var(--hover-bg); border-color: var(--text-secondary); color: var(--bs-body-color); }
    .btn-icon-danger:hover { background: rgba(254, 226, 226, 0.5); border-color: #fecaca; color: #ef4444; }
    
    .btn-action-primary {
        background: var(--primary-color); color: white; border: none;
        padding: 0.5rem 1rem; border-radius: 10px;
        font-weight: 600; font-size: 0.9rem;
        display: flex; align-items: center; gap: 0.5rem;
    }
    .btn-action-primary:hover { background: var(--primary-hover); color: white; transform: translateY(-1px); }

    /* === CREATE BUTTON === */
    .btn-create-jadwal {
        background: linear-gradient(135deg, var(--primary-color), #4f46e5);
        color: white;
        border: none;
        padding: 0.6rem 1.5rem;
        border-radius: 9999px;
        font-weight: 700;
        font-size: 0.95rem;
        display: flex; align-items: center; gap: 0.5rem;
        box-shadow: 0 4px 6px -1px rgba(79, 70, 229, 0.2);
        transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
        white-space: nowrap;
    }
    .btn-create-jadwal:hover {
        transform: translateY(-2px);
        box-shadow: 0 10px 15px -3px rgba(79, 70, 229, 0.3);
        color: white;
    }
    .btn-create-icon {
        background: rgba(255, 255, 255, 0.2);
        border-radius: 50%; width: 24px; height: 24px;
        display: flex; align-items: center; justify-content: center; font-size: 0.9rem;
    }

    /* === MODAL & FORM DARK MODE FIXES === */
    .modal-content {
        background-color: var(--element-bg);
        border: 1px solid var(--border-color);
        color: var(--bs-body-color);
    }
    .modal-header, .modal-footer {
        border-color: var(--border-color);
    }
    .modal-title { color: var(--bs-body-color); }
    
    /* Input Fields Override */
    .form-control, .form-select {
        background-color: var(--input-bg);
        border: 1px solid var(--border-color);
        color: var(--bs-body-color);
        border-radius: 0.75rem;
        padding: 0.6rem 1rem;
    }
    .form-control:focus, .form-select:focus {
        background-color: var(--input-bg);
        color: var(--bs-body-color);
        border-color: var(--primary-color);
        box-shadow: 0 0 0 4px rgba(79, 70, 229, 0.1);
    }
    .form-control::placeholder { color: var(--text-secondary); opacity: 0.6; }
    
    .form-label { color: var(--text-secondary); font-size: 0.85rem; }

    /* List Group in Modal */
    .list-group-item {
        background-color: var(--element-bg);
        border-bottom: 1px solid var(--border-color);
        color: var(--bs-body-color);
    }

    @media (max-width: 768px) {
        .schedule-card { flex-direction: column; align-items: flex-start; }
        .time-box { width: 100%; flex-direction: row; justify-content: space-between; min-height: auto; padding: 0.75rem; }
        .time-hour { font-size: 1.1rem; }
        .action-group { width: 100%; justify-content: flex-end; margin-top: 0.5rem; border-top: 1px solid var(--border-color); padding-top: 1rem; }
        .filter-wrapper { overflow-x: auto; white-space: nowrap; padding-bottom: 5px; width: 100%; }
    }
</style>
@endpush

@section('konten')

{{-- SETUP VARIABLE HAK AKSES VIEW --}}
@php
    /** @var \App\Models\User $user */
    $user = Auth::user();
    $isSuperAdmin = in_array('super_admin', $user->roles ?? []);
    
    // canManage: Hanya untuk Super Admin atau Leader Komsel (CRUD Jadwal)
    $canManage = $isSuperAdmin || $user->isLeaderKomsel(); 

    // CUT-OFF DATE: 2 Maret 2026
    $cutoffDate = \Carbon\Carbon::create(2026, 3, 2);
@endphp

<div class="container-fluid px-0 pb-5">
    
    {{-- HEADER & TOOLBAR --}}
    <div class="top-toolbar d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-4 mb-2">
        <div>
            <h3 class="fw-bold text-body mb-1">Jadwal Ibadah</h3>
            <p class="text-secondary mb-0 small">Kelola agenda ibadah komunitas sel</p>
        </div>

        <div class="d-flex flex-column flex-md-row align-items-md-center gap-3">
            {{-- SEARCH BAR --}}
            <div class="search-wrapper d-flex align-items-center">
                <i class="bi bi-search me-2"></i>
                <input type="text" class="form-control border-0 shadow-none p-0 bg-transparent" 
                       id="scheduleSearchInput" placeholder="Cari komsel, lokasi..." autocomplete="off">
            </div>

            {{-- CREATE BUTTON (Dihilangkan untuk Partners/OTR) --}}
            @if($canManage)
                <button type="button" class="btn-create-jadwal" data-bs-toggle="modal" data-bs-target="#createJadwalModal">
                    <div class="btn-create-icon">
                        <i class="bi bi-plus-lg"></i>
                    </div>
                    <span>Buat Jadwal</span>
                </button>
            @endif
        </div>
    </div>

    {{-- FILTER NAVIGATION --}}
    <div class="mb-4 overflow-auto pb-2">
        <div class="filter-nav-container">
            <div class="filter-slider"></div>
            <button type="button" class="filter-nav-btn active" data-filter="all">Semua</button>
            <button type="button" class="filter-nav-btn" data-filter="Menunggu">Menunggu</button>
            <button type="button" class="filter-nav-btn" data-filter="Berlangsung">Berlangsung</button>
            <button type="button" class="filter-nav-btn" data-filter="Selesai">Selesai</button>
            <button type="button" class="filter-nav-btn" data-filter="Gagal">Gagal</button>
        </div>
    </div>

    {{-- FEEDBACK MESSAGES --}}
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show shadow-sm border-0 mb-4" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show shadow-sm border-0 mb-4" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2"></i>{{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    {{-- SCHEDULE LIST --}}
    <div id="scheduleListContainer">
        @forelse ($schedules as $schedule)
        @php 
            $scheduleDate = \Carbon\Carbon::parse($schedule->tanggal);
            // Smart Condition: Jika status SELESAI & Tanggal >= Cutoff & (Duit 0 ATAU Bukti Kosong)
            $needsFinance = ($schedule->status == 'Selesai' && $scheduleDate->greaterThanOrEqualTo($cutoffDate) && (!$schedule->persembahan || $schedule->persembahan == 0 || !$schedule->bukti_transfer));
        @endphp
        <div class="schedule-card" data-status="{{ $schedule->status }}">
            {{-- Time Box --}}
            <div class="time-box">
                <span class="time-hour">{{ \Carbon\Carbon::parse($schedule->time)->format('H:i') }}</span>
                <span class="time-day">{{ $schedule->day_of_week }}</span>
                {{-- TAMBAHAN: TAMPILAN TANGGAL --}}
                @if($schedule->tanggal)
                    <small class="text-primary fw-bold" style="font-size: 0.65rem; margin-top: 2px;">
                        {{ $scheduleDate->format('d/m/y') }}
                    </small>
                @endif
            </div>

            {{-- Info Section --}}
            <div class="info-section">
                <div class="d-flex align-items-start justify-content-between mb-1">
                    <h5 class="komsel-title">{{ $schedule->komsel_name ?? 'Nama Komsel Tidak Ada' }}</h5>
                </div>
                
                <div class="d-flex flex-wrap gap-2 align-items-center mb-2">
                    <div class="location-badge">
                        <i class="bi bi-geo-alt-fill text-danger me-1 opacity-75"></i> {{ $schedule->location }}
                    </div>
                    <div class="status-dot-badge status-{{ $schedule->status }}">
                        {{ $schedule->status }}
                    </div>
                </div>

                @if($needsFinance)
                    <div class="finance-warning">
                        <i class="bi bi-exclamation-circle-fill"></i> Laporan Keuangan Belum Lengkap
                    </div>
                @endif

                @if($schedule->description)
                    <p class="text-secondary small mb-0 text-truncate" style="max-width: 400px;">
                        <i class="bi bi-chat-square-text me-1"></i> {{ $schedule->description }}
                    </p>
                @endif
            </div>

            {{-- Action Group --}}
            <div class="action-group">
                {{-- Tombol Absensi (Tetap Muncul untuk Partners/OTR) --}}
                @if($schedule->status == 'Berlangsung')
                    <button type="button" class="btn-action-primary shadow-sm" 
                            title="Input Absensi" 
                            data-bs-toggle="modal" 
                            data-bs-target="#absensiModal" 
                            data-schedule-id="{{ $schedule->id }}" 
                            data-komsel-id="{{ $schedule->komsel_id }}" 
                            data-persembahan="{{ $schedule->persembahan ?? 0 }}">
                        <i class="bi bi-clipboard-check"></i> Absen
                    </button>
                @elseif($schedule->status == 'Selesai')
                    <button type="button" class="btn btn-icon text-primary border-primary bg-primary bg-opacity-10" 
                            title="Lihat Laporan" 
                            data-bs-toggle="modal" 
                            data-bs-target="#infoAbsensiModal" 
                            data-schedule-id="{{ $schedule->id }}">
                        <i class="bi bi-file-earmark-bar-graph-fill"></i>
                    </button>

                    {{-- TOMBOL PERSEMBAHAN (IKON UANG) - Akan ilang kalo sudah lengkap --}}
                    @if($needsFinance)
                        <button type="button" class="btn btn-icon text-success border-success bg-success bg-opacity-10" 
                                title="Data Persembahan" 
                                data-bs-toggle="modal" 
                                data-bs-target="#financeModal" 
                                data-schedule-id="{{ $schedule->id }}"
                                data-persembahan="{{ $schedule->persembahan ?? 0 }}">
                            <i class="bi bi-cash-coin"></i>
                        </button>
                    @endif
                @endif
                
                {{-- Tombol Edit & Hapus (Dihilangkan untuk Partners/OTR) --}}
                @if($canManage)
                    <button type="button" class="btn btn-icon" title="Edit" 
                            data-bs-toggle="modal" 
                            data-bs-target="#editJadwalModal" 
                            data-id="{{ $schedule->id }}" 
                            data-komsel-id="{{ $schedule->komsel_id }}" 
                            data-komsel-nama="{{ $schedule->komsel_name ?? '' }}" 
                            data-day="{{ $schedule->day_of_week }}" 
                            {{-- TAMBAHAN: DATA TANGGAL --}}
                            data-tanggal="{{ $schedule->tanggal }}"
                            data-time="{{ $schedule->time }}" 
                            data-location="{{ $schedule->location }}" 
                            data-description="{{ $schedule->description }}" 
                            data-status="{{ $schedule->status }}">
                        <i class="bi bi-pencil-square"></i>
                    </button>
                    
                    <form action="{{ route('jadwal.destroy', $schedule->id) }}" method="POST" onsubmit="return confirm('Hapus jadwal ini?');">
                        @csrf @method('DELETE')
                        <button type="submit" class="btn btn-icon btn-icon-danger" title="Hapus">
                            <i class="bi bi-trash"></i>
                        </button>
                    </form>
                @endif
            </div>
        </div>
        @empty
        <div id="empty-row" class="text-center py-5">
            <div class="d-flex flex-column align-items-center opacity-50">
                <div class="rounded-circle shadow-sm mb-3 d-inline-flex align-items-center justify-content-center" 
                     style="background-color: var(--element-bg)!important; width: 80px; height: 80px;">
                    <i class="bi bi-calendar-x display-4 text-secondary"></i>
                </div>
                <h5 class="fw-bold text-secondary">Tidak ada jadwal</h5>
                <p class="text-secondary">Belum ada jadwal ibadah yang dibuat.</p>
            </div>
        </div>
        @endforelse
        
        {{-- Empty State for Filter --}}
        <div id="no-results" class="text-center py-5 d-none">
            <p class="text-muted fst-italic text-secondary">Tidak ditemukan jadwal yang sesuai.</p>
        </div>
    </div>
</div>

{{-- Modal Absensi --}}
<div class="modal fade" id="absensiModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content shadow-lg rounded-4">
            <div class="modal-header border-bottom-0 pb-0">
                <h5 class="modal-title fw-bold text-dark">Form Absensi</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <form id="absensiForm" enctype="multipart/form-data">
                    <input type="hidden" id="absensiScheduleId">
                    <div class="row g-4">
                        <div class="col-md-6 border-end pe-md-4" style="border-color: var(--border-color)!important;">
                            <h6 class="fw-bold text-primary mb-3 text-uppercase small letter-spacing-1">Input Peserta</h6>
                            <div class="mb-3">
                                <label class="form-label small fw-semibold text-secondary">Cari Anggota</label>
                                <input type="text" id="anggotaSearchInput" class="form-control mb-2" placeholder="Ketik nama...">
                                <div class="input-group">
                                    <select class="form-select" id="anggotaDropdown" size="4">
                                        <option disabled>Memuat data...</option>
                                    </select>
                                    <button class="btn btn-primary" type="button" id="addAnggotaBtn">
                                        <i class="bi bi-plus-lg"></i>
                                    </button>
                                </div>
                            </div>
                            <div class="mb-2">
                                <label class="form-label small fw-semibold text-secondary">Tamu / Simpatisan</label>
                                <div class="mb-2">
                                    {{-- Input Nama dengan Autocomplete --}}
                                    <input type="text" class="form-control mb-1" id="guestNameInput" list="guestNameList" placeholder="Nama Tamu...">
                                    <datalist id="guestNameList"></datalist>
                                    
                                    {{-- Input Nomor HP dengan Autocomplete --}}
                                    <input type="text" class="form-control mb-2" id="guestPhoneInput" list="guestPhoneList" placeholder="Nomor HP (08xx)...">
                                    <datalist id="guestPhoneList"></datalist>

                                    <button class="btn btn-outline-success btn-sm w-100 fw-bold" type="button" id="addGuestBtn">
                                        <i class="bi bi-person-plus-fill me-1"></i> Tambah Tamu
                                    </button>
                                </div>
                            </div>

                            <hr class="opacity-10">

                            <h6 class="fw-bold text-success mb-3 text-uppercase small letter-spacing-1">Persembahan (Opsional)</h6>
                            <div class="mb-3">
                                <input type="text" class="form-control fw-bold text-success rupiah-mask" id="persembahanInput" placeholder="Nominal Rp...">
                            </div>
                            <div class="mb-0">
                                <label class="form-label small fw-semibold text-secondary">Bukti Transfer</label>
                                <input type="file" class="form-control form-control-sm" id="buktiTransferInput" accept="image/*">
                            </div>
                        </div>
                        <div class="col-md-6 ps-md-4">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h6 class="fw-bold text-primary mb-0 text-uppercase small letter-spacing-1">Kehadiran</h6>
                                <span class="badge bg-primary bg-opacity-10 text-primary" id="countDisplay">0 Orang</span>
                            </div>
                            <div id="daftarHadirContainer" class="list-group list-group-flush border rounded-3 overflow-auto custom-scrollbar" style="max-height: 380px; background: var(--element-bg-subtle); border-color: var(--border-color)!important;">
                                {{-- Item will be injected here --}}
                            </div>
                        </div>
                    </div>
                </form>
            </div>
            
            <div class="modal-footer border-top-0 pt-0 pb-4 px-4">
                <button type="button" class="btn btn-light fw-medium" style="background: var(--hover-bg); color: var(--bs-body-color); border-color: var(--border-color);" data-bs-dismiss="modal">Batal</button>
                <button type="button" id="btnSaveAbsensi" class="btn btn-success fw-bold px-4 rounded-pill shadow-sm">Simpan Data</button>
            </div>
        </div>
    </div>
</div>

{{-- Modal Khusus Persembahan --}}
<div class="modal fade" id="financeModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header border-bottom-0">
                <h5 class="modal-title fw-bold"><i class="bi bi-cash-coin me-2 text-success"></i>Data Persembahan</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body pt-0">
                <form id="financeForm" enctype="multipart/form-data">
                    <input type="hidden" id="financeScheduleId">
                    <div class="mb-3">
                        <label class="form-label small fw-bold text-secondary">Nominal Persembahan (Rp)</label>
                        <input type="text" class="form-control fw-bold text-success rupiah-mask" id="financeNominalInput" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold text-secondary">Upload Bukti Transfer</label>
                        <input type="file" class="form-control" id="financeBuktiInput" accept="image/*" required>
                        <small class="text-muted mt-1 d-block" style="font-size: 0.65rem;">Wajib lampirkan bukti transfer.</small>
                    </div>
                </form>
            </div>
            <div class="modal-footer border-top-0 pt-0 pb-4">
                <button type="button" id="btnSaveFinance" class="btn btn-success w-100 fw-bold rounded-pill">Kirim Laporan</button>
            </div>
        </div>
    </div>
</div>

{{-- Modal Info Absensi (Read Only) --}}
<div class="modal fade" id="infoAbsensiModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header border-bottom-0">
                <h5 class="modal-title fw-bold">Detail Laporan</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-0">
                <div class="row g-0 text-center border-bottom">
                    <div class="col-6 bg-primary bg-opacity-10 p-3 border-end" style="border-color: var(--border-color)!important;">
                        <h2 class="fw-bold text-primary mb-0" id="totalKehadiran">0</h2>
                        <small class="text-muted text-uppercase fw-bold" style="font-size: 0.6rem;">Total Hadir</small>
                    </div>
                    <div class="col-6 bg-success bg-opacity-10 p-3">
                        <h2 class="fw-bold text-success mb-0" id="infoPersembahan">Rp 0</h2>
                        <small class="text-muted text-uppercase fw-bold" style="font-size: 0.6rem;">Persembahan</small>
                    </div>
                </div>
                <div class="p-3">
                    <div id="buktiTransferView" class="mb-3 d-none text-center">
                        <a href="#" id="buktiLink" target="_blank" class="btn btn-outline-primary btn-sm rounded-pill px-3">
                            <i class="bi bi-image me-1"></i> Lihat Bukti Transfer
                        </a>
                    </div>
                    <h6 class="fw-bold small text-uppercase text-secondary mb-2">Daftar Kehadiran:</h6>
                    <div id="infoDaftarHadirContainer" class="list-group list-group-flush overflow-auto custom-scrollbar" style="max-height: 250px;">
                        {{-- List injected here --}}
                    </div>
                </div>
            </div>
            <div class="modal-footer border-top-0">
                <button type="button" class="btn btn-secondary rounded-pill px-4" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

{{-- Modal Create Jadwal (Hanya Render jika Leader/Admin) --}}
@if($canManage)
<div class="modal fade" id="createJadwalModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header border-bottom-0 pb-0">
                <h5 class="modal-title fw-bold">Buat Jadwal Baru</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body pt-4">
                <form id="createForm" action="{{ route('jadwal.store') }}" method="POST">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label fw-bold small text-uppercase">Komunitas Sel</label>
                        <select class="form-select" name="komsel_id" required>
                            <option value="" disabled selected>Pilih KOMSEL...</option>
                            @foreach ($komsels as $komsel)
                                <option value="{{ $komsel['id'] }}">{{ $komsel['nama'] }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label fw-bold small text-uppercase">Hari</label>
                            <select class="form-select day-selector" name="day_of_week" required>
                                <option value="">Pilih...</option>
                                @foreach(['Senin','Selasa','Rabu','Kamis','Jumat','Sabtu','Minggu'] as $day)
                                    <option value="{{ $day }}">{{ $day }}</option>
                                @endforeach
                            </select>
                        </div>
                        {{-- TAMBAHAN: INPUT TANGGAL OTOMATIS --}}
                        <div class="col-6">
                            <label class="form-label fw-bold small text-uppercase">Tanggal</label>
                            <input type="date" class="form-control date-input" name="tanggal" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold small text-uppercase">Jam</label>
                        <input type="time" class="form-control" name="time" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold small text-uppercase">Lokasi</label>
                        <input type="text" class="form-control" name="location" placeholder="Contoh: Rumah Bpk. Budi" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold small text-uppercase">Catatan (Opsional)</label>
                        <textarea class="form-control" name="description" rows="2"></textarea>
                    </div>
                    <input type="hidden" name="status" value="Menunggu">
                </form>
            </div>
            <div class="modal-footer border-top-0 pt-0 pb-4 px-4">
                <button type="button" class="btn btn-light fw-medium" style="background: var(--hover-bg); color: var(--bs-body-color); border-color: var(--border-color);" data-bs-dismiss="modal">Batal</button>
                <button type="submit" form="createForm" class="btn btn-primary fw-bold rounded-pill px-4 shadow-sm">Simpan</button>
            </div>
        </div>
    </div>
</div>

{{-- Modal Edit Jadwal --}}
<div class="modal fade" id="editJadwalModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header border-bottom-0 pb-0">
                <h5 class="modal-title fw-bold">Edit Jadwal</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body pt-4">
                <form id="editForm" method="POST">
                    @csrf @method('PATCH')
                    <div class="mb-3">
                        <label class="form-label fw-bold small text-uppercase">Komunitas Sel</label>
                        <select class="form-select" id="editKomsel" name="komsel_id" required>
                            <option value="">Pilih KOMSEL...</option>
                            @foreach ($komsels as $komsel)
                                <option value="{{ $komsel['id'] }}">{{ $komsel['nama'] }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label fw-bold small text-uppercase">Hari</label>
                            <select class="form-select day-selector" id="editDayOfWeek" name="day_of_week" required>
                                @foreach(['Senin','Selasa','Rabu','Kamis','Jumat','Sabtu','Minggu'] as $day)
                                    <option value="{{ $day }}">{{ $day }}</option>
                                @endforeach
                            </select>
                        </div>
                        {{-- TAMBAHAN: INPUT TANGGAL EDIT --}}
                        <div class="col-6">
                            <label class="form-label fw-bold small text-uppercase">Tanggal</label>
                            <input type="date" class="form-control date-input" id="editTanggal" name="tanggal" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold small text-uppercase">Jam</label>
                        <input type="time" class="form-control" id="editTime" name="time" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold small text-uppercase">Lokasi</label>
                        <input type="text" class="form-control" id="editLokasi" name="location" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold small text-uppercase">Status</label>
                        <select class="form-select" id="editStatus" name="status" required>
                            <option value="Menunggu">Menunggu</option>
                            <option value="Berlangsung">Berlangsung</option>
                            <option value="Selesai">Selesai</option>
                            <option value="Gagal">Gagal</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold small text-uppercase">Catatan</label>
                        <textarea class="form-control" id="editDescription" name="description" rows="2"></textarea>
                    </div>
                </form>
            </div>
            <div class="modal-footer border-top-0 pt-0 pb-4 px-4">
                <button type="button" class="btn btn-light fw-medium" style="background: var(--hover-bg); color: var(--bs-body-color); border-color: var(--border-color);" data-bs-dismiss="modal">Batal</button>
                <button type="submit" form="editForm" class="btn btn-primary fw-bold rounded-pill px-4 shadow-sm">Simpan</button>
            </div>
        </div>
    </div>
</div>
@endif

@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    let globalGuestsHistory = [];

    // --- RUPIAH MASK ---
    function applyRupiahMask(el) {
        el.addEventListener('keyup', function() {
            let val = this.value.replace(/[^0-9]/g, '');
            this.value = val ? parseInt(val).toLocaleString('id-ID') : '';
        });
    }
    document.querySelectorAll('.rupiah-mask').forEach(applyRupiahMask);

    // --- AUTO-DATE LOGIC ---
    const daysMap = {
        'Minggu': 0, 'Senin': 1, 'Selasa': 2, 'Rabu': 3,
        'Kamis': 4, 'Jumat': 5, 'Sabtu': 6
    };

    document.querySelectorAll('.day-selector').forEach(select => {
        select.addEventListener('change', function() {
            const dayName = this.value;
            const modalBody = this.closest('.modal-body');
            const dateInput = modalBody.querySelector('.date-input');
            if (!dayName || !daysMap.hasOwnProperty(dayName)) return;
            let targetDay = daysMap[dayName];
            let now = new Date();
            let currentDay = now.getDay();
            let diff = targetDay - currentDay;
            if (diff < 0) diff += 7;
            let targetDate = new Date(now);
            targetDate.setDate(now.getDate() + diff);
            const yyyy = targetDate.getFullYear();
            const mm = String(targetDate.getMonth() + 1).padStart(2, '0');
            const dd = String(targetDate.getDate()).padStart(2, '0');
            dateInput.value = `${yyyy}-${mm}-${dd}`;
        });
    });

    // --- FILTER & SEARCH LOGIC ---
    const filterBtns = document.querySelectorAll('.filter-nav-btn');
    const slider = document.querySelector('.filter-slider');
    const searchInput = document.getElementById('scheduleSearchInput');
    const cards = document.querySelectorAll('.schedule-card');
    const noResults = document.getElementById('no-results');
    const emptyRow = document.getElementById('empty-row');

    const moveSlider = (btn) => {
        const rect = btn.getBoundingClientRect();
        const parentRect = btn.parentElement.getBoundingClientRect();
        slider.style.width = `${rect.width}px`;
        slider.style.transform = `translateX(${rect.left - parentRect.left}px)`;
    };
    const activeBtn = document.querySelector('.filter-nav-btn.active');
    if(activeBtn) setTimeout(() => moveSlider(activeBtn), 50);

    function applyFilters() {
        const activeBtn = document.querySelector('.filter-nav-btn.active');
        const statusFilter = activeBtn ? activeBtn.getAttribute('data-filter') : 'all';
        const searchTerm = searchInput.value.toLowerCase().trim();
        let count = 0;
        cards.forEach(card => {
            const status = card.getAttribute('data-status');
            const text = card.textContent.toLowerCase(); 
            const matchesStatus = (statusFilter === 'all' || status === statusFilter);
            const matchesSearch = text.includes(searchTerm);
            if (matchesStatus && matchesSearch) { card.style.display = 'flex'; count++; } else { card.style.display = 'none'; }
        });
        if (emptyRow) emptyRow.style.display = (cards.length === 0) ? 'block' : 'none'; 
        if (noResults) noResults.style.display = (count === 0 && cards.length > 0) ? 'block' : 'none';
    }

    filterBtns.forEach(btn => btn.addEventListener('click', function() {
        moveSlider(this);
        filterBtns.forEach(b => b.classList.remove('active'));
        this.classList.add('active');
        applyFilters();
    }));
    searchInput.addEventListener('input', applyFilters);

    // --- ABSENSI MODAL ---
    const absensiModal = document.getElementById('absensiModal');
    if(absensiModal) {
        const listContainer = document.getElementById('daftarHadirContainer');
        const dropdown = document.getElementById('anggotaDropdown');
        const countDisplay = document.getElementById('countDisplay');
        const guestNameInput = document.getElementById('guestNameInput');
        const guestPhoneInput = document.getElementById('guestPhoneInput');
        const nameDatalist = document.getElementById('guestNameList');
        const phoneDatalist = document.getElementById('guestPhoneList');
        
        const updateCount = () => { countDisplay.textContent = `${listContainer.querySelectorAll('.list-group-item').length} Orang`; };

        const addToList = (id, name, isGuest, phone = '') => {
            const uid = isGuest ? `g-${name}-${phone}` : `u-${id}`;
            if(listContainer.querySelector(`[data-uid="${uid}"]`)) return;
            const div = document.createElement('div');
            div.className = 'list-group-item border-0 border-bottom d-flex justify-content-between align-items-center bg-transparent px-2 py-2';
            div.setAttribute('data-uid', uid); div.setAttribute('data-id', id); div.setAttribute('data-name', name);
            div.setAttribute('data-phone', phone); div.setAttribute('data-is-guest', isGuest);
            div.innerHTML = `
                <div class="d-flex align-items-center">
                    <div class="bg-${isGuest ? 'secondary' : 'primary'} bg-opacity-10 text-${isGuest ? 'secondary' : 'primary'} rounded-circle p-1 me-2 d-flex align-items-center justify-content-center" style="width: 32px; height: 32px;">
                        <i class="bi ${isGuest ? 'bi-person' : 'bi-person-fill'}"></i>
                    </div>
                    <div><span class="fw-medium d-block small">${name}</span><small class="text-muted" style="font-size:0.65rem">${phone || (isGuest ? 'No Nomor' : 'Anggota')}</small></div>
                </div>
                <button type="button" class="btn btn-sm text-danger remove-btn"><i class="bi bi-trash"></i></button>`;
            div.querySelector('.remove-btn').onclick = () => { div.remove(); updateCount(); };
            listContainer.appendChild(div); updateCount();
        };

        guestNameInput.addEventListener('input', () => {
            const match = globalGuestsHistory.find(g => g.nama === guestNameInput.value);
            if(match) guestPhoneInput.value = match.phone;
        });

        absensiModal.addEventListener('show.bs.modal', async function(e) {
            const btn = e.relatedTarget;
            document.getElementById('absensiScheduleId').value = btn.dataset.scheduleId;
            document.getElementById('persembahanInput').value = btn.dataset.persembahan > 0 ? parseInt(btn.dataset.persembahan).toLocaleString('id-ID') : '';
            listContainer.innerHTML = '<div class="p-4 text-center small">Memuat...</div>';
            try {
                const [uRes, aRes] = await Promise.all([
                    fetch(`{{ url('/api/komsel') }}/${btn.dataset.komselId}/users`),
                    fetch(`{{ route('api.schedule.attendances.get', ':id') }}`.replace(':id', btn.dataset.scheduleId))
                ]);
                const uData = await uRes.json(); const aData = await aRes.json();
                globalGuestsHistory = uData.guests_history || [];
                nameDatalist.innerHTML = globalGuestsHistory.map(g => `<option value="${g.nama}">`).join('');
                phoneDatalist.innerHTML = globalGuestsHistory.map(g => `<option value="${g.phone}">`).join('');
                dropdown.innerHTML = '<option selected disabled>Pilih Anggota...</option>';
                uData.users.forEach(u => dropdown.innerHTML += `<option value="${u.id}">${u.nama}</option>`);
                listContainer.innerHTML = '';
                uData.users.forEach(u => { if(aData.present_users.some(p => parseInt(p.id) === u.id)) addToList(u.id, u.nama, false); });
                if(aData.guests) aData.guests.forEach(g => addToList(g.nama, g.nama, true, g.phone));
            } catch(err) { listContainer.innerHTML = 'Gagal memuat.'; }
        });

        document.getElementById('addAnggotaBtn').onclick = () => { if(dropdown.value) { addToList(dropdown.value, dropdown.options[dropdown.selectedIndex].text, false); dropdown.value=""; } };
        document.getElementById('addGuestBtn').onclick = () => { if(guestNameInput.value) { addToList(guestNameInput.value, guestNameInput.value, true, guestPhoneInput.value); guestNameInput.value=""; guestPhoneInput.value=""; } };

        document.getElementById('btnSaveAbsensi').onclick = async function() {
            const btnSave = this; const formData = new FormData();
            formData.append('persembahan', document.getElementById('persembahanInput').value.replace(/[^0-9]/g, ''));
            if(document.getElementById('buktiTransferInput').files[0]) formData.append('bukti_transfer', document.getElementById('buktiTransferInput').files[0]);
            listContainer.querySelectorAll('.list-group-item').forEach((el, i) => {
                if (el.getAttribute('data-is-guest') === 'true') {
                    formData.append(`guests[${i}][name]`, el.dataset.name); formData.append(`guests[${i}][phone]`, el.dataset.phone);
                } else { formData.append(`present_users[]`, el.dataset.id); }
            });
            btnSave.disabled = true; btnSave.innerHTML = 'Menyimpan...';
            try {
                const res = await fetch(`{{ route('api.schedule.attendances.store', ':id') }}`.replace(':id', document.getElementById('absensiScheduleId').value), {
                    method: 'POST', headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content, 'Accept': 'application/json' }, body: formData
                });
                if(res.ok) window.location.reload(); else alert('Gagal simpan.');
            } catch (err) { alert('Error sistem.'); }
            btnSave.disabled = false; btnSave.innerHTML = 'Simpan Data';
        };
    }

    // --- FINANCE MODAL LOGIC ---
    const financeModal = document.getElementById('financeModal');
    if(financeModal) {
        financeModal.addEventListener('show.bs.modal', e => {
            const b = e.relatedTarget;
            document.getElementById('financeScheduleId').value = b.dataset.scheduleId;
            document.getElementById('financeNominalInput').value = b.dataset.persembahan > 0 ? parseInt(b.dataset.persembahan).toLocaleString('id-ID') : '';
        });

        document.getElementById('btnSaveFinance').onclick = async function() {
            const btn = this; const sId = document.getElementById('financeScheduleId').value;
            const formData = new FormData();
            formData.append('persembahan', document.getElementById('financeNominalInput').value.replace(/[^0-9]/g, ''));
            const fileInp = document.getElementById('financeBuktiInput');
            if(fileInp.files[0]) formData.append('bukti_transfer', fileInp.files[0]); else { alert('Mohon lampirkan foto bukti transfer!'); return; }
            
            btn.disabled = true; btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Mengirim...';
            try {
                const res = await fetch(`{{ url('/schedule') }}/${sId}/finance`, {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content, 'Accept': 'application/json' },
                    body: formData
                });
                const data = await res.json();
                if(res.ok) window.location.reload(); else alert("Gagal: " + (data.message || "Terjadi kesalahan"));
            } catch(e) { alert('Error sistem: Route tidak ditemukan.'); }
            btn.disabled = false; btn.innerHTML = 'Kirim Laporan';
        };
    }

    // --- INFO MODAL ---
    const infoModal = document.getElementById('infoAbsensiModal');
    if(infoModal) {
        infoModal.addEventListener('show.bs.modal', async function(e) {
            const btn = e.relatedTarget; const scheduleId = btn.dataset.scheduleId;
            const list = document.getElementById('infoDaftarHadirContainer');
            list.innerHTML = '<div class="p-4 text-center text-muted">...</div>';
            try {
                const res = await fetch(`{{ route('api.schedule.attendances.get', ':id') }}`.replace(':id', scheduleId));
                const data = await res.json();
                const s = @json($schedules).find(x => x.id == scheduleId);
                document.getElementById('totalKehadiran').textContent = data.present_users.length + data.guests.length;
                document.getElementById('infoPersembahan').textContent = 'Rp ' + (parseInt(s.persembahan) || 0).toLocaleString('id-ID');
                const bv = document.getElementById('buktiTransferView');
                if(s.bukti_transfer) { bv.classList.remove('d-none'); document.getElementById('buktiLink').href = `{{ asset('storage') }}/${s.bukti_transfer}`; } else { bv.classList.add('d-none'); }
                list.innerHTML = '';
                data.present_users.forEach(u => { list.innerHTML += `<div class="list-group-item border-0 small py-1 px-0"><i class="bi bi-check-circle-fill text-success me-2"></i>${u.nama}</div>`; });
                data.guests.forEach(g => { list.innerHTML += `<div class="list-group-item border-0 small py-1 px-0 d-flex justify-content-between"><span><i class="bi bi-person-fill text-secondary me-2"></i>${g.nama}</span><small class="text-muted">${g.phone || ''}</small></div>`; });
            } catch(e) { list.innerHTML = 'Error data.'; }
        });
    }

    // --- EDIT MODAL ---
    const editModal = document.getElementById('editJadwalModal');
    if(editModal) {
        editModal.addEventListener('show.bs.modal', e => {
            const b = e.relatedTarget;
            const id = b.dataset.id;
            editModal.querySelector('#editKomsel').value = b.dataset.komselId;
            editModal.querySelector('#editDayOfWeek').value = b.dataset.day;
            editModal.querySelector('#editTanggal').value = b.dataset.tanggal;
            editModal.querySelector('#editTime').value = b.dataset.time;
            editModal.querySelector('#editLokasi').value = b.dataset.location;
            editModal.querySelector('#editStatus').value = b.dataset.status;
            editModal.querySelector('#editDescription').value = b.dataset.description;
            editModal.querySelector('#editForm').action = `{{ url('/jadwal') }}/${id}`;
        });
    }
});
</script>
@endpush