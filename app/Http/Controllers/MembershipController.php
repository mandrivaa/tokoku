<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\LoyaltySetting;
use App\Models\Membership;
use App\Models\MembershipPointEntry;
use App\Models\MembershipPromotion;
use App\Models\MembershipReward;
use App\Models\RewardRedemption;
use App\Models\Transaction;
use App\Services\MembershipService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class MembershipController extends Controller
{
    public function __construct(private readonly MembershipService $membershipService)
    {
    }

    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(['all', 'active', 'inactive'])],
            'period' => ['nullable', Rule::in(['all', 'this_month', 'last_month'])],
        ]);

        $membersQuery = Membership::query()
            ->with('customer')
            ->withSum(['pointEntries as points_earned' => fn (Builder $query) => $query->where('direction', 'in')], 'points')
            ->withSum(['pointEntries as points_spent' => fn (Builder $query) => $query->where('direction', 'out')], 'points')
            ->orderByDesc('id');

        if (($filters['search'] ?? '') !== '') {
            $term = '%' . $filters['search'] . '%';
            $membersQuery->where(function (Builder $query) use ($term): void {
                $query->where('member_number', 'like', $term)
                    ->orWhereHas('customer', function (Builder $customerQuery) use ($term): void {
                        $customerQuery->where('nama_pelanggan', 'like', $term)
                            ->orWhere('phone', 'like', $term)
                            ->orWhere('email', 'like', $term);
                    });
            });
        }

        if (($filters['status'] ?? 'all') !== 'all') {
            $membersQuery->where('is_active', $filters['status'] === 'active');
        }

        if (($filters['period'] ?? 'all') === 'this_month') {
            $membersQuery->whereBetween('joined_at', [now()->startOfMonth()->toDateString(), now()->endOfMonth()->toDateString()]);
        } elseif (($filters['period'] ?? 'all') === 'last_month') {
            $membersQuery->whereBetween('joined_at', [now()->subMonthNoOverflow()->startOfMonth()->toDateString(), now()->subMonthNoOverflow()->endOfMonth()->toDateString()]);
        }

        $startOfMonth = now()->startOfMonth()->toDateString();
        $endOfMonth = now()->endOfMonth()->toDateString();
        $monthlyMembershipSales = 0;
        $monthlyRegularSales = 0;
        if (Schema::hasTable('tbl_transaksi')) {
            $monthlyMembershipSales = (float) Transaction::query()
                ->whereBetween('tanggal', [$startOfMonth, $endOfMonth])
                ->whereIn('id_pelanggan', Membership::query()->select('customer_id'))
                ->sum('total_belanja');

            $monthlyRegularSales = (float) Transaction::query()
                ->whereBetween('tanggal', [$startOfMonth, $endOfMonth])
                ->where(function (Builder $query): void {
                    $query->whereNull('id_pelanggan')
                        ->orWhereNotIn('id_pelanggan', Membership::query()->select('customer_id'));
                })
                ->sum('total_belanja');
        }

        $growth = collect(range(5, 0))->map(function (int $monthsAgo): array {
            $month = now()->subMonthsNoOverflow($monthsAgo);

            return [
                'label' => $month->translatedFormat('M'),
                'count' => Membership::query()
                    ->whereBetween('joined_at', [$month->copy()->startOfMonth()->toDateString(), $month->copy()->endOfMonth()->toDateString()])
                    ->count(),
            ];
        });

        return Inertia::render('Memberships/Index', [
            'members' => $membersQuery->paginate(15)->withQueryString(),
            'filters' => [
                'search' => $filters['search'] ?? '',
                'status' => $filters['status'] ?? 'all',
                'period' => $filters['period'] ?? 'all',
            ],
            'summary' => [
                'members' => Membership::count(),
                'active_members' => Membership::where('is_active', true)->count(),
                'new_this_month' => Membership::whereBetween('joined_at', [$startOfMonth, $endOfMonth])->count(),
                'points_issued' => (int) MembershipPointEntry::where('direction', 'in')->sum('points'),
                'points_redeemed' => (int) MembershipPointEntry::where('entry_type', 'redemption')->sum('points'),
                'member_sales' => $monthlyMembershipSales,
                'regular_sales' => $monthlyRegularSales,
            ],
            'growth' => $growth,
            'rewards' => MembershipReward::orderBy('name')->get(),
            'promotions' => MembershipPromotion::orderByDesc('id')->get(),
            'settings' => LoyaltySetting::find(1),
        ]);
    }

    public function customerSearch(Request $request)
    {
        $term = trim((string) $request->query('term', ''));

        if (mb_strlen($term) < 2) {
            return response()->json(['customers' => []]);
        }

        $pattern = '%' . $term . '%';
        $customers = Customer::query()
            ->with(['membership' => function ($query): void {
                $query->withSum(['pointEntries as points_earned' => fn (Builder $entries) => $entries->where('direction', 'in')], 'points')
                    ->withSum(['pointEntries as points_spent' => fn (Builder $entries) => $entries->where('direction', 'out')], 'points');
            }])
            ->where(function (Builder $query) use ($pattern, $term): void {
                $query->where('nama_pelanggan', 'like', $pattern)
                    ->orWhere('phone', 'like', $pattern)
                    ->orWhere('email', 'like', $pattern)
                    ->orWhereHas('membership', fn (Builder $membershipQuery) => $membershipQuery
                        ->where('member_number', 'like', $pattern)
                        ->orWhere('qr_token', $term));
            })
            ->orderBy('nama_pelanggan')
            ->limit(15)
            ->get()
            ->map(function (Customer $customer): array {
                $membership = $customer->membership;
                $balance = $membership
                    ? (int) ($membership->points_earned ?? 0) - (int) ($membership->points_spent ?? 0)
                    : 0;

                return [
                    'id_pelanggan' => $customer->id_pelanggan,
                    'nama_pelanggan' => $customer->nama_pelanggan,
                    'phone' => $customer->phone,
                    'email' => $customer->email,
                    'membership' => $membership ? [
                        'id' => $membership->id,
                        'member_number' => $membership->member_number,
                        'is_active' => $membership->is_active,
                        'points_balance' => $balance,
                    ] : null,
                ];
            });

        return response()->json(['customers' => $customers]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'customer_id' => ['nullable', 'integer', 'exists:tbl_pelanggan,id_pelanggan'],
            'nama_pelanggan' => ['required_without:customer_id', 'nullable', 'string', 'max:100'],
            'phone' => ['required_without:customer_id', 'nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'kota' => ['nullable', 'string', 'max:50'],
        ]);

        return DB::transaction(function () use ($validated) {
            if (!empty($validated['customer_id'])) {
                $customer = Customer::query()->lockForUpdate()->findOrFail($validated['customer_id']);
            } else {
                if (Customer::query()->where('phone', $validated['phone'])->exists()) {
                    return back()->withErrors([
                        'phone' => 'Nomor telepon sudah terdaftar. Pilih pelanggan yang sudah ada agar data tidak duplikat.',
                    ])->withInput();
                }

                $customer = Customer::create([
                    'nama_pelanggan' => $validated['nama_pelanggan'],
                    'phone' => $validated['phone'],
                    'email' => $validated['email'] ?? null,
                    'kota' => $validated['kota'] ?: 'Belum diisi',
                ]);
            }

            if (Membership::query()->where('customer_id', $customer->id_pelanggan)->exists()) {
                return back()->withErrors([
                    'customer_id' => 'Pelanggan ini sudah terdaftar sebagai member.',
                ])->withInput();
            }

            Membership::create([
                'customer_id' => $customer->id_pelanggan,
                'member_number' => $this->membershipService->allocateMemberNumber(),
                'qr_token' => $this->membershipService->newQrToken(),
                'joined_at' => today(),
                'is_active' => true,
            ]);

            return redirect()->route('memberships.index')->with('success', 'Pelanggan berhasil didaftarkan sebagai member.');
        });
    }

    public function show(Membership $membership): Response
    {
        $membership->load('customer');
        $points = $membership->pointEntries()
            ->with(['redemption.reward', 'transaction'])
            ->orderByDesc('id')
            ->paginate(10, ['*'], 'points_page')
            ->withQueryString();

        $transactions = Schema::hasTable('tbl_transaksi')
            ? Transaction::query()
                ->with('details')
                ->where('id_pelanggan', $membership->customer_id)
                ->orderByDesc('id_transaksi')
                ->paginate(10, ['*'], 'transactions_page')
                ->withQueryString()
            : new LengthAwarePaginator([], 0, 10, 1, ['path' => request()->url()]);

        return Inertia::render('Memberships/Show', [
            'membership' => $membership,
            'pointsBalance' => $membership->pointBalance(),
            'totalPointsEarned' => (int) $membership->pointEntries()->where('direction', 'in')->sum('points'),
            'points' => $points,
            'transactions' => $transactions,
            'rewards' => MembershipReward::where('is_active', true)->orderBy('points_cost')->get(),
        ]);
    }

    public function updateStatus(Request $request, Membership $membership)
    {
        $validated = $request->validate(['is_active' => ['required', 'boolean']]);
        $membership->update($validated);

        return back()->with('success', 'Status membership berhasil diperbarui.');
    }

    public function updateSettings(Request $request)
    {
        $validated = $request->validate([
            'spend_per_point' => ['required', 'integer', 'min:1', 'max:1000000000'],
            'minimum_purchase' => ['required', 'integer', 'min:0', 'max:1000000000'],
            'points_active' => ['required', 'boolean'],
        ]);

        LoyaltySetting::updateOrCreate(['id' => 1], $validated);

        return back()->with('success', 'Pengaturan poin loyalitas berhasil disimpan.');
    }

    public function storeReward(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:2000'],
            'points_cost' => ['required', 'integer', 'min:1', 'max:1000000000'],
            'stock' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['required', 'boolean'],
        ]);

        MembershipReward::create($validated);

        return back()->with('success', 'Reward berhasil ditambahkan.');
    }

    public function updateReward(Request $request, MembershipReward $reward)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:2000'],
            'points_cost' => ['required', 'integer', 'min:1', 'max:1000000000'],
            'stock' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['required', 'boolean'],
        ]);

        $reward->update($validated);

        return back()->with('success', 'Reward berhasil diperbarui.');
    }

    public function storePromotion(Request $request)
    {
        $validated = $this->validatedPromotion($request);
        MembershipPromotion::create($validated);

        return back()->with('success', 'Promo member berhasil ditambahkan.');
    }

    public function updatePromotion(Request $request, MembershipPromotion $promotion)
    {
        $validated = $this->validatedPromotion($request);
        $promotion->update($validated);

        return back()->with('success', 'Promo member berhasil diperbarui.');
    }

    public function adjustPoints(Request $request, Membership $membership)
    {
        $validated = $request->validate([
            'direction' => ['required', Rule::in(['in', 'out'])],
            'points' => ['required', 'integer', 'min:1', 'max:1000000000'],
            'description' => ['required', 'string', 'max:500'],
        ]);

        DB::transaction(function () use ($membership, $validated, $request): void {
            $lockedMembership = Membership::query()->lockForUpdate()->findOrFail($membership->id);
            $balance = $lockedMembership->pointBalance();

            if ($validated['direction'] === 'out' && $balance < $validated['points']) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'points' => 'Saldo poin tidak mencukupi untuk penyesuaian ini.',
                ]);
            }

            MembershipPointEntry::create([
                'membership_id' => $lockedMembership->id,
                'performed_by' => $request->user()->id,
                'entry_type' => 'adjustment',
                'direction' => $validated['direction'],
                'points' => $validated['points'],
                'balance_after' => $validated['direction'] === 'in'
                    ? $balance + $validated['points']
                    : $balance - $validated['points'],
                'description' => $validated['description'],
            ]);
        });

        return back()->with('success', 'Poin member berhasil disesuaikan.');
    }

    public function redeem(Request $request, Membership $membership, MembershipReward $reward)
    {
        $validated = $request->validate([
            'idempotency_key' => ['required', 'string', 'max:64'],
        ]);

        $this->membershipService->redeem(
            $membership,
            $reward,
            (int) $request->user()->id,
            $validated['idempotency_key'],
        );

        return back()->with('success', 'Reward berhasil ditukarkan.');
    }

    public function lookup(string $token)
    {
        $membership = Membership::query()
            ->with('customer')
            ->where('qr_token', $token)
            ->firstOrFail();

        return response()->json([
            'member_number' => $membership->member_number,
            'name' => $membership->customer->nama_pelanggan,
            'is_active' => $membership->is_active,
            'points_balance' => $membership->pointBalance(),
        ]);
    }

    private function promotionRules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'discount_type' => ['required', Rule::in(['percentage', 'fixed'])],
            'discount_value' => ['required', 'numeric', 'gt:0', 'max:1000000000'],
            'minimum_purchase' => ['required', 'numeric', 'min:0', 'max:1000000000'],
            'maximum_discount' => ['nullable', 'numeric', 'min:0', 'max:1000000000'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'is_active' => ['required', 'boolean'],
        ];
    }

    private function validatedPromotion(Request $request): array
    {
        $validated = $request->validate($this->promotionRules());

        if ($validated['discount_type'] === 'percentage' && $validated['discount_value'] > 100) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'discount_value' => 'Diskon persentase tidak boleh melebihi 100%.',
            ]);
        }

        return $validated;
    }
}
