<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;

class CustomerController extends Controller
{
    public function index()
    {
        return Inertia::render('Customers/Index', [
            'customers' => Schema::hasTable('tbl_pelanggan') ? Customer::orderBy('id_pelanggan')->get() : collect(),
            'canManageCustomers' => auth()->user()?->isAdmin() ?? false,
        ]);
    }

    public function store(Request $request)
    {
        if (!$request->user()?->isAdmin()) {
            abort(403, 'Akses ditolak. Hanya administrator yang dapat mengelola pelanggan.');
        }
        if (!Schema::hasTable('tbl_pelanggan')) {
            abort(503, 'Database pelanggan belum tersedia.');
        }

        $validated = $request->validate([
            'nama_pelanggan' => ['required', 'string', 'max:100'],
            'kota' => ['required', 'string', 'max:50'],
        ]);

        Customer::create($validated);

        return redirect()->route('customers.index')->with('success', 'Pelanggan berhasil ditambahkan.');
    }

    public function update(Request $request, Customer $customer)
    {
        if (!$request->user()?->isAdmin()) {
            abort(403, 'Akses ditolak. Hanya administrator yang dapat mengelola pelanggan.');
        }
        if (!Schema::hasTable('tbl_pelanggan')) {
            abort(503, 'Database pelanggan belum tersedia.');
        }

        $validated = $request->validate([
            'nama_pelanggan' => ['required', 'string', 'max:100'],
            'kota' => ['required', 'string', 'max:50'],
        ]);

        $customer->update($validated);

        return redirect()->route('customers.index')->with('success', 'Pelanggan berhasil diperbarui.');
    }

    public function destroy(Customer $customer)
    {
        if (!auth()->user()?->isAdmin()) {
            abort(403, 'Akses ditolak. Hanya administrator yang dapat mengelola pelanggan.');
        }
        if (!Schema::hasTable('tbl_pelanggan')) {
            abort(503, 'Database pelanggan belum tersedia.');
        }

        if ($customer->membership()->exists()) {
            return back()->withErrors([
                'customer' => 'Pelanggan yang terdaftar sebagai member tidak dapat dihapus. Nonaktifkan membership untuk mempertahankan riwayat.',
            ]);
        }

        $customer->delete();

        return redirect()->route('customers.index')->with('success', 'Pelanggan berhasil dihapus.');
    }
}
