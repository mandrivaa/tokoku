<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('tbl_transaksi')) {
            Schema::table('tbl_transaksi', function (Blueprint $table): void {
                if (!Schema::hasColumn('tbl_transaksi', 'payment_status')) {
                    $table->string('payment_status', 32)->default('paid')->index();
                }

                if (!Schema::hasColumn('tbl_transaksi', 'payment_proof_path')) {
                    $table->string('payment_proof_path')->nullable();
                }

                if (!Schema::hasColumn('tbl_transaksi', 'paid_at')) {
                    $table->timestamp('paid_at')->nullable();
                }

                if (!Schema::hasColumn('tbl_transaksi', 'confirmed_by')) {
                    $table->unsignedBigInteger('confirmed_by')->nullable();
                }

                if (!Schema::hasColumn('tbl_transaksi', 'confirmed_at')) {
                    $table->timestamp('confirmed_at')->nullable();
                }

                if (!Schema::hasColumn('tbl_transaksi', 'rejection_reason')) {
                    $table->text('rejection_reason')->nullable();
                }
            });

            $hasConfirmerForeign = collect(Schema::getForeignKeys('tbl_transaksi'))
                ->contains(fn (array $foreign): bool => in_array('confirmed_by', $foreign['columns'] ?? [], true));

            if (Schema::hasTable('users') && Schema::hasColumn('tbl_transaksi', 'confirmed_by') && !$hasConfirmerForeign) {
                Schema::table('tbl_transaksi', function (Blueprint $table): void {
                    $table->foreign('confirmed_by')
                        ->references('id')
                        ->on('users')
                        ->nullOnDelete();
                });
            }
        }

        if (Schema::hasTable('tbl_detail_transaksi') && !Schema::hasColumn('tbl_detail_transaksi', 'id_produk')) {
            Schema::table('tbl_detail_transaksi', function (Blueprint $table): void {
                $table->unsignedBigInteger('id_produk')->nullable();
                $table->index('id_produk');

                if (Schema::hasTable('products')) {
                    $table->foreign('id_produk')
                        ->references('id')
                        ->on('products')
                        ->nullOnDelete();
                }
            });
        }

        if (!Schema::hasTable('transaction_payment_events')) {
            Schema::create('transaction_payment_events', function (Blueprint $table): void {
                $table->id();
                $table->integer('transaction_id')->index();
                $table->unsignedBigInteger('actor_id')->nullable();
                $table->string('event_type', 32);
                $table->string('previous_status', 32)->nullable();
                $table->string('new_status', 32)->nullable();
                $table->string('proof_path')->nullable();
                $table->text('reason')->nullable();
                $table->timestamp('created_at')->useCurrent();

                if (Schema::hasTable('tbl_transaksi')) {
                    $table->foreign('transaction_id')
                        ->references('id_transaksi')
                        ->on('tbl_transaksi')
                        ->restrictOnDelete();
                }

                if (Schema::hasTable('users')) {
                    $table->foreign('actor_id')
                        ->references('id')
                        ->on('users')
                        ->nullOnDelete();
                }
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('transaction_payment_events');

        if (Schema::hasTable('tbl_detail_transaksi') && Schema::hasColumn('tbl_detail_transaksi', 'id_produk')) {
            Schema::table('tbl_detail_transaksi', function (Blueprint $table): void {
                $hasProductForeign = collect(Schema::getForeignKeys('tbl_detail_transaksi'))
                    ->contains(fn (array $foreign): bool => in_array('id_produk', $foreign['columns'] ?? [], true));

                if ($hasProductForeign) {
                    $table->dropForeign(['id_produk']);
                }

                $table->dropIndex(['id_produk']);
                $table->dropColumn('id_produk');
            });
        }

        if (Schema::hasTable('tbl_transaksi')) {
            Schema::table('tbl_transaksi', function (Blueprint $table): void {
                $hasConfirmerForeign = collect(Schema::getForeignKeys('tbl_transaksi'))
                    ->contains(fn (array $foreign): bool => in_array('confirmed_by', $foreign['columns'] ?? [], true));

                if (Schema::hasColumn('tbl_transaksi', 'confirmed_by') && $hasConfirmerForeign) {
                    $table->dropForeign(['confirmed_by']);
                }

                $columns = collect([
                    'payment_status',
                    'payment_proof_path',
                    'paid_at',
                    'confirmed_by',
                    'confirmed_at',
                    'rejection_reason',
                ])->filter(fn (string $column): bool => Schema::hasColumn('tbl_transaksi', $column))->all();

                if ($columns) {
                    $table->dropColumn($columns);
                }
            });
        }
    }
};
