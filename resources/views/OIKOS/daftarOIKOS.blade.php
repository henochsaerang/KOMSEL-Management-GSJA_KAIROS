@extends('layouts.app')

@section('title', 'Daftar Kunjungan OIKOS')

@push('styles')
{{-- Flatpickr CSS --}}
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
<link rel="stylesheet" type="text/css" href="https://npmcdn.com/flatpickr/dist/themes/airbnb.css">

<style>
    /* === PEMBERSIHAN WARNA & ELEMEN GLOBAL === */
    :root {
        --shadow-custom: 0 4px 12px rgba(0,0,0,0.05);
    }
    [data-bs-theme="dark"] {
        --shadow-custom: 0 4px 12px rgba(0,0,0,0.4);
    }

    /* === TABEL & CARD DESKTOP === */
    .table thead th { 
        border-bottom: 2px solid var(--border-color); 
        font-weight: 600; 
        white-space: nowrap; 
        background-color: var(--element-bg-subtle);
        color: var(--bs-body-color);
    }
    .table tbody td {
        color: var(--bs-body-color);
        border-bottom: 1px solid var(--border-color);
        word-break: break-word;
    }
    .card-theme {
        background-color: var(--element-bg) !important;
        border: 1px solid var(--border-color) !important;
        color: var(--bs-body-color) !important;
        box-shadow: var(--shadow-custom);
    }
    .bg-theme-subtle {
        background-color: var(--element-bg-subtle) !important;
        border: 1px solid var(--border-color) !important;
    }

    /* === FILTER NAV === */
    .filter-nav-container { 
        position: relative; 
        display: inline-flex; 
        background-color: var(--hover-bg); 
        border-radius: 0.85rem; 
        padding: 5px; 
        border: 1px solid var(--border-color); 
        max-width: 100%;
        overflow-x: auto;
    }
    .filter-nav-btn { 
        border: none; 
        background: transparent; 
        color: var(--text-secondary); 
        font-weight: 600; 
        padding: 8px 16px; 
        cursor: pointer; 
        position: relative; 
        z-index: 1; 
        transition: color 0.3s ease; 
        white-space: nowrap;
        font-size: 0.9rem;
    }
    .filter-nav-btn.active { color: #fff; }
    .filter-slider { 
        position: absolute; 
        top: 5px; 
        left: 5px; 
        height: calc(100% - 10px); 
        background-color: var(--primary-color); 
        border-radius: 0.75rem; 
        z-index: 0; 
        transition: all 0.3s cubic-bezier(0.25, 0.8, 0.25, 1); 
    }

    /* === BULK ACTION FLOATING BAR === */
    #bulkActionBar {
        position: fixed; bottom: 20px; left: 50%; transform: translateX(-50%) translateY(150%);
        background: var(--element-bg); border: 2px solid var(--primary-color);
        padding: 10px 25px; border-radius: 50px;
        display: flex; align-items: center; gap: 15px;
        z-index: 1060; transition: transform 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275);
    }
    #bulkActionBar.show { transform: translateX(-50%) translateY(0); }

    /* === MODAL & FORM ELEMENTS === */
    .modal-content { 
        background-color: var(--element-bg) !important; 
        color: var(--bs-body-color) !important; 
        border: 1px solid var(--border-color) !important; 
    }
    .modal-header, .modal-footer { border-color: var(--border-color) !important; }
    .input-date-custom { 
        background-color: var(--input-bg) !important; 
        border-color: var(--border-color) !important; 
        color: var(--bs-body-color) !important; 
    }
    .form-control, .form-select {
        background-color: var(--input-bg) !important;
        border-color: var(--border-color) !important;
        color: var(--bs-body-color) !important;
    }
    .input-group-text {
        background-color: var(--element-bg-subtle) !important;
        border-color: var(--border-color) !important;
        color: var(--text-secondary) !important;
    }
    
    /* === FIX UNLOCK BUTTON (SLIM & HIGH CONTRAST) === */
    .btn-request-unlock {
        background-color: #ffc107 !important;
        border: 1px solid #d39e00 !important;
        color: #000 !important;
        font-weight: 800 !important;
        padding: 0.4rem 1rem !important;
        font-size: 0.8rem !important;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        box-shadow: none !important;
    }
    .btn-request-unlock:hover {
        background-color: #e0a800 !important;
    }

    /* === MOBILE CARD VIEW IMPROVEMENT (NO SHADOW & SINKRON) === */
    @media (max-width: 768px) {
        /* Hilangkan bayangan pada elemen yang diminta */
        .table-responsive, .card, .card-body, .table, .table tbody tr, .card-theme, .btn-floating-action { 
            box-shadow: none !important; 
        }

        .table thead { display: none; }
        .table, .table tbody, .table tr, .table td { display: block; width: 100%; }

        .table tbody tr {
            margin-bottom: 1rem; 
            background-color: var(--element-bg);
            border: 1px solid var(--border-color) !important; 
            border-radius: 12px;
            position: relative;
            padding: 1rem;
            transition: none;
        }

        .table td { 
            text-align: left; 
            padding: 0.25rem 0 !important; 
            border: none !important; 
            position: relative; 
            display: flex;
            align-items: center;
        }

        /* Checkbox Position */
        .table td:nth-child(1) { 
            position: absolute; 
            top: 1rem; 
            left: 1rem; 
            width: auto; 
            padding: 0 !important; 
            z-index: 5; 
        }

        /* No. Hidden */
        .table td:nth-child(2) { display: none; } 

        /* Nama OIKOS - Sinkronisasi Alignment */
        .table td:nth-child(3) { 
            font-size: 1.1rem; 
            font-weight: 800; 
            color: var(--bs-body-color); 
            padding-left: 2.2rem !important;
            padding-right: 40px;
            margin-bottom: 0.2rem;
            display: block;
        }

        /* Pelayan - Sinkronisasi Alignment */
        .table td:nth-child(4) { 
            padding-left: 2.2rem !important; 
            font-size: 0.9rem;
            border-bottom: 1px solid var(--border-color) !important;
            padding-bottom: 0.75rem !important;
            margin-bottom: 0.5rem;
            display: block;
        }

        /* Status Badge - Sinkronisasi Alignment */
        .table td:nth-child(5) { 
            padding-left: 2.2rem !important;
            margin-top: 0.2rem;
        }
        
        /* Jadwal - Sinkronisasi Alignment */
        .table td:nth-child(6) { 
            padding-left: 2.2rem !important;
            font-size: 0.75rem; 
            color: var(--text-secondary); 
        }

        /* Action Dropdown */
        .table td:nth-child(7) { 
            position: absolute; 
            top: 0.75rem; 
            right: 0.75rem; 
            width: auto; 
            padding: 0 !important; 
            z-index: 10;
        }

        .btn-floating-action {
            width: 32px; height: 32px; 
            border-radius: 8px; 
            background: var(--element-bg-subtle); 
            border: 1px solid var(--border-color);
            color: var(--bs-body-color);
        }

        /* Perampingan Tombol di Header Mobile */
        .btn-primary.shadow-sm {
            padding: 0.4rem 1rem !important;
            font-size: 0.85rem !important;
        }
    }
