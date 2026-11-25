<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('tbl_jurnal_detail');
        Schema::dropIfExists('tbl_jurnal');
        Schema::dropIfExists('tbl_saldo_neraca');
        Schema::dropIfExists('tbl_akun');
        Schema::dropIfExists('tbl_akun_neraca');
    }

    public function down(): void
    {
        if (!Schema::hasTable('tbl_akun_neraca')) {
            Schema::create('tbl_akun_neraca', function (Blueprint $table) {
                $table->id();
                $table->enum('kategori', [
                    'aktiva_lancar',
                    'aktiva_tetap',
                    'aktiva_lainnya',
                    'utang_lancar',
                    'utang_jangka_panjang',
                    'ekuitas',
                    'pendapatan',
                    'beban',
                ]);
                $table->string('nama_akun', 100);
                $table->string('kode_akun', 20)->unique('neraca_account_code_unique');
                $table->decimal('saldo_awal', 15, 2)->default(0);
                $table->date('tanggal_saldo_awal')->nullable();
                $table->timestamps();
                $table->unique(['kategori', 'nama_akun'], 'neraca_account_category_name_unique');
            });
        }

        if (!Schema::hasTable('tbl_akun')) {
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
        }

        if (!Schema::hasTable('tbl_saldo_neraca')) {
            Schema::create('tbl_saldo_neraca', function (Blueprint $table) {
                $table->id();
                $table->foreignId('akun_id')->constrained('tbl_akun_neraca')->cascadeOnDelete();
                $table->decimal('saldo', 15, 2)->default(0);
                $table->date('periode');
                $table->timestamps();
                $table->unique(['akun_id', 'periode'], 'neraca_balance_account_period_unique');
            });
        }

        if (!Schema::hasTable('tbl_jurnal')) {
            Schema::create('tbl_jurnal', function (Blueprint $table) {
                $table->id();
                $table->string('source_type', 50);
                $table->unsignedBigInteger('source_id');
                $table->timestamps();
                $table->unique(['source_type', 'source_id'], 'journal_source_unique');
            });
        }

        if (!Schema::hasTable('tbl_jurnal_detail')) {
            Schema::create('tbl_jurnal_detail', function (Blueprint $table) {
                $table->id();
                $table->foreignId('jurnal_id')->constrained('tbl_jurnal')->cascadeOnDelete();
                $table->foreignId('akun_id')->constrained('tbl_akun_neraca')->restrictOnDelete();
                $table->date('tanggal');
                $table->enum('tipe_transaksi', ['CD', 'CR', 'SJ', 'PJ', 'GJ']);
                $table->string('no_ref', 100);
                $table->string('keterangan', 255);
                $table->decimal('debet', 15, 2)->default(0);
                $table->decimal('kredit', 15, 2)->default(0);
                $table->foreignId('kasir_id')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->index(['akun_id', 'tanggal', 'id'], 'journal_account_date_index');
                $table->index(['tanggal', 'tipe_transaksi'], 'journal_date_type_index');
            });
        }
    }
};
