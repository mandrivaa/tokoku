<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Transaction;
use App\Models\TransactionPaymentEvent;
use App\Models\User;
use App\Services\MembershipService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use RuntimeException;

class PaymentController extends Controller
{
    public function index(Request $request)
    {
        $validated = $request->validate([
            'start_date' => ['nullable', 'date_format:Y-m-d'],
            'end_date' => ['nullable', 'date_format:Y-m-d'],
            'status' => ['nullable', 'in:pending,pending_verification,paid,rejected,cancelled'],
            'search' => ['nullable', 'string', 'max:100'],
            'cashier_id' => $request->user()->isAdmin()
                ? ['nullable', 'integer', 'exists:users,id']
                : ['prohibited'],
        ]);
        $startDate = $validated['start_date'] ?? today()->subDays(30)->toDateString();
        $endDate = $validated['end_date'] ?? today()->toDateString();

        if ($startDate > $endDate) {
            throw ValidationException::withMessages([
                'end_date' => 'Tanggal akhir harus sama atau setelah tanggal mulai.',
            ]);
        }

        $filters = [
            'start_date' => $startDate,
            'end_date' => $endDate,
            'status' => $validated['status'] ?? '',
            'search' => trim($validated['search'] ?? ''),
            'cashier_id' => $request->user()->isAdmin() ? ($validated['cashier_id'] ?? '') : '',
        ];
        $summaryFilters = $filters;
        $summaryFilters['status'] = '';
        $summaryQuery = $this->filteredQuery($summaryFilters, $request->user());
        $statusCounts = (clone $summaryQuery)
            ->selectRaw('payment_status, COUNT(*) as aggregate')
            ->groupBy('payment_status')
            ->pluck('aggregate', 'payment_status');

        $transactions = $this->filteredQuery($filters, $request->user())
            ->with(['customer', 'cashier'])
            ->orderByRaw("CASE payment_status WHEN 'pending_verification' THEN 0 WHEN 'pending' THEN 1 WHEN 'paid' THEN 2 WHEN 'rejected' THEN 3 ELSE 4 END")
            ->orderByDesc('id_transaksi')
            ->paginate(20)
            ->withQueryString();

        $transactions->getCollection()->transform(fn (Transaction $transaction): array => [
            'id_transaksi' => $transaction->id_transaksi,
            'invoice_number' => $transaction->invoice_number ?: 'INV-' . $transaction->id_transaksi,
            'tanggal' => $transaction->tanggal?->toDateString(),
            'customer' => $transaction->customer?->nama_pelanggan ?: 'Pelanggan Umum',
            'cashier' => $transaction->cashier?->name ?: 'Tidak diketahui',
            'total_belanja' => (float) $transaction->total_belanja,
            'payment_status' => $transaction->payment_status,
            'payment_proof_path' => $transaction->payment_proof_path,
        ]);

        return Inertia::render('Payments/Index', [
            'filters' => $filters,
            'transactions' => $transactions,
            'summary' => [
                'pending' => (int) ($statusCounts['pending'] ?? 0),
                'pending_verification' => (int) ($statusCounts['pending_verification'] ?? 0),
                'paid' => (int) ($statusCounts['paid'] ?? 0),
                'rejected' => (int) ($statusCounts['rejected'] ?? 0),
                'cancelled' => (int) ($statusCounts['cancelled'] ?? 0),
                'paid_revenue' => (float) (clone $summaryQuery)->where('payment_status', 'paid')->sum('total_belanja'),
            ],
            'cashierPerformance' => $this->cashierPerformance($filters, $request->user()),
            'cashiers' => $request->user()->isAdmin()
                ? User::query()->where('role', 'cashier')->orderBy('name')->get(['id', 'name'])
                : [],
            'isAdmin' => $request->user()->isAdmin(),
        ]);
    }

