<?php

namespace App\Http\Controllers;

use App\Support\PinLock;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class SocialAccountController extends Controller
{
    /**
     * Putuskan akun Google. Wajib konfirmasi PIN.
     */
    public function destroy(Request $request, $id)
    {
        $user = $request->user();
        $account = $user->socialAccounts()->findOrFail($id);

        try {
            PinLock::check($user, (string) $request->string('pin'));
        } catch (ValidationException $e) {
            return redirect()->route('dashboard')->with('error', $e->validator->errors()->first());
        }

        if ($user->socialAccounts()->count() <= 1) {
            return redirect()->route('dashboard')
                ->with('error', 'Tidak bisa menghapus! Ini adalah satu-satunya akses login Anda.');
        }

        $account->delete();

        return redirect()->route('dashboard')
            ->with('success', 'Koneksi akun Google berhasil diputuskan.');
    }
}
