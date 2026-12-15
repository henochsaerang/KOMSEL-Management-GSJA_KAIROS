<?php

namespace App\Http\Controllers;

// Model Lokal
use App\Models\Schedule;
use App\Models\OikosVisit;
use App\Models\User; 
use App\Models\Attendance;
use App\Models\GuestAttendance;

// Service
use App\Services\OldApiService; 

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

class DashboardController extends Controller
{
    protected $apiService;

    // Konfigurasi Cache Key & TTL
    const CACHE_KEY = [
        'jemaat_list'   => 'api_jemaat_list_v2',
        'leader_list'   => 'api_leader_list_v2', 
        'komsel_map'    => 'api_komsel_map_std_by_id_v2',
        'pelayan_list'  => 'api_oikos_pelayan_list_v2',
    ];
    const CACHE_TTL = 3600; 

    public function __construct(OldApiService $apiService)
    {
        $this->apiService = $apiService;
    }

    /**
     * Index Method: Router Utama Dashboard
     */
    public function index(Request $request) 
    {
        // 1. Maintenance Otomatis (Update status Oikos yang kadaluarsa)
        $this->runAutoFailCheck();

        $currentUserId = Auth::id();
        if (!$currentUserId) return redirect()->route('login');

        /** @var User $user */
        $user = User::find($currentUserId);
        if (!$user) {
            Auth::logout();
            return redirect()->route('login');
        }

        $roles = $user->roles ?? [];

        // --- IDENTIFIKASI ROLE ---
        
        // A. GEMBALA (Super Admin murni, bukan Leader Operasional)
        $isGembala = in_array('super_admin', $roles) && !$user->is_coordinator && !in_array('Leaders', $roles); 

        // B. KOORDINATOR (Super Admin + Leader ATAU Flag is_coordinator)
        $isCoordinator = ($user->is_coordinator == 1) || (in_array('super_admin', $roles) && in_array('Leaders', $roles));

        // C. PENGURUS KOMSEL (Leader, Partner, OTR)
        $isPengurusKomsel = $user->isLeaderKomsel() || $user->isPartner() || $user->isOTR();

        // D. JEMAAT BIASA
        $isJemaat = !$isGembala && !$isCoordinator && !$isPengurusKomsel;

        // --- ROUTING VIEW ---
        
        if ($isGembala) {
            return $this->dashboardGembala();
        }

        if ($isCoordinator) {
            return $this->dashboardKordinator();
        }

        if ($isJemaat) {
            return $this->dashboardJemaat($currentUserId);
        }

        // Default: Dashboard untuk Leader/Partner/OTR
        return $this->dashboardLeader($request, $currentUserId);
    }

