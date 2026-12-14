<?php

namespace App\Http\Controllers;

use App\Models\Password;
use App\Support\PinLock;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Contracts\Encryption\DecryptException; // [WAJIB ADA]
use Illuminate\Validation\ValidationException;

class PasswordController extends Controller
{
    private function validated(Request $request, bool $passwordRequired): array
    {
        $data = $request->validate([
            'site_name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:255'],
            'site_url' => ['nullable', 'url:http,https', 'max:255'],
            'category' => ['required', 'string', 'max:255'],
            'password' => [$passwordRequired ? 'required' : 'nullable', 'string', 'max:5000'],
        ], [
            'required' => 'Kolom :attribute wajib diisi.',
            'max' => 'Kolom :attribute terlalu panjang.',
            'site_url.url' => 'URL harus diawali http:// atau https://.',
        ], [
            'site_name' => 'aplikasi',
            'site_url' => 'URL',
            'category' => 'kategori',
        ]);

        $password = $data['password'] ?? null;
        unset($data['password']);

        if ($password !== null) {
            $data['encrypted_password'] = Crypt::encryptString($password);
        }

        return $data;
    }

    public function index(Request $request) {
        $query = Password::where('user_id', auth()->id());

        // 1. Filter Pencarian
        $search = (string) $request->string('search');
        if ($search !== '') {
            $query->where(function($q) use ($search) {
                $q->where('site_name', 'like', "%{$search}%")
                  ->orWhere('username', 'like', "%{$search}%");
            });
        }

        // 2. Filter Kategori
        $category = (string) $request->string('category');
        if ($category !== '' && $category !== 'Semua') {
            $query->where('category', $category);
        }

        // 3. Sorting
        $passwords = $query->orderBy('is_favorite', 'desc')
                           ->latest()
                           ->get();
        
        // Jika request dari AJAX (Realtime Search)
        if ($request->ajax()) {
            return view('partials.password-list', compact('passwords'))->render();
        }

        return view('dashboard', compact('passwords'));
    }

    public function store(Request $request) {
        $request->user()->passwords()->create($this->validated($request, true));

        return back()->with('success', 'Data tersimpan!');
    }

    public function update(Request $request, $id) {
        $password = Password::where('user_id', auth()->id())->findOrFail($id);

        $password->update($this->validated($request, false));

        return back()->with('success', 'Data diperbarui!');
    }

    // [METHOD YANG HILANG KITA KEMBALIKAN + FITUR ANTI CRASH]
    public function decrypt($id)
    {
        $password = Password::where('user_id', auth()->id())->findOrFail($id);

        try {
            // Coba decrypt normal
            $decrypted = Crypt::decryptString($password->encrypted_password);
        } catch (DecryptException $e) {
            // Jika gagal (data rusak/dummy), tampilkan error text jangan crash 500
            $decrypted = "Error: Data tidak terenkripsi"; 
        }

        return response()->json(['raw_password' => $decrypted]);
    }

    public function toggleFavorite($id) {
        $password = Password::where('user_id', auth()->id())->findOrFail($id);
        $password->update(['is_favorite' => !$password->is_favorite]);

        return response()->json([
            'status' => 'success', 
            'is_favorite' => $password->is_favorite
        ]);
    }

    public function destroy($id) {
        Password::where('user_id', auth()->id())->findOrFail($id)->delete();
        return back()->with('success', 'Data dihapus.');
    }

    // Isi file tidak terenkripsi, jadi wajib konfirmasi PIN
    public function export(Request $request)
    {
        try {
            PinLock::check($request->user(), (string) $request->string('pin'));
        } catch (ValidationException $e) {
            return redirect()->route('dashboard')->with('error', $e->validator->errors()->first());
        }

        $fileName = 'passkeeper-backup-' . date('Y-m-d_H-i') . '.csv';
        
        $headers = [
            "Content-type"        => "text/csv",
            "Content-Disposition" => "attachment; filename=$fileName",
            "Pragma"              => "no-cache",
            "Cache-Control"       => "must-revalidate, post-check=0, pre-check=0",
            "Expires"             => "0"
        ];

        $callback = function() {
            $file = fopen('php://output', 'w');
            
            fprintf($file, chr(0xEF).chr(0xBB).chr(0xBF)); // BOM Fix
            $delimiter = ';'; 

            fputcsv($file, ['Kategori', 'Aplikasi', 'Username', 'Password', 'URL'], $delimiter, '"', '');

            $passwords = Password::where('user_id', auth()->id())->get();

            foreach ($passwords as $row) {
                // Logic decrypt aman saat export juga
                try {
                    $pass = Crypt::decryptString($row->encrypted_password);
                } catch (DecryptException $e) {
                    $pass = "CORRUPT_DATA";
                }

                fputcsv($file, [
                    $row->category,
                    $row->site_name,
                    $row->username,
                    $pass,
                    $row->site_url,
                ], $delimiter, '"', '');
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }
}