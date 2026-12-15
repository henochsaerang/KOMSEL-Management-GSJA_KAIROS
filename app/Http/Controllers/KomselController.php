<?php

namespace App\Http\Controllers;

// Model Lokal
use App\Models\Schedule;
use App\Models\Attendance;
use App\Models\User;
use App\Models\GuestAttendance;

// Service
use App\Services\OldApiService;
use App\Services\FonnteService;
use Illuminate\Http\Request; 
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Auth; 
use Illuminate\Support\Facades\Schema; // WAJIB UNTUK BYPASS PROTOCOL 
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;

class KomselController extends Controller
{
    protected $apiService;
    
    // Cache Settings
    const CACHE_KEY = [
        'jemaat_list' => 'api_jemaat_list_v2',
        'jemaat_map'  => 'api_jemaat_map_by_id_v2',
        'leader_list' => 'api_leader_list_v2',
        'leader_map'  => 'api_leader_map_by_id_v2',
        'komsel_list' => 'api_komsel_list_std_v2',
        'komsel_map'  => 'api_komsel_map_std_by_id_v2',
    ];
    const CACHE_TTL = 3600; 

    public function __construct(OldApiService $apiService)
    {
        $this->apiService = $apiService;
    }

    /**
     * Menampilkan daftar anggota.
     */
    public function daftar(Request $request) 
    {
        $isSuperAdmin = $request->session()->get('is_super_admin', false);
        $leaderKomselIds = $request->session()->get('user_komsel_ids', []); 

        // 1. Ambil Data dari API (Cache)
        $jemaatArray = Cache::remember(self::CACHE_KEY['jemaat_list'], self::CACHE_TTL, function () {
            return $this->apiService->getAllJemaat() ?: [];
        });

        // 2. Ambil & Normalisasi Data Komsel (Pastikan key 'nama' ada)
        $komselCollection = collect(Cache::remember(self::CACHE_KEY['komsel_list'], self::CACHE_TTL, function () {
            return $this->apiService->getAllKomsels() ?: [];
        }))->map(function($item) {
            $item = (array) $item;
            // Fallback: jika 'nama' kosong, cari 'nama_time'
            if (!isset($item['nama']) || empty($item['nama'])) {
                $item['nama'] = $item['nama_time'] ?? 'Komsel Tanpa Nama';
            }
            return $item;
        });

        // Buat Map [id => nama] untuk lookup cepat
        $komselMap = $komselCollection->pluck('nama', 'id')->toArray();
        $komselsToShow = $komselCollection->sortBy('nama')->values();

        // 3. Normalisasi User (Jemaat) -> Ubah Array jadi Object User
        $processUser = function($item) use ($komselMap) {
            $item = (array) $item; 
            
            // Fix Nama: Prioritas 'nama' dari API
            if (isset($item['nama']) && !isset($item['name'])) {
                $item['name'] = $item['nama'];
            }

            // Hydrate ke Model User
            $userObj = new User($item);
            
            // Set atribut manual (Paksa jadi Objek)
            $userObj->id = $item['id'] ?? null;
            $userObj->name = $item['nama'] ?? $item['name'] ?? 'Tanpa Nama';
            $userObj->email = $item['email'] ?? null;
            $userObj->no_hp = $item['no_hp'] ?? '-';
            $userObj->komsel_id = $item['komsel_id'] ?? null;
            $userObj->roles = $item['roles'] ?? []; 

            // INJECT NAMA KOMSEL
            $kId = $item['komsel_id'] ?? null;
            $userObj->komsel_name = isset($komselMap[$kId]) ? $komselMap[$kId] : '-';

            return $userObj;
        };

        // Proses data
        $jemaat = collect($jemaatArray)->map($processUser);

        // 4. Filter Hak Akses (Jika bukan Super Admin)
        if (!$isSuperAdmin && !empty($leaderKomselIds)) {
            $jemaat = $jemaat->whereIn('komsel_id', $leaderKomselIds);
            $komselsToShow = $komselsToShow->whereIn('id', $leaderKomselIds);
        }

        // 5. Sorting
        $finalUsers = $jemaat->sortBy('name')->values(); 

        // [FIX] Case Sensitive: Folder KOMSEL & file daftarKomsel
        return view('KOMSEL.daftarKomsel', [
            'users' => $finalUsers,   
            'komsels' => $komselsToShow, 
        ]);
    }

