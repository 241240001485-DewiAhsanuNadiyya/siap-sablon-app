<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('master_tahapan_produksi', function (Blueprint $table) {
            $table->id();
            $table->integer('urutan');
            $table->string('nama_tahapan', 80);
            $table->integer('bobot_persen');
            $table->boolean('berlaku_maklun')->default(true);
            $table->string('status_publik_label', 80);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('master_tahapan_produksi');
    }
};