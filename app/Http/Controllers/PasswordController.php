<?php

namespace App\Http\Controllers;

use App\Models\Password;
use App\Support\PinLock;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Contracts\Encryption\DecryptException; // [WAJIB ADA]
use Illuminate\Validation\Rule;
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

    public function index(Request $request) {
        $query = Password::with('person')->where('user_id', auth()->id());

        // 0. Pemilik: 'me' (bawaan), 'all', atau id orang
        $people = $request->user()->people()->withCount('passwords')->orderBy('id')->get();
        $person = (string) $request->string('person', 'me');
        $currentPerson = $people->firstWhere('id', (int) $person);
        if (! $currentPerson && $person !== 'all') {
            $person = 'me';
        }
        if ($person !== 'all') {
            $query->where('person_id', $currentPerson?->id);
        }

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
            return view('partials.password-list', compact('passwords', 'people', 'person', 'currentPerson'))->render();
        }

        $mineCount = $request->user()->passwords()->whereNull('person_id')->count();

        return view('dashboard', compact('passwords', 'people', 'person', 'currentPerson', 'mineCount'));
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