<?php

namespace App\Http\Controllers;

use App\Models\Kunjungan;
use App\Models\User;
use App\Services\OldApiService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Carbon\Carbon;

class KunjunganController extends Controller
{
    protected $apiService;

    const CACHE_KEY_JEMAAT = 'api_jemaat_map_by_id_v2';
    const CACHE_KEY_LEADERS = 'api_leader_map_by_id_v2';
    const CACHE_TTL = 3600;

    public function __construct(OldApiService $apiService)
    {
        $this->apiService = $apiService;
    }

    // --- HELPER PERMISSIONS ---
   /**
     * Helper Permissions: Mendefinisikan Hirarki Akses
     * Sesuai Henoch Protocol: Membatasi Otoritas Global vs Otoritas Lapangan
     */
    private function getPermissions($user) {
        $roles = $user->roles ?? [];
        
        // 1. Cek Super Admin (Otoritas Tertinggi)
        $isSuperAdmin = in_array('super_admin', $roles);
        
        // 2. Cek Koordinator (Manajemen Pusat)
        // Logika: Flag koordinat murni atau Super Admin dengan role tambahan
        $isCoordinator = ($user->is_coordinator == 1) || ($isSuperAdmin && count($roles) > 1);
        
        // 3. Cek Pelayan Lapangan (Otoritas Terbatas Wilayah)
        // Termasuk Leader, Partner, dan Orang Tua Rohani (OTR)
        $isPelayan = in_array('Leaders', $roles) || 
                     in_array('Partners', $roles) || 
                     in_array('Orang Tua Rohani', $roles);

        /**
         * [FIX LOGIC] canManagePelayan:
         * HANYA Super Admin dan Koordinator yang boleh memegang status "Global Manager".
         * OTR, Leader, dan Partner (isPelayan) dicabut dari sini agar query Index 
         * mereka terpaksa melewati filter wilayah (tidak los).
         */
        $canManagePelayan = $isSuperAdmin || $isCoordinator;
        
        return compact('isSuperAdmin', 'isCoordinator', 'canManagePelayan', 'isPelayan');
    }
    
    public function index(Request $request)
    {
        $user = Auth::user();
        $perms = $this->getPermissions($user);

        $query = Kunjungan::with('pic')->orderBy('tanggal', 'desc');

        if (!$perms['canManagePelayan']) {
            $query->where('pic_id', $user->id);
        }
        
        $kunjungans = $query->get();

        $jemaatMap = collect(Cache::remember(self::CACHE_KEY_JEMAAT, self::CACHE_TTL, function () {
            $data = $this->apiService->getAllJemaat(); 
            return $data ? collect($data)->filter()->keyBy('id') : collect();
        }));

        $transformedKunjungans = $kunjungans->map(function ($item) use ($jemaatMap) {
            $memberData = $jemaatMap->get($item->member_id);
            $realName = is_array($memberData) ? ($memberData['nama'] ?? null) : ($memberData->nama ?? null);
            
            return [
                'id' => $item->id,
                'tanggal' => $item->tanggal,
                'nama_anggota' => $realName ?? $item->nama_anggota_snapshot ?? "Jemaat ID: {$item->member_id}",
                'jenis_kunjungan' => $item->jenis_kunjungan,
                'status' => $item->status,
                'catatan' => $item->catatan,
                'photo_path' => $item->photo_path,
                'pic' => $item->pic ? $item->pic->name : 'Unknown',
                'pic_id' => $item->pic_id
            ];
        });

        // --- [PENAMBAHAN QUERY REKOMENDASI PRIORITAS] ---
        $rekomendasiList = \App\Models\JadwalPrioritas::where('leader_id', $user->id)
            ->where('status_jadwal', 'Direkomendasikan')
            ->orderByDesc('skor_urgensi')
            ->get();

        $transformedRekomendasi = $rekomendasiList->map(function ($item) use ($jemaatMap) {
            $memberData = $jemaatMap->get($item->member_id);
            $realName = is_array($memberData) ? ($memberData['nama'] ?? null) : ($memberData->nama ?? null);
            
            return [
                'id' => $item->id,
                'member_id' => $item->member_id,
                'nama_anggota' => $realName ?? "Jemaat ID: {$item->member_id}",
                'skor_urgensi' => $item->skor_urgensi,
                'kategori' => $item->kategori,
                'akumulasi_aging' => $item->akumulasi_aging
            ];
        });
        // ------------------------------------------------

        return view('kunjungan.index', [
            'title' => 'Data Kunjungan',
            'kunjungans' => $transformedKunjungans,
            'rekomendasi' => $transformedRekomendasi, // Kirim ke view
            'canApprove' => $perms['canManagePelayan']
        ]);
    }

/**
     * Menampilkan formulir catat kunjungan baru.
     * FIX: Fallback ID Komsel untuk Partners & OTR agar daftar anggota muncul.
     */
    public function create(Request $request)
    {
        $user = Auth::user();
        $perms = $this->getPermissions($user);
        
        // 1. Ambil ID Komsel Pelayan (Prioritas Session, Fallback ke Profil User)
        // Ini krusial agar Partners/OTR tidak mendapati daftar anggota kosong
        $leaderKomselIds = $request->session()->get('user_komsel_ids', []);
        if (empty($leaderKomselIds) && $user->komsel_id) {
            $leaderKomselIds = [$user->komsel_id];
        }

        // 2. Ambil Data Anggota dari API (Cache)
        $jemaatMap = collect(Cache::remember(self::CACHE_KEY_JEMAAT, self::CACHE_TTL, function () {
            $data = $this->apiService->getAllJemaat(); 
            return $data ? collect($data)->filter()->keyBy('id') : collect();
        }));

        // 3. Filter Anggota berdasarkan Wilayah Pelayanan
        $myMembers = $jemaatMap->filter(function ($jemaat) use ($leaderKomselIds, $perms) {
            // Jika Super Admin atau Koordinator -> Lihat SEMUA
            if ($perms['isSuperAdmin'] || $perms['isCoordinator']) return true; 

            // Jika Leader, Partner, atau OTR -> Lihat hanya yang satu Komsel
            $jKomselId = is_array($jemaat) ? ($jemaat['komsel_id'] ?? null) : ($jemaat->komsel_id ?? null);
            
            // Cek apakah ID Komsel anggota ada di dalam daftar akses pelayan
            return $jKomselId && in_array($jKomselId, $leaderKomselIds);
        })->sortBy('nama');

        // 4. Ambil Data Pelayan (Hanya untuk Admin/Koordinator menugaskan orang lain)
        $pelayans = collect();
        if ($perms['isSuperAdmin'] || $perms['isCoordinator']) {
            $pelayans = collect(Cache::remember(self::CACHE_KEY_LEADERS, self::CACHE_TTL, function () {
                $data = $this->apiService->getAllLeaders(); 
                return $data ? collect($data)->sortBy('nama')->values() : collect();
            }));
        }

        return view('kunjungan.create', [
            'title' => 'Catat Kunjungan Baru',
            'members' => $myMembers,
            'pelayans' => $pelayans,
            'canManagePelayan' => ($perms['isSuperAdmin'] || $perms['isCoordinator']), 
            'currentUser' => $user
        ]);
    }

