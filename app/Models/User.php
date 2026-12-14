<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name', 'email', 'password', 'pin', // Tambah 'pin'
        // 'google_id', <--- HAPUS INI DARI FILLABLE (Kita ganti pakau tabel baru)
    ];

// Relasi ke Social Accounts


    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'pin',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    // Relasi: User punya banyak password
    public function passwords()
    {
        return $this->hasMany(Password::class);
    }
    // Orang lain yang password-nya dititipkan di akun ini
    public function people()
    {
        return $this->hasMany(Person::class);
    }
    public function socialAccounts()
    {
        return $this->hasMany(SocialAccount::class);
    }
}