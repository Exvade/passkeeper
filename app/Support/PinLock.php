<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

/**
 * Satu-satunya tempat untuk mengecek PIN dan status brankas (terkunci/terbuka).
 */
class PinLock
{
    public const MAX_ATTEMPTS = 5;

    public const LOCK_SECONDS = 15 * 60;

    /** Brankas terkunci sendiri setelah tidak dipakai selama ini. */
    public const IDLE_SECONDS = 10 * 60;

    /** Batas waktu menyelesaikan reset PIN setelah login Google ulang. */
    public const RESET_SECONDS = 10 * 60;

    /**
     * Cek PIN. Semua form yang meminta PIN berbagi batas percobaan yang sama.
     *
     * @throws ValidationException
     */
    public static function check(User $user, string $pin, string $field = 'pin'): void
    {
        $key = self::key($user);

        if (RateLimiter::tooManyAttempts($key, self::MAX_ATTEMPTS)) {
            $minutes = (int) ceil(RateLimiter::availableIn($key) / 60);

            throw ValidationException::withMessages([
                $field => "Terlalu banyak percobaan. Coba lagi {$minutes} menit lagi.",
            ]);
        }

        // Dihitung sebelum dicek, supaya request paralel tidak lolos dari batas.
        RateLimiter::hit($key, self::LOCK_SECONDS);

        if (! $user->pin || ! Hash::check($pin, $user->pin)) {
            throw ValidationException::withMessages([$field => 'PIN salah! Coba lagi.']);
        }

        RateLimiter::clear($key);
    }

    public static function setPin(Request $request, User $user, string $pin): void
    {
        $user->update(['pin' => Hash::make($pin)]);
        RateLimiter::clear(self::key($user));
        self::unlock($request, $user);
    }

    public static function unlock(Request $request, User $user): void
    {
        $request->session()->regenerate();
        $request->session()->forget(['google_intent', 'pin_reset_until']);
        $request->session()->put('pin_verified', self::fingerprint($user));
        self::touch($request);
    }

    public static function lock(Request $request): void
    {
        $request->session()->forget(['pin_verified', 'pin_last_active']);
    }

    /** Catat bahwa brankas baru saja dipakai. */
    public static function touch(Request $request): void
    {
        $request->session()->put('pin_last_active', now()->timestamp);
    }

    /**
     * Status terikat ke PIN saat ini, jadi mengganti PIN otomatis mengunci
     * sesi di perangkat lain.
     */
    public static function isUnlocked(Request $request, User $user): bool
    {
        $lastActive = (int) $request->session()->get('pin_last_active', 0);

        if (now()->timestamp - $lastActive >= self::IDLE_SECONDS) {
            return false;
        }

        $value = $request->session()->get('pin_verified');

        return $user->pin && is_string($value) && hash_equals(self::fingerprint($user), $value);
    }

    private static function fingerprint(User $user): string
    {
        return hash('sha256', $user->id.'|'.$user->pin);
    }

    private static function key(User $user): string
    {
        return 'pin-attempts:'.$user->id;
    }
}
