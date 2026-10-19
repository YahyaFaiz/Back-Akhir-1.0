<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reports', function (Blueprint $table) {
            $table->id();
            $table->string('judul');
            $table->string('kategori');
            $table->string('detail_kategori')->nullable();
            $table->string('lokasi_fisik')->nullable();
            $table->decimal('lat', 10, 8)->nullable();
            $table->decimal('lng', 11, 8)->nullable();
            $table->string('email_pelapor')->nullable();
            $table->string('nama_pelapor')->nullable();
            $table->string('nim_pelapor')->nullable();
            $table->string('role_pelapor')->nullable();
            $table->integer('voting')->default(0);
            $table->string('status')->default('Menunggu'); // Menunggu, Voting, Perbaikan, Selesai, Ditolak
            $table->string('status_geofence')->nullable();
            $table->text('catatan_pelapor')->nullable();
            $table->longText('foto_url'); // Path to stored image
            $table->string('nomor_spk')->nullable();
            $table->text('catatan_teknisi')->nullable();
            $table->text('catatan_moderasi')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reports');
    }
};
