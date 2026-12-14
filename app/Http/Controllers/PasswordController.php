<?php

namespace App\Http\Controllers;

use App\Models\Password;
use App\Support\PinLock;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Contracts\Encryption\DecryptException; // [WAJIB ADA]
use Illuminate\Validation\Rule;

class PasswordController extends Controller
{
    private function validated(Request $request, bool $passwordRequired): array
    {
        $data = $request->validate([
            'site_name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:255'],
            'site_url' => ['nullable', 'url:http,https', 'max:255'],
            'category' => ['required', 'string', 'max:255'],
            'person_id' => ['sometimes', ...$this->personRules($request)],
            'password' => [$passwordRequired ? 'required' : 'nullable', 'string', 'max:5000'],
        ], [
            'required' => 'Kolom :attribute wajib diisi.',
            'max' => 'Kolom :attribute terlalu panjang.',
            'person_id.*' => 'Pemilik tidak ditemukan.',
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

    private function personRules(Request $request): array
    {
        return ['nullable', 'integer', Rule::exists('people', 'id')->where('user_id', $request->user()->id)];
    }

    // Semua baris dikirim sekaligus (tanpa password), lalu disaring di browser.
    // Jadi pindah tab, kategori, dan mencari tidak perlu request baru.
    public function index(Request $request) {
        $user = $request->user();

        $passwords = $user->passwords()
            ->select(['id', 'person_id', 'site_name', 'username', 'site_url', 'category', 'is_favorite'])
            ->get()
            ->sortBy([
                ['is_favorite', 'desc'],
                fn ($a, $b) => strnatcasecmp($a->site_name, $b->site_name),
            ]);

        $people = $user->people()->orderBy('id')->get();
        $names = ['me' => 'Saya'] + $people->pluck('name', 'id')->all();
        $counts = $passwords->countBy(fn ($p) => $p->person_id ?? 'me');

        $owners = [];
        foreach ($names as $key => $name) {
            $owners[] = ['key' => (string) $key, 'name' => $name, 'count' => $counts[$key] ?? 0];
        }
        if ($people->isNotEmpty()) {
            $owners[] = ['key' => 'all', 'name' => 'Semua', 'count' => $passwords->count()];
        }

        // Tab awal dari URL; nilai yang tidak dikenal kembali ke bawaan
        $person = (string) $request->string('person');
        $person = in_array($person, array_column($owners, 'key'), true) ? $person : 'me';
        $category = (string) $request->string('category');
        $category = in_array($category, Password::CATEGORIES, true) ? $category : 'Semua';

        $accounts = $user->socialAccounts;

        return view('dashboard', compact('passwords', 'people', 'names', 'owners', 'person', 'category', 'accounts'));
    }

    public function store(Request $request) {
        $password = $request->user()->passwords()->create($this->validated($request, true));

        // Buka tab pemiliknya, supaya data yang baru disimpan langsung terlihat
        return redirect()->route('dashboard', ['person' => $password->person_id ?? 'me'])->with('success', 'Data tersimpan!');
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

    // Pindahkan beberapa password sekaligus ke pemilik lain
    public function move(Request $request)
    {
        $data = $request->validate([
            'ids' => ['required', 'array'],
            'ids.*' => ['integer'],
            'person_id' => ['present', ...$this->personRules($request)],
        ], [
            'ids.*' => 'Pilih password yang mau dipindahkan.',
            'person_id.*' => 'Pemilik tidak ditemukan.',
        ]);

        $personId = $data['person_id'] ?? null;
        $count = $request->user()->passwords()->whereIn('id', $data['ids'])->update(['person_id' => $personId]);
        $name = $personId ? $request->user()->people()->findOrFail($personId)->name : 'Saya';

        return redirect()->route('dashboard', ['person' => $personId ?? 'me'])
            ->with('success', "{$count} password dipindahkan ke {$name}.");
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
        PinLock::check($request->user(), (string) $request->string('pin'));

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

            fputcsv($file, ['Kategori', 'Aplikasi', 'Username', 'Password', 'URL', 'Pemilik'], $delimiter, '"', '');

            $passwords = Password::with('person')->where('user_id', auth()->id())->get();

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
                    $row->person?->name ?? 'Saya',
                ], $delimiter, '"', '');
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }
}