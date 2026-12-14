<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('percakapan_bantuan', function (Blueprint $table) {
            $table->id('id_percakapan');
            $table->foreignId('id_warga')->constrained('users', 'id_user')->cascadeOnDelete();
            $table->string('subjek', 160);
            $table->string('status', 30)->default('Terbuka');
            $table->timestamp('pesan_terakhir_pada')->nullable();
            $table->timestamps();

            $table->index(['id_warga', 'status']);
            $table->index(['status', 'pesan_terakhir_pada']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('percakapan_bantuan');
    }
};
