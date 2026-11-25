<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use App\Models\TransactionDetail;
use App\Models\User;
use App\Models\Membership;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class ReportsController extends Controller
{
    private const PAGE_SIZE = 20;

    public function index(Request $request)
    {
        $filters = $this->validatedFilters($request);
        $query = $this->transactionQuery($filters, $request->user());
        $summary = $this->summary($filters, $request->user());

        if (Schema::hasTable('tbl_transaksi')) {
            $transactions = $query
                ->with(['customer', 'details', 'cashier'])
                ->orderByDesc('tanggal')
                ->orderByDesc('id_transaksi')
                ->paginate(self::PAGE_SIZE)
                ->withQueryString();

            $transactions->getCollection()->transform(
                fn (Transaction $transaction) => $this->presentTransaction($transaction)
            );
        } else {
            $transactions = new LengthAwarePaginator(
                [],
                0,
                self::PAGE_SIZE,
                1,
                ['path' => $request->url(), 'query' => $request->query()],
            );
        }

        return Inertia::render('Reports/Index', [
            'filters' => $filters,
            'periodLabel' => $this->periodLabel($filters),
            'summary' => $summary,
            'transactions' => $transactions,
            'cashiers' => $request->user()->isAdmin()
                ? User::query()->where('role', 'cashier')->orderBy('name')->get(['id', 'name'])
                : [],
            'companyName' => 'TOKO MANDRIVA',
        ]);
    }

    public function pdf(Request $request)
    {
        $filters = $this->validatedFilters($request);
        $data = $this->exportData($filters, $request->user());

        return Pdf::loadView('reports.penjualan', [
            ...$data,
            'autoPrint' => false,
        ])->setPaper('a4', 'landscape')
            ->download('laporan-penjualan-' . $filters['start_date'] . '-' . $filters['end_date'] . '.pdf');
    }

    public function print(Request $request)
    {
        $filters = $this->validatedFilters($request);

        return view('reports.penjualan', [
            ...$this->exportData($filters, $request->user()),
            'autoPrint' => true,
        ]);
    }

    private function validatedFilters(Request $request): array
    {
        $isAdmin = $request->user()->isAdmin();
        $validated = $request->validate([
            'period' => ['nullable', 'in:daily,weekly,monthly,yearly,custom'],
            'date' => ['nullable', 'date_format:Y-m-d'],
            'month' => ['nullable', 'integer', 'between:1,12'],
            'year' => ['nullable', 'integer', 'between:2000,2100'],
            'start_date' => ['nullable', 'date_format:Y-m-d'],
            'end_date' => ['nullable', 'date_format:Y-m-d'],
            'customer' => ['nullable', 'string', 'max:100'],
            'invoice' => ['nullable', 'string', 'max:100'],
            'product' => ['nullable', 'string', 'max:100'],
            'payment_method' => ['nullable', 'in:cash,qris'],
            'payment_status' => ['nullable', 'in:pending,pending_verification,paid,rejected,cancelled'],
            'cashier_id' => $isAdmin
                ? ['nullable', 'integer', 'exists:users,id']
                : ['prohibited'],
        ]);

        $period = $validated['period'] ?? 'monthly';
        $today = today();

        switch ($period) {
            case 'daily':
                $date = Carbon::parse($validated['date'] ?? $today->toDateString());
                $start = $date->copy()->startOfDay();
                $end = $date->copy()->endOfDay();
                break;
            case 'weekly':
                $date = Carbon::parse($validated['date'] ?? $today->toDateString());
                $start = $date->copy()->startOfWeek();
                $end = $date->copy()->endOfWeek();
                break;
            case 'yearly':
                $year = (int) ($validated['year'] ?? $today->year);
                $start = Carbon::create($year, 1, 1)->startOfDay();
                $end = Carbon::create($year, 12, 31)->endOfDay();
                break;
            case 'custom':
                if (empty($validated['start_date']) || empty($validated['end_date'])) {
                    throw ValidationException::withMessages([
                        'start_date' => 'Tanggal mulai dan tanggal akhir wajib diisi untuk periode khusus.',
                    ]);
                }
                if ($validated['start_date'] > $validated['end_date']) {
                    throw ValidationException::withMessages([
                        'end_date' => 'Tanggal akhir harus sama atau setelah tanggal mulai.',
                    ]);
                }
                $start = Carbon::parse($validated['start_date'])->startOfDay();
                $end = Carbon::parse($validated['end_date'])->endOfDay();
                break;
            case 'monthly':
            default:
                $month = (int) ($validated['month'] ?? $today->month);
                $year = (int) ($validated['year'] ?? $today->year);
                $start = Carbon::create($year, $month, 1)->startOfMonth();
                $end = $start->copy()->endOfMonth();
                break;
        }

        return [
            'period' => $period,
            'date' => $validated['date'] ?? $today->toDateString(),
            'month' => $validated['month'] ?? $today->month,
            'year' => $validated['year'] ?? $today->year,
            'start_date' => $start->toDateString(),
            'end_date' => $end->toDateString(),
            'customer' => trim($validated['customer'] ?? ''),
            'invoice' => trim($validated['invoice'] ?? ''),
            'product' => trim($validated['product'] ?? ''),
            'payment_method' => $validated['payment_method'] ?? '',
            'payment_status' => array_key_exists('payment_status', $validated)
                ? ($validated['payment_status'] ?? '')
                : 'paid',
            'cashier_id' => $isAdmin ? ($validated['cashier_id'] ?? '') : '',
        ];
    }

    private function transactionQuery(array $filters, User $user): Builder
    {
        return $this->applyFilters(Transaction::query(), $filters, $user);
    }

    private function applyFilters(Builder $query, array $filters, User $user): Builder
    {
        $query->whereBetween('tanggal', [$filters['start_date'], $filters['end_date']]);

        if (!$user->isAdmin()) {
            $query->where('kasir_id', $user->id);
        } elseif ($filters['cashier_id'] !== '') {
            $query->where('kasir_id', $filters['cashier_id']);
        }

        if ($filters['customer'] !== '') {
            if (Schema::hasTable('tbl_pelanggan')) {
                $query->whereHas('customer', function (Builder $customerQuery) use ($filters): void {
                    $customerQuery->where(
                        'nama_pelanggan',
                        'like',
                        $this->likePattern($filters['customer']),
                    );
                });
            } else {
                $query->whereRaw('1 = 0');
            }
        }

        if ($filters['invoice'] !== '') {
            $query->where('invoice_number', 'like', $this->likePattern($filters['invoice']));
        }

        if ($filters['product'] !== '') {
            if (Schema::hasTable('tbl_detail_transaksi')) {
                $query->whereHas('details', function (Builder $detailQuery) use ($filters): void {
                    $detailQuery->where('nama_produk', 'like', $this->likePattern($filters['product']));
                });
            } else {
                $query->whereRaw('1 = 0');
            }
        }

        if ($filters['payment_method'] !== '') {
            $query->where('payment_method', $filters['payment_method']);
        }

        if ($filters['payment_status'] !== '') {
            $query->where('payment_status', $filters['payment_status']);
        }

        return $query;
    }

    private function summary(array $filters, User $user): array
    {
        if (!Schema::hasTable('tbl_transaksi')) {
            return [
                'total_revenue' => 0,
                'total_transactions' => 0,
                'total_products' => 0,
                'total_discount' => 0,
                'total_customers' => 0,
                'membership_sales' => 0,
                'membership_transactions' => 0,
                'membership_discounts' => 0,
                'points_earned' => 0,
            ];
        }

        $hasPaymentStatus = Schema::hasColumn('tbl_transaksi', 'payment_status');
        $paidCase = $hasPaymentStatus ? 'CASE WHEN payment_status = ? THEN %s ELSE 0 END' : '%s';
        $membershipDiscountExpression = Schema::hasColumn('tbl_transaksi', 'membership_discount')
            ? 'COALESCE(SUM(' . sprintf($paidCase, 'membership_discount') . '), 0)'
            : '0';
        $pointsEarnedExpression = Schema::hasColumn('tbl_transaksi', 'points_earned')
            ? 'COALESCE(SUM(' . sprintf($paidCase, 'points_earned') . '), 0)'
            : '0';
        $revenueExpression = 'COALESCE(SUM(' . sprintf($paidCase, 'total_belanja') . '), 0)';
        $discountExpression = 'COALESCE(SUM(' . sprintf($paidCase, 'diskon') . '), 0)';
        $aggregateBindings = $hasPaymentStatus ? ['paid', 'paid'] : [];
        if ($hasPaymentStatus && Schema::hasColumn('tbl_transaksi', 'membership_discount')) {
            $aggregateBindings[] = 'paid';
        }
        if ($hasPaymentStatus && Schema::hasColumn('tbl_transaksi', 'points_earned')) {
            $aggregateBindings[] = 'paid';
        }

        $aggregate = (clone $this->transactionQuery($filters, $user))
            ->selectRaw(
                'COUNT(*) as total_transactions,
                ' . $revenueExpression . ' as total_revenue,
                ' . $discountExpression . ' as total_discount,
                COUNT(DISTINCT id_pelanggan) as total_customers,
                ' . $membershipDiscountExpression . ' as membership_discounts,
                ' . $pointsEarnedExpression . ' as points_earned',
                $aggregateBindings,
            )
            ->first();

        $totalProducts = 0;
        if (Schema::hasTable('tbl_detail_transaksi')) {
            $totalProducts = (int) TransactionDetail::query()
                ->whereHas('transaction', function (Builder $query) use ($filters, $user): void {
                    $this->applyFilters($query, $filters, $user);
                    if (Schema::hasColumn('tbl_transaksi', 'payment_status')) {
                        $query->where('payment_status', 'paid');
                    }
                })
                ->sum('jumlah');
        }

        $membershipSales = 0.0;
        $membershipTransactions = 0;
        if (Schema::hasTable('memberships')) {
            $membershipQuery = (clone $this->transactionQuery($filters, $user))
                ->whereIn('id_pelanggan', Membership::query()->select('customer_id'));
            if ($hasPaymentStatus) {
                $membershipQuery->where('payment_status', 'paid');
            }
            $membershipSales = (float) (clone $membershipQuery)->sum('total_belanja');
            $membershipTransactions = (int) $membershipQuery->count();
        }

        return [
            'total_revenue' => (float) $aggregate->total_revenue,
            'total_transactions' => (int) $aggregate->total_transactions,
            'total_products' => $totalProducts,
            'total_discount' => (float) $aggregate->total_discount,
            'total_customers' => (int) $aggregate->total_customers,
            'membership_sales' => $membershipSales,
            'membership_transactions' => $membershipTransactions,
            'membership_discounts' => (float) $aggregate->membership_discounts,
            'points_earned' => (int) $aggregate->points_earned,
        ];
    }

    private function exportData(array $filters, User $user): array
    {
        $transactions = $this->transactionQuery($filters, $user)
            ->with(['customer', 'details', 'cashier'])
            ->orderByDesc('tanggal')
            ->orderByDesc('id_transaksi')
            ->get()
            ->map(fn (Transaction $transaction) => $this->presentTransaction($transaction));

        return [
            'transactions' => $transactions,
            'filters' => $filters,
            'periodLabel' => $this->periodLabel($filters),
            'summary' => $this->summary($filters, $user),
            'companyName' => 'TOKO MANDRIVA',
            'printedAt' => now(),
        ];
    }

    private function presentTransaction(Transaction $transaction): array
    {
        $details = $transaction->details ?? collect();
        $invoiceNumber = $transaction->invoice_number;

        if (!$invoiceNumber) {
            $date = $transaction->tanggal
                ? Carbon::parse($transaction->tanggal)
                : now();
            $invoiceNumber = sprintf('INV/%s/%04d', $date->format('my'), $transaction->id_transaksi);
        }

        return [
            'id_transaksi' => $transaction->id_transaksi,
            'tanggal' => $transaction->tanggal?->toDateString(),
            'invoice_number' => $invoiceNumber,
            'nama_pelanggan' => $transaction->customer?->nama_pelanggan ?: 'Pelanggan Umum',
            'products' => $details->map(fn (TransactionDetail $detail) => [
                'nama_produk' => $detail->nama_produk ?: 'Produk',
                'jumlah' => (int) $detail->jumlah,
                'harga' => (float) $detail->harga,
            ])->values()->all(),
            'total_qty' => (int) $details->sum('jumlah'),
            'diskon' => (float) ($transaction->diskon ?? 0),
            'membership_discount' => (float) ($transaction->membership_discount ?? 0),
            'points_earned' => (int) ($transaction->points_earned ?? 0),
            'total_belanja' => (float) $transaction->total_belanja,
            'payment_method' => $transaction->payment_method,
            'payment_method_label' => $transaction->payment_method === 'qris' ? 'QRIS' : 'Tunai',
            'payment_status' => $transaction->payment_status ?? 'paid',
            'kasir' => $transaction->cashier?->name ?: 'Tidak diketahui',
        ];
    }

    private function periodLabel(array $filters): string
    {
        return match ($filters['period']) {
            'daily' => 'Harian: ' . Carbon::parse($filters['start_date'])->format('d/m/Y'),
            'weekly' => 'Mingguan: ' . Carbon::parse($filters['start_date'])->format('d/m/Y')
                . ' - ' . Carbon::parse($filters['end_date'])->format('d/m/Y'),
            'yearly' => 'Tahunan: ' . Carbon::parse($filters['start_date'])->format('Y'),
            'custom' => 'Periode khusus: ' . Carbon::parse($filters['start_date'])->format('d/m/Y')
                . ' - ' . Carbon::parse($filters['end_date'])->format('d/m/Y'),
            default => 'Bulanan: ' . Carbon::parse($filters['start_date'])->format('m/Y'),
        };
    }

    private function likePattern(string $value): string
    {
        return '%' . addcslashes($value, '\\%_') . '%';
    }
}
