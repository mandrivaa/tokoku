<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\StockAdjustment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class StockAdjustmentController extends Controller
{
    public function index()
    {
        $this->authorizeManagement();

        return Inertia::render('StockAdjustments/Index', [
            'products' => Product::where('is_active', true)->orderBy('name')->get(),
            'adjustments' => StockAdjustment::with(['product', 'performer'])->latest()->get(),
        ]);
    }

    public function store(Request $request)
    {
        $this->authorizeManagement();

        $validated = $request->validate([
            'product_id' => ['required', 'exists:products,id'],
            'adjustment_type' => ['required', 'in:in,out'],
            'quantity' => ['required', 'integer', 'min:1'],
            'reason' => ['required', 'string', 'max:255'],
            'reference' => ['nullable', 'string', 'max:100'],
        ]);

        $product = Product::findOrFail($validated['product_id']);

        if ($validated['adjustment_type'] === 'out' && $product->stock < $validated['quantity']) {
            return back()->withErrors(['quantity' => 'Stok produk tidak mencukupi untuk pengurangan ini.']);
        }

        return DB::transaction(function () use ($product, $validated) {
            if ($validated['adjustment_type'] === 'in') {
                $product->increment('stock', $validated['quantity']);
            } else {
                $product->decrement('stock', $validated['quantity']);
            }

            StockAdjustment::create([
                'product_id' => $product->id,
                'adjustment_type' => $validated['adjustment_type'],
                'quantity' => $validated['quantity'],
                'reason' => $validated['reason'],
                'reference' => $validated['reference'] ?? null,
                'performed_by' => auth()->id(),
            ]);

            return redirect()->route('stock-adjustments.index')->with('success', 'Stok berhasil disesuaikan.');
        });
    }

    protected function authorizeManagement(): void
    {
        if (!auth()->user()?->isAdmin()) {
            abort(403, 'Hanya admin yang dapat melakukan penyesuaian stok.');
        }
    }
}
