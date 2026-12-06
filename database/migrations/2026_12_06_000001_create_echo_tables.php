<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Echo: bingkai foto (twibbon) di halaman publik.
 * - echo_campaigns : bingkai yang dikelola admin (ukuran/rasio dipilih per campaign).
 * - echo_hasil     : foto hasil pengunjung, disimpan sementara (24 jam) untuk tautan berbagi lalu dihapus otomatis.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('echo_campaigns', function (Blueprint $table) {
            $table->id();
            $table->string('judul');
            $table->string('slug')->unique();
            $table->text('deskripsi')->nullable();
            $table->text('caption')->nullable();          // teks siap salin + tagar untuk dibagikan
            $table->string('rasio', 5)->default('1:1');   // 1:1 | 4:5 | 9:16
            $table->string('bingkai');                    // PNG transparan, dinormalkan ke lebar 1080 px
            $table->dateTime('mulai')->nullable();
            $table->dateTime('selesai')->nullable();
            $table->boolean('is_aktif')->default(true);
            $table->timestamps();
        });

        Schema::create('echo_hasil', function (Blueprint $table) {
            $table->id();
            $table->foreignId('echo_campaign_id')->constrained('echo_campaigns')->cascadeOnDelete();
            $table->string('kode', 32)->unique();
            $table->string('gambar');
            $table->string('gambar_og')->nullable();
            $table->timestamp('kedaluwarsa_at')->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('echo_hasil');
        Schema::dropIfExists('echo_campaigns');
    }
};
