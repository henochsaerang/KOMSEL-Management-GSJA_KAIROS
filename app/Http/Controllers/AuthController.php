<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\OldApiService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema; // WAJIB UNTUK BYPASS PROTOCOL

class AuthController extends Controller
{
    protected $apiService;

    public function __construct(OldApiService $apiService)
    {
        $this->apiService = $apiService;
    }

    public function login()
    {
        return view('Auth.login');
    }

    public function signup()
    {
        return view('Auth.signUp');
    }

    public function register(Request $request) 
    {
        return redirect()->route('login')->with('success', 'Registrasi belum diimplementasikan.');
    }

    public function authenticate(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        // =================================================================
        // 1. MAGIC LOGIN (UNTUK TESTING LOKAL)
        // =================================================================
        $magicEmails = ['admin@local.test', 'anggota@local.test', 'kordinator@local.test'];

        if (in_array($credentials['email'], $magicEmails)) {
            
            if ($credentials['password'] !== 'password') {
                return back()->withErrors(['email' => 'Password salah untuk akun dummy.']);
            }

            // Setup Data Dummy Berdasarkan Email
            if ($credentials['email'] === 'admin@local.test') {
                // SUPER ADMIN (GEMBALA)
                $dummyData = [
                    'id' => 999,
                    'name' => 'Super Admin (Gembala)',
                    'roles' => ['super_admin'], 
                    'no_hp' => '081234567890', 
                    'komsel_id' => 1,
                    'is_coordinator' => false          
                ];
            } elseif ($credentials['email'] === 'kordinator@local.test') {
                // KOORDINATOR (3 Role Gabungan)
                $dummyData = [
                    'id' => 888,
                    'name' => 'Koordinator Pusat',
                    'roles' => ['super_admin', 'panel_user', 'Leaders'], // Kombinasi Koordinator
                    'no_hp' => '081299998888', 
                    'komsel_id' => 1,  
                    'is_coordinator' => true // Flag eksplisit        
                ];
            } elseif ($credentials['email'] === 'anggota@local.test') {
                // ANGGOTA BIASA
                $dummyData = [
                    'id' => 1000,
                    'name' => 'Anggota Biasa',
                    'roles' => [], 
                    'no_hp' => '089876543210', 
                    'komsel_id' => 5,
                    'is_coordinator' => false          
                ];
            }

            // HENOCH PROTOCOL: Bypass constraints sebelum sinkronisasi
            Schema::disableForeignKeyConstraints();

            // Simpan User ke DB Lokal - Menggunakan ID sebagai primary sesuai protokol
            $user = User::updateOrCreate(
                ['id' => $dummyData['id']], 
                [
                    'name' => $dummyData['name'],
                    'email' => $credentials['email'],
                    'password' => Hash::make($credentials['password']),
                    'roles' => $dummyData['roles'],
                    'no_hp' => $dummyData['no_hp'],       
                    'komsel_id' => $dummyData['komsel_id'],
                    'is_coordinator' => $dummyData['is_coordinator']
                ]
            );

            Schema::enableForeignKeyConstraints();

            Auth::login($user, $request->filled('remember'));
            $request->session()->regenerate();

            // Setup Session (Penting untuk Logic Dashboard)
            if (in_array('super_admin', $dummyData['roles'])) {
                $allKomsels = collect(Cache::remember('api_komsel_list_std_v2', 300, function () {
                     return $this->apiService->getAllKomsels() ?: [];
                }));
                $komselIds = $allKomsels->isEmpty() ? [1] : $allKomsels->pluck('id')->toArray();
                
                $request->session()->put('user_komsel_ids', $komselIds);
                $request->session()->put('is_super_admin', true);
            } else {
                $request->session()->put('user_komsel_ids', [$dummyData['komsel_id']]); 
                $request->session()->put('is_super_admin', false);
            }
            
            $request->session()->put('user_roles', $dummyData['roles']);

            return redirect()->intended(route('dashboard'));
        }

        // =================================================================
        // 2. REAL API LOGIN (PRODUKSI)
        // =================================================================
        
        if ($credentials['email'] === 'email@email.com') {
            return back()->withErrors(['email' => 'Akun ini belum memiliki email valid untuk login.']);
        }

        // A. Login ke API Lama
        $apiLoginData = $this->apiService->login($credentials['email'], $credentials['password']);

        if (!$apiLoginData || !isset($apiLoginData['user'])) {
            return back()->withErrors([
                'email' => 'Email atau Password yang diberikan tidak cocok.',
            ])->onlyInput('email');
        }

        $apiUser = $apiLoginData['user'];
        $apiUserId = $apiUser['id'];
        $userName = $apiUser['name'] ?? $apiUser['nama'] ?? 'User Tanpa Nama';

        // B. Cari Data Detail (No HP & Komsel) dari Cache API
        $userNoHp = null;
        $userKomselId = null;
        $finalRoles = $apiUser['roles'] ?? []; 
        $finalKomsels = []; 

        // 1. Cek di Data LEADER (Utama)
        $allLeaders = Cache::remember('api_leader_list_v2', 300, function () {
            return $this->apiService->getAllLeaders();
        });

        $leaderData = null;
        if ($allLeaders) {
            $leaderData = collect($allLeaders)->first(function($item) use ($credentials) {
                return strtolower($item['email'] ?? '') === strtolower($credentials['email']);
            });
        }

        if ($leaderData) {
            $finalRoles = array_unique(array_merge($finalRoles, (array)($leaderData['roles'] ?? [])));
            $userNoHp = $leaderData['no_hp'] ?? null;
            $rawKomsels = $leaderData['komsels'] ?? [];
            $finalKomsels = is_string($rawKomsels) ? json_decode($rawKomsels, true) : $rawKomsels;
        }

        // 2. MERGE OTR & PARTNER DATA: Cek di Data PELAYAN OIKOS
        // Penting karena OTR seringkali hanya memiliki komsels di list ini 
        $allPelayans = Cache::remember('api_oikos_pelayan_list_v2', 300, function () {
            return $this->apiService->getAllOikosPelayan();
        });

        if ($allPelayans) {
            $pelayanData = collect($allPelayans)->first(function($item) use ($credentials) {
                return strtolower($item['email'] ?? '') === strtolower($credentials['email']);
            });

            if ($pelayanData) {
                // Gabungkan Role
                $finalRoles = array_unique(array_merge($finalRoles, (array)($pelayanData['roles'] ?? [])));
                $userNoHp = $userNoHp ?? ($pelayanData['no_hp'] ?? null);
                
                // Gabungkan Komsel (Gunakan array_unique untuk menghindari duplikat)
                $pelayanKomsels = $pelayanData['komsels'] ?? [];
                if(is_string($pelayanKomsels)) $pelayanKomsels = json_decode($pelayanKomsels, true);
                $finalKomsels = array_unique(array_merge((array)$finalKomsels, (array)$pelayanKomsels));
            }
        }

        // 3. Fallback ke Data JEMAAT
        if (empty($finalKomsels)) {
            $allJemaat = Cache::remember('api_jemaat_list_v2', 300, function () {
                return $this->apiService->getAllJemaat();
            });
            $jemaatData = collect($allJemaat)->first(function($item) use ($credentials) {
                return strtolower($item['email'] ?? '') === strtolower($credentials['email']);
            });
            if ($jemaatData) {
                $userNoHp = $userNoHp ?? ($jemaatData['no_hp'] ?? null);
                $userKomselId = $jemaatData['komsel_id'] ?? null;
                $finalKomsels = $userKomselId ? [(int)$userKomselId] : [];
            }
        }

        if (!is_array($finalKomsels)) $finalKomsels = [];
        $isSuperAdmin = in_array('super_admin', $finalRoles);

        // HENOCH PROTOCOL: Bypass constraints & Sync Absolut via ID [cite: 21]
        Schema::disableForeignKeyConstraints();

        $user = User::updateOrCreate(
            ['id' => $apiUserId], 
            [
                'name' => $userName,
                'email' => $credentials['email'],
                'password' => Hash::make($credentials['password']),
                'roles' => $finalRoles,
                'no_hp' => $userNoHp,          
                'komsel_id' => !empty($finalKomsels) ? (int)$finalKomsels[0] : null,
            ]
        );

        Schema::enableForeignKeyConstraints();
        
        Auth::login($user, $request->filled('remember'));
        $request->session()->regenerate();

        if ($isSuperAdmin) {
            $allKomselsData = collect(Cache::remember('api_komsel_list_std_v2', 300, function () {
                return $this->apiService->getAllKomsels() ?: [];
            }));
            $finalKomsels = $allKomselsData->pluck('id')->toArray();
        }

        // Simpan data komsels ke session sebagai integer absolut
        $request->session()->put('user_komsel_ids', array_map('intval', (array)$finalKomsels));
        $request->session()->put('user_roles', $finalRoles);
        $request->session()->put('is_super_admin', $isSuperAdmin);

        return redirect()->intended(route('dashboard'));
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect(route('login'));
    }
}