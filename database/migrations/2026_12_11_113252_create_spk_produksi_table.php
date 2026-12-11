<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('spk_produksi', function (Blueprint $table) {
            $table->id();
            $table->string('nomor_spk', 30)->unique();
            $table->foreignId('pesanan_id')->unique()->constrained('pesanan')->cascadeOnDelete();
            $table->foreignId('kepala_produksi_id')->nullable()->constrained('users')->nullOnDelete();
            $table->integer('progres_persen')->default(0);
            $table->enum('status_spk', ['antrean', 'berjalan', 'revisi_qc', 'selesai'])->default('antrean');
            $table->text('instruksi_khusus')->nullable();
            $table->timestamp('mulai_pada')->nullable();
            $table->timestamp('selesai_pada')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('spk_produksi');
    }
};