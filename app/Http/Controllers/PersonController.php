<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class PersonController extends Controller
{
    public function store(Request $request)
    {
        $person = $request->user()->people()->create($this->validated($request));

        return redirect()->route('dashboard', ['person' => $person->id])
            ->with('success', "{$person->name} ditambahkan.");
    }

    public function update(Request $request, $id)
    {
        $person = $request->user()->people()->findOrFail($id);
        $person->update($this->validated($request, $person->id));

        return redirect()->route('dashboard', ['person' => $person->id])->with('success', 'Nama diperbarui.');
    }

    /**
     * Password milik orang ini tidak ikut terhapus, tapi pindah ke "Saya".
     */
    public function destroy(Request $request, $id)
    {
        $person = $request->user()->people()->findOrFail($id);

        DB::transaction(function () use ($person) {
            $person->passwords()->update(['person_id' => null]);
            $person->delete();
        });

        return redirect()->route('dashboard')
            ->with('success', "{$person->name} dihapus. Password-nya pindah ke Saya.");
    }

    private function validated(Request $request, ?int $ignoreId = null): array
    {
        return $request->validate([
            'name' => [
                'required', 'string', 'max:50', Rule::notIn(['Saya', 'Semua']),
                Rule::unique('people')->where('user_id', $request->user()->id)->ignore($ignoreId),
            ],
        ], [
            'name.required' => 'Nama wajib diisi.',
            'name.max' => 'Nama maksimal 50 huruf.',
            'name.not_in' => 'Nama itu sudah dipakai aplikasi.',
            'name.unique' => 'Nama itu sudah ada.',
        ]);
    }
}
