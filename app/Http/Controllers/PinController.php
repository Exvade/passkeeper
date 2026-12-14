<?php

namespace App\Http\Controllers;

use App\Support\PinLock;
use Illuminate\Http\Request;

class PinController extends Controller
{
    private const NEW_PIN_RULES = ['required', 'string', 'regex:/\A[0-9]{6}\z/', 'confirmed'];

    private const MESSAGES = [
        'pin.required' => 'PIN wajib diisi.',
        'pin.regex' => 'PIN harus 6 digit angka.',
        'pin.confirmed' => 'Konfirmasi PIN tidak sama.',
        'current_pin.required' => 'PIN lama wajib diisi.',
    ];

    // Layar kunci
    public function showVerifyForm(Request $request)
    {
        if (! $request->user()->pin) {
            return redirect()->route('pin.setup');
        }

        return view('auth.pin-verify');
    }

    public function verify(Request $request)
    {
        $request->validate(['pin' => ['required', 'string']], self::MESSAGES);

        PinLock::check($request->user(), $request->input('pin'));
        PinLock::unlock($request, $request->user());

        return redirect()->route('dashboard');
    }

    // Tombol "Kunci" dan kunci otomatis
    public function lock(Request $request)
    {
        PinLock::lock($request);

        return redirect()->route('pin.verify');
    }

    // Dipanggil dashboard selama user masih aktif (waktu dicatat oleh middleware)
    public function keepAlive()
    {
        return response()->noContent();
    }

    // Buat PIN pertama kali. Kalau PIN sudah ada, jalurnya lewat ganti/lupa PIN.
    public function showSetupForm(Request $request)
    {
        if ($request->user()->pin) {
            return redirect()->route('pin.verify');
        }

        return view('auth.pin-setup');
    }

    public function setup(Request $request)
    {
        if ($request->user()->pin) {
            return redirect()->route('pin.verify');
        }

        $request->validate(['pin' => self::NEW_PIN_RULES], self::MESSAGES);
        PinLock::setPin($request, $request->user(), $request->input('pin'));

        return redirect()->route('dashboard')->with('success', 'PIN Keamanan berhasil dibuat!');
    }

    // Ganti PIN (brankas sudah terbuka, tetap minta PIN lama)
    public function showChangeForm()
    {
        return view('auth.pin-change');
    }

    public function change(Request $request)
    {
        $request->validate([
            'current_pin' => ['required', 'string'],
            'pin' => self::NEW_PIN_RULES,
        ], self::MESSAGES);

        PinLock::check($request->user(), $request->input('current_pin'), 'current_pin');
        PinLock::setPin($request, $request->user(), $request->input('pin'));

        return redirect()->route('dashboard')->with('success', 'PIN berhasil diganti.');
    }

    // Lupa PIN: hanya bisa dibuka setelah login Google ulang (lihat SocialAuthController)
    public function showResetForm(Request $request)
    {
        if (! $this->mayReset($request)) {
            return $this->resetExpired();
        }

        return view('auth.pin-reset');
    }

    public function reset(Request $request)
    {
        if (! $this->mayReset($request)) {
            return $this->resetExpired();
        }

        $request->validate(['pin' => self::NEW_PIN_RULES], self::MESSAGES);
        PinLock::setPin($request, $request->user(), $request->input('pin'));

        return redirect()->route('dashboard')->with('success', 'PIN baru berhasil dibuat.');
    }

    private function mayReset(Request $request): bool
    {
        return $request->session()->get('pin_reset_until', 0) > now()->timestamp;
    }

    private function resetExpired()
    {
        return redirect()->route('pin.verify')
            ->withErrors(['pin' => 'Waktu reset habis. Silakan ulangi Lupa PIN.']);
    }
}
