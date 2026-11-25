<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use App\Models\ExpenseCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class ExpenseController extends Controller
{
    public function index()
    {
        $this->authorizeManagement();

        return Inertia::render('Expenses/Index', [
            'categories' => ExpenseCategory::where('is_active', true)->orderBy('name')->get(),
            'expenses' => Expense::with('category', 'creator')->latest('expense_date')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $this->authorizeManagement();

        $validated = $request->validate([
            'category_id' => ['required', 'exists:expense_categories,id'],
            'description' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'numeric', 'min:0'],
            'expense_date' => ['required', 'date'],
            'reference' => ['nullable', 'string', 'max:100'],
        ]);

        DB::transaction(function () use ($validated) {
            Expense::create([
                'category_id' => $validated['category_id'],
                'description' => $validated['description'],
                'amount' => $validated['amount'],
                'expense_date' => $validated['expense_date'],
                'reference' => $validated['reference'] ?? null,
                'created_by' => auth()->id(),
            ]);

        });

        return back()->with('success', 'Pengeluaran berhasil dicatat.');
    }

    protected function authorizeManagement(): void
    {
        if (!auth()->user()?->isAdmin()) {
            abort(403, 'Hanya admin yang dapat mengelola pengeluaran.');
        }
    }
}
