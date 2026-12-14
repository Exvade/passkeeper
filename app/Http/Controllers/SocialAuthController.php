<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\SocialAccount;
use App\Support\PinLock;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Laravel\Socialite\Facades\Socialite;
use Exception;

class SocialAuthController extends Controller
{
    /**
     * Redirect user ke halaman login Google.
     */
    public function redirectToProvider(Request $request)
    {
        $request->session()->forget(['google_intent', 'pin_reset_until']);

        // Sudah login berarti mau menambah akun Google: brankas harus terbuka dulu
        if ($user = $request->user()) {
            if (! PinLock::isUnlocked($request, $user)) {
                return redirect()->route('pin.verify');
            }

            $request->session()->put('google_intent', 'link');
        }

        return $this->toGoogle();
    }

    /**
     * Lupa PIN: minta user memilih akun Google-nya lagi sebelum boleh membuat PIN baru.
     */
    public function redirectForPinReset(Request $request)
    {
        $request->session()->forget('pin_reset_until');
        $request->session()->put('google_intent', 'reset_pin');

        return $this->toGoogle();
    }

    private function toGoogle()
    {
        return Socialite::driver('google')->with(['prompt' => 'select_account'])->redirect();
    }

    /**
     * Handle callback dari Google (Login & Linking).
     */
    public function handleProviderCallback(Request $request)
    {
        // Sekali pakai, supaya callback tidak bisa dipakai untuk tujuan lain
        $intent = $request->session()->pull('google_intent');

        try {
            // Ambil data user dari Google
            $googleUser = Socialite::driver('google')->user();
            
            // Cari apakah Google ID ini sudah ada di database
            $existingSocialAccount = SocialAccount::where('provider_id', $googleUser->getId())
                                                  ->where('provider_name', 'google')
                                                  ->first();

            // ---------------------------------------------------------
            // SKENARIO 1: USER SUDAH LOGIN (FITUR LINKING AKUN)
            // ---------------------------------------------------------
            if (Auth::check()) {
                $currentUser = Auth::user();

                // Lupa PIN: akun Google harus salah satu yang terhubung ke user ini
                if ($intent === 'reset_pin') {
                    if (! $existingSocialAccount || $existingSocialAccount->user_id != $currentUser->id) {
                        return redirect()->route('pin.verify')
                            ->withErrors(['pin' => 'Akun Google itu tidak terhubung ke brankas ini.']);
                    }

                    $request->session()->put('pin_reset_until', now()->timestamp + PinLock::RESET_SECONDS);

                    return redirect()->route('pin.reset');
                }

                // Menambah akun: hanya kalau diminta dari Settings dan brankas terbuka
                if ($intent !== 'link' || ! PinLock::isUnlocked($request, $currentUser)) {
                    return redirect()->route('dashboard');
                }

                // Cek Konflik: Akun Google sudah ada, TAPI punya orang lain
                if ($existingSocialAccount && $existingSocialAccount->user_id != $currentUser->id) {
                    return redirect()->route('dashboard')
                        ->with('error', 'Gagal! Akun Google ini sudah terdaftar di brankas lain.');
                }

                // Cek Redudansi: Akun Google sudah ada di akun ini sendiri (User iseng klik 2x)
                if ($existingSocialAccount && $existingSocialAccount->user_id == $currentUser->id) {
                    return redirect()->route('dashboard')
                        ->with('success', 'Akun Google ini sudah terhubung sebelumnya.');
                }

                // Jika Aman: Buat Link Baru
                SocialAccount::create([
                    'user_id'       => $currentUser->id,
                    'provider_id'   => $googleUser->getId(),
                    'provider_name' => 'google',
                    'email'         => $googleUser->getEmail(), // Simpan email buat display di UI
                ]);

                return redirect()->route('dashboard')
                    ->with('success', 'Berhasil! Akun Google baru telah ditambahkan.');
            }

            // ---------------------------------------------------------
            // SKENARIO 2: USER BELUM LOGIN (LOGIN / REGISTER)
            // ---------------------------------------------------------
            
            // Jika akun Google sudah terdaftar -> Login langsung
            if ($existingSocialAccount) {
                Auth::login($existingSocialAccount->user);
                return $this->redirectAfterLogin();
            }

            // Jika belum ada Google Account, cek apakah Email-nya sudah dipakai di User biasa?
            $user = User::where('email', $googleUser->getEmail())->first();

            // Jika User belum ada sama sekali -> Register Baru
            if (!$user) {
                // Gunakan Transaction biar kalau gagal, gak ada data sampah
                DB::transaction(function () use (&$user, $googleUser) {
                    $user = User::create([
                        'name' => $googleUser->getName(),
                        'email' => $googleUser->getEmail(),
                        // Password random karena login pake sosmed
                        'password' => bcrypt(str()->random(16)), 
                    ]);
                    
                    SocialAccount::create([
                        'user_id'       => $user->id,
                        'provider_id'   => $googleUser->getId(),
                        'provider_name' => 'google',
                        'email'         => $googleUser->getEmail(),
                    ]);
                });
            } else {
                // Jika User sudah ada (daftar manual), tapi belum connect Google -> Connect-kan
                SocialAccount::create([
                    'user_id'       => $user->id,
                    'provider_id'   => $googleUser->getId(),
                    'provider_name' => 'google',
                    'email'         => $googleUser->getEmail(),
                ]);
            }

            // Login user
            Auth::login($user);

            return $this->redirectAfterLogin();

        } catch (Exception $e) {
            // Log error jika perlu: \Log::error($e->getMessage());
            if (Auth::check()) {
                return $intent === 'reset_pin'
                    ? redirect()->route('pin.verify')->withErrors(['pin' => 'Verifikasi Google gagal atau dibatalkan.'])
                    : redirect()->route('dashboard')->with('error', 'Verifikasi Google gagal atau dibatalkan.');
            }

            return redirect()->route('login')->with('error', 'Terjadi kesalahan saat autentikasi Google.');
        }
    }

    /**
     * Helper untuk redirect setelah login.
     * Cek apakah user sudah punya PIN atau belum.
     */
    private function redirectAfterLogin()
    {
        $user = Auth::user();

        // Jika user belum punya PIN, arahkan ke setup PIN
        // Pastikan kolom 'pin' ada di tabel users
        if (empty($user->pin)) {
            return redirect()->route('pin.setup');
        }

        // Jika sudah punya PIN, arahkan ke dashboard (atau verify pin)
        return redirect()->route('pin.verify');
    }
}
