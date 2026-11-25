<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tbl_akun_neraca', function (Blueprint $table) {
            $table->id();
            $table->enum('kategori', [
                'aktiva_lancar',
                'aktiva_tetap',
                'aktiva_lainnya',
                'utang_lancar',
                'utang_jangka_panjang',
                'ekuitas',
            ]);
            $table->string('nama_akun', 100);
            $table->decimal('saldo', 15, 2)->default(0);
            $table->date('periode');
            $table->timestamps();

            $table->unique(['kategori', 'nama_akun', 'periode'], 'neraca_account_period_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tbl_akun_neraca');
    }
};
