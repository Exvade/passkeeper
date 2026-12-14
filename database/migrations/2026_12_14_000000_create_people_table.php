<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Orang lain yang password-nya dititipkan di akun ini (misal: Ibu, Ayah)
        Schema::create('people', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name', 50);
            $table->timestamps();
        });

        // Kosong = milik user sendiri, jadi data lama tidak perlu diubah.
        // Kalau orangnya dihapus, password-nya kembali ke user, tidak ikut terhapus.
        Schema::table('passwords', function (Blueprint $table) {
            $table->foreignId('person_id')->nullable()->constrained('people')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('passwords', function (Blueprint $table) {
            $table->dropConstrainedForeignId('person_id');
        });
        Schema::dropIfExists('people');
    }
};
