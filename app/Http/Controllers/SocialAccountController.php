<?php

namespace App\Http\Controllers;

use App\Support\PinLock;
use Illuminate\Http\Request;

class SocialAccountController extends Controller
{
    /**
     * Putuskan akun Google. Wajib konfirmasi PIN.
     */
    public function destroy(Request $request, $id)
    {
        $user = $request->user();
        $account = $user->socialAccounts()->findOrFail($id);

        PinLock::check($user, (string) $request->string('pin'));

        if ($user->socialAccounts()->count() <= 1) {
            return redirect()->route('dashboard')
                ->with('error', 'Tidak bisa menghapus! Ini adalah satu-satunya akses login Anda.');
        }

        $account->delete();

        return redirect()->route('dashboard')
            ->with('success', 'Koneksi akun Google berhasil diputuskan.');
    }
}