    /**
     * Halaman Manajemen Jadwal
     */
    public function jadwal(Request $request)
    {
        $isSuperAdmin = $request->session()->get('is_super_admin', false);
        $leaderKomselIds = $request->session()->get('user_komsel_ids', []); 

        // [FIX] Normalisasi Komsel untuk Jadwal
        $komselsApi = collect(Cache::remember(self::CACHE_KEY['komsel_list'], self::CACHE_TTL, function () {
            return $this->apiService->getAllKomsels() ?: [];
        }))->map(function($item) {
            $item = (array) $item;
            if (!isset($item['nama']) || empty($item['nama'])) {
                $item['nama'] = $item['nama_time'] ?? 'Komsel Tanpa Nama';
            }
            return $item;
        })->keyBy('id');

        $schedulesQuery = Schedule::orderBy('created_at', 'desc');

        if (!$isSuperAdmin && !empty($leaderKomselIds)) {
            $schedulesQuery->whereIn('komsel_id', $leaderKomselIds);
        }
        
        $schedules = $schedulesQuery->get();

        // Map nama komsel ke object schedule
        foreach ($schedules as $schedule) {
            $komselData = $komselsApi->get($schedule->komsel_id);
            $schedule->komsel_name = $komselData['nama'] ?? 'Komsel Tidak Ditemukan';
        }
        
        $komselsForDropdown = $komselsApi;
        if (!$isSuperAdmin && !empty($leaderKomselIds)) {
            $komselsForDropdown = $komselsApi->whereIn('id', $leaderKomselIds);
        }

        // [FIX] Case Sensitive: Folder KOMSEL & file jadwalKomsel
        return view('KOMSEL.jadwalKomsel', [
            'schedules' => $schedules,
            'komsels' => $komselsForDropdown->sortBy('nama') 
        ]);
    }

    /**
     * Simpan Jadwal Baru
     */
    public function storeJadwal(Request $request)
    {
        /** @var User $user */
        $user = Auth::user();
        $isSuperAdmin = $request->session()->get('is_super_admin', false);
        $leaderKomselIds = $request->session()->get('user_komsel_ids', []);
        
        // HENOCH FIX: Gunakan helper method dari model User
        $isManager = $isSuperAdmin || $user->isLeaderKomsel() || $user->isPartner() || $user->isOTR();

        if (!$isManager) {
            return redirect()->route('jadwal')->with('error', 'Akses Ditolak.');
        }

        $validated = $request->validate([
            'komsel_id' => 'required|integer', 
            'day_of_week' => 'required|string|max:255',
            'tanggal' => 'required|date', // TAMBAHAN TANGGAL
            'time' => 'required|date_format:H:i',
            'location' => 'required|string|max:255',
            'description' => 'nullable|string',
            'status' => 'required|in:Menunggu,Berlangsung,Selesai,Gagal',
        ]);

        // Cek Wilayah
        if (!$isSuperAdmin && !empty($leaderKomselIds) && !in_array($validated['komsel_id'], $leaderKomselIds)) {
            return redirect()->route('jadwal')->with('error', 'Anda tidak berwenang membuat jadwal untuk komsel ini.');
        }

        $schedule = Schedule::create($validated);
        
        // Broadcast Real-time
        $this->broadcastJadwalToKomsel($schedule);

        return redirect()->route('jadwal')->with('success', 'Jadwal berhasil ditambahkan dan notifikasi WA dikirim!');
    }

