<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('riwayat_laporan', function (Blueprint $table) {
            $table->id('id_riwayat');
            $table->foreignId('id_laporan')->constrained('laporan', 'id_laporan')->cascadeOnDelete();
            $table->foreignId('id_user')->constrained('users', 'id_user')->restrictOnDelete();
            $table->foreignId('id_status')->constrained('status_laporan', 'id_status')->restrictOnDelete();
            $table->text('catatan')->nullable();
            $table->timestamps();

            $table->index(['id_laporan', 'created_at']);
            $table->index(['id_status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('riwayat_laporan');
    }
};
