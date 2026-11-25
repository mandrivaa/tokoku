<?php

namespace App\Http\Controllers;

use App\Models\ExpenseCategory;
use Illuminate\Http\Request;

class ExpenseCategoryController extends Controller
{
    public function store(Request $request)
    {
        $this->authorizeManagement();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'type' => ['nullable', 'in:operational,marketing,other'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        ExpenseCategory::create($validated);

        return back()->with('success', 'Kategori pengeluaran berhasil ditambahkan.');
    }

    protected function authorizeManagement(): void
    {
        if (!auth()->user()?->isAdmin()) {
            abort(403, 'Hanya admin yang dapat mengelola kategori pengeluaran.');
        }
    }
}
