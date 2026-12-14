<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Orang lain yang password-nya disimpan di akun user.
 */
class Person extends Model
{
    protected $fillable = ['name'];

    public function passwords()
    {
        return $this->hasMany(Password::class);
    }
}