    /**
     * Update Jadwal
     */
    public function updateJadwal(Request $request, Schedule $schedule)
    {
        /** @var User $user */
        $user = Auth::user();
        $isSuperAdmin = $request->session()->get('is_super_admin', false);
        $leaderKomselIds = $request->session()->get('user_komsel_ids', []);
        
        // HENOCH FIX: Gunakan helper method dari model User
        $isManager = $isSuperAdmin || $user->isLeaderKomsel() || $user->isPartner() || $user->isOTR();

        if (!$isManager || (!$isSuperAdmin && !in_array($schedule->komsel_id, $leaderKomselIds))) {
             return redirect()->route('jadwal')->with('error', 'Anda tidak berwenang mengubah jadwal ini.');
        }

        $validated = $request->validate([
            'komsel_id'   => 'required|integer', 
            'day_of_week' => 'required|string|max:255',
            'tanggal'     => 'required|date', // TAMBAHAN TANGGAL
            'time'        => 'required', 
            'location'    => 'required|string|max:255',
            'description' => 'nullable|string',
            'status'      => 'required|in:Menunggu,Berlangsung,Selesai,Gagal',
        ]);

        $schedule->komsel_id   = $validated['komsel_id'];
        $schedule->day_of_week = $validated['day_of_week'];
        $schedule->tanggal     = $validated['tanggal']; // SIMPAN TANGGAL
        $schedule->time        = $validated['time'];
        $schedule->location    = $validated['location'];
        $schedule->description = $validated['description'] ?? null;
        $schedule->status      = $validated['status'];
        
        $schedule->save();

        return redirect()->route('jadwal')->with('success', 'Jadwal diperbarui!');
    }

    /**
     * Hapus Jadwal
     */
    public function destroyJadwal(Request $request, Schedule $schedule)
    {
        /** @var User $user */
        $user = Auth::user();
        $isSuperAdmin = $request->session()->get('is_super_admin', false);
        $leaderKomselIds = $request->session()->get('user_komsel_ids', []);
        
        // HENOCH FIX: Gunakan helper method dari model User
        $isManager = $isSuperAdmin || $user->isLeaderKomsel() || $user->isPartner() || $user->isOTR();

        if (!$isManager || (!$isSuperAdmin && !in_array($schedule->komsel_id, $leaderKomselIds))) {
             return redirect()->route('jadwal')->with('error', 'Anda tidak berwenang menghapus jadwal ini.');
        }

        $schedule->delete();
        return redirect()->route('jadwal')->with('success', 'Jadwal dihapus!');
    }

    // =========================================================================
    // API METHODS
    // =========================================================================

    public function getUsersForKomsel(Request $request, $komselId) 
    {
        $isSuperAdmin = $request->session()->get('is_super_admin', false);
        $leaderKomselIds = $request->session()->get('user_komsel_ids', []);

        if (!$isSuperAdmin && !empty($leaderKomselIds) && !in_array($komselId, $leaderKomselIds)) {
            return response()->json(['error' => 'Tidak diizinkan'], 403);
        }

        $admins = collect(Cache::remember(self::CACHE_KEY['leader_list'], self::CACHE_TTL, fn() => $this->apiService->getAllLeaders() ?: []));
        $jemaat = collect(Cache::remember(self::CACHE_KEY['jemaat_list'], self::CACHE_TTL, fn() => $this->apiService->getAllJemaat() ?: []));
        $allUsers = $admins->concat($jemaat);
        
        $usersInKomsel = $allUsers->filter(function ($user) use ($komselId) {
            $uKomselId = is_array($user) ? ($user['komsel_id'] ?? null) : ($user->komsel_id ?? null);
            return $uKomselId == $komselId;
        })->map(function($user) {
            $id = is_array($user) ? $user['id'] : $user->id;
            $nama = is_array($user) ? ($user['nama'] ?? $user['name']) : ($user->nama ?? $user->name);
            return ['id' => $id, 'nama' => $nama];
        })->sortBy('nama')->values(); 

        // --- TAMBAHAN: AMBIL DAFTAR TAMU UNIK (Autocomplete) ---
        // Kita ambil Nama & Phone yang pernah ada di database lokal kita
        $guestSuggestions = GuestAttendance::select('name', 'phone')
            ->whereNotNull('name')
            ->groupBy('name', 'phone')
            ->get()
            ->map(function($g) {
                return [
                    'nama' => $g->name,
                    'phone' => $g->phone ?? ''
                ];
            });

        return response()->json([
            'users' => $usersInKomsel,
            'guests_history' => $guestSuggestions // Kirim data tamu buat autocomplete
        ]);
    }

