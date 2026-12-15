@extends('layouts.app')

@section('title', 'Daftar Anggota Komsel')

@push('styles')
<style>
    /* === VARIABEL LOKAL (Menggunakan Global var dari app.blade) === */
    .member-page-wrapper {
        --local-bg: var(--bs-body-bg);
        --local-card: var(--element-bg);
        --local-border: var(--border-color);
        --local-text: var(--bs-body-color);
        --local-subtext: var(--text-secondary);
        --local-hover: var(--hover-bg);
        --local-subtle: var(--element-bg-subtle);
    }

    /* === STRUKTUR KAD MODERN === */
    .card-modern {
        background: var(--element-bg);
        border: 1px solid var(--border-color);
        border-radius: 1rem;
        box-shadow: var(--shadow-sm);
        overflow: hidden;
    }
    
    /* === GAYA JADUAL === */
    .table > :not(caption) > * > * {
        padding: 1rem 1.5rem;
        border-bottom-color: var(--border-color);
        color: var(--bs-body-color);
        background-color: transparent;
    }
    .table thead th {
        font-size: 0.75rem;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        color: var(--text-secondary);
        font-weight: 700;
        background-color: var(--element-bg-subtle) !important;
        border-bottom: 2px solid var(--border-color);
    }
    .table tbody tr:hover td {
        background-color: var(--hover-bg) !important;
    }
    
    /* === AVATAR INISIAL === */
    .avatar-initial {
        width: 42px;
        height: 42px;
        background: linear-gradient(310deg, var(--primary-color) 0%, #825ee4 100%);
        color: white;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: 600;
        font-size: 1rem;
        box-shadow: 0 4px 6px -1px rgba(94, 114, 228, 0.3);
    }

    /* === LENCANA === */
    .badge-komsel {
        background-color: var(--primary-bg-subtle);
        color: var(--primary-color);
        padding: 0.5em 0.9em;
        border-radius: 8px;
        font-weight: 600;
        font-size: 0.75rem;
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }
    .badge-role {
        background-color: var(--element-bg-subtle);
        color: var(--bs-body-color);
        border: 1px solid var(--border-color);
        border-radius: 6px;
        padding: 4px 10px;
        font-size: 0.75rem;
        font-weight: 600;
    }

    /* === PENAPIS DROPDOWN KUSTOM === */
    .filter-dropdown {
        position: relative;
        min-width: 260px;
    }
    .filter-trigger {
        background: var(--element-bg);
        border: 1px solid var(--border-color);
        padding: 0.6rem 1rem;
        border-radius: 0.75rem;
        cursor: pointer;
        display: flex;
        justify-content: space-between;
        align-items: center;
        transition: all 0.2s;
        color: var(--bs-body-color);
    }
    .filter-trigger:hover, .filter-trigger.active {
        border-color: var(--primary-color);
        box-shadow: 0 0 0 2px var(--primary-bg-subtle);
    }
    .filter-menu {
        position: absolute;
        top: 110%;
        left: 0;
        width: 100%;
        background: var(--element-bg);
        border-radius: 0.75rem;
        box-shadow: var(--shadow-md);
        border: 1px solid var(--border-color);
        z-index: 1000;
        display: none;
        overflow: hidden;
    }
    .filter-menu.show { display: block; animation: fadeIn 0.2s ease; }
    .filter-search { 
        padding: 10px; 
        border-bottom: 1px solid var(--border-color); 
        background: var(--element-bg-subtle); 
    }
    .filter-search input { 
        width: 100%; 
        padding: 6px 10px; 
        border: 1px solid var(--border-color); 
        border-radius: 6px; 
        font-size: 0.85rem; 
        background: var(--input-bg);
        color: var(--bs-body-color);
    }
    .filter-options { max-height: 250px; overflow-y: auto; }
    .filter-item {
        padding: 8px 12px;
        cursor: pointer;
        font-size: 0.9rem;
        color: var(--bs-body-color);
        transition: background 0.15s;
    }
    .filter-item:hover { background-color: var(--hover-bg); color: var(--primary-color); }
    .filter-item.selected { background-color: var(--primary-color); color: white; }

    /* === TOMBOL PDF KUSTOM === */
    .btn-pdf-export {
        background-color: #dc3545;
        color: white;
        border: none;
        padding: 0.6rem 1.2rem;
        border-radius: 0.75rem;
        font-weight: 700;
        display: flex;
        align-items: center;
        gap: 8px;
        transition: all 0.2s ease;
        text-decoration: none;
    }
    .btn-pdf-export:hover {
        background-color: #bb2d3b;
        color: white;
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(220, 53, 69, 0.2);
    }

    /* === RESPONSIVE MUDAH ALIH === */
    @media (max-width: 768px) {
        .table thead { display: none; }
        .table, .table tbody, .table tr, .table td { display: block; width: 100%; }
        
        .table tr {
            margin-bottom: 1rem;
            background: var(--element-bg);
            border: 1px solid var(--border-color);
            border-radius: 1rem;
            padding: 1.25rem;
            position: relative;
            box-shadow: var(--shadow-sm);
        }
        
        .table td { border: none !important; padding: 0.35rem 0 !important; text-align: left; }
        .table td:nth-child(1) { display: none; }
        .table td:nth-child(2) { margin-bottom: 0.5rem; padding-right: 50px !important; }
        .table td:nth-child(3) { display: inline-block; margin-right: 10px; }
        .table td:nth-child(4) { display: inline-block; }
        
        .table td:nth-child(5) {
            position: absolute;
            top: 1.25rem;
            right: 1.25rem;
            width: auto;
            padding: 0 !important;
        }
        .table td:nth-child(5) .btn span { display: none; }
        .table td:nth-child(5) .btn {
            border-radius: 50% !important;
            width: 40px;
            height: 40px;
            padding: 0;
            display: flex;
            align-items: center;
            justify-content: center;
        }
    }

    /* Penyelarasan Menu Dropdown Aksi */
    .dropdown-menu {
        background-color: var(--element-bg);
        border: 1px solid var(--border-color);
        box-shadow: var(--shadow-md);
    }
    .dropdown-item {
        color: var(--bs-body-color);
    }
    .dropdown-item:hover {
        background-color: var(--hover-bg);
    }
    .dropdown-divider {
        border-top: 1px solid var(--border-color);
    }

    @keyframes fadeIn { from { opacity: 0; transform: translateY(-5px); } to { opacity: 1; transform: translateY(0); } }
</style>
@endpush

@section('konten')
<div class="container-fluid py-4 member-page-wrapper">
    
    @php
        $currUser = Auth::user();
        $currRoles = array_map('strtolower', $currUser ? ($currUser->roles ?? []) : []);
        
        // HENOCH PROTOCOL: Perluas pengecekan hak akses ke Partners dan Orang Tua Rohani 
        $isAdminOrLeader = $currUser && (
            in_array('super_admin', $currRoles) || 
            in_array('leaders', $currRoles) || 
            in_array('partners', $currRoles) || 
            in_array('orang tua rohani', $currRoles) ||
            $currUser->is_coordinator
        );
    @endphp

    {{-- BAHAGIAN HEADER --}}
    <div class="row align-items-center mb-4 g-3">
        <div class="col-md-6">
            <h4 class="fw-bold mb-1" style="color: var(--bs-body-color);">Data Anggota Komsel</h4>
            <p class="small mb-0" style="color: var(--text-secondary);">Lihat data jemaat dan tugasan komuniti sel.</p>
        </div>
        <div class="col-md-6 d-flex justify-content-md-end gap-2 align-items-center">
            
            {{-- TOMBOL PDF (Muncul hanya saat difilter) --}}
            <a href="#" id="pdfDownloadBtn" class="btn-pdf-export d-none">
                <i class="bi bi-file-earmark-pdf-fill"></i>
                <span>Download PDF</span>
            </a>

            <div class="filter-dropdown" id="komselFilter">
                <input type="hidden" id="selectedKomselId" value="all">
                <div class="filter-trigger" id="filterTrigger">
                    <span class="text-truncate fw-medium" id="filterLabel">Semua Komsel</span>
                    <i class="bi bi-chevron-down ms-2 small text-secondary"></i>
                </div>
                <div class="filter-menu">
                    <div class="filter-search">
                        <input type="text" placeholder="Cari nama komsel..." id="filterSearchInput">
                    </div>
                    <div class="filter-options">
                        <div class="filter-item selected" data-value="all" data-label="Semua Komsel">Semua Komsel</div>
                        @foreach($komsels as $komsel)
                            <div class="filter-item" data-value="{{ $komsel['id'] }}" data-label="{{ $komsel['nama'] }}">
                                {{ $komsel['nama'] }}
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- KAD UTAMA --}}
    <div class="card card-modern">
        {{-- Kotak Carian --}}
        <div class="p-3 border-bottom" style="background-color: var(--element-bg-subtle);">
            <div class="input-group border rounded-3 overflow-hidden" style="max-width: 400px; background-color: var(--input-bg); border-color: var(--border-color) !important;">
                <span class="input-group-text border-0 ps-3" style="background: transparent; color: var(--text-secondary);"><i class="bi bi-search"></i></span>
                <input type="text" class="form-control border-0 shadow-none ps-2" id="searchName" placeholder="Cari nama anggota..." autocomplete="off" style="background: transparent; color: var(--bs-body-color);">
            </div>
        </div>

        {{-- Jadual --}}
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                    <tr>
                        <th class="ps-4" style="width: 50px;">#</th>
                        <th>Profil Anggota</th>
                        <th>Peranan (Role)</th>
                        <th>Komuniti Sel</th>
                        @if($isAdminOrLeader)
                            <th class="text-end pe-4">Aksi</th>
                        @endif
                    </tr>
                </thead>
                <tbody id="memberTableBody">
                    @forelse($users as $user)
                        <tr data-komsel-id="{{ $user->komsel_id ?? 'none' }}" class="member-row">
                            <td class="ps-4 fw-bold small" style="color: var(--text-secondary);">{{ $loop->iteration }}</td>
                            <td>
                                <div class="d-flex align-items-center">
                                    <div class="avatar-initial me-3">
                                        {{ substr($user->name ?? 'A', 0, 1) }}
                                    </div>
                                    <div class="d-flex flex-column">
                                        <span class="fw-bold name-text" style="color: var(--bs-body-color);">{{ $user->name }}</span>
                                        <span class="small" style="font-size: 0.75rem; color: var(--text-secondary);">
                                            <i class="bi bi-telephone me-1"></i> {{ $user->no_hp ?? '-' }}
                                        </span>
                                    </div>
                                </div>
                            </td>
                            <td>
                                @if(isset($user->roles) && !empty($user->roles) && isset($user->roles[0]))
                                    <span class="badge-role">{{ $user->roles[0] }}</span>
                                @else
                                    <span class="badge-role">Anggota</span>
                                @endif
                            </td>
                            <td>
                                @if(!empty($user->komsel_name) && $user->komsel_name !== '-')
                                    <span class="badge-komsel">
                                        <i class="bi bi-people-fill"></i> {{ $user->komsel_name }}
                                    </span>
                                @else
                                    <span class="small fst-italic ms-1" style="color: var(--text-secondary);">Belum ada komsel</span>
                                @endif
                            </td>

                            @if($isAdminOrLeader)
                            <td class="text-end pe-4">
                                <div class="dropdown">
                                    <button class="btn btn-sm border shadow-sm text-primary fw-bold" type="button" data-bs-toggle="dropdown" style="background-color: var(--element-bg); border-color: var(--border-color)!important;">
                                        <i class="bi bi-calendar-plus me-1"></i> <span>Jadual</span>
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-end shadow-lg border-0 rounded-3 p-2">
                                        <li>
                                            <a class="dropdown-item rounded-2 py-2 d-flex align-items-center" href="{{ route('formInput', ['jemaat_id' => $user->id]) }}">
                                                <i class="bi bi-house-heart text-warning me-2 fs-5"></i>
                                                <div>
                                                    <div class="fw-bold small">OIKOS</div>
                                                    <div class="text-muted" style="font-size: 10px;">Penjangkauan Jiwa</div>
                                                </div>
                                            </a>
                                        </li>
                                        <li><hr class="dropdown-divider my-1"></li>
                                        <li>
                                            <a class="dropdown-item rounded-2 py-2 d-flex align-items-center" href="{{ route('kunjungan.create', ['member_id' => $user->id]) }}">
                                                <i class="bi bi-person-walking text-success me-2 fs-5"></i>
                                                <div>
                                                    <div class="fw-bold small">Kunjungan</div>
                                                    <div class="text-muted" style="font-size: 10px;">Gembala / Besuk</div>
                                                </div>
                                            </a>
                                        </li>
                                    </ul>
                                </div>
                            </td>
                            @endif
                        </tr>
                    @empty
                        <tr id="emptyState">
                            <td colspan="{{ $isAdminOrLeader ? '5' : '4' }}" class="text-center py-5">
                                <div class="opacity-50">
                                    <i class="bi bi-folder-x display-4 text-secondary"></i>
                                    <p class="mt-2 fw-medium text-secondary">Belum ada data anggota.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                    
                    <tr id="noResultRow" style="display: none;">
                        <td colspan="{{ $isAdminOrLeader ? '5' : '4' }}" class="text-center py-5">
                            <i class="bi bi-search text-secondary fs-1 opacity-50"></i>
                            <p class="mt-2 text-secondary">Tidak ditemukan anggota dengan penapis tersebut.</p>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    const searchInput = document.getElementById('searchName');
    const komselInput = document.getElementById('selectedKomselId');
    const rows = document.querySelectorAll('.member-row');
    const noResultRow = document.getElementById('noResultRow');
    const pdfBtn = document.getElementById('pdfDownloadBtn');

    function applyFilter() {
        const searchText = searchInput.value.toLowerCase();
        const filterKomsel = komselInput.value;
        let visibleCount = 0;

        // --- UPDATE LINK & VISIBILITY TOMBOL PDF ---
        if (filterKomsel !== 'all') {
            pdfBtn.classList.remove('d-none');
            // Ganti URL ke route export PDF yang kamu buat di web.php
            let pdfUrl = "{{ url('/komsel/export-pdf') }}/" + filterKomsel;
            pdfBtn.setAttribute('href', pdfUrl);
        } else {
            pdfBtn.classList.add('d-none');
        }

        rows.forEach(row => {
            const nameEl = row.querySelector('.name-text');
            const name = nameEl ? nameEl.textContent.toLowerCase() : '';
            const komselId = row.getAttribute('data-komsel-id');

            const matchName = name.includes(searchText);
            const matchKomsel = (filterKomsel === 'all' || komselId == filterKomsel);

            if (matchName && matchKomsel) {
                row.style.display = '';
                visibleCount++;
            } else {
                row.style.display = 'none';
            }
        });

        if (rows.length > 0) {
            noResultRow.style.display = (visibleCount === 0) ? 'table-row' : 'none';
        }
    }

    searchInput.addEventListener('input', applyFilter);

    const dropdown = document.getElementById('komselFilter');
    if(dropdown) {
        const trigger = document.getElementById('filterTrigger');
        const menu = dropdown.querySelector('.filter-menu');
        const label = document.getElementById('filterLabel');
        const filterSearch = document.getElementById('filterSearchInput');
        const options = dropdown.querySelectorAll('.filter-item');

        trigger.addEventListener('click', (e) => {
            e.stopPropagation();
            menu.classList.toggle('show');
            trigger.classList.toggle('active');
            if(menu.classList.contains('show')) filterSearch.focus();
        });

        options.forEach(opt => {
            opt.addEventListener('click', function() {
                label.textContent = this.getAttribute('data-label');
                options.forEach(o => o.classList.remove('selected'));
                this.classList.add('selected');
                komselInput.value = this.getAttribute('data-value');
                applyFilter();
                menu.classList.remove('show');
                trigger.classList.remove('active');
                filterSearch.value = '';
                filterDropdownOptions('');
            });
        });

        filterSearch.addEventListener('input', (e) => {
            filterDropdownOptions(e.target.value.toLowerCase());
        });

        function filterDropdownOptions(query) {
            options.forEach(opt => {
                const text = opt.getAttribute('data-label').toLowerCase();
                opt.style.display = text.includes(query) ? 'block' : 'none';
            });
        }

        document.addEventListener('click', (e) => {
            if (!dropdown.contains(e.target)) {
                menu.classList.remove('show');
                trigger.classList.remove('active');
            }
        });
    }
});
</script>
@endpush