    public function show(Request $request, Transaction $transaction)
    {
        $this->authorizeTransaction($request->user(), $transaction);
        $transaction->load([
            'customer',
            'cashier',
            'details',
            'confirmer',
            'paymentEvents.actor',
        ]);

        return Inertia::render('Payments/Show', [
            'transaction' => [
                'id_transaksi' => $transaction->id_transaksi,
                'invoice_number' => $transaction->invoice_number ?: 'INV-' . $transaction->id_transaksi,
                'tanggal' => $transaction->tanggal?->toDateString(),
                'customer' => $transaction->customer?->nama_pelanggan ?: 'Pelanggan Umum',
                'cashier' => $transaction->cashier?->name ?: 'Tidak diketahui',
                'total_belanja' => (float) $transaction->total_belanja,
                'payment_status' => $transaction->payment_status,
                'payment_proof_url' => $transaction->payment_proof_path
                    ? route('payments.proof', $transaction->id_transaksi)
                    : null,
                'paid_at' => $transaction->paid_at?->toIso8601String(),
                'confirmed_by' => $transaction->confirmer?->name,
                'confirmed_at' => $transaction->confirmed_at?->toIso8601String(),
                'rejection_reason' => $transaction->rejection_reason,
                'items' => $transaction->details->map(fn ($detail): array => [
                    'name' => $detail->nama_produk ?: 'Produk',
                    'quantity' => (int) $detail->jumlah,
                    'price' => (float) $detail->harga,
                ])->values(),
                'events' => $transaction->paymentEvents->map(fn (TransactionPaymentEvent $event): array => [
                    'id' => $event->id,
                    'event_type' => $event->event_type,
                    'previous_status' => $event->previous_status,
                    'new_status' => $event->new_status,
                    'reason' => $event->reason,
                    'actor' => $event->actor?->name ?: 'Pengguna tidak diketahui',
                    'created_at' => $event->created_at?->toIso8601String(),
                    'proof_url' => $event->proof_path
                        ? route('payments.proof-event', [$transaction->id_transaksi, $event->id])
                        : null,
                ])->values(),
            ],
            'permissions' => [
                'canUploadProof' => $this->canManageTransaction($request->user(), $transaction)
                    && in_array($transaction->payment_status, ['pending', 'pending_verification'], true),
                'canConfirm' => ($request->user()->isAdmin() || $request->user()->isCashier())
                    && $this->canManageTransaction($request->user(), $transaction)
                    && $transaction->payment_status === 'pending_verification'
                    && (bool) $transaction->payment_proof_path,
                'canReject' => $request->user()->isAdmin()
                    && $transaction->payment_status === 'pending_verification',
                'canCancel' => $this->canManageTransaction($request->user(), $transaction)
                    && in_array($transaction->payment_status, ['pending', 'pending_verification'], true),
                'canRefund' => $request->user()->isAdmin() && $transaction->payment_status === 'paid',
                'isAdmin' => $request->user()->isAdmin(),
                'isPelanggan' => $request->user()->isPelanggan(),
            ],
        ]);
    }