    public function getAttendance(Request $request, Schedule $schedule)
    {
        $isSuperAdmin = $request->session()->get('is_super_admin', false);
        $leaderKomselIds = $request->session()->get('user_komsel_ids', []);

        if (!$isSuperAdmin && !empty($leaderKomselIds) && !in_array($schedule->komsel_id, $leaderKomselIds)) {
            return response()->json(['error' => 'Tidak diizinkan'], 403);
        }

        $jemaatList = collect(Cache::remember(self::CACHE_KEY['jemaat_map'], self::CACHE_TTL, fn() => collect($this->apiService->getAllJemaat())->filter()->keyBy('id')->all()));
        $adminList = collect(Cache::remember(self::CACHE_KEY['leader_map'], self::CACHE_TTL, fn() => collect($this->apiService->getAllLeaders())->filter()->keyBy('id')->all()));
        $allApiUsers = $adminList->union($jemaatList);

        $presentUserIds = $schedule->attendances()->pluck('user_id');
        
        // PEMBARUAN: Ambil Nama dan Nomor HP Tamu
        $guests = $schedule->guestAttendances()->select('name', 'phone')->get()->map(function($g) {
            return [
                'nama' => $g->name,
                'phone' => $g->phone ?? '-'
            ];
        });

        $present_users = [];
        foreach ($presentUserIds as $id) {
            if ($allApiUsers->has($id)) {
                $user = $allApiUsers->get($id);
                $uId = is_array($user) ? $user['id'] : $user->id;
                $uName = is_array($user) ? ($user['nama'] ?? $user['name']) : ($user->nama ?? $user->name);
                $present_users[] = ['id' => $uId, 'nama' => $uName];
            } else {
                $localUser = User::find($id);
                if($localUser) {
                    $present_users[] = ['id' => $localUser->id, 'nama' => $localUser->name];
                } else {
                    $present_users[] = ['id' => $id, 'nama' => 'ID: ' . $id];
                }
            }
        }
        
        return response()->json([
            'present_users' => $present_users, 
            'guests' => $guests // Sekarang kirim array of objects (nama & phone)
        ]);
    }

    /**
     * Store Attendance [HENOCH UPDATED: HANDLE FORMDATA & FINANCE]
     */
    public function storeAttendance(Request $request, Schedule $schedule)
    {
        $isSuperAdmin = $request->session()->get('is_super_admin', false);
        $leaderKomselIds = $request->session()->get('user_komsel_ids', []);

        if (!$isSuperAdmin && !empty($leaderKomselIds) && !in_array($schedule->komsel_id, $leaderKomselIds)) {
            return response()->json(['error' => 'Tidak diizinkan'], 403);
        }

        // Gunakan nullable karena FormData mengirim null jika kosong
        $validated = $request->validate([
            'present_users' => 'nullable|array',
            'guests' => 'nullable|array',
            'guests.*.name' => 'required|string|max:255',
            'guests.*.phone' => 'nullable|string|max:20',
            'persembahan' => 'nullable',
            'bukti_transfer' => 'nullable|image|mimes:jpeg,png,jpg|max:2048',
        ]);

        $jemaatList = collect(Cache::get(self::CACHE_KEY['jemaat_list'], []));
        $leaderList = collect(Cache::get(self::CACHE_KEY['leader_list'], []));
        $allApiUsers = $jemaatList->concat($leaderList)->map(function($item){ return (array)$item; })->keyBy('id');

        Schema::disableForeignKeyConstraints();

        try {
            DB::transaction(function () use ($schedule, $request, $allApiUsers) {
                $schedule->attendances()->delete();
                $schedule->guestAttendances()->delete();
                
                // Baca data dari request->input karena FormData format
                $presentUsersArr = $request->input('present_users', []);
                foreach ($presentUsersArr as $userId) {
                    $apiData = $allApiUsers->get($userId);
                    if ($apiData) {
                        $email = $apiData['email'] ?? ($userId . "@kairosmanado.id");
                        if (User::where('email', $email)->where('id', '!=', $userId)->exists()) {
                            $email = $userId . '_' . $email; 
                        }
                        User::updateOrCreate(
                            ['id' => $userId],
                            [
                                'name' => $apiData['nama'] ?? $apiData['name'] ?? 'User Sync',
                                'email' => $email, 
                                'password' => bcrypt('default123'),
                                'no_hp' => $apiData['no_hp'] ?? null,
                                'komsel_id' => $apiData['komsel_id'] ?? null,
                            ]
                        );
                    }
                    Attendance::create(['schedule_id' => $schedule->id, 'user_id' => $userId]);
                }

                $guestsArr = $request->input('guests', []);
                foreach ($guestsArr as $guest) {
                    GuestAttendance::create([
                        'schedule_id' => $schedule->id, 
                        'name' => $guest['name'],
                        'phone' => $guest['phone'] ?? null
                    ]);
                }

                // SIMPAN KEUANGAN
                $nominal = preg_replace('/[^0-9]/', '', $request->input('persembahan', 0));
                $schedule->persembahan = $nominal ?: 0;

                if ($request->hasFile('bukti_transfer')) {
                    if ($schedule->bukti_transfer && \Storage::disk('public')->exists($schedule->bukti_transfer)) {
                        \Storage::disk('public')->delete($schedule->bukti_transfer);
                    }
                    $schedule->bukti_transfer = $request->file('bukti_transfer')->store('bukti_persembahan', 'public');
                }

                $schedule->save();
            });

            Schema::enableForeignKeyConstraints();
            return response()->json(['message' => 'Laporan berhasil disimpan!']);

        } catch (\Exception $e) {
            Schema::enableForeignKeyConstraints();
            return response()->json(['message' => 'Gagal Simpan: ' . $e->getMessage()], 500);
        }
    }