    // =========================================================================
    // 1. DASHBOARD KOORDINATOR (MONITORING & EVALUASI)
        // =========================================================================
    private function dashboardKordinator()
    {
        // Ambil Data Global dari Cache API
        $allJemaat = collect(Cache::remember(self::CACHE_KEY['jemaat_list'], self::CACHE_TTL, fn() => $this->apiService->getAllJemaat() ?: []));
        
        // Normalisasi Leader (Pastikan roles array dan lowercase)
        $allLeaders = collect(Cache::remember(self::CACHE_KEY['leader_list'], self::CACHE_TTL, fn() => $this->apiService->getAllLeaders() ?: []))
            ->map(function($item) {
                $item = (array)$item;
                $roles = $item['roles'] ?? [];
                if(is_string($roles)) $roles = json_decode($roles, true) ?? [];
                $item['roles_lower'] = array_map('strtolower', $roles);
    
                // Tambahan untuk audit: normalisasi komsel_ids
                $kId = $item['komsels'] ?? [];
                if (is_string($kId)) $kId = json_decode($kId, true) ?? [];
                $item['komsel_ids'] = array_map('intval', (array)$kId);
    
                return (object)$item;
            });
        
        // Normalisasi Komsel Map
        $allKomsels = collect(Cache::remember(self::CACHE_KEY['komsel_map'], self::CACHE_TTL, fn() => $this->apiService->getAllKomsels() ?: []))
            ->map(function($item) {
                $item = (array)$item;
                if(empty($item['nama'])) $item['nama'] = $item['nama_time'] ?? 'Komsel';
                return (object)$item;
            });
    
        // Statistik Utama
        $totalKomsel = $allKomsels->count();
        $totalJemaat = $allJemaat->count();
        
        // Hitung Leader Aktif (Exclude Super Admin dari hitungan Leader Murni)
        $activeLeadersCount = $allLeaders->filter(function($l) {
            $isSuperAdmin = in_array('super_admin', $l->roles_lower);
            $k = is_array($l) ? ($l['komsels'] ?? []) : ($l->komsels ?? []);
            if (is_string($k)) $k = json_decode($k, true);
            return !empty($k) && !$isSuperAdmin; 
        })->count();
    
        // Data Monitoring Komsel (Tabel Detail)
        $monitoringData = $allKomsels->map(function($komsel) use ($allJemaat, $allLeaders) {
            $kId = is_array($komsel) ? $komsel['id'] : $komsel->id;
            $kName = is_array($komsel) ? $komsel['nama'] : $komsel->nama;
    
            // --- LOGIKA PENCARIAN LEADER ---
            $assignedUsers = $allLeaders->filter(function($l) use ($kId) {
                $k = is_array($l) ? ($l['komsels'] ?? []) : ($l->komsels ?? []);
                if (is_string($k)) $k = json_decode($k, true);
                return is_array($k) && in_array($kId, $k);
            });
    
            $realLeader = $assignedUsers->first(function($u) {
                return !in_array('super_admin', $u->roles_lower);
            });
    
            $finalLeader = $realLeader ?? $assignedUsers->first();
            $leaderName = $finalLeader ? ($finalLeader->nama ?? $finalLeader->name ?? 'Belum Ada Leader') : 'Kosong';
            
            $memberCount = $allJemaat->where('komsel_id', $kId)->count();
    
            $schedules = Schedule::where('komsel_id', $kId)
                ->where('status', 'Selesai')
                ->where('created_at', '>=', now()->subWeeks(4))
                ->withCount(['attendances', 'guestAttendances'])
                ->get();
            
            $totalHadir = $schedules->sum(fn($s) => $s->attendances_count + $s->guest_attendances_count);
            $avgHadir = $schedules->count() > 0 ? round($totalHadir / $schedules->count()) : 0;
    
            $target = $memberCount * 0.8;
            $rate = ($target > 0) ? min(100, round(($avgHadir / $memberCount) * 100)) : 0;
    
            return (object) [
                'id' => $kId,
                'nama' => $kName,
                'leader' => $leaderName,
                'leader_initial' => substr($leaderName, 0, 1),
                'members' => $memberCount,
                'avg_attendance' => $avgHadir,
                'rate' => $rate
            ];
        })->sortByDesc('rate')->values();
    
        // --- TAMBAHAN: DATA TAMU GLOBAL ---
        $daftarTamu = GuestAttendance::with(['schedule'])
            ->latest()
            ->limit(10)
            ->get()
            ->map(function($tamu) use ($allKomsels, $allLeaders) {
                $sch = $tamu->schedule;
                $kId = $sch ? $sch->komsel_id : null;
                $komsel = $allKomsels->firstWhere('id', $kId);
                
                // Ambil info leader dari schedule (pelayan yang input)
                $pelayan = $allLeaders->firstWhere('id', $sch->leader_id ?? null);
    
                return (object) [
                    'nama' => $tamu->name,
                    'nama_komsel' => $komsel->nama ?? 'Komsel Tidak Terdata',
                    'nama_pelayan' => $pelayan->nama ?? 'Sistem/Unknown',
                    'tanggal_masuk' => $sch->created_at ?? $tamu->created_at,
                    'lokasi' => $sch->location ?? 'Lokasi tidak diinput'
                ];
            });
    
        // --- FITUR BARU: LOGIC AUDIT ULTAH VS KUNJUNGAN (DARI GEMBALA) ---
        $currentMonth = now()->month;
        $komselMap = $allKomsels->pluck('nama', 'id');
        
        $allVisitsThisMonth = \App\Models\Kunjungan::with('pic')
            ->whereMonth('tanggal', $currentMonth)
            ->whereYear('tanggal', now()->year)
            ->get();
    
        $birthdayAudit = $allJemaat->filter(function($j) use ($currentMonth) {
            $item = (array)$j;
            return isset($item['tgl_lahir']) && \Carbon\Carbon::parse($item['tgl_lahir'])->month === $currentMonth;
        })->map(function($j) use ($allVisitsThisMonth, $komselMap, $allLeaders) {
            $j = (array)$j;
            $tglUltah = \Carbon\Carbon::parse($j['tgl_lahir']);
            $komselId = (int)($j['komsel_id'] ?? 0);
    
            $visit = $allVisitsThisMonth->where('member_id', $j['id'])
                ->filter(function($v) use ($tglUltah) {
                    return $v->tanggal->day === $tglUltah->day && $v->tanggal->month === $tglUltah->month;
                })->first();
    
            // Mencari target leader untuk komsel jemaat tersebut
            $targetLeader = $allLeaders->filter(function($s) use ($komselId) {
                return in_array($komselId, $s->komsel_ids) && 
                       in_array('leaders', $s->roles_lower) && 
                       !in_array('super_admin', $s->roles_lower);
            })->first() ?: $allLeaders->filter(function($s) use ($komselId) {
                return in_array($komselId, $s->komsel_ids) && in_array('leaders', $s->roles_lower);
            })->first();
    
            return (object)[
                'id' => $j['id'],
                'nama' => $j['nama'] ?? $j['name'] ?? 'Tanpa Nama',
                'tgl_lahir' => $tglUltah->format('d M'),
                'komsel' => $komselMap[$komselId] ?? 'Umum',
                'is_visited' => $visit ? true : false,
                'visit_status' => $visit->status ?? 'Belum Dilayani',
                'pelayan' => $visit ? ($visit->pic->name ?? 'System') : ($targetLeader->nama ?? '-'),
                'catatan' => $visit->catatan ?? '-',
            ];
        })->sortBy('tgl_lahir')->values();
    
        // Oikos Stats (Global)
        $oikosStats = OikosVisit::selectRaw("
            count(*) as total,
            sum(case when status = 'Selesai' then 1 else 0 end) as selesai,
            sum(case when status IN ('Direncanakan', 'Berlangsung', 'Diproses') then 1 else 0 end) as proses
        ")->first();
    
        $chartData = $this->getAttendanceChartData(Schedule::query());
    
        return view('dashboard.kordinator', compact(
            'totalKomsel', 'totalJemaat', 'activeLeadersCount', 
            'monitoringData', 'oikosStats', 'daftarTamu', 'birthdayAudit'
        ) + $chartData);
    }
    // =========================================================================
    // 2. DASHBOARD GEMBALA (STRUKTUR & GLOBAL OVERVIEW)
    // =========================================================================
/**
     * DASHBOARD GEMBALA (STRUKTUR & GLOBAL OVERVIEW)
     */
    private function dashboardGembala()
    {
        // 1. Ambil SEMUA Data Pengurus
        $allStaff = collect(Cache::remember(self::CACHE_KEY['leader_list'], self::CACHE_TTL, function () {
            return $this->apiService->getAllLeaders() ?: [];
        }))->map(function($item) {
            $item = (array) $item;
            $roles = $item['roles'] ?? [];
            if (is_string($roles)) $roles = json_decode($roles, true) ?? [];
            $item['roles_lower'] = array_map('strtolower', $roles);
            
            $kId = $item['komsels'] ?? [];
            if (is_string($kId)) $kId = json_decode($kId, true) ?? [];
            $item['komsel_ids'] = array_map('intval', (array)$kId);
            
            return (object) $item;
        });

        // 2. Identifikasi Koordinator & Gembala
        $coordinator = $allStaff->first(fn($u) => in_array('super_admin', $u->roles_lower) && in_array('leaders', $u->roles_lower));
        $coordinatorId = $coordinator ? $coordinator->id : null;
        $gembala = $allStaff->first(fn($u) => in_array('super_admin', $u->roles_lower) && $u->id !== $coordinatorId);

        $leaders = $allStaff->filter(fn($u) => in_array('leaders', $u->roles_lower) && $u->id !== $coordinatorId)->sortBy('nama')->values();
        $partners = $allStaff->filter(fn($u) => in_array('partners', $u->roles_lower))->sortBy('nama')->values();
        $otr = $allStaff->filter(fn($u) => in_array('orang tua rohani', $u->roles_lower))->sortBy('nama')->values();

        // 3. Ambil Data Komsel
        $komselsRaw = Cache::remember(self::CACHE_KEY['komsel_map'], self::CACHE_TTL, fn() => $this->apiService->getAllKomsels() ?: []);
        $komselsCollection = collect($komselsRaw);
        $totalKomsel = $komselsCollection->count();
        $komselMap = $komselsCollection->mapWithKeys(function ($item) {
            $item = (array)$item;
            return [$item['id'] => $item['nama'] ?? $item['nama_time'] ?? 'Komsel'];
        });

        $totalJemaat = $this->calculateTotalJiwa();
        $totalLeaders = $leaders->count();
        $oikosStats = OikosVisit::selectRaw("count(*) as total, sum(case when status = 'Selesai' then 1 else 0 end) as berhasil, sum(case when status = 'Gagal' then 1 else 0 end) as gagal, sum(case when status IN ('Direncanakan', 'Berlangsung', 'Diproses', 'Revisi') then 1 else 0 end) as proses")->first();

        // 4. LOGIC AUDIT ULTAH VS KUNJUNGAN
        $currentMonth = now()->month;
        $jemaatList = collect(Cache::get(self::CACHE_KEY['jemaat_list'], []));
        
        $allVisitsThisMonth = \App\Models\Kunjungan::with('pic')
            ->whereMonth('tanggal', $currentMonth)
            ->whereYear('tanggal', now()->year)
            ->get();

        $birthdayAudit = $jemaatList->filter(function($j) use ($currentMonth) {
            $item = (array)$j;
            return isset($item['tgl_lahir']) && \Carbon\Carbon::parse($item['tgl_lahir'])->month === $currentMonth;
        })->map(function($j) use ($allVisitsThisMonth, $komselMap, $allStaff) {
            $j = (array)$j;
            $tglUltah = \Carbon\Carbon::parse($j['tgl_lahir']);
            $komselId = (int)($j['komsel_id'] ?? 0);

            $visit = $allVisitsThisMonth->where('member_id', $j['id'])
                ->filter(function($v) use ($tglUltah) {
                    return $v->tanggal->day === $tglUltah->day && $v->tanggal->month === $tglUltah->month;
                })->first();

            // --- PENCARIAN LEADER BERLAPIS ---
            // 1. Cari Leader Murni dulu (Bukan Super Admin)
            $targetLeader = $allStaff->filter(function($s) use ($komselId) {
                return in_array($komselId, $s->komsel_ids) && 
                       in_array('leaders', $s->roles_lower) && 
                       !in_array('super_admin', $s->roles_lower);
            })->first();

            // 2. Fallback: Jika gak ada Leader Murni, baru cari Super Admin yang jadi Leader komsel itu
            if (!$targetLeader) {
                $targetLeader = $allStaff->filter(function($s) use ($komselId) {
                    return in_array($komselId, $s->komsel_ids) && 
                           in_array('leaders', $s->roles_lower);
                })->first();
            }

            return (object)[
                'id' => $j['id'],
                'nama' => $j['nama'] ?? $j['name'] ?? 'Tanpa Nama',
                'tgl_lahir' => $tglUltah->format('d M'),
                'komsel' => $komselMap[$komselId] ?? 'Umum',
                'is_visited' => $visit ? true : false,
                'visit_status' => $visit->status ?? 'Belum Dilayani',
                'pelayan' => $visit ? ($visit->pic->name ?? 'System') : ($targetLeader->nama ?? '-'),
                'catatan' => $visit->catatan ?? '-',
            ];
        })->sortBy('tgl_lahir')->values();

        return view('dashboard.gembala', compact('coordinator', 'gembala', 'leaders', 'partners', 'otr', 'totalJemaat', 'totalKomsel', 'totalLeaders', 'oikosStats', 'birthdayAudit'));
    }

    // =========================================================================
    // 3. DASHBOARD LEADER/PARTNER (OPERASIONAL HARIAN)
    // =========================================================================
    private function dashboardLeader(Request $request, $currentUserId)
    {
        // HENOCH PROTOCOL: Paksa integer ID komsel dari session agar filter akurat
        $leaderKomselIds = array_map('intval', (array)$request->session()->get('user_komsel_ids', []));
        
        // 1. Data Jemaat (Normalisasi komsel_id ke integer karena Raw Json campur string/int)
        $jemaatList = collect(Cache::remember(self::CACHE_KEY['jemaat_list'], self::CACHE_TTL, fn() => $this->apiService->getAllJemaat() ?: []))
            ->map(function($item) {
                $obj = (object)(array)$item;
                // Komsel ID sering berbentuk string atau null
                $obj->komsel_id = $obj->komsel_id ? (int)$obj->komsel_id : null; 
                return $obj;
            });
        
        // 2. Data Komsel (Normalisasi Nama)
        $komselMap = collect(Cache::remember(self::CACHE_KEY['komsel_map'], self::CACHE_TTL, fn() => $this->apiService->getAllKomsels() ?: []))
            ->map(function($item) {
                $item = (array)$item;
                if(empty($item['nama'])) $item['nama'] = $item['nama_time'] ?? 'Komsel';
                return (array)$item;
            })->keyBy('id');

        // 3. Query Data Operasional
        $oikosQuery = OikosVisit::whereMonth('created_at', now()->month)->whereYear('created_at', now()->year)
            ->where(function($q) use ($currentUserId) {
                $q->where('pelayan_user_id', $currentUserId)
                  ->orWhere('original_pelayan_user_id', $currentUserId);
            });
        
        $schedulesQuery = Schedule::whereIn('komsel_id', $leaderKomselIds);
        
        // 4. KPI Stats
        $totalKomsel = count($leaderKomselIds);
        $totalAnggota = $jemaatList->whereIn('komsel_id', $leaderKomselIds)->count();
        $oikosBulanIni = $oikosQuery->count();

        // Rata-rata Kehadiran
        $completed = (clone $schedulesQuery)->where('status', 'Selesai')->withCount(['attendances', 'guestAttendances'])->get();
        $totalAtt = $completed->sum(fn($s) => $s->attendances_count + $s->guest_attendances_count);
        $averageAttendance = $completed->count() > 0 ? round($totalAtt / $completed->count(), 1) : 0;

        // 5. Jadwal Mendatang (5 Terakhir, yang Aktif)
        $upcomingSchedules = Schedule::whereIn('komsel_id', $leaderKomselIds)
            ->whereIn('status', ['Menunggu', 'Berlangsung'])
            ->orderBy('created_at', 'desc')->limit(5)->get();
        
        foreach ($upcomingSchedules as $s) {
            $s->komsel_name = $komselMap[$s->komsel_id]['nama'] ?? 'Komsel';
        }

        // 6. [FIXED] Fitur Ulang Tahun (Filter jemaat khusus di komsels Partners/OTR/Leaders)
        $currentMonth = now()->month;
        $birthdayMembers = $jemaatList->filter(function($j) use ($currentMonth, $leaderKomselIds) {
            if(empty($j->tgl_lahir) || !in_array((int)$j->komsel_id, $leaderKomselIds)) return false;
            try {
                return Carbon::parse($j->tgl_lahir)->month === $currentMonth;
            } catch (\Exception $e) { return false; }
        })->map(function($j) use ($komselMap) {
             $dob = Carbon::parse($j->tgl_lahir);
             $name = $j->nama ?? $j->name ?? 'Tanpa Nama';
             return (object)[
                 'id' => $j->id,
                 'nama' => $name, 
                 'tgl_lahir' => $dob->format('d M Y'),
                 'hari_ultah' => $dob->format('d'), 
                 'umur' => $dob->age,
                 'komsel_nama' => $komselMap[$j->komsel_id]['nama'] ?? '-',
                 'avatar_initial' => substr($name, 0, 1)
             ];
        })->sortBy('hari_ultah')->values();

        // 7. Data Lainnya (Preview & Notif)
        $chartData = $this->getAttendanceChartData($schedulesQuery);
        $oikosRevisiUntukUser = OikosVisit::where('status', 'Revisi')->where('pelayan_user_id', $currentUserId)->get();
        
        $myMembersPreview = $jemaatList->whereIn('komsel_id', $leaderKomselIds)->take(10);
        $myOikosPreview = (clone $oikosQuery)->latest()->take(5)->get();
        
        $myKomselsDetails = collect($leaderKomselIds)->map(function($kid) use ($komselMap, $jemaatList) {
            return (object) [
                'id' => $kid, 
                'nama' => $komselMap[$kid]['nama'] ?? 'Unknown', 
                'member_count' => $jemaatList->where('komsel_id', $kid)->count()
            ];
        });

        // Kirim Variabel ke View
        return view('dashboard.dashboard', compact(
            'totalAnggota', 'totalKomsel', 'oikosBulanIni', 'averageAttendance',
            'upcomingSchedules', 'oikosRevisiUntukUser', 'myMembersPreview', 
            'myOikosPreview', 'myKomselsDetails', 'birthdayMembers'
        ) + $chartData + ['isAdmin' => false, 'isCoordinator' => false, 'isLeader' => true]);
    }

    // =========================================================================
    // 4. DASHBOARD JEMAAT (SIMPLE VIEW)
    // =========================================================================
    private function dashboardJemaat($userId)
    {
        $jemaatList = collect(Cache::remember(self::CACHE_KEY['jemaat_list'], self::CACHE_TTL, fn() => $this->apiService->getAllJemaat() ?: []))
            ->map(fn($item) => (object)(array)$item);
        
        $myData = $jemaatList->firstWhere('id', $userId);
        $myKomsel = null; $myLeader = null; $nextSchedule = null;

        if ($myData && !empty($myData->komsel_id)) {
            $komselId = (int)$myData->komsel_id;
            
            $komselsMap = collect(Cache::remember(self::CACHE_KEY['komsel_map'], self::CACHE_TTL, fn() => $this->apiService->getAllKomsels() ?: []))
                ->map(fn($item) => (object)$item)->keyBy('id');
            
            $myKomsel = $komselsMap->get($komselId);

            $leadersList = collect(Cache::remember(self::CACHE_KEY['leader_list'], self::CACHE_TTL, fn() => $this->apiService->getAllLeaders() ?: []));
            
            $myLeaderData = $leadersList->first(function($leader) use ($komselId) {
                $lArr = (array)$leader;
                $ks = $lArr['komsels'] ?? [];
                if(is_string($ks)) $ks = json_decode($ks, true);
                return is_array($ks) && in_array($komselId, array_map('intval', $ks));
            });

            if ($myLeaderData) $myLeader = (object)(array)$myLeaderData;

            $nextSchedule = Schedule::where('komsel_id', $komselId)
                ->whereIn('status', ['Menunggu', 'Berlangsung'])
                ->orderBy('created_at', 'desc')
                ->first();
        }

        return view('dashboard.jemaat', compact('myData', 'myKomsel', 'myLeader', 'nextSchedule'));
    }

    // =========================================================================
    // HELPER METHODS
    // =========================================================================
    
    private function calculateTotalJiwa() {
        $jemaatList = collect(Cache::remember(self::CACHE_KEY['jemaat_list'], self::CACHE_TTL, fn() => $this->apiService->getAllJemaat() ?: []));
        return $jemaatList->count();
    }

    private function getAttendanceChartData($baseScheduleQuery) {
        $labels = []; $data = [];
        for ($i = 3; $i >= 0; $i--) {
            $start = now()->subWeeks($i)->startOfWeek(); $end = now()->subWeeks($i)->endOfWeek();
            $labels[] = "Minggu " . $start->weekOfYear;
            
            $scheduleIds = (clone $baseScheduleQuery)->whereBetween('created_at', [$start, $end])->where('status', 'Selesai')->pluck('id');
            $count = Attendance::whereIn('schedule_id', $scheduleIds)->count() + GuestAttendance::whereIn('schedule_id', $scheduleIds)->count();
            $data[] = $count;
        }
        return ['attendanceChartLabels' => $labels, 'attendanceChartData' => $data];
    }

    private function runAutoFailCheck() {
        if (!Cache::has('oikos_auto_fail_check')) {
            OikosVisit::where('end_date', '<', Carbon::today())
                ->whereIn('status', ['Direncanakan', 'Berlangsung', 'Menunggu Persetujuan'])
                ->update(['status' => 'Gagal']);
            Cache::put('oikos_auto_fail_check', true, 1440); 
        }
    }

    // --- ADMIN ACTIONS ---
    public function komselAktif(Request $request) { 
        return $this->dashboardKordinator(); 
    }
    public function appointCoordinator(Request $request) { return back(); }
    public function resetCoordinator(Request $request) { return back(); }
}