<?php

use App\Services\KalenderPengendali;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Periode KRS menjadi satu siklus: pengisian (tanggal_mulai–tanggal_selesai) lalu validasi & revisi sampai
 * batas_validasi (kosong = 7 hari setelah pengisian ditutup). Acara lama berjenis "validasi_krs" digabungkan
 * ke acara Periode KRS semesternya.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('kegiatan_akademik', function (Blueprint $table) {
            $table->date('batas_validasi')->nullable()->after('tanggal_selesai');
        });

        KalenderPengendali::gabungkanValidasiLama();
    }

    public function down(): void
    {
        Schema::table('kegiatan_akademik', function (Blueprint $table) {
            $table->dropColumn('batas_validasi');
        });
    }
};