    public function assignKomsel(Request $request, $userId) { return back()->with('error', 'Fitur belum tersedia.'); }
    
    /**
     * Kirim broadcast WhatsApp ke jemaat di komsel terkait
     * 
     * @param \App\Models\Schedule $schedule
     * @return void
     */
    
    private function broadcastJadwalToKomsel($schedule)
    {
        // 1. Ambil seluruh data jemaat dari Cache API
        $allJemaat = Cache::remember(self::CACHE_KEY['jemaat_list'], self::CACHE_TTL, fn() => $this->apiService->getAllJemaat() ?: []);

        // 2. Filter jemaat yang berada di komsel ini dan memiliki nomor HP valid
        $targetPhoneNumbers = collect($allJemaat)
            ->filter(function ($jemaat) use ($schedule) {
                $jKomselId = is_array($jemaat) ? ($jemaat['komsel_id'] ?? null) : ($jemaat->komsel_id ?? null);
                $jNoHp     = is_array($jemaat) ? ($jemaat['no_hp'] ?? null)     : ($jemaat->no_hp ?? null);
                
                // Bersihkan karakter selain angka
                $cleanHp = preg_replace('/[^0-9]/', '', (string)$jNoHp);

                // Syarat: Komsel cocok & nomor HP valid (minimal 10 digit, mengabaikan nomor dummy 0/00)
                return $jKomselId == $schedule->komsel_id && strlen($cleanHp) >= 10;
            })
            ->pluck('no_hp')
            ->unique()
            ->toArray();

        // 3. Jika ada nomor target yang valid, kirim pesan via Fonnte
        if (!empty($targetPhoneNumbers)) {
            // Format Tanggal jika tersedia
            $tanggalFormatted = $schedule->tanggal 
                ? \Carbon\Carbon::parse($schedule->tanggal)->translatedFormat('d F Y') 
                : '-';

            $pesan  = "*PENGUMUMAN JADWAL KOMSEL*\n\n";
            $pesan .= "Shalom! Berikut informasi ibadah Komsel terbaru:\n\n";
            $pesan .= "🗓 *Hari/Tgl:* " . $schedule->day_of_week . " (" . $tanggalFormatted . ")\n";
            $pesan .= "⏰ *Jam:* " . $schedule->time . " WITA\n";
            $pesan .= "📍 *Lokasi:* " . $schedule->location . "\n";
            
            if (!empty($schedule->description)) {
                $pesan .= "📝 *Catatan:* " . $schedule->description . "\n";
            }
            
            $pesan .= "\nMari hadir dan bertumbuh bersama. Tuhan Yesus Memberkati! 🙏";

            // Eksekusi Pengiriman
            FonnteService::send($targetPhoneNumbers, $pesan);
        }
    }

