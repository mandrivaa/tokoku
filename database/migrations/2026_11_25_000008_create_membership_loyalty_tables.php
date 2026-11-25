<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('tbl_pelanggan')) {
            Schema::table('tbl_pelanggan', function (Blueprint $table): void {
                if (!Schema::hasColumn('tbl_pelanggan', 'phone')) {
                    $table->string('phone', 30)->nullable();
                }

                if (!Schema::hasColumn('tbl_pelanggan', 'email')) {
                    $table->string('email')->nullable();
                }
            });
        }

        if (!Schema::hasTable('membership_number_sequences')) {
            Schema::create('membership_number_sequences', function (Blueprint $table): void {
                $table->unsignedSmallInteger('year')->primary();
                $table->unsignedInteger('next_number')->default(1);
            });
        }

        if (!Schema::hasTable('memberships')) {
            Schema::create('memberships', function (Blueprint $table): void {
                $table->id();
                $table->integer('customer_id')->unique();
                $table->string('member_number', 32)->unique();
                $table->string('qr_token', 64)->unique();
                $table->date('joined_at');
                $table->boolean('is_active')->default(true)->index();
                $table->timestamps();
            });

            if (Schema::hasTable('tbl_pelanggan')) {
                Schema::table('memberships', function (Blueprint $table): void {
                    $table->foreign('customer_id')
                        ->references('id_pelanggan')
                        ->on('tbl_pelanggan')
                        ->cascadeOnDelete();
                });
            }
        }

        if (!Schema::hasTable('loyalty_settings')) {
            Schema::create('loyalty_settings', function (Blueprint $table): void {
                $table->unsignedTinyInteger('id')->primary();
                $table->unsignedInteger('spend_per_point')->default(10000);
                $table->unsignedInteger('minimum_purchase')->default(10000);
                $table->boolean('points_active')->default(true);
                $table->timestamps();
            });
        }

        DB::table('loyalty_settings')->insertOrIgnore([
            'id' => 1,
            'spend_per_point' => 10000,
            'minimum_purchase' => 10000,
            'points_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        if (!Schema::hasTable('membership_rewards')) {
            Schema::create('membership_rewards', function (Blueprint $table): void {
                $table->id();
                $table->string('name');
                $table->text('description')->nullable();
                $table->unsignedInteger('points_cost');
                $table->unsignedInteger('stock')->nullable();
                $table->boolean('is_active')->default(true)->index();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('membership_promotions')) {
            Schema::create('membership_promotions', function (Blueprint $table): void {
                $table->id();
                $table->string('name');
                $table->enum('discount_type', ['percentage', 'fixed']);
                $table->decimal('discount_value', 12, 2);
                $table->decimal('minimum_purchase', 12, 2)->default(0);
                $table->decimal('maximum_discount', 12, 2)->nullable();
                $table->dateTime('starts_at')->nullable();
                $table->dateTime('ends_at')->nullable();
                $table->boolean('is_active')->default(false)->index();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('reward_redemptions')) {
            Schema::create('reward_redemptions', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('membership_id')->constrained('memberships')->restrictOnDelete();
                $table->foreignId('reward_id')->constrained('membership_rewards')->restrictOnDelete();
                $table->foreignId('redeemed_by')->nullable()->constrained('users')->nullOnDelete();
                $table->string('idempotency_key', 64)->unique();
                $table->unsignedInteger('points_cost');
                $table->string('status', 20)->default('completed')->index();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('membership_point_entries')) {
            Schema::create('membership_point_entries', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('membership_id')->constrained('memberships')->restrictOnDelete();
                $table->foreignId('redemption_id')->nullable()->unique()->constrained('reward_redemptions')->restrictOnDelete();
                $table->integer('transaction_id')->nullable();
                $table->unsignedBigInteger('performed_by')->nullable();
                $table->string('entry_type', 24);
                $table->string('direction', 3);
                $table->unsignedInteger('points');
                $table->unsignedInteger('balance_after');
                $table->text('description')->nullable();
                $table->timestamps();
                $table->unique(['transaction_id', 'entry_type']);
                $table->index(['membership_id', 'created_at']);
                $table->index(['transaction_id', 'entry_type']);

                if (Schema::hasTable('tbl_transaksi')) {
                    $table->foreign('transaction_id')
                        ->references('id_transaksi')
                        ->on('tbl_transaksi')
                        ->nullOnDelete();
                }

                $table->foreign('performed_by')->references('id')->on('users')->nullOnDelete();
            });
        }

        if (Schema::hasTable('tbl_transaksi')) {
            Schema::table('tbl_transaksi', function (Blueprint $table): void {
                if (!Schema::hasColumn('tbl_transaksi', 'membership_discount')) {
                    $table->decimal('membership_discount', 12, 2)->default(0);
                }

                if (!Schema::hasColumn('tbl_transaksi', 'points_earned')) {
                    $table->unsignedInteger('points_earned')->default(0);
                }
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('membership_point_entries');
        Schema::dropIfExists('reward_redemptions');
        Schema::dropIfExists('membership_promotions');
        Schema::dropIfExists('membership_rewards');
        Schema::dropIfExists('loyalty_settings');
        Schema::dropIfExists('memberships');
        Schema::dropIfExists('membership_number_sequences');

        if (Schema::hasTable('tbl_transaksi')) {
            Schema::table('tbl_transaksi', function (Blueprint $table): void {
                if (Schema::hasColumn('tbl_transaksi', 'membership_discount')) {
                    $table->dropColumn('membership_discount');
                }

                if (Schema::hasColumn('tbl_transaksi', 'points_earned')) {
                    $table->dropColumn('points_earned');
                }
            });
        }

        if (Schema::hasTable('tbl_pelanggan')) {
            Schema::table('tbl_pelanggan', function (Blueprint $table): void {
                if (Schema::hasColumn('tbl_pelanggan', 'phone')) {
                    $table->dropColumn('phone');
                }

                if (Schema::hasColumn('tbl_pelanggan', 'email')) {
                    $table->dropColumn('email');
                }
            });
        }
    }
};
