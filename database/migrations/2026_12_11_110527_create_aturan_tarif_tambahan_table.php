<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('aturan_tarif_tambahan', function (Blueprint $table) {
            $table->id();
            $table->string('nama_aturan', 100);
            $table->enum('tipe_aturan', ['melebihi_batas', 'pilihan_opsional']);
            $table->integer('batas_gratis')->default(0);
            $table->decimal('tarif_per_pcs', 12, 2);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('aturan_tarif_tambahan');
    }
};