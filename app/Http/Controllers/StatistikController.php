<?php

namespace App\Http\Controllers;

use App\Services\OldApiService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Auth;
use App\Exports\StatistikExport;
use App\Models\Schedule;
use App\Models\Attendance;
use App\Models\GuestAttendance;
use App\Models\OikosVisit;
use App\Models\Kunjungan;
use Illuminate\Http\Request;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;
use Barryvdh\DomPDF\Facade\Pdf;

class StatistikController extends Controller
{
    protected $apiService;

    const CACHE_KEY = [
        'jemaat_map'  => 'api_jemaat_map_by_id_v2',
        'leader_map'  => 'api_leader_map_by_id_v2',
        'komsel_map'  => 'api_komsel_map_std_by_id_v2',
    ];
    const CACHE_TTL = 3600; // 1 jam

    public function __construct(OldApiService $apiService)
    {
        $this->apiService = $apiService;
    }

    /**
     * Helper untuk mengambil dan menghitung data statistik secara terpusat.
     * Digunakan oleh Web View, Export Excel, dan Export PDF.
     * @param int $month
     * @param int $year
     * @return array
     */
     
    private function getStatistikData($month, $year, $range = 'bulan')
    {
        $user = Auth::user();
        $isSuperAdmin = session()->get('is_super_admin', false);
        $leaderKomselIds = session()->get('user_komsel_ids', []);

        // 1. Ambil Data Referensi
        $jemaatMap = collect(Cache::remember(self::CACHE_KEY['jemaat_map'], self::CACHE_TTL, function () {
            $data = $this->apiService->getAllJemaat(); 
            return $data ? collect($data)->filter()->keyBy('id') : collect();
        }));

        $leaderMap = collect(Cache::remember(self::CACHE_KEY['leader_map'], self::CACHE_TTL, function () {
            $data = $this->apiService->getAllLeaders(); 
            return $data ? collect($data)->filter()->keyBy('id') : collect();
        }));

        $komselMap = collect(Cache::remember('api_komsel_list_std_v2', self::CACHE_TTL, function () {
            return $this->apiService->getAllKomsels() ?: [];
        }))->map(function($item) {
            $item = (array) $item;
            if (empty($item['nama'])) {
                $item['nama'] = $item['nama_time'] ?? 'Komsel Tanpa Nama';
            }
            return $item;
        })->keyBy('id');

        $allUsersMap = $jemaatMap->union($leaderMap);

        // 2. Query Dasar Dinamis (Minggu, Bulan, Tahun)
        $schedulesQuery = Schedule::query();
        $oikosQuery = OikosVisit::query();
        $kunjunganQuery = Kunjungan::query();

        if ($range === 'minggu') {
            $start = Carbon::now()->startOfWeek();
            $end = Carbon::now()->endOfWeek();
            $schedulesQuery->whereBetween('tanggal', [$start, $end]);
            $oikosQuery->whereBetween('start_date', [$start, $end]);
            $kunjunganQuery->whereBetween('tanggal', [$start, $end]);
        } elseif ($range === 'tahun') {
            $schedulesQuery->whereYear('tanggal', $year);
            $oikosQuery->whereYear('start_date', $year);
            $kunjunganQuery->whereYear('tanggal', $year);
        } else {
            // Default: Bulan
            $schedulesQuery->whereMonth('tanggal', $month)->whereYear('tanggal', $year);
            $oikosQuery->whereMonth('start_date', $month)->whereYear('start_date', $year);
            $kunjunganQuery->whereMonth('tanggal', $month)->whereYear('tanggal', $year);
        }

        if (!$isSuperAdmin) {
            $schedulesQuery->whereIn('komsel_id', $leaderKomselIds);
        }

        $completedScheduleIds = (clone $schedulesQuery)->where('status', 'Selesai')->pluck('id');

        // 3. Metrics Ibadah
        $stats['totalSchedules'] = (clone $schedulesQuery)->count();
        $stats['schedulesTerlaksana'] = $completedScheduleIds->count();
        $stats['schedulesDibatalkan'] = (clone $schedulesQuery)->where('status', 'Batal')->count();
        $stats['schedulesDitunda'] = (clone $schedulesQuery)->where('status', 'Menunggu')->count();
        $stats['schedulesBerlangsung'] = (clone $schedulesQuery)->where('status', 'Berlangsung')->count();

        $stats['totalRegisteredAttendance'] = Attendance::whereIn('schedule_id', $completedScheduleIds)->count();
        $stats['totalGuestAttendance'] = GuestAttendance::whereIn('schedule_id', $completedScheduleIds)->count();
        $stats['grandTotalAttendance'] = $stats['totalRegisteredAttendance'] + $stats['totalGuestAttendance'];
        
        $stats['rataRataKehadiranGlobal'] = $stats['schedulesTerlaksana'] > 0 
            ? round($stats['grandTotalAttendance'] / $stats['schedulesTerlaksana'], 1) 
            : 0;

        // 4. DATA CHART: KEHADIRAN PER KOMSEL
        $schedulesWithCount = Schedule::whereIn('id', $completedScheduleIds)
            ->withCount(['attendances', 'guestAttendances'])
            ->get();

        $schedulesGrouped = $schedulesWithCount->groupBy('komsel_id');

        $attendanceByKomsel = $schedulesGrouped->mapWithKeys(function ($schedules, $komselId) use ($komselMap) {
            $komselData = $komselMap->get($komselId) ?? $komselMap->get((int)$komselId) ?? $komselMap->get((string)$komselId);
            $finalName = is_array($komselData) ? ($komselData['nama'] ?? "Komsel #$komselId") : "Komsel #$komselId";
            
            $totalPertemuan = $schedules->count();
            $totalHadir = $schedules->sum(fn($s) => $s->attendances_count + $s->guest_attendances_count);
            $rataRataHadir = $totalPertemuan > 0 ? round($totalHadir / $totalPertemuan, 1) : 0;

            return [$finalName => [
                'score' => $totalHadir,
                'pertemuan' => $totalPertemuan,
                'persentase' => $rataRataHadir
            ]];
        })->sortDesc();

        $stats['attendanceByKomsel'] = $attendanceByKomsel;
        $stats['komselTeraktif'] = $attendanceByKomsel->keys()->first() ?? '-';
        $stats['komselChartLabels'] = $attendanceByKomsel->keys();
        $stats['komselChartData'] = $attendanceByKomsel->pluck('score')->values();

        // 5. Metrics OIKOS
        if (!$isSuperAdmin) {
            $myJemaatIds = $jemaatMap->filter(function ($jemaat) use ($leaderKomselIds) {
                $jKomselId = is_array($jemaat) ? ($jemaat['komsel_id'] ?? null) : ($jemaat->komsel_id ?? null);
                return in_array($jKomselId, $leaderKomselIds);
            })->keys();
            $oikosQuery->where(function($q) use ($myJemaatIds, $user) {
                $q->whereIn('jemaat_id', $myJemaatIds)->orWhere('pelayan_user_id', $user->id);
            });
        }

        $stats['totalOikos'] = (clone $oikosQuery)->count();
        $stats['oikosSelesai'] = (clone $oikosQuery)->where('status', 'Selesai')->count();
        $stats['oikosGagal'] = (clone $oikosQuery)->whereIn('status', ['Gagal', 'Batal'])->count();
        $stats['oikosProses'] = (clone $oikosQuery)->whereIn('status', ['Direncanakan', 'Diproses', 'Revisi'])->count();

        // 6. Metrics Kunjungan
        if (!$isSuperAdmin && !session()->get('is_coordinator')) {
            $kunjunganQuery->where('pic_id', $user->id);
        }

        $stats['totalKunjungan'] = (clone $kunjunganQuery)->count();
        $stats['kunjunganSelesai'] = (clone $kunjunganQuery)->where('status', 'Selesai')->count();
        $stats['kunjunganProses'] = (clone $kunjunganQuery)->whereIn('status', ['Terjadwal', 'Diproses'])->count();
        $stats['kunjunganBatal'] = (clone $kunjunganQuery)->where('status', 'Batal')->count();

        // 7. Top 5 Jemaat Kunjungan
        $stats['topVisitedMembers'] = (clone $kunjunganQuery)
            ->where('status', 'Selesai')
            ->get()
            ->groupBy('member_id')
            ->map(function ($visits, $memberId) use ($jemaatMap, $komselMap) {
                $memberData = $jemaatMap->get((int)$memberId);
                $nama = is_array($memberData) ? ($memberData['nama'] ?? "ID $memberId") : ($memberData->nama ?? "ID $memberId");
                $komselId = is_array($memberData) ? ($memberData['komsel_id'] ?? null) : ($memberData->komsel_id ?? null);
                $komselData = $komselMap->get((int)$komselId);
                $namaKomsel = is_array($komselData) ? ($komselData['nama'] ?? '-') : '-';
                return ['nama' => $nama, 'komsel' => $namaKomsel, 'total_kunjungan' => $visits->count()];
            })->sortByDesc('total_kunjungan')->take(5)->values();

        // 8. Tren Harian (Tetap mengacu pada hari di bulan terpilih)
        $dailyAttendanceMap = $schedulesWithCount->groupBy(fn($s) => Carbon::parse($s->tanggal)->day)
            ->map(fn($dailySchedules) => $dailySchedules->sum(fn($s) => $s->attendances_count + $s->guest_attendances_count));

        $daysInMonth = Carbon::create($year, $month)->daysInMonth;
        $stats['attendanceTrendLabels'] = range(1, $daysInMonth);
        $stats['attendanceTrendData'] = collect($stats['attendanceTrendLabels'])->map(fn($day) => $dailyAttendanceMap->get($day, 0));

        // 9. METRICS KEUANGAN PERSEMBAHAN (BARU)
        $verifiedSchedules = (clone $schedulesQuery)
            ->where('status', 'Selesai')
            ->whereNotNull('bukti_transfer')
            ->where('bukti_transfer', '!=', '') 
            ->get();

        $stats['totalPersembahan'] = $verifiedSchedules->sum('persembahan');

        // Memetakan jadwal ke format kalender: [ 'Y-m-d' => [ ['komsel' => 'X', 'persembahan' => 1000], ... ] ]
        $stats['kalenderPersembahan'] = $verifiedSchedules->groupBy(function($s) {
            return Carbon::parse($s->tanggal)->format('Y-m-d');
        })->map(function($schedules) use ($komselMap) {
            return $schedules->map(function($s) use ($komselMap) {
                $komselId = $s->komsel_id;
                $kData = $komselMap->get($komselId) ?? $komselMap->get((int)$komselId) ?? $komselMap->get((string)$komselId);
                $finalName = is_array($kData) ? ($kData['nama'] ?? "Komsel #{$komselId}") : "Komsel #{$komselId}";
                
                return [
                    'komsel' => $finalName,
                    'persembahan' => (float) $s->persembahan
                ];
            })->values();
        });

        return $stats;
    }
    /**
     * Halaman Utama Statistik (Web)
     */
    public function statistik(Request $request)
    {
        $userRoles = $request->session()->get('user_roles', []);
        if (empty($userRoles)) {
            return redirect()->route('dashboard')->with('error', 'Anda tidak memiliki wewenang untuk melihat statistik.');
        }

        $selectedMonth = $request->input('month', now()->month);
        $selectedYear = $request->input('year', now()->year);
        
        // Tangkap parameter range dari filter (default: bulan)
        $range = $request->input('range', 'bulan');

        // Panggil helper
        $data = $this->getStatistikData($selectedMonth, $selectedYear, $range);

        // PERBAIKAN: Hanya return JSON murni jika request berasal dari AJAX/Fetch
        if ($request->ajax() || $request->wantsJson()) {
            return response()->json($data);
        }

        // Load halaman normal beserta datanya
        $months = [];
        for ($m = 1; $m <= 12; $m++) {
            $months[$m] = Carbon::create(null, $m, 1)->translatedFormat('F');
        }
        $years = range(now()->year, now()->year - 5);
        
        return view('statistik', array_merge($data, compact('months', 'years', 'selectedMonth', 'selectedYear')));
    }

    /**
     * Export Data ke Excel
     */
    public function exportExcel(Request $request)
    {
        $month = (int)$request->input('month', now()->month);
        $year = (int)$request->input('year', now()->year);
        $monthName = Carbon::create()->month($month)->translatedFormat('F');

        // StatistikExport akan menggunakan logic query yang mirip/sama
        return Excel::download(new StatistikExport($month, $year, $this->apiService, $request->session()), "statistik-komsel-{$monthName}-{$year}.xlsx");
    }

    /**
     * Export Laporan ke PDF
     */
    public function exportPdf(Request $request)
    {
        $month = (int)$request->input('month', now()->month);
        $year = (int)$request->input('year', now()->year);
        $monthName = Carbon::create()->month($month)->translatedFormat('F');

        // 1. Ambil data real menggunakan helper yang sama dengan view statistik
        $data = $this->getStatistikData($month, $year);
        
        // 2. Tambahkan variabel meta untuk header PDF
        $data['monthName'] = $monthName;
        $data['year'] = $year;
        $data['user'] = Auth::user();
        
        // 3. Render PDF
        $pdf = Pdf::loadView('statistik_pdf', $data);
        return $pdf->download("Laporan_Statistik_{$monthName}_{$year}.pdf");
    }
}