<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;

class ProductController extends Controller
{
    public function index()
    {
        $this->authorizeManagement();

        $products = Product::with('category')->latest()->get()->map(function (Product $product) {
            return [
                'id' => $product->id,
                'category_id' => $product->category_id,
                'sku' => $product->sku,
                'barcode' => $product->barcode,
                'name' => $product->name,
                'description' => $product->description,
                'price' => $product->price,
                'cost_price' => $product->cost_price,
                'stock' => $product->stock,
                'image_path' => $product->image_path,
                'image_url' => $product->image_path ? Storage::disk('public')->url($product->image_path) : null,
                'category' => $product->category,
            ];
        });

        return Inertia::render('Products/Index', [
            'products' => $products,
            'categories' => Category::orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $this->authorizeManagement();

        if (!$request->filled('sku')) {
            do {
                $prefix = Str::upper(Str::slug($request->input('name') ?: 'barang', '-'));
                $prefix = Str::substr($prefix, 0, 12) ?: 'BRG';
                $sku = $prefix . '-' . Str::upper(Str::random(8));
            } while (Product::where('sku', $sku)->exists());

            $request->merge(['sku' => $sku]);
        }

        if (!$request->filled('barcode') || Product::where('barcode', $request->input('barcode'))->exists()) {
            $number = 8996001600269;

            while (Product::where('barcode', (string) $number)->exists()) {
                $number++;
            }

            $request->merge(['barcode' => (string) $number]);
        }

        $validated = $request->validate([
            'category_id' => ['nullable', 'exists:categories,id'],
            'sku' => ['required', 'string', 'max:50', 'unique:products,sku'],
            'barcode' => ['nullable', 'digits:13', 'unique:products,barcode'],
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string'],
            'price' => ['required', 'numeric', 'min:0'],
            'cost_price' => ['nullable', 'numeric', 'min:0'],
            'stock' => ['required', 'integer', 'min:0'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        if ($request->hasFile('image')) {
            $validated['image_path'] = $request->file('image')->store('products', 'public');
        }

        Product::create($validated);

        return redirect()->route('products.index')->with('success', 'Produk berhasil ditambahkan.');
    }

    public function update(Request $request, Product $product)
    {
        $this->authorizeManagement();

        $barcodeExists = $request->filled('barcode')
            && Product::where('barcode', $request->input('barcode'))
                ->whereKeyNot($product->id)
                ->exists();

        if ($barcodeExists) {
            $number = 8996001600269;

            while (Product::where('barcode', (string) $number)
                ->whereKeyNot($product->id)
                ->exists()) {
                $number++;
            }

            $request->merge(['barcode' => (string) $number]);
        }

        $validated = $request->validate([
            'category_id' => ['nullable', 'exists:categories,id'],
            'sku' => ['required', 'string', 'max:50', 'unique:products,sku,' . $product->id],
            'barcode' => ['nullable', 'digits:13', 'unique:products,barcode,' . $product->id],
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string'],
            'price' => ['required', 'numeric', 'min:0'],
            'cost_price' => ['nullable', 'numeric', 'min:0'],
            'stock' => ['required', 'integer', 'min:0'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        if ($request->hasFile('image')) {
            if ($product->image_path && Storage::disk('public')->exists($product->image_path)) {
                Storage::disk('public')->delete($product->image_path);
            }

            $validated['image_path'] = $request->file('image')->store('products', 'public');
        }

        $product->update($validated);

        return redirect()->route('products.index')->with('success', 'Produk berhasil diperbarui.');
    }

    public function destroy(Product $product)
    {
        $this->authorizeManagement();

        if ($product->image_path && Storage::disk('public')->exists($product->image_path)) {
            Storage::disk('public')->delete($product->image_path);
        }

        $product->delete();

        return redirect()->route('products.index')->with('success', 'Produk berhasil dihapus.');
    }

    protected function authorizeManagement(): void
    {
        if (!auth()->user()?->isAdmin()) {
            abort(403, 'Hanya admin yang dapat mengelola produk.');
        }
    }
}
