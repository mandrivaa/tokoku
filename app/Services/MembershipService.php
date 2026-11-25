<?php

namespace App\Services;

use App\Models\LoyaltySetting;
use App\Models\Membership;
use App\Models\MembershipPointEntry;
use App\Models\MembershipPromotion;
use App\Models\MembershipReward;
use App\Models\RewardRedemption;
use App\Models\Transaction;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class MembershipService
{
    public function allocateMemberNumber(): string
    {
        $year = (int) now()->format('Y');

        DB::table('membership_number_sequences')->insertOrIgnore([
            'year' => $year,
            'next_number' => 1,
        ]);

        $sequence = DB::table('membership_number_sequences')
            ->where('year', $year)
            ->lockForUpdate()
            ->first();

        $number = (int) $sequence->next_number;

        DB::table('membership_number_sequences')
            ->where('year', $year)
            ->update(['next_number' => $number + 1]);

        return sprintf('TK-%d-%06d', $year, $number);
    }

    public function promotionFor(float $subtotal, ?Membership $membership): array
    {
        if (!$membership || !$membership->is_active || $subtotal <= 0) {
            return ['promotion' => null, 'discount' => 0.0];
        }

        $now = now();
        $promotions = MembershipPromotion::query()
            ->where('is_active', true)
            ->where('minimum_purchase', '<=', $subtotal)
            ->where(function ($query) use ($now): void {
                $query->whereNull('starts_at')->orWhere('starts_at', '<=', $now);
            })
            ->where(function ($query) use ($now): void {
                $query->whereNull('ends_at')->orWhere('ends_at', '>=', $now);
            })
            ->get();

        $best = null;
        $bestDiscount = 0.0;

        foreach ($promotions as $promotion) {
            $discount = $promotion->discount_type === 'percentage'
                ? $subtotal * (float) $promotion->discount_value / 100
                : (float) $promotion->discount_value;

            if ($promotion->maximum_discount !== null) {
                $discount = min($discount, (float) $promotion->maximum_discount);
            }

            $discount = min($subtotal, max(0, round($discount)));

            if ($discount > $bestDiscount) {
                $best = $promotion;
                $bestDiscount = $discount;
            }
        }

        return ['promotion' => $best, 'discount' => $bestDiscount];
    }

    public function awardPoints(Transaction $transaction): int
    {
        if (!$transaction->id_pelanggan) {
            return 0;
        }

        $membership = Membership::query()
            ->where('customer_id', $transaction->id_pelanggan)
            ->lockForUpdate()
            ->first();

        if (!$membership || !$membership->is_active) {
            return 0;
        }

        $settings = LoyaltySetting::query()->find(1);

        if (!$settings || !$settings->points_active || $settings->spend_per_point < 1) {
            return 0;
        }

        $eligibleAmount = (float) $transaction->total_belanja;

        if ($eligibleAmount < $settings->minimum_purchase) {
            return 0;
        }

        $points = (int) floor($eligibleAmount / $settings->spend_per_point);

        if ($points < 1) {
            return 0;
        }

        if (MembershipPointEntry::query()
            ->where('transaction_id', $transaction->id_transaksi)
            ->where('entry_type', 'purchase')
            ->exists()) {
            return 0;
        }

        $balance = $membership->pointBalance();

        MembershipPointEntry::create([
            'membership_id' => $membership->id,
            'transaction_id' => $transaction->id_transaksi,
            'performed_by' => auth()->id(),
            'entry_type' => 'purchase',
            'direction' => 'in',
            'points' => $points,
            'balance_after' => $balance + $points,
            'description' => 'Poin dari transaksi ' . ($transaction->invoice_number ?: $transaction->id_transaksi),
        ]);

        $transaction->forceFill(['points_earned' => $points])->save();

        return $points;
    }

    public function redeem(Membership $membership, MembershipReward $reward, int $userId, string $idempotencyKey): RewardRedemption
    {
        return DB::transaction(function () use ($membership, $reward, $userId, $idempotencyKey): RewardRedemption {
            $lockedMembership = Membership::query()->lockForUpdate()->findOrFail($membership->id);
            $existing = RewardRedemption::query()->where('idempotency_key', $idempotencyKey)->first();

            if ($existing) {
                if ((int) $existing->membership_id !== (int) $lockedMembership->id || (int) $existing->reward_id !== (int) $reward->id) {
                    throw ValidationException::withMessages([
                        'reward' => 'Kunci permintaan penukaran reward tidak valid.',
                    ]);
                }

                return $existing;
            }

            $lockedReward = MembershipReward::query()->lockForUpdate()->findOrFail($reward->id);

            if (!$lockedMembership->is_active || !$lockedReward->is_active) {
                throw ValidationException::withMessages([
                    'reward' => 'Member atau reward sedang tidak aktif.',
                ]);
            }

            if ($lockedReward->stock !== null && $lockedReward->stock < 1) {
                throw ValidationException::withMessages([
                    'reward' => 'Stok reward sudah habis.',
                ]);
            }

            $balance = $lockedMembership->pointBalance();

            if ($balance < $lockedReward->points_cost) {
                throw ValidationException::withMessages([
                    'reward' => 'Poin member tidak mencukupi untuk menukar reward ini.',
                ]);
            }

            $redemption = RewardRedemption::create([
                'membership_id' => $lockedMembership->id,
                'reward_id' => $lockedReward->id,
                'redeemed_by' => $userId,
                'idempotency_key' => $idempotencyKey,
                'points_cost' => $lockedReward->points_cost,
                'status' => 'completed',
            ]);

            if ($lockedReward->stock !== null) {
                $lockedReward->decrement('stock');
            }

            MembershipPointEntry::create([
                'membership_id' => $lockedMembership->id,
                'redemption_id' => $redemption->id,
                'performed_by' => $userId,
                'entry_type' => 'redemption',
                'direction' => 'out',
                'points' => $lockedReward->points_cost,
                'balance_after' => $balance - $lockedReward->points_cost,
                'description' => 'Penukaran reward: ' . $lockedReward->name,
            ]);

            return $redemption;
        });
    }

    public function reverseTransactionPoints(Transaction $transaction, int $userId): void
    {
        DB::transaction(function () use ($transaction, $userId): void {
            $earning = MembershipPointEntry::query()
                ->where('transaction_id', $transaction->id_transaksi)
                ->where('entry_type', 'purchase')
                ->first();

            if (!$earning || MembershipPointEntry::query()
                ->where('transaction_id', $transaction->id_transaksi)
                ->where('entry_type', 'reversal')
                ->exists()) {
                return;
            }

            $membership = Membership::query()->lockForUpdate()->findOrFail($earning->membership_id);
            $balance = $membership->pointBalance();

            if ($balance < $earning->points) {
                throw ValidationException::withMessages([
                    'points' => 'Poin dari transaksi ini sudah digunakan. Sesuaikan saldo poin sebelum membatalkan transaksi.',
                ]);
            }

            MembershipPointEntry::create([
                'membership_id' => $membership->id,
                'transaction_id' => $transaction->id_transaksi,
                'performed_by' => $userId,
                'entry_type' => 'reversal',
                'direction' => 'out',
                'points' => $earning->points,
                'balance_after' => $balance - $earning->points,
                'description' => 'Pembalikan poin transaksi ' . ($transaction->invoice_number ?: $transaction->id_transaksi),
            ]);
        });
    }

    public function newQrToken(): string
    {
        return Str::random(48);
    }
}
