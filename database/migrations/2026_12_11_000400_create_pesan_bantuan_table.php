<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pesan_bantuan', function (Blueprint $table) {
            $table->id('id_pesan');
            $table->foreignId('id_percakapan')->constrained('percakapan_bantuan', 'id_percakapan')->cascadeOnDelete();
            $table->foreignId('id_pengirim')->constrained('users', 'id_user')->restrictOnDelete();
            $table->text('isi_pesan');
            $table->boolean('is_dibaca')->default(false);
            $table->timestamps();

            $table->index(['id_percakapan', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pesan_bantuan');
    }
};