    // ... (Method store, updateReport, confirm, destroy SAMA SEPERTI SEBELUMNYA) ...
    public function store(Request $request)
    {
        $user = Auth::user();
        $perms = $this->getPermissions($user);

        // 1. Validasi Input Dasar
        $request->validate([
            'member_id' => 'required',
            'tanggal' => 'required|date',
            'jenis_kunjungan' => 'required|string',
            'catatan' => 'nullable|string',
            'pic_id' => ($perms['isSuperAdmin'] || $perms['isCoordinator']) ? 'required' : 'nullable'
        ]);

        // 2. Tentukan PIC
        $picId = ($perms['isSuperAdmin'] || $perms['isCoordinator']) ? $request->pic_id : $user->id;

        // 3. AMBIL DATA ASLI DARI CACHE
        $jemaatMap = collect(Cache::remember(self::CACHE_KEY_JEMAAT, self::CACHE_TTL, function () {
            $data = $this->apiService->getAllJemaat(); 
            return $data ? collect($data)->filter()->keyBy('id') : collect();
        }));

        $targetJemaat = $jemaatMap->get($request->member_id);

        if (!$targetJemaat) {
            return back()->with('error', 'Data Anggota tidak ditemukan di sistem pusat.');
        }

        $realMemberName = is_array($targetJemaat) ? ($targetJemaat['nama'] ?? 'Jemaat ID '.$request->member_id) : ($targetJemaat->nama ?? 'Jemaat ID '.$request->member_id);
        $jKomselId = is_array($targetJemaat) ? ($targetJemaat['komsel_id'] ?? null) : ($targetJemaat->komsel_id ?? null);

        // 4. Validasi Wilayah
        $leaderKomselIds = $request->session()->get('user_komsel_ids', []);
        if (empty($leaderKomselIds)) $leaderKomselIds = [$user->komsel_id];

        if (!$perms['isSuperAdmin'] && !$perms['isCoordinator']) {
            if (!in_array((int)$jKomselId, array_map('intval', $leaderKomselIds))) {
                return back()->with('error', 'Akses Ditolak: Anda hanya bisa menjadwalkan kunjungan untuk anggota di wilayah komsel Anda.');
            }
        }

        // --- [PENAMBAHAN FASE 3: DETEKSI KUNJUNGAN DARURAT/MANUAL] ---
        // Cek apakah jemaat ini masuk dalam 3 list rekomendasi milik PIC ini
        $isRekomendasi = \App\Models\JadwalPrioritas::where('leader_id', $picId)
            ->where('member_id', $request->member_id)
            ->where('status_jadwal', 'Direkomendasikan')
            ->exists();
        
        $isDarurat = !$isRekomendasi; // Jika tidak ada di list, berarti inisiatif/darurat
        // ------------------------------------------------------------

        // 5. SIMPAN KE DATABASE
        Kunjungan::create([
            'pic_id' => $picId,
            'member_id' => $request->member_id,
            'nama_anggota_snapshot' => $realMemberName,
            'tanggal' => $request->tanggal,
            'jenis_kunjungan' => $request->jenis_kunjungan,
            'catatan' => $request->catatan,
            'status' => 'Terjadwal'
        ]);

        // --- [PEMANGGILAN SYNC & REFILL] ---
        $this->syncPrioritasKunjungan($picId, $leaderKomselIds, $request->member_id, $isDarurat);

        return redirect()->route('kunjungan')->with('success', 'Jadwal kunjungan untuk ' . $realMemberName . ' berhasil dibuat.');
    }


