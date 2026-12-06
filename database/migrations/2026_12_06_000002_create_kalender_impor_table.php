<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Riwayat impor Kalender Akademik. Menyimpan acara yang dibuat/diperbarui dan cadangan nilai sebelumnya,
 * sehingga satu impor bisa dibatalkan utuh (termasuk tanggal KRS / PMB yang ikut berubah).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kalender_impor', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('sumber', 20);                 // excel | teks | poster
            $table->string('nama_berkas')->nullable();
            $table->unsignedInteger('jumlah_baru')->default(0);
            $table->unsignedInteger('jumlah_diperbarui')->default(0);
            $table->json('kegiatan_baru')->nullable();    // id acara yang dibuat
            $table->json('cadangan')->nullable();         // nilai sebelum impor: acara diperbarui, TA (KRS), gelombang PMB
            $table->timestamp('dibatalkan_at')->nullable();
            $table->foreignId('dibatalkan_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kalender_impor');
    }
};
