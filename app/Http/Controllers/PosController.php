<?php

namespace App\Http\Controllers;

use App\Models\Membership;
use App\Models\MembershipPromotion;
use App\Models\Product;
use App\Models\Transaction;
use App\Models\TransactionDetail;
use App\Services\MembershipService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class PosController extends Controller
{
    public function index(Request $request)
    {
        $products = Product::query()->where('is_active', true);

        if ($request->user()?->isPelanggan()) {
            $products->where('stock', '>', 0);
        }

        return Inertia::render('Pos/Index', [
            'products' => $products->orderBy('name')->get()->map(function (Product $product) {
                return [
                    'id' => $product->id,
                    'name' => $product->name,
                    'sku' => $product->sku,
                    'barcode' => $product->barcode,
                    'price' => $product->price,
                    'stock' => $product->stock,
                    'image_url' => $product->image_path ? Storage::disk('public')->url($product->image_path) : null,
                ];
            }),
            'customers' => collect(),
            'membershipPromotions' => $request->user()?->isPelanggan()
                ? collect()
                : MembershipPromotion::query()
                    ->where('is_active', true)
                    ->where(function ($query): void {
                        $query->whereNull('starts_at')->orWhere('starts_at', '<=', now());
                    })
                    ->where(function ($query): void {
                        $query->whereNull('ends_at')->orWhere('ends_at', '>=', now());
                    })
                    ->get(['id', 'name', 'discount_type', 'discount_value', 'minimum_purchase', 'maximum_discount']),
        ]);
    }

    public function store(Request $request, MembershipService $membershipService)
    {
        if (
            $request->user()?->isPelanggan()
            && $request->filled('payment_method')
            && $request->input('payment_method') !== 'qris'
        ) {
            abort(403, 'Akses ditolak. Pelanggan hanya dapat menyelesaikan transaksi menggunakan QRIS.');
        }

        if ($request->user()?->isPelanggan() && (float) $request->input('diskon', 0) > 0) {
            abort(403, 'Akses ditolak. Pelanggan tidak dapat menetapkan diskon transaksi.');
        }

        $hasCustomers = Schema::hasTable('tbl_pelanggan');
        $hasTransactions = Schema::hasTable('tbl_transaksi');

        if (!$hasCustomers && $request->filled('customer_id')) {
            return back()->withErrors(['customer_id' => 'Basis data pelanggan belum tersedia.']);
        }

        if (!$hasTransactions) {
            abort(503, 'Basis data transaksi belum tersedia.');
        }

        $validated = $request->validate([
            'customer_id' => $request->user()->isPelanggan()
                ? ['prohibited']
                : ['nullable', 'exists:tbl_pelanggan,id_pelanggan'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.id' => ['required', 'exists:products,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'diskon' => ['nullable', 'numeric', 'min:0'],
        ]);

        return DB::transaction(function () use ($validated, $request, $membershipService) {
            $quantities = collect($validated['items'])
                ->groupBy('id')
                ->map(fn ($items) => $items->sum('quantity'));
            $products = Product::query()
                ->whereIn('id', $quantities->keys())
                ->lockForUpdate()
                ->get()
                ->keyBy('id');
            $lineItems = [];
            $subtotal = 0;

            foreach ($quantities as $productId => $quantity) {
                $product = $products->get($productId);

                if (!$product || !$product->is_active || $product->stock < $quantity) {
                    throw ValidationException::withMessages([
                        'items' => !$product || !$product->is_active
                            ? 'Produk tidak tersedia untuk transaksi.'
                            : 'Stok produk ' . $product->name . ' tidak mencukupi.',
                    ]);
                }

                $subtotal += (float) $product->price * $quantity;
                $lineItems[] = ['product' => $product, 'quantity' => $quantity];
            }

            $manualDiscount = $request->user()->isPelanggan()
                ? 0
                : (float) ($validated['diskon'] ?? 0);

            if ($manualDiscount > $subtotal) {
                throw ValidationException::withMessages([
                    'diskon' => 'Diskon tidak boleh melebihi subtotal belanja.',
                ]);
            }

            $membership = $request->user()->isPelanggan() || empty($validated['customer_id'])
                ? null
                : Membership::query()->where('customer_id', $validated['customer_id'])->first();
            $promotion = $membershipService->promotionFor($subtotal, $membership);
            $membershipDiscount = $promotion['discount'];
            $discount = $manualDiscount + $membershipDiscount;

            if ($discount > $subtotal) {
                throw ValidationException::withMessages([
                    'diskon' => 'Diskon transaksi dan diskon member tidak boleh melebihi subtotal belanja.',
                ]);
            }

            $total = $subtotal - $discount;
            $transaction = Transaction::create([
                'tanggal' => now()->toDateString(),
                'id_pelanggan' => $validated['customer_id'] ?? null,
                'total_belanja' => $total,
                'diskon' => $discount,
                'membership_discount' => $membershipDiscount,
                'payment_method' => 'qris',
                'payment_amount' => 0,
                'payment_status' => 'pending',
                'kasir_id' => $request->user()->id,
            ]);

            $transaction->invoice_number = sprintf(
                'INV/%s/%04d',
                now()->format('my'),
                $transaction->id_transaksi,
            );
            $transaction->save();

            foreach ($lineItems as $lineItem) {
                $product = $lineItem['product'];
                $product->decrement('stock', $lineItem['quantity']);

                TransactionDetail::create([
                    'id_transaksi' => $transaction->id_transaksi,
                    'id_produk' => $product->id,
                    'nama_produk' => $product->name,
                    'jumlah' => $lineItem['quantity'],
                    'harga' => $product->price,
                ]);
            }

            $transaction->paymentEvents()->create([
                'actor_id' => $request->user()->id,
                'event_type' => 'checkout',
                'new_status' => 'pending',
                'created_at' => now(),
            ]);

            return redirect()->route('payments.show', $transaction->id_transaksi)
                ->with('success', 'Transaksi dibuat. Selesaikan pembayaran QRIS dan unggah bukti pembayaran.');
        });
    }
}
