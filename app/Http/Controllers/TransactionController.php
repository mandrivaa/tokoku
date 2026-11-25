<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;

class TransactionController extends Controller
{
    public function index(Request $request)
    {
        $transactions = collect();

        if (Schema::hasTable('tbl_transaksi')) {
            $query = Transaction::with([
                'customer.membership',
                'details',
                'membershipPointEntries' => fn ($query) => $query->where('entry_type', 'purchase'),
            ]);

            if (!$request->user()->isAdmin()) {
                $query->where('kasir_id', $request->user()->id);
            }

            $transactions = $query
                ->orderByDesc('id_transaksi')
                ->get()
                ->map(function (Transaction $transaction) {
                    $details = $transaction->details->map(function ($detail) {
                        return $detail;
                    });

                    $transaction->setRelation('details', $details);
                    $transaction->setAttribute(
                        'member_number',
                        $transaction->customer?->membership?->member_number,
                    );
                    $transaction->setAttribute(
                        'membership_points_balance_after',
                        $transaction->membershipPointEntries->first()?->balance_after,
                    );
                    return $transaction;
                });
        }

        return Inertia::render('Transactions/Index', [
            'transactions' => $transactions,
        ]);
    }

    public function receipt(Request $request, Transaction $transaction)
    {
        if (!$request->user()->isAdmin() && (int) $transaction->kasir_id !== (int) $request->user()->id) {
            abort(403, 'Anda tidak memiliki akses ke nota transaksi ini.');
        }

        if ($transaction->payment_status !== 'paid') {
            abort(403, 'Nota hanya dapat dicetak setelah pembayaran diverifikasi.');
        }

        $transaction->load(['customer.membership', 'details', 'membershipPointEntries' => function ($query): void {
            $query->where('entry_type', 'purchase');
        }]);

        return view('transactions.receipt', [
            'transaction' => $transaction,
            'printedAt' => now(),
        ]);
    }
}