    public function updateReport(Request $request, Kunjungan $kunjungan)
    {
        $user = Auth::user();
        $perms = $this->getPermissions($user);

        if (!$perms['canManagePelayan'] && $kunjungan->pic_id !== $user->id) {
            return redirect()->route('kunjungan')->with('error', 'Anda tidak berwenang mengubah data ini.');
        }

        $request->validate([
            'catatan_hasil' => 'required|string',
            'status_akhir' => 'required|in:Selesai,Batal',
            'bukti_foto' => 'nullable|image|mimes:jpeg,png,jpg|max:3072' 
        ]);

        $data = [
            'catatan' => $request->catatan_hasil,
        ];

        if ($request->status_akhir == 'Batal') {
            $data['status'] = 'Batal';
        } else {
            $data['status'] = $perms['canManagePelayan'] ? 'Selesai' : 'Diproses';
        }

        if ($request->hasFile('bukti_foto')) {
            if ($kunjungan->photo_path) {
                Storage::disk('public')->delete($kunjungan->photo_path);
            }
            $path = $request->file('bukti_foto')->store('kunjungan_photos', 'public');
            $data['photo_path'] = $path;
        }

        $kunjungan->update($data);

        $msg = ($data['status'] == 'Diproses') ? 'Laporan dikirim dan menunggu konfirmasi Admin.' : 'Laporan kunjungan berhasil disimpan.';
        return redirect()->route('kunjungan')->with('success', $msg);
    }

    public function confirm(Kunjungan $kunjungan)
    {
        $perms = $this->getPermissions(Auth::user());

        if (!$perms['canManagePelayan']) {
            return redirect()->route('kunjungan')->with('error', 'Anda tidak memiliki wewenang konfirmasi.');
        }

        if ($kunjungan->status !== 'Diproses') {
            return back()->with('warning', 'Hanya kunjungan status "Diproses" yang bisa dikonfirmasi.');
        }

        $kunjungan->update(['status' => 'Selesai']);

        return redirect()->route('kunjungan')->with('success', 'Kunjungan berhasil di-ACC (Selesai).');
    }

    public function destroy(Request $request, Kunjungan $kunjungan)
    {
        $perms = $this->getPermissions(Auth::user());
        
        if (!$perms['canManagePelayan'] && $kunjungan->pic_id !== Auth::id()) {
            return redirect()->route('kunjungan')->with('error', 'Anda tidak berwenang menghapus data ini.');
        }

        if ($kunjungan->photo_path) {
            Storage::disk('public')->delete($kunjungan->photo_path);
        }

        $kunjungan->delete();
        return redirect()->route('kunjungan')->with('success', 'Data kunjungan berhasil dihapus.');
    }
    
    private function syncPrioritasKunjungan($leaderId, $leaderKomselIds, $memberId, $isDarurat = false)
    {
        // Update status jemaat yang sama di dashboard rekan (Leader/Partner lain)
        \App\Models\JadwalPrioritas::whereIn('komsel_id', $leaderKomselIds)
            ->where('member_id', $memberId)
            ->where('leader_id', '!=', $leaderId)
            ->where('status_jadwal', 'Direkomendasikan')
            ->update(['status_jadwal' => 'Diambil Pengurus Lain']);
    
        if ($isDarurat) {
            // FASE 3: Dynamic Load Balancing (Tarik jatah terendah)
            $terendah = \App\Models\JadwalPrioritas::where('leader_id', $leaderId)
                ->where('status_jadwal', 'Direkomendasikan')
                ->orderBy('skor_urgensi', 'asc')
                ->first();
                
            if ($terendah) {
                $terendah->update(['status_jadwal' => 'Menunggu', 'leader_id' => null]);
            }
        } else {
            // REFILL NORMAL: Genapi kuota 3 orang untuk yang sedang aktif
            $pengganti = \App\Models\JadwalPrioritas::whereIn('komsel_id', $leaderKomselIds)
                ->where('status_jadwal', 'Menunggu')
                ->whereNull('leader_id')
                ->orderByDesc('skor_urgensi')
                ->first();
    
            if ($pengganti) {
                $pengganti->update([
                    'status_jadwal' => 'Direkomendasikan',
                    'leader_id' => $leaderId
                ]);
            }
        }
    }
}