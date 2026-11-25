<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('tbl_akun') && Schema::hasTable('tbl_akun_neraca')) {
            Schema::create('tbl_akun', function (Blueprint $table) {
                $table->id();
                $table->string('kode_akun', 20)->unique();
                $table->string('nama_akun', 100);
                $table->enum('kelompok', [
                    'aktiva_lancar',
                    'aktiva_tetap',
                    'aktiva_lainnya',
                    'utang_lancar',
                    'utang_jangka_panjang',
                    'ekuitas',
                    'pendapatan',
                    'beban',
                ]);
                $table->decimal('saldo_awal', 15, 2)->default(0);
                $table->date('tanggal_saldo_awal')->nullable();
                $table->timestamps();
            });

            foreach (DB::table('tbl_akun_neraca')->get() as $account) {
                DB::table('tbl_akun')->insert([
                    'id' => $account->id,
                    'kode_akun' => $account->kode_akun,
                    'nama_akun' => $account->nama_akun,
                    'kelompok' => $account->kategori,
                    'saldo_awal' => $account->saldo_awal ?? 0,
                    'tanggal_saldo_awal' => $account->tanggal_saldo_awal ?? null,
                    'created_at' => $account->created_at,
                    'updated_at' => $account->updated_at,
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('tbl_akun');
    }
};
