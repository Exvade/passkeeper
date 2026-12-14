<?php

namespace App\Http\Controllers;

use App\Support\PinLock;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class AccountController extends Controller
{
    public function showDeleteForm()
    {
        return view('auth.account-delete');
    }

    /**
     * Hapus akun beserta semua isi brankas secara permanen.
     */
    public function destroy(Request $request)
    {
        $request->validate([
            'confirmation' => ['required', 'in:HAPUS'],
            'pin' => ['required', 'string'],
        ], [
            'confirmation.*' => 'Ketik HAPUS dengan huruf besar.',
            'pin.required' => 'PIN wajib diisi.',
        ]);

        $user = $request->user();
        PinLock::check($user, $request->input('pin'));

        DB::transaction(function () use ($user) {
            $user->passwords()->delete();
            $user->people()->delete();
            $user->socialAccounts()->delete();

            if (config('session.driver') === 'database') {
                DB::connection(config('session.connection'))
                    ->table(config('session.table'))
                    ->where('user_id', $user->id)
                    ->delete();
            }

            $user->delete();
        });

        Auth::guard('web')->forgetUser();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('success', 'Akun dan semua data Anda sudah dihapus.');
    }
}
