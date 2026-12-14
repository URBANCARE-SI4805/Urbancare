<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('konten_edukasi', function (Blueprint $table) {
            $table->id('id_edukasi');
            $table->foreignId('id_penulis')->constrained('users', 'id_user')->restrictOnDelete();
            $table->string('judul', 180);
            $table->string('slug', 200)->unique();
            $table->string('kategori', 80);
            $table->string('ringkasan', 300)->nullable();
            $table->text('isi');
            $table->string('gambar_path')->nullable();
            $table->boolean('is_terbit')->default(true);
            $table->timestamp('diterbitkan_pada')->nullable();
            $table->timestamps();

            $table->index(['is_terbit', 'kategori']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('konten_edukasi');
    }
};
