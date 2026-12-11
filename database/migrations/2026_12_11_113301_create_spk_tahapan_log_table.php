<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('spk_tahapan_log', function (Blueprint $table) {
            $table->id();
            $table->foreignId('spk_id')->constrained('spk_produksi')->cascadeOnDelete();
            $table->foreignId('tahapan_id')->constrained('master_tahapan_produksi')->restrictOnDelete();
            $table->foreignId('operator_id')->nullable()->constrained('users')->nullOnDelete();
            $table->enum('status', ['belum', 'proses', 'selesai', 'kendala'])->default('belum');
            $table->string('foto_bukti')->nullable();
            $table->text('catatan_operator')->nullable();
            $table->timestamp('waktu_mulai')->nullable();
            $table->timestamp('waktu_selesai')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('spk_tahapan_log');
    }
};