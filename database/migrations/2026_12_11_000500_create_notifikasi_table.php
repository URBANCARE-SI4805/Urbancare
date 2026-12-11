<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notifikasi', function (Blueprint $table) {
            $table->id('id_notifikasi');
            $table->foreignId('id_user')->constrained('users', 'id_user')->cascadeOnDelete();
            $table->foreignId('id_laporan')->nullable()->constrained('laporan', 'id_laporan')->cascadeOnDelete();
            $table->string('judul', 180);
            $table->text('pesan');
            $table->string('tipe', 40)->default('status_laporan');
            $table->string('url_tujuan', 255)->nullable();
            $table->boolean('is_dibaca')->default(false);
            $table->timestamp('dibaca_pada')->nullable();
            $table->timestamps();

            $table->index(['id_user', 'is_dibaca', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notifikasi');
    }
};
