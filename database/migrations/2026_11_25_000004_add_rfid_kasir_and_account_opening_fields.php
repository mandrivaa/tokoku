<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'rfid_uid')) {
                $table->string('rfid_uid', 100)->nullable()->unique()->after('role');
            }
            if (!Schema::hasColumn('users', 'pin')) {
                $table->string('pin')->nullable()->after('rfid_uid');
            }
        });

        if (Schema::hasTable('tbl_transaksi')) {
            Schema::table('tbl_transaksi', function (Blueprint $table) {
                if (!Schema::hasColumn('tbl_transaksi', 'kasir_id')) {
                    $table->foreignId('kasir_id')->nullable()->after('id_pelanggan')->constrained('users')->nullOnDelete();
                }
            });
        }

        if (Schema::hasTable('tbl_jurnal_detail')) {
            Schema::table('tbl_jurnal_detail', function (Blueprint $table) {
                if (!Schema::hasColumn('tbl_jurnal_detail', 'kasir_id')) {
                    $table->foreignId('kasir_id')->nullable()->after('kredit')->constrained('users')->nullOnDelete();
                }
            });
        }

        if (Schema::hasTable('tbl_akun_neraca')) {
            Schema::table('tbl_akun_neraca', function (Blueprint $table) {
                if (!Schema::hasColumn('tbl_akun_neraca', 'saldo_awal')) {
                    $table->decimal('saldo_awal', 15, 2)->default(0)->after('nama_akun');
                }
                if (!Schema::hasColumn('tbl_akun_neraca', 'tanggal_saldo_awal')) {
                    $table->date('tanggal_saldo_awal')->nullable()->after('saldo_awal');
                }
            });
        }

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

            $accounts = DB::table('tbl_akun_neraca')->get();
            foreach ($accounts as $account) {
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

        if (!Schema::hasTable('tbl_activity_log')) {
            Schema::create('tbl_activity_log', function (Blueprint $table) {
                $table->id();
                $table->timestamp('tanggal');
                $table->string('rfid_uid', 100)->nullable();
                $table->string('hasil', 20);
                $table->string('keterangan', 255)->nullable();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->index(['tanggal', 'hasil']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('tbl_activity_log');
        Schema::dropIfExists('tbl_akun');

        if (Schema::hasTable('tbl_jurnal_detail') && Schema::hasColumn('tbl_jurnal_detail', 'kasir_id')) {
            Schema::table('tbl_jurnal_detail', function (Blueprint $table) {
                $table->dropConstrainedForeignId('kasir_id');
            });
        }
        if (Schema::hasTable('tbl_transaksi') && Schema::hasColumn('tbl_transaksi', 'kasir_id')) {
            Schema::table('tbl_transaksi', function (Blueprint $table) {
                $table->dropConstrainedForeignId('kasir_id');
            });
        }
        if (Schema::hasTable('tbl_akun_neraca')) {
            Schema::table('tbl_akun_neraca', function (Blueprint $table) {
                $columns = collect(['saldo_awal', 'tanggal_saldo_awal'])
                    ->filter(fn (string $column) => Schema::hasColumn('tbl_akun_neraca', $column))
                    ->all();
                if ($columns) {
                    $table->dropColumn($columns);
                }
            });
        }
        Schema::table('users', function (Blueprint $table) {
            $columns = collect(['rfid_uid', 'pin'])
                ->filter(fn (string $column) => Schema::hasColumn('users', $column))
                ->all();
            if ($columns) {
                $table->dropUnique(['rfid_uid']);
                $table->dropColumn($columns);
            }
        });
    }
};
