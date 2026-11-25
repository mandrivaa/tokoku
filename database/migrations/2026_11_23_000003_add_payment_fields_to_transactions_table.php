<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('tbl_transaksi')) {
            return;
        }

        Schema::table('tbl_transaksi', function (Blueprint $table) {
            if (!Schema::hasColumn('tbl_transaksi', 'payment_method')) {
                $table->string('payment_method', 20)->default('cash')->after('total_belanja');
            }

            if (!Schema::hasColumn('tbl_transaksi', 'payment_amount')) {
                $table->decimal('payment_amount', 12, 2)->default(0)->after('payment_method');
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('tbl_transaksi')) {
            return;
        }

        Schema::table('tbl_transaksi', function (Blueprint $table) {
            $columns = collect(['payment_method', 'payment_amount'])
                ->filter(fn (string $column) => Schema::hasColumn('tbl_transaksi', $column))
                ->all();

            if ($columns) {
                $table->dropColumn($columns);
            }
        });
    }
};