</style>
@endpush

@section('konten')

    <div class="d-flex justify-content-center mb-4 px-2">
        <div class="filter-nav-container shadow-sm">
            <div class="filter-slider"></div>
            <button type="button" class="filter-nav-btn active" data-filter="all">Semua</button>
            <button type="button" class="filter-nav-btn" data-filter="Direncanakan">Jadwal</button>
            <button type="button" class="filter-nav-btn" data-filter="Diproses">Proses</button>
            <button type="button" class="filter-nav-btn" data-filter="Selesai">Selesai</button>
            <button type="button" class="filter-nav-btn" data-filter="Revisi">Revisi</button>
            <button type="button" class="filter-nav-btn" data-filter="Gagal">Gagal</button>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm mx-2" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm mx-2" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2"></i>{{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div class="card bg-transparent border-0 shadow-none">
        <div class="card-body p-2 p-md-4">
            
            <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3 p-4 rounded-4 card-theme">
                <div>
                    <h5 class="card-title fw-bold mb-1 text-body">Daftar Kunjungan OIKOS</h5>
                    <p class="text-muted small mb-0">Kelola jadwal dan laporan pelayanan OIKOS</p>
                </div>
                <a href="{{ route('formInput') }}" class="btn btn-primary fw-bold rounded-pill px-4 py-2 shadow-sm">
                    <i class="bi bi-plus-lg me-1"></i>Buat Jadwal
                </a>
            </div>
            
            <form id="bulkDeleteForm" action="{{ route('oikos.bulk_destroy') }}" method="POST">
                @csrf @method('DELETE')
                
                <div class="card border-0 rounded-4 card-theme" style="overflow: visible !important;">
                    <div class="table-responsive" style="overflow: visible !important;">
                        <table class="table table-hover align-middle mb-0" style="overflow: visible !important;">
                            <thead>
                                <tr>
                                    <th scope="col" class="py-3 px-4 text-center" style="width: 5%">#</th>
                                    <th scope="col" class="py-3" style="width: 5%">No.</th>
                                    <th scope="col" class="py-3" style="width: 25%">Nama OIKOS</th>
                                    <th scope="col" class="py-3" style="width: 20%">Pelayan</th>
                                    <th scope="col" class="py-3" style="width: 15%">Status</th>
                                    <th scope="col" class="py-3" style="width: 20%">Jadwal</th>
                                    <th scope="col" class="text-center py-3 px-4" style="width: 10%">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($oikosVisits as $visit)
                                <tr data-status="{{ $visit->status }}">
                                    <td class="px-4 text-center">
                                        <input type="checkbox" name="ids[]" value="{{ $visit->id }}" class="form-check-input select-item border-secondary">
                                    </td>
                                    <td class="fw-bold">{{ $loop->iteration }}</td>
                                    <td class="fw-bold">
                                        {{ $visit->jemaat_data['nama'] ?? $visit->oikos_name }}
                                    </td>
                                    <td>
                                        @if($visit->pelayan_data)
                                            <div class="d-flex align-items-center">
                                                <div class="avatar-circle sm bg-primary text-white me-2 shadow-sm" style="width:32px;height:32px;display:flex;align-items:center;justify-content:center;border-radius:50%;font-size:0.85em;font-weight:700;">
                                                    {{ substr($visit->pelayan_data['name'] ?? $visit->pelayan_data['nama'] ?? '?', 0, 1) }}
                                                </div>
                                                <div class="lh-1">
                                                    <span class="d-block fw-semibold text-body small">{{ $visit->pelayan_data['name'] ?? $visit->pelayan_data['nama'] }}</span>
                                                    @if($visit->original_pelayan_user_id) <span class="text-danger fw-bold" style="font-size: 0.65rem;">(Pengganti)</span> @endif
                                                </div>
                                            </div>
                                        @else
                                            <span class="text-muted fst-italic small">Belum ditentukan</span>
                                        @endif
                                    </td>
                                    <td>
                                        <span @class([
                                            'badge shadow-sm', 
                                            'text-bg-warning text-dark' => $visit->status == 'Direncanakan', 
                                            'text-bg-primary' => $visit->status == 'Berlangsung', 
                                            'text-bg-info text-dark' => $visit->status == 'Diproses', 
                                            'text-bg-success' => $visit->status == 'Selesai', 
                                            'text-bg-danger' => $visit->status == 'Gagal', 
                                            'text-bg-secondary' => in_array($visit->status, ['Revisi', 'Menunggu Persetujuan'])
                                        ])>
                                            {{ $visit->status == 'Berlangsung' ? 'Draft' : ($visit->status == 'Menunggu Persetujuan' ? 'Menunggu ACC' : $visit->status) }}
                                        </span>
                                    </td>
                                    <td>
                                        <div class="d-flex align-items-center text-secondary small fw-medium">
                                            <i class="bi bi-calendar4-week me-2 text-primary"></i>
                                            <span>{{ \Carbon\Carbon::parse($visit->start_date)->format('j M') }} - {{ \Carbon\Carbon::parse($visit->end_date)->format('j M Y') }}</span>
                                        </div>
                                    </td>
                                    <td class="text-center px-4">
                                        <div class="dropdown">
                                            <button class="btn btn-floating-action" type="button" data-bs-toggle="dropdown"><i class="bi bi-three-dots-vertical"></i></button>
                                            <ul class="dropdown-menu dropdown-menu-end border-0 shadow-lg p-2 rounded-4 card-theme">
                                                <li><a class="dropdown-item rounded-3 py-2 mb-1" href="#" data-bs-toggle="modal" data-bs-target="#viewLaporanModal" data-visit-id="{{ $visit->id }}"><i class="bi bi-eye-fill me-2 text-primary"></i>Detail</a></li>
                                                
                                                @php $isUnlocked = $visit->report_unlock_until && \Carbon\Carbon::now()->lte($visit->report_unlock_until); @endphp
                                                
                                                @if(in_array($visit->status, ['Direncanakan', 'Berlangsung', 'Revisi']))
                                                    @if((isset($isReportDay) && $isReportDay) || $visit->status == 'Revisi' || $isUnlocked || $visit->status == 'Berlangsung')
                                                        <li>
                                                            <a class="dropdown-item rounded-3 py-2 mb-1" href="#" 
                                                               data-bs-toggle="modal" data-bs-target="#laporanModal" 
                                                               data-visit-id="{{ $visit->id }}" 
                                                               data-oikos-nama="{{ $visit->jemaat_data['nama'] ?? $visit->oikos_name }}" 
                                                               data-revision-note="{{ $visit->status == 'Revisi' ? $visit->revision_comment : '' }}"
                                                               data-is-unlocked="{{ $isUnlocked ? '1' : '0' }}"
                                                               data-visit-status="{{ $visit->status }}">
                                                                @if($visit->status == 'Revisi') <span class="text-danger fw-bold"><i class="bi bi-exclamation-triangle-fill me-2"></i>Perbaiki</span> 
                                                                @elseif($visit->status == 'Berlangsung') <span class="text-primary fw-bold"><i class="bi bi-pencil-square me-2"></i>Lanjutkan</span>
                                                                @else <i class="bi bi-pencil-square me-2 text-warning"></i>Input Laporan @endif
                                                            </a>
                                                        </li>
                                                    @endif
                                                    <li><a class="dropdown-item rounded-3 py-2 mb-1 text-secondary" href="#" data-bs-toggle="modal" data-bs-target="#modalDelegate{{ $visit->id }}"><i class="bi bi-person-bounding-box me-2"></i>Ganti Pelayan</a></li>
                                                @endif

                                                @if(Auth::check() && is_array(Auth::user()->roles) && in_array('super_admin', Auth::user()->roles))
                                                    @if($visit->status == 'Menunggu Persetujuan')
                                                        <li><hr class="dropdown-divider border-color"></li>
                                                        <li><a href="{{ route('oikos.approve_schedule', $visit->id) }}" class="dropdown-item rounded-3 py-2 text-success fw-bold bg-success bg-opacity-10 mb-1"><i class="bi bi-check2-all me-2"></i>Setujui Jadwal</a></li>
                                                    @endif
                                                    @if($visit->status == 'Diproses')
                                                        <li><hr class="dropdown-divider border-color"></li>
                                                        <li><button type="submit" form="confirmForm{{$visit->id}}" class="dropdown-item rounded-3 py-2 text-success fw-bold bg-success bg-opacity-10 mb-1"><i class="bi bi-check-circle-fill me-2"></i>Konfirmasi</button></li>
                                                        <li><button type="button" class="dropdown-item rounded-3 py-2 text-danger fw-bold bg-danger bg-opacity-10" data-bs-toggle="modal" data-bs-target="#modalRevision{{ $visit->id }}"><i class="bi bi-arrow-counterclockwise me-2"></i>Revisi</button></li>
                                                    @endif
                                                @endif

                                                <li><hr class="dropdown-divider border-color"></li>
                                                <li><form action="{{ route('oikos.destroy', $visit->id) }}" method="POST" onsubmit="return confirm('Hapus data ini?');">@csrf @method('DELETE')<button type="submit" class="dropdown-item rounded-3 py-2 text-danger"><i class="bi bi-trash-fill me-2"></i>Hapus</button></form></li>
                                            </ul>
                                        </div>
                                        @if($visit->status == 'Diproses')<form id="confirmForm{{$visit->id}}" action="{{ route('oikos.confirm', $visit->id) }}" method="POST" onsubmit="return confirm('Konfirmasi laporan?')">@csrf @method('PATCH')</form>@endif
                                    </td>
                                </tr>

                                {{-- MODAL DELEGASI --}}
                                <div class="modal fade" id="modalDelegate{{ $visit->id }}" tabindex="-1" aria-hidden="true">
                                    <div class="modal-dialog modal-dialog-centered">
                                        <form action="{{ route('oikos.delegate', $visit->id) }}" method="POST">
                                            @csrf @method('PATCH')
                                            <div class="modal-content rounded-4 border-0 shadow-lg">
                                                <div class="modal-header border-0 bg-warning bg-opacity-10 py-3">
                                                    <h5 class="modal-title fw-bold text-dark">Delegasi Pelayan</h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                </div>
                                                <div class="modal-body p-4">
                                                    <div class="mb-3">
                                                        <label class="form-label fw-bold small text-uppercase text-secondary">Pelayan Pengganti</label>
                                                        <select name="new_pelayan_id" class="form-select rounded-3" required>
                                                            <option value="" disabled selected>Pilih nama...</option>
                                                            @if(isset($pelayans)) @foreach($pelayans as $p) <option value="{{ $p['id'] }}">{{ $p['nama'] }}</option> @endforeach @endif
                                                        </select>
                                                    </div>
                                                    <div class="mb-0">
                                                        <label class="form-label fw-bold small text-uppercase text-secondary">Alasan Perubahan</label>
                                                        <textarea name="replacement_reason" class="form-control rounded-3" rows="3" required placeholder="Tuliskan alasan..."></textarea>
                                                    </div>
                                                </div>
                                                <div class="modal-footer border-0 pt-0 px-4 pb-4">
                                                    <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Batal</button>
                                                    <button type="submit" class="btn btn-warning rounded-pill px-4 fw-bold shadow-sm">Simpan</button>
                                                </div>
                                            </div>
                                        </form>
                                    </div>
                                </div>

                                {{-- MODAL REVISI --}}
                                @if(Auth::check() && is_array(Auth::user()->roles) && in_array('super_admin', Auth::user()->roles))
                                <div class="modal fade" id="modalRevision{{ $visit->id }}" tabindex="-1" aria-hidden="true">
                                    <div class="modal-dialog modal-dialog-centered">
                                        <form action="{{ route('oikos.revision', $visit->id) }}" method="POST">
                                            @csrf @method('PATCH')
                                            <div class="modal-content rounded-4 border-0 shadow-lg">
                                                <div class="modal-header border-0 bg-danger bg-opacity-10 py-3">
                                                    <h5 class="modal-title fw-bold text-danger">Minta Revisi</h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                </div>
                                                <div class="modal-body p-4">
                                                    <div class="mb-0">
                                                        <label class="form-label fw-bold text-secondary text-uppercase small">Instruksi <span class="text-danger">*</span></label>
                                                        <textarea name="revision_comment" class="form-control rounded-3" rows="4" required placeholder="Jelaskan perbaikan..."></textarea>
                                                    </div>
                                                </div>
                                                <div class="modal-footer border-0 pt-0 px-4 pb-4">
                                                    <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Batal</button>
                                                    <button type="submit" class="btn btn-danger rounded-pill px-4 fw-bold shadow-sm">Kirim</button>
                                                </div>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                                @endif

                                @empty
                                <tr id="empty-row"><td colspan="7" class="text-center text-secondary py-5"><div class="d-flex flex-column align-items-center opacity-50"><i class="bi bi-calendar-x display-1 mb-3"></i><p class="mb-0 fw-bold">Tidak ada data ditemukan</p></div></td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
                
                {{-- FLOATING BAR --}}
                <div id="bulkActionBar">
                    <span class="fw-bold text-secondary" id="selectedCount">0 item terpilih</span>
                    <button type="submit" class="btn btn-danger rounded-pill fw-bold px-4 shadow-sm" onclick="return confirm('Hapus terpilih?')">
                        <i class="bi bi-trash-fill me-2"></i>Hapus
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    {{-- MODAL INPUT LAPORAN --}}
    <div class="modal fade" id="laporanModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content rounded-4 border-0 shadow-lg">
                <div class="modal-header border-bottom pb-3">
                    <h1 class="modal-title fs-5 fw-bold" id="laporanModalLabel">Input Laporan</h1>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body pt-4">
                    <div id="revisionAlertBox" class="alert alert-danger d-flex align-items-start mb-4 d-none border-0 bg-danger bg-opacity-10 text-danger rounded-4">
                        <i class="bi bi-exclamation-circle-fill fs-5 me-3 mt-1"></i>
                        <div><div class="fw-bold text-uppercase small mb-1">Perlu Revisi</div><div id="revisionNoteText" class="small text-body"></div></div>
                    </div>

                    <form id="laporanForm" method="POST" enctype="multipart/form-data">
                        @csrf
                        <div class="mb-4">
                            <h6 class="text-uppercase text-primary fw-bold small mb-3">Data Realisasi</h6>
                            <div class="mb-3">
                                <label class="form-label small fw-bold">Tanggal Kunjungan</label>
                                <div class="input-group">
                                    <span class="input-group-text border-end-0"><i class="bi bi-calendar-check text-primary"></i></span>
                                    <input type="text" id="realisasi_date" name="realisasi_date" class="form-control border-start-0 ps-0 input-date-custom" placeholder="Pilih tanggal...">
                                </div>
                            </div>
                            
                            <div class="row g-3">
                                <div class="col-sm-6">
                                    <div class="p-3 rounded-4 bg-theme-subtle border h-100">
                                        <div class="form-check form-switch mb-2">
                                            <input class="form-check-input" type="checkbox" id="is_doa_5_jari" name="is_doa_5_jari" value="1">
                                            <label class="form-check-label fw-bold text-body" for="is_doa_5_jari">Doa 5 Jari</label>
                                        </div>
                                        <div id="dateInputContainerDLJ" class="d-none mt-2">
                                            <input type="text" id="realisasi_doa_5_jari_date" name="realisasi_doa_5_jari_date" class="form-control form-control-sm input-date-custom">
                                        </div>
                                    </div>
                                </div>
                                <div class="col-sm-6">
                                    <div class="p-3 rounded-4 bg-theme-subtle border h-100">
                                        <div class="form-check form-switch mb-2">
                                            <input class="form-check-input" type="checkbox" id="is_doa_syafaat" name="is_doa_syafaat" value="1">
                                            <label class="form-check-label fw-bold text-body" for="is_doa_syafaat">Doa Syafaat</label>
                                        </div>
                                        <div id="dateInputContainerDS" class="d-none mt-2">
                                            <input type="text" id="realisasi_doa_syafaat_date" name="realisasi_doa_syafaat_date" class="form-control form-control-sm input-date-custom">
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="mb-4">
                            <h6 class="text-uppercase text-primary fw-bold small mb-3">Tindakan Kasih</h6>
                            <textarea id="tindakan_cinta_desc" name="tindakan_cinta_desc" rows="2" class="form-control mb-2" placeholder="Tindakan Cinta..."></textarea>
                            <input type="file" id="tindakan_cinta_photo_path" name="tindakan_cinta_photo_path" class="form-control form-control-sm mb-3" accept="image/*">
                            <textarea id="tindakan_peduli_desc" name="tindakan_peduli_desc" rows="2" class="form-control mb-2" placeholder="Tindakan Peduli..."></textarea>
                            <input type="file" id="tindakan_peduli_photo_path" name="tindakan_peduli_photo_path" class="form-control form-control-sm" accept="image/*">
                        </div>

                        <div class="mb-4">
                            <h6 class="text-uppercase text-primary fw-bold small mb-3">Hasil</h6>
                            <select name="respon_injil" id="respon_injil" class="form-select rounded-3 mb-3">
                                <option value="" selected disabled>Pilih Respon...</option>
                                <option value="bermusuhan">Sikap Bermusuhan</option>
                                <option value="netral">Netral</option>
                                <option value="tertarik">Tertarik</option>
                                <option value="keputusan">Keputusan</option>
                            </select>
                            <textarea id="catatan" name="catatan" rows="3" class="form-control rounded-4" placeholder="Catatan..."></textarea>
                        </div>
                        
                        <div class="d-flex justify-content-between pt-3 border-top">
                            <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Batal</button>
                            <div class="d-flex gap-2">
                                <button type="submit" name="action" value="draft" class="btn btn-warning text-dark fw-bold rounded-pill px-4 shadow-sm" formnovalidate>Draft</button>
                                <button type="submit" name="action" value="submit" class="btn btn-primary px-4 fw-bold rounded-pill shadow-sm">Kirim</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    {{-- MODAL DETAIL LAPORAN --}}
    <div class="modal fade" id="viewLaporanModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content rounded-4 border-0 shadow-lg">
                <div class="modal-header border-bottom">
                    <h1 class="modal-title fs-5 fw-bold" id="viewLaporanModalLabel">Detail Pelayanan</h1>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div id="unlockInfoBar"></div>
                <div class="modal-body pt-4" id="viewLaporanBody">
                    <p class="text-center text-secondary py-5">Memuat data...</p>
                </div>
                <div class="modal-footer border-top-0 px-4 pb-4">
                    <div class="w-100 d-flex flex-column gap-2">
                        <form id="formRequestUnlock" method="POST" class="d-none">
                            @csrf @method('PATCH')
                            <button type="submit" class="btn btn-request-unlock w-100 rounded-pill py-2 shadow-sm" onclick="return confirm('Kirim permintaan buka akses?')">
                                <i class="bi bi-lock-fill me-2"></i>Minta Buka Kunci
                            </button>
                        </form>
                        <button type="button" class="btn btn-secondary w-100 rounded-pill py-2" data-bs-dismiss="modal">Tutup Detail</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
