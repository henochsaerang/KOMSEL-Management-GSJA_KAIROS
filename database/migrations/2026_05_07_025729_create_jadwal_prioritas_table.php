<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('jadwal_prioritas', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('member_id'); // ID Jemaat dari API Lama
            $table->unsignedBigInteger('komsel_id'); // ID Komsel dari API Lama
            $table->unsignedBigInteger('leader_id')->nullable();
            $table->foreign('leader_id')->references('id')->on('users')->onDelete('cascade');
            $table->integer('skor_urgensi')->default(0);
            $table->string('kategori'); // Misal: Ultah, Pastoral
            $table->integer('akumulasi_aging')->default(0); // Tambahan +10 per bulan
            $table->string('status_jadwal')->default('Menunggu'); // Menunggu, Dieksekusi, Batal
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('jadwal_prioritas');
    }
};