    public function uploadProof(Request $request, Transaction $transaction)
    {
        $this->authorizeTransaction($request->user(), $transaction);
        $validated = $request->validate([
            'proof' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $path = null;

        try {
            DB::transaction(function () use ($request, $transaction, $validated, &$path): void {
                $lockedTransaction = Transaction::query()
                    ->whereKey($transaction->id_transaksi)
                    ->lockForUpdate()
                    ->firstOrFail();

                if (!in_array($lockedTransaction->payment_status, ['pending', 'pending_verification'], true)) {
                    throw ValidationException::withMessages([
                        'proof' => 'Bukti pembayaran tidak dapat diunggah untuk status transaksi ini.',
                    ]);
                }

                $previousStatus = $lockedTransaction->payment_status;
                $path = Storage::disk('local')->putFile(
                    'payment-proofs/' . $lockedTransaction->id_transaksi,
                    $validated['proof'],
                );

                if (!$path) {
                    throw new RuntimeException('Bukti pembayaran gagal disimpan.');
                }

                $lockedTransaction->forceFill([
                    'payment_proof_path' => $path,
                    'payment_status' => 'pending_verification',
                    'rejection_reason' => null,
                ])->save();
                $lockedTransaction->paymentEvents()->create([
                    'actor_id' => $request->user()->id,
                    'event_type' => 'proof_uploaded',
                    'previous_status' => $previousStatus,
                    'new_status' => 'pending_verification',
                    'proof_path' => $path,
                    'created_at' => now(),
                ]);
            });
        } catch (\Throwable $exception) {
            if ($path) {
                Storage::disk('local')->delete($path);
            }

            throw $exception;
        }

        return back()->with('success', 'Bukti tersimpan dan menunggu verifikasi manual.');
    }

    public function proof(Request $request, Transaction $transaction)
    {
        $this->authorizeTransaction($request->user(), $transaction);

        if (!$transaction->payment_proof_path) {
            abort(404);
        }

        return $this->privateProofResponse($transaction->payment_proof_path);
    }

    public function proofEvent(Request $request, Transaction $transaction, TransactionPaymentEvent $event)
    {
        $this->authorizeTransaction($request->user(), $transaction);

        if ((int) $event->transaction_id !== (int) $transaction->id_transaksi || !$event->proof_path) {
            abort(404);
        }

        return $this->privateProofResponse($event->proof_path);
    }

    public function confirm(Request $request, Transaction $transaction, MembershipService $membershipService)
    {
        $request->validate([
            'verified' => ['required', 'accepted'],
        ]);

        DB::transaction(function () use ($request, $transaction, $membershipService): void {
            $lockedTransaction = Transaction::query()
                ->whereKey($transaction->id_transaksi)
                ->lockForUpdate()
                ->firstOrFail();
            $this->authorizeTransaction($request->user(), $lockedTransaction);

            if (!$lockedTransaction->payment_proof_path || $lockedTransaction->payment_status !== 'pending_verification') {
                throw ValidationException::withMessages([
                    'verified' => 'Transaksi tidak memiliki bukti yang siap diverifikasi.',
                ]);
            }

            $lockedTransaction->forceFill([
                'payment_status' => 'paid',
                'payment_amount' => $lockedTransaction->total_belanja,
                'paid_at' => now(),
                'confirmed_by' => $request->user()->id,
                'confirmed_at' => now(),
            ])->save();
            $membershipService->awardPoints($lockedTransaction);
            $lockedTransaction->paymentEvents()->create([
                'actor_id' => $request->user()->id,
                'event_type' => 'payment_confirmed',
                'previous_status' => 'pending_verification',
                'new_status' => 'paid',
                'created_at' => now(),
            ]);
        });

        return back()->with('success', 'Pembayaran diverifikasi dan transaksi telah lunas.');
    }

    public function reject(Request $request, Transaction $transaction)
    {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:5', 'max:1000'],
        ]);

        DB::transaction(function () use ($request, $transaction, $validated): void {
            $lockedTransaction = Transaction::query()
                ->whereKey($transaction->id_transaksi)
                ->lockForUpdate()
                ->firstOrFail();
            $this->authorizeTransaction($request->user(), $lockedTransaction);

            if ($lockedTransaction->payment_status !== 'pending_verification' || !$lockedTransaction->payment_proof_path) {
                throw ValidationException::withMessages([
                    'reason' => 'Hanya bukti pembayaran yang menunggu verifikasi yang dapat ditolak.',
                ]);
            }

            $this->restoreStock($lockedTransaction);
            $lockedTransaction->forceFill([
                'payment_status' => 'rejected',
                'rejection_reason' => $validated['reason'],
            ])->save();
            $lockedTransaction->paymentEvents()->create([
                'actor_id' => $request->user()->id,
                'event_type' => 'payment_rejected',
                'previous_status' => 'pending_verification',
                'new_status' => 'rejected',
                'reason' => $validated['reason'],
                'created_at' => now(),
            ]);
        });

        return back()->with('success', 'Pembayaran ditolak dan stok transaksi dikembalikan.');
    }