    /**
     * [BARU] Export PDF Daftar Anggota Komsel [FIXED LEADER SELECTION]
     */
    public function exportPdf(Request $request, $komselId)
    {
        // 1. Cari Nama Komsel
        $komsels = collect(Cache::remember(self::CACHE_KEY['komsel_list'], self::CACHE_TTL, fn() => $this->apiService->getAllKomsels() ?: []));
        $komsel = $komsels->firstWhere('id', $komselId);
        $komselName = $komsel['nama'] ?? $komsel['nama_time'] ?? 'Komsel';

        // 2. Cari Leader Komsel Ini (DENGAN PRIORITAS ROLE LEADERS, PARTNERS, OTR)
        $leaders = collect(Cache::remember(self::CACHE_KEY['leader_list'], self::CACHE_TTL, fn() => $this->apiService->getAllLeaders() ?: []));
        
        $matchedLeaders = $leaders->filter(function($l) use ($komselId) {
            $l = (array)$l;
            $ks = $l['komsels'] ?? [];
            if(is_string($ks)) $ks = json_decode($ks, true);
            return is_array($ks) && in_array((int)$komselId, array_map('intval', $ks));
        });

        // PRIORITAS: Cari yang rolenya 'Leaders', 'Partners', atau 'Orang Tua Rohani' murni
        $leaderData = $matchedLeaders->first(function($l) {
            $roles = array_map('strtolower', (array)($l['roles'] ?? []));
            return (in_array('leaders', $roles) || in_array('partners', $roles) || in_array('orang tua rohani', $roles)) && !in_array('super_admin', $roles);
        }) ?? $matchedLeaders->first(); 

        $leaderName = $leaderData ? ($leaderData['nama'] ?? $leaderData['name'] ?? '-') : '-';

        // 3. Ambil Daftar Anggota
        $jemaat = collect(Cache::remember(self::CACHE_KEY['jemaat_list'], self::CACHE_TTL, fn() => $this->apiService->getAllJemaat() ?: []));
        $members = $jemaat->where('komsel_id', $komselId)->sortBy('nama')->values();

        $data = [
            'komselName' => $komselName,
            'leaderName' => $leaderName,
            'members'    => $members,
            'date'       => now()->format('d M Y')
        ];

        $pdf = Pdf::loadView('KOMSEL.pdf', $data);
        return $pdf->download("Daftar_Anggota_{$komselName}.pdf");
    }
    
    /**
     * Update Finance Only (Persembahan & Bukti Transfer)
     */
    public function updateFinance(Request $request, Schedule $schedule)
    {
        $request->validate([
            'bukti_transfer' => 'nullable|image|mimes:jpeg,png,jpg|max:2048',
        ]);

        try {
            $nominal = preg_replace('/[^0-9]/', '', $request->persembahan);
            $schedule->persembahan = $nominal ?: 0;

            if ($request->hasFile('bukti_transfer')) {
                if ($schedule->bukti_transfer && \Storage::disk('public')->exists($schedule->bukti_transfer)) {
                    \Storage::disk('public')->delete($schedule->bukti_transfer);
                }
                $schedule->bukti_transfer = $request->file('bukti_transfer')->store('bukti_persembahan', 'public');
            }

            $schedule->save();

            return response()->json([
                'status' => 'success',
                'message' => 'Laporan keuangan berhasil diperbarui!'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage()
            ], 500);
        }
    }
    
        /**
     * Menampilkan halaman test Fonnte
     */
    public function testFonnteView()
    {
        return view('KOMSEL.testFonnte');
    }
    
    /**
     * Eksekusi pengiriman pesan uji coba ke 2 nomor
     */
    public function testFonnteSend(Request $request)
    {
        // Class/Array berisi 2 nomor tujuan uji coba (Ganti dengan nomor aktifmu)
        $targetNumbers = [
            '082154325366', // Nomor ke-1
            '085240543123'  // Nomor ke-2
        ];
    
        $pesan = "*PESAN TESTING FONNTE*\n\napakah ini jadi ato nynda.. test.. testt.. time.kairosmanado.id";
    
        // Panggil Service Fonnte
        $response = FonnteService::send($targetNumbers, $pesan);
    
        if ($response && isset($response['status']) && $response['status'] == true) {
            return back()->with('success', 'Pesan berhasil dikirim ke 2 nomor target! Response Fonnte: ' . json_encode($response));
        }
    
        return back()->with('error', 'Gagal mengirim pesan. Cek log atau response: ' . json_encode($response));
    }
}