<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $duplicateGroups = DB::table('tbl_akun_neraca')
            ->orderBy('id')
            ->get()
            ->groupBy(fn (object $account) => $account->kategori . '|' . mb_strtolower(trim($account->nama_akun)))
            ->filter(fn ($group) => $group->count() > 1);

        foreach ($duplicateGroups as $accounts) {
            $canonical = $accounts->first();

            foreach ($accounts->skip(1) as $duplicate) {
                foreach (DB::table('tbl_saldo_neraca')->where('akun_id', $duplicate->id)->get() as $balance) {
                    $existingBalance = DB::table('tbl_saldo_neraca')
                        ->where('akun_id', $canonical->id)
                        ->where('periode', $balance->periode)
                        ->first();

                    if (!$existingBalance || $balance->updated_at > $existingBalance->updated_at) {
                        DB::table('tbl_saldo_neraca')->updateOrInsert(
                            [
                                'akun_id' => $canonical->id,
                                'periode' => $balance->periode,
                            ],
                            [
                                'saldo' => $balance->saldo,
                                'created_at' => $balance->created_at,
                                'updated_at' => $balance->updated_at,
                            ],
                        );
                    }
                }

                DB::table('tbl_jurnal_detail')
                    ->where('akun_id', $duplicate->id)
                    ->update(['akun_id' => $canonical->id]);
                DB::table('tbl_akun_neraca')->where('id', $duplicate->id)->delete();
            }
        }

        Schema::table('tbl_akun_neraca', function (Blueprint $table) {
            $table->unique(['kategori', 'nama_akun'], 'neraca_account_category_name_unique');
        });
    }

    public function down(): void
    {
        Schema::table('tbl_akun_neraca', function (Blueprint $table) {
            $table->dropUnique('neraca_account_category_name_unique');
        });
    }
};
