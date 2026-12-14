<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Password extends Model
{
    use HasFactory;

    public const CATEGORIES = ['Sosmed', 'Pekerjaan', 'Keuangan', 'Hiburan', 'Lainnya'];

    // Izinkan kolom ini diisi secara massal
    protected $fillable = [
        'user_id',
        'person_id',
        'site_name',
        'username',
        'site_url',
        'encrypted_password',
        'category',
        'is_favorite',
    ];

    // Jangan pernah ikut terkirim ke HTML/JSON
    protected $hidden = ['encrypted_password'];

    // Milik siapa? Kosong = milik user sendiri
    public function person()
    {
        return $this->belongsTo(Person::class);
    }

    // Relasi: Password ini milik siapa?
    public function user()
    {
        return $this->belongsTo(User::class);
    }
}