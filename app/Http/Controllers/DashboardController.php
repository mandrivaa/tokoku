<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Membership;
use App\Models\MembershipPointEntry;
use App\Models\Product;
use App\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $hasProducts = Schema::hasTable('products');
        $hasCustomers = Schema::hasTable('tbl_pelanggan');
        $hasTransactions = Schema::hasTable('tbl_transaksi');
        $hasPaymentStatus = $hasTransactions && Schema::hasColumn('tbl_transaksi', 'payment_status');

        $today = today();
        $weekStart = $today->copy()->subDays(6);
        $weeklyTotals = $hasTransactions
            ? Transaction::query()
                ->when($hasPaymentStatus, fn ($query) => $query->where('payment_status', 'paid'))
                ->whereBetween('tanggal', [$weekStart->toDateString(), $today->toDateString()])
                ->selectRaw('DATE(tanggal) as sale_date, SUM(total_belanja) as total, COUNT(*) as transaction_count')
                ->groupByRaw('DATE(tanggal)')
                ->get()
                ->keyBy('sale_date')
            : collect();

        $weeklySales = collect(range(0, 6))->map(function ($offset) use ($weekStart, $weeklyTotals) {
            $date = $weekStart->copy()->addDays($offset);
            $summary = $weeklyTotals->get($date->toDateString());

            return [
                'date' => $date->toDateString(),
                'total' => (float) ($summary->total ?? 0),
                'transactions' => (int) ($summary->transaction_count ?? 0),
            ];
        });

        $todaySales = $hasTransactions ? Transaction::query()
            ->when($hasPaymentStatus, fn ($query) => $query->where('payment_status', 'paid'))
            ->whereDate('tanggal', today())
            ->sum('total_belanja') : 0;
        $todayTransactions = $hasTransactions ? Transaction::query()
            ->when($hasPaymentStatus, fn ($query) => $query->where('payment_status', 'paid'))
            ->whereDate('tanggal', today())
            ->count() : 0;
        $monthlySales = $hasTransactions ? Transaction::query()
            ->when($hasPaymentStatus, fn ($query) => $query->where('payment_status', 'paid'))
            ->whereMonth('tanggal', now()->month)
            ->whereYear('tanggal', now()->year)
            ->sum('total_belanja') : 0;
        $totalRevenue = $hasTransactions ? Transaction::query()
            ->when($hasPaymentStatus, fn ($query) => $query->where('payment_status', 'paid'))
            ->sum('total_belanja') : 0;
        $totalStock = $hasProducts ? Product::sum('stock') : 0;
        $lowStockProducts = $hasProducts ? Product::where('stock', '<=', 5)->count() : 0;
        $averageOrderValue = $todayTransactions > 0 ? ($todaySales / $todayTransactions) : 0;

        $stats = [
            'products' => $hasProducts ? Product::count() : 0,
            'customers' => $hasCustomers ? Customer::count() : 0,
            'transactions' => $hasTransactions ? Transaction::count() : 0,
            'today_transactions' => (int) $todayTransactions,
            'today_sales' => (float) $todaySales,
            'monthly_sales' => (float) $monthlySales,
            'revenue' => (float) $totalRevenue,
            'stock' => (int) $totalStock,
            'low_stock_products' => (int) $lowStockProducts,
            'average_order_value' => (float) $averageOrderValue,
        ];

        $membershipStats = null;
        if ($request->user()->isAdmin() && Schema::hasTable('memberships')) {
            $membershipStats = [
                'members' => Membership::count(),
                'active_members' => Membership::where('is_active', true)->count(),
                'new_this_month' => Membership::whereBetween('joined_at', [now()->startOfMonth()->toDateString(), now()->endOfMonth()->toDateString()])->count(),
                'points_issued' => (int) MembershipPointEntry::where('direction', 'in')->sum('points'),
                'points_redeemed' => (int) MembershipPointEntry::where('entry_type', 'redemption')->sum('points'),
                'member_sales' => $hasTransactions && Schema::hasColumn('tbl_transaksi', 'id_pelanggan')
                    ? (float) Transaction::query()
                        ->when($hasPaymentStatus, fn ($query) => $query->where('payment_status', 'paid'))
                        ->whereMonth('tanggal', now()->month)
                        ->whereYear('tanggal', now()->year)
                        ->whereIn('id_pelanggan', Membership::query()->select('customer_id'))
                        ->sum('total_belanja')
                    : 0,
            ];
        }

        $recentTransactions = $hasTransactions ? Transaction::with('customer', 'details')
            ->orderByDesc('id_transaksi')
            ->limit(6)
            ->get() : collect();

        return Inertia::render('Dashboard', [
            'stats' => $stats,
            'recentTransactions' => $recentTransactions,
            'weeklySales' => $weeklySales,
            'membershipStats' => $membershipStats,
        ]);
    }
}