<script src="https://npmcdn.com/flatpickr/dist/l10n/id.js"></script>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // --- BULK ACTION LOGIC ---
    const items = document.querySelectorAll('.select-item');
    const bulkBar = document.getElementById('bulkActionBar');
    const countText = document.getElementById('selectedCount');
    function updateBulkBar() {
        const checkedCount = document.querySelectorAll('.select-item:checked').length;
        if (checkedCount > 0) { bulkBar.classList.add('show'); countText.textContent = `${checkedCount} item`; } 
        else { bulkBar.classList.remove('show'); }
    }
    items.forEach(item => item.addEventListener('change', updateBulkBar));

    // --- FILTER LOGIC ---
    const filterButtons = document.querySelectorAll('.filter-nav-btn');
    const slider = document.querySelector('.filter-slider');
    const tableRows = document.querySelectorAll('.table tbody tr');
    function moveSlider(btn) { if (!btn || !slider) return; const rect = btn.getBoundingClientRect(); const contRect = btn.parentElement.getBoundingClientRect(); slider.style.width = `${rect.width}px`; slider.style.transform = `translateX(${rect.left - contRect.left}px)`; }
    const initialActive = document.querySelector('.filter-nav-btn.active');
    if (initialActive) { setTimeout(() => moveSlider(initialActive), 100); }
    filterButtons.forEach(btn => {
        btn.addEventListener('click', function() {
            moveSlider(this);
            filterButtons.forEach(b => b.classList.remove('active'));
            this.classList.add('active');
            const val = this.getAttribute('data-filter');
            tableRows.forEach(row => {
                if (row.id === 'empty-row') return; 
                const s = row.dataset.status; 
                let show = (val === 'all') || (val === 'Direncanakan' && (['Direncanakan', 'Berlangsung', 'Menunggu Persetujuan'].includes(s))) || (s === val);
                row.style.display = show ? '' : 'none';
            });
        });
    });

    // --- MODAL INPUT POPULATE ---
    const laporanModalEl = document.getElementById('laporanModal');
    let fpInstances = [];
    if (laporanModalEl) {
        laporanModalEl.addEventListener('show.bs.modal', async function (event) {
            const btn = event.relatedTarget;
            const visitId = btn.getAttribute('data-visit-id');
            const oikosNama = btn.getAttribute('data-oikos-nama');
            const revisionNote = btn.getAttribute('data-revision-note');
            const isUnlocked = btn.getAttribute('data-is-unlocked') === '1';
            const visitStatus = btn.getAttribute('data-visit-status'); 
            document.getElementById('laporanForm').action = `/oikos-visits/${visitId}/report`;
            
            try {
                const res = await fetch(`/api/oikos-visits/${visitId}`);
                const data = await res.json();
                fpInstances.forEach(fp => fp.destroy());
                fpInstances = [
                    flatpickr("#realisasi_date", { locale: "id", dateFormat: "Y-m-d", defaultDate: data.realisasi_date }),
                    flatpickr("#realisasi_doa_5_jari_date", { locale: "id", dateFormat: "Y-m-d", defaultDate: data.realisasi_doa_5_jari_date }),
                    flatpickr("#realisasi_doa_syafaat_date", { locale: "id", dateFormat: "Y-m-d", defaultDate: data.realisasi_doa_syafaat_date })
                ];
                document.getElementById('tindakan_cinta_desc').value = data.tindakan_cinta_desc || '';
                document.getElementById('tindakan_peduli_desc').value = data.tindakan_peduli_desc || '';
                document.getElementById('respon_injil').value = data.respon_injil || '';
                document.getElementById('catatan').value = data.catatan || '';
                
                const checkDoa5 = document.getElementById('is_doa_5_jari');
                checkDoa5.checked = !!data.is_doa_5_jari;
                checkDoa5.dispatchEvent(new Event('change'));
            } catch (error) { console.error(error); }
        });
    }

    const setupToggle = (id, containerId) => {
        const check = document.getElementById(id);
        const container = document.getElementById(containerId);
        if (check && container) { check.addEventListener('change', () => container.classList.toggle('d-none', !check.checked)); }
    };
    setupToggle('is_doa_5_jari', 'dateInputContainerDLJ');
    setupToggle('is_doa_syafaat', 'dateInputContainerDS');

    // --- VIEW DETAIL LOGIC ---
    // --- VIEW DETAIL LOGIC [FIXED VERSION] ---
    const viewLaporanModalEl = document.getElementById('viewLaporanModal');
    const isReportDay = @json(isset($isReportDay) ? $isReportDay : false); 

    if (viewLaporanModalEl) {
        viewLaporanModalEl.addEventListener('show.bs.modal', async function (event) {
            const btn = event.relatedTarget;
            const visitId = btn.getAttribute('data-visit-id');
            const modalBody = document.getElementById('viewLaporanBody');
            const unlockBar = document.getElementById('unlockInfoBar');
            const formUnlock = document.getElementById('formRequestUnlock');
            
            formUnlock.classList.add('d-none');
            unlockBar.innerHTML = '';
            modalBody.innerHTML = '<div class="text-center py-5"><div class="spinner-border text-primary"></div></div>';
            
            try {
                const response = await fetch(`/api/oikos-visits/${visitId}`);
                const data = await response.json();
                
                const now = new Date();
                const unlockUntil = data.report_unlock_until ? new Date(data.report_unlock_until) : null;
                const isUnlocked = unlockUntil && unlockUntil > now;

                // Logic Tombol Unlock
                if (['Direncanakan', 'Berlangsung'].includes(data.status) && !isReportDay && !isUnlocked) {
                    formUnlock.action = `/oikos-visits/${visitId}/request-unlock`;
                    formUnlock.classList.remove('d-none');
                } else if (isUnlocked) {
                    unlockBar.innerHTML = `<div class="alert alert-success text-center mb-0 py-2 small fw-bold">LAPORAN TERBUKA</div>`;
                }

                if(!data.realisasi_date && !data.tindakan_cinta_desc) {
                    modalBody.innerHTML = '<p class="text-center py-5 text-secondary">Laporan belum diisi.</p>';
                } else {
                    const formatDate = (ds) => ds ? new Date(ds).toLocaleDateString('id-ID', { day:'numeric', month:'long', year:'numeric' }) : '-';
                    
                    // Template Foto
                    const photoCinta = data.tindakan_cinta_photo_path ? 
                        `<div class="mb-3">
                            <label class="small fw-bold text-uppercase text-primary">Foto Tindakan Cinta</label>
                            <img src="/storage/${data.tindakan_cinta_photo_path}" class="img-fluid rounded border shadow-sm d-block mt-1">
                        </div>` : '';
                        
                    const photoPeduli = data.tindakan_peduli_photo_path ? 
                        `<div class="mb-3">
                            <label class="small fw-bold text-uppercase text-primary">Foto Tindakan Peduli</label>
                            <img src="/storage/${data.tindakan_peduli_photo_path}" class="img-fluid rounded border shadow-sm d-block mt-1">
                        </div>` : '';

                    // Template Doa
                    const doa5Jari = data.is_doa_5_jari ? `<span class="badge bg-success me-1">Doa 5 Jari (${formatDate(data.realisasi_doa_5_jari_date)})</span>` : '';
                    const doaSyafaat = data.is_doa_syafaat ? `<span class="badge bg-info text-dark">Doa Syafaat (${formatDate(data.realisasi_doa_syafaat_date)})</span>` : '';

                    modalBody.innerHTML = `
                        <div class="row g-3">
                            <div class="col-12">
                                <div class="p-3 bg-theme-subtle rounded-4 border">
                                    <div class="small text-muted mb-1">Tanggal Realisasi</div>
                                    <div class="fw-bold"><i class="bi bi-calendar-check me-2"></i>${formatDate(data.realisasi_date)}</div>
                                </div>
                            </div>
                            <div class="col-12">
                                <label class="small fw-bold text-uppercase text-secondary">Pelayanan Doa</label>
                                <div class="mt-1">${doa5Jari || doaSyafaat ? doa5Jari + doaSyafaat : '<span class="text-muted small">Tidak ada pelayanan doa</span>'}</div>
                            </div>
                            <div class="col-12">
                                <label class="small fw-bold text-uppercase text-secondary">Tindakan Kasih</label>
                                <div class="p-3 bg-light rounded-3 mt-1 small">
                                    <strong>Cinta:</strong> ${data.tindakan_cinta_desc || '-'}<br>
                                    <strong>Peduli:</strong> ${data.tindakan_peduli_desc || '-'}
                                </div>
                            </div>
                            <div class="col-12">${photoCinta}</div>
                            <div class="col-12">${photoPeduli}</div>
                            <div class="col-6">
                                <label class="small fw-bold text-uppercase text-secondary">Respon</label>
                                <div class="fw-bold text-primary">${data.respon_injil ? data.respon_injil.toUpperCase() : '-'}</div>
                            </div>
                            <div class="col-12">
                                <label class="small fw-bold text-uppercase text-secondary">Catatan</label>
                                <div class="p-2 border rounded-3 mt-1 small">${data.catatan || '-'}</div>
                            </div>
                        </div>`;
                }
            } catch (e) { 
                modalBody.innerHTML = '<div class="alert alert-danger">Gagal memuat data detail.</div>'; 
            }
        });
    }
});
</script>
@endpush