<?php

use Carbon\Carbon;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('tbl_transaksi')) {
            return;
        }

        Schema::table('tbl_transaksi', function (Blueprint $table) {
            if (!Schema::hasColumn('tbl_transaksi', 'invoice_number')) {
                $table->string('invoice_number', 40)->nullable()->unique()->after('id_transaksi');
            }

            if (!Schema::hasColumn('tbl_transaksi', 'diskon')) {
                $table->decimal('diskon', 12, 2)->default(0)->after('total_belanja');
            }
        });

        DB::table('tbl_transaksi')
            ->whereNull('invoice_number')
            ->orderBy('id_transaksi')
            ->chunkById(500, function ($transactions): void {
                foreach ($transactions as $transaction) {
                    $date = $transaction->tanggal
                        ? Carbon::parse($transaction->tanggal)
                        : today();

                    DB::table('tbl_transaksi')
                        ->where('id_transaksi', $transaction->id_transaksi)
                        ->update([
                            'invoice_number' => sprintf(
                                'INV/%s/%04d',
                                $date->format('my'),
                                $transaction->id_transaksi,
                            ),
                        ]);
                }
            }, 'id_transaksi');
    }

    public function down(): void
    {
        if (!Schema::hasTable('tbl_transaksi')) {
            return;
        }

        Schema::table('tbl_transaksi', function (Blueprint $table) {
            if (Schema::hasColumn('tbl_transaksi', 'invoice_number')) {
                $table->dropUnique('tbl_transaksi_invoice_number_unique');
                $table->dropColumn('invoice_number');
            }
            if (Schema::hasColumn('tbl_transaksi', 'diskon')) {
                $table->dropColumn('diskon');
            }
        });
    }
};
