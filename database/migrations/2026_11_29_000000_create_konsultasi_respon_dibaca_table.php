<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Penanda "notifikasi respon konsultasi sudah dibaca" per pengguna.
     *
     * Sebelumnya status ini hanya disimpan di session sehingga hilang saat
     * logout/kedaluwarsa dan tidak terbawa ke perangkat lain.
     */
    public function up(): void
    {
        Schema::create('konsultasi_respon_dibaca', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('konsultasi_id')->constrained('konsultasis')->cascadeOnDelete();
            // Sidik jari respon yang sudah dilihat (status|alasan_tolak).
            $table->string('kunci', 191);
            $table->timestamp('dibaca_pada')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'konsultasi_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('konsultasi_respon_dibaca');
    }
};