    public function cancel(Request $request, Transaction $transaction, MembershipService $membershipService)
    {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:5', 'max:1000'],
        ]);

        DB::transaction(function () use ($request, $transaction, $membershipService, $validated): void {
            $lockedTransaction = Transaction::query()
                ->whereKey($transaction->id_transaksi)
                ->lockForUpdate()
                ->firstOrFail();
            $this->authorizeTransaction($request->user(), $lockedTransaction);

            $previousStatus = $lockedTransaction->payment_status;
            if (!in_array($previousStatus, ['pending', 'pending_verification', 'paid'], true)) {
                throw ValidationException::withMessages([
                    'reason' => 'Transaksi dengan status ini tidak dapat dibatalkan.',
                ]);
            }

            if ($previousStatus === 'paid' && !$request->user()->isAdmin()) {
                abort(403, 'Hanya admin yang dapat memproses pengembalian transaksi lunas.');
            }

            $this->restoreStock($lockedTransaction);
            if ($previousStatus === 'paid') {
                $membershipService->reverseTransactionPoints($lockedTransaction, $request->user()->id);
            }

            $lockedTransaction->forceFill(['payment_status' => 'cancelled'])->save();
            $lockedTransaction->paymentEvents()->create([
                'actor_id' => $request->user()->id,
                'event_type' => $previousStatus === 'paid' ? 'refund_processed' : 'transaction_cancelled',
                'previous_status' => $previousStatus,
                'new_status' => 'cancelled',
                'reason' => $validated['reason'],
                'created_at' => now(),
            ]);
        });

        return back()->with('success', 'Transaksi dibatalkan dan stok telah dikembalikan.');
    }

    private function filteredQuery(array $filters, User $user): Builder
    {
        $query = Transaction::query()
            ->where('payment_method', 'qris')
            ->whereBetween('tanggal', [$filters['start_date'], $filters['end_date']]);

        if (!$user->isAdmin()) {
            $query->where('kasir_id', $user->id);
        } elseif ($filters['cashier_id'] !== '') {
            $query->where('kasir_id', $filters['cashier_id']);
        }

        if ($filters['status'] !== '') {
            $query->where('payment_status', $filters['status']);
        }

        if ($filters['search'] !== '') {
            $pattern = '%' . addcslashes($filters['search'], '\\%_') . '%';
            $query->where(function (Builder $builder) use ($pattern): void {
                $builder->where('invoice_number', 'like', $pattern)
                    ->orWhereHas('customer', fn (Builder $customer) => $customer->where('nama_pelanggan', 'like', $pattern));
            });
        }

        return $query;
    }

    private function cashierPerformance(array $filters, User $user): array
    {
        $query = DB::table('tbl_transaksi')
            ->join('users', 'users.id', '=', 'tbl_transaksi.kasir_id')
            ->where('users.role', 'cashier')
            ->where('tbl_transaksi.payment_method', 'qris')
            ->where('tbl_transaksi.payment_status', 'paid')
            ->whereBetween('tbl_transaksi.tanggal', [$filters['start_date'], $filters['end_date']])
            ->selectRaw('users.id, users.name, COUNT(*) as paid_transactions, COALESCE(SUM(tbl_transaksi.total_belanja), 0) as revenue')
            ->groupBy('users.id', 'users.name')
            ->orderByDesc('revenue');

        if (!$user->isAdmin()) {
            $query->where('tbl_transaksi.kasir_id', $user->id);
        } elseif ($filters['cashier_id'] !== '') {
            $query->where('tbl_transaksi.kasir_id', $filters['cashier_id']);
        }

        return $query->get()->map(fn ($row): array => [
            'id' => $row->id,
            'name' => $row->name,
            'paid_transactions' => (int) $row->paid_transactions,
            'revenue' => (float) $row->revenue,
        ])->all();
    }

    private function authorizeTransaction(User $user, Transaction $transaction): void
    {
        if ($transaction->payment_method !== 'qris') {
            abort(404);
        }

        if (!$this->canManageTransaction($user, $transaction)) {
            abort(403, 'Anda tidak memiliki akses ke transaksi ini.');
        }
    }

    private function canManageTransaction(User $user, Transaction $transaction): bool
    {
        return $user->isAdmin() || (int) $transaction->kasir_id === (int) $user->id;
    }

    private function restoreStock(Transaction $transaction): void
    {
        $details = $transaction->details()->lockForUpdate()->get();

        if ($details->isEmpty() || $details->contains(fn ($detail): bool => !$detail->id_produk)) {
            throw ValidationException::withMessages([
                'reason' => 'Stok tidak dapat dikembalikan karena rincian produk transaksi tidak lengkap.',
            ]);
        }

        $products = Product::query()
            ->whereIn('id', $details->pluck('id_produk')->unique())
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        foreach ($details as $detail) {
            $product = $products->get($detail->id_produk);
            if (!$product) {
                throw ValidationException::withMessages([
                    'reason' => 'Stok tidak dapat dikembalikan karena salah satu produk sudah tidak tersedia.',
                ]);
            }

            $product->increment('stock', $detail->jumlah);
        }
    }

    private function privateProofResponse(string $path)
    {
        $disk = Storage::disk('local');
        if (!$disk->exists($path)) {
            abort(404, 'Berkas bukti pembayaran tidak ditemukan.');
        }

        return $disk->response($path, null, ['Cache-Control' => 'private, no-store']);
    }
}
