<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const CATEGORIES = [
        'aktiva_lancar',
        'aktiva_tetap',
        'aktiva_lainnya',
        'utang_lancar',
        'utang_jangka_panjang',
        'ekuitas',
        'pendapatan',
        'beban',
    ];

    public function up(): void
    {
        Schema::table('tbl_akun_neraca', function (Blueprint $table) {
            $table->string('kode_akun', 20)->nullable();
        });

        Schema::table('tbl_akun_neraca', function (Blueprint $table) {
            $table->enum('kategori', self::CATEGORIES)->change();
        });

        Schema::create('tbl_saldo_neraca', function (Blueprint $table) {
            $table->id();
            $table->foreignId('akun_id')->constrained('tbl_akun_neraca')->cascadeOnDelete();
            $table->decimal('saldo', 15, 2)->default(0);
            $table->date('periode');
            $table->timestamps();

            $table->unique(['akun_id', 'periode'], 'neraca_balance_account_period_unique');
        });

        $canonicalAccounts = [];
        $usedCodes = [];
        $nextNumberByCategory = [];
        $duplicateIds = [];

        foreach (DB::table('tbl_akun_neraca')->orderBy('id')->get() as $row) {
            $identity = $row->kategori . '|' . mb_strtolower(trim($row->nama_akun));

            if (isset($canonicalAccounts[$identity])) {
                $canonicalId = $canonicalAccounts[$identity]['id'];
                $code = 'TMP-' . $row->id;
                $duplicateIds[] = $row->id;
            } else {
                $canonicalId = $row->id;
                $code = $this->preferredCode($row->kategori, $row->nama_akun);

                if ($code === null || isset($usedCodes[$code])) {
                    $code = $this->nextCode($row->kategori, $usedCodes, $nextNumberByCategory);
                }

                $canonicalAccounts[$identity] = [
                    'id' => $canonicalId,
                    'code' => $code,
                ];
                $usedCodes[$code] = true;
            }

            DB::table('tbl_akun_neraca')->where('id', $row->id)->update([
                'kode_akun' => $code,
            ]);

            DB::table('tbl_saldo_neraca')->updateOrInsert(
                [
                    'akun_id' => $canonicalId,
                    'periode' => $row->periode,
                ],
                [
                    'saldo' => $row->saldo,
                    'created_at' => $row->created_at,
                    'updated_at' => $row->updated_at,
                ],
            );
        }

        if ($duplicateIds !== []) {
            DB::table('tbl_akun_neraca')->whereIn('id', $duplicateIds)->delete();
        }

        Schema::table('tbl_akun_neraca', function (Blueprint $table) {
            $table->dropUnique('neraca_account_period_unique');
            $table->dropColumn(['saldo', 'periode']);
            $table->unique('kode_akun', 'neraca_account_code_unique');
        });

        Schema::create('tbl_jurnal', function (Blueprint $table) {
            $table->id();
            $table->string('source_type', 50);
            $table->unsignedBigInteger('source_id');
            $table->timestamps();

            $table->unique(['source_type', 'source_id'], 'journal_source_unique');
        });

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
            $table->timestamps();

            $table->index(['akun_id', 'tanggal', 'id'], 'journal_account_date_index');
            $table->index(['tanggal', 'tipe_transaksi'], 'journal_date_type_index');
        });
    }

    public function down(): void
    {
        $unsupportedAccounts = DB::table('tbl_akun_neraca')
            ->whereIn('kategori', ['pendapatan', 'beban'])
            ->pluck('id');

        if ($unsupportedAccounts->isNotEmpty()
            && DB::table('tbl_saldo_neraca')->whereIn('akun_id', $unsupportedAccounts)->exists()) {
            throw new \RuntimeException('Neraca normalization cannot be rolled back while income or expense accounts have snapshots.');
        }

        Schema::dropIfExists('tbl_jurnal_detail');
        Schema::dropIfExists('tbl_jurnal');
        DB::table('tbl_akun_neraca')->whereIn('id', $unsupportedAccounts)->delete();

        Schema::table('tbl_akun_neraca', function (Blueprint $table) {
            $table->decimal('saldo', 15, 2)->default(0);
            $table->date('periode')->nullable();
        });

        foreach (DB::table('tbl_akun_neraca')->orderBy('id')->get() as $account) {
            $balances = DB::table('tbl_saldo_neraca')
                ->where('akun_id', $account->id)
                ->orderBy('periode')
                ->get();

            if ($balances->isEmpty()) {
                DB::table('tbl_akun_neraca')->where('id', $account->id)->update([
                    'periode' => today()->toDateString(),
                ]);
                continue;
            }

            foreach ($balances as $index => $balance) {
                if ($index === 0) {
                    DB::table('tbl_akun_neraca')->where('id', $account->id)->update([
                        'saldo' => $balance->saldo,
                        'periode' => $balance->periode,
                    ]);
                } else {
                    DB::table('tbl_akun_neraca')->insert([
                        'kategori' => $account->kategori,
                        'nama_akun' => $account->nama_akun,
                        'saldo' => $balance->saldo,
                        'periode' => $balance->periode,
                        'created_at' => $balance->created_at,
                        'updated_at' => $balance->updated_at,
                    ]);
                }
            }
        }

        Schema::dropIfExists('tbl_saldo_neraca');

        Schema::table('tbl_akun_neraca', function (Blueprint $table) {
            $table->dropUnique('neraca_account_code_unique');
            $table->dropColumn('kode_akun');
            $table->date('periode')->nullable(false)->change();
            $table->enum('kategori', [
                'aktiva_lancar',
                'aktiva_tetap',
                'aktiva_lainnya',
                'utang_lancar',
                'utang_jangka_panjang',
                'ekuitas',
            ])->change();
            $table->unique(['kategori', 'nama_akun', 'periode'], 'neraca_account_period_unique');
        });
    }

    private function preferredCode(string $category, string $name): ?string
    {
        $knownCodes = [
            'aktiva_lancar|kas' => '1100-00-020',
            'aktiva_lancar|bank' => '1100-00-030',
            'pendapatan|penjualan' => '4100-00-010',
            'beban|pembelian' => '5100-00-010',
            'beban|beban' => '6100-00-010',
        ];

        return $knownCodes[$category . '|' . mb_strtolower(trim($name))] ?? null;
    }

    private function nextCode(string $category, array $usedCodes, array &$nextNumberByCategory): string
    {
        $prefix = [
            'aktiva_lancar' => '1100',
            'aktiva_tetap' => '1200',
            'aktiva_lainnya' => '1300',
            'utang_lancar' => '2100',
            'utang_jangka_panjang' => '2200',
            'ekuitas' => '3000',
            'pendapatan' => '4000',
            'beban' => '6000',
        ][$category];
        $number = ($nextNumberByCategory[$category] ?? 0) + 1;
        $code = sprintf('%s-00-%03d', $prefix, $number);

        while (isset($usedCodes[$code])) {
            $number++;
            $code = sprintf('%s-00-%03d', $prefix, $number);
        }

        $nextNumberByCategory[$category] = $number;

        return $code;
    }
};
