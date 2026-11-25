<?php

use App\Http\Controllers\CategoryController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExpenseCategoryController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\MembershipController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PosController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PurchaseController;
use App\Http\Controllers\ReportsController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (auth()->check()) {
        return redirect()->route(auth()->user()->landingRouteName());
    }

    return redirect()->route('login');
});

Route::middleware(['auth', 'verified', 'active'])->group(function () {
    Route::middleware('role:admin,cashier')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
        Route::get('/transactions', [TransactionController::class, 'index'])->name('transactions.index');
        Route::get('/transactions/{transaction}/receipt', [TransactionController::class, 'receipt'])->name('transactions.receipt');
        Route::get('/reports', [ReportsController::class, 'index'])->name('reports.index');
        Route::get('/reports/pdf', [ReportsController::class, 'pdf'])->name('reports.pdf');
        Route::get('/reports/print', [ReportsController::class, 'print'])->name('reports.print');
        Route::get('/customers', [CustomerController::class, 'index'])->name('customers.index');
        Route::get('/payments', [PaymentController::class, 'index'])->name('payments.index');
        Route::post('/payments/{transaction}/confirm', [PaymentController::class, 'confirm'])->name('payments.confirm');
        Route::get('/memberships/customer-search', [MembershipController::class, 'customerSearch'])->name('memberships.customer-search');
        Route::get('/memberships/lookup/{token}', [MembershipController::class, 'lookup'])->name('memberships.lookup');
        Route::post('/memberships/{membership}/rewards/{reward}', [MembershipController::class, 'redeem'])->name('memberships.redeem');
    });

    Route::middleware('role:admin,cashier,pelanggan')->group(function () {
        Route::get('/pos', [PosController::class, 'index'])->name('pos.index');
        Route::post('/pos', [PosController::class, 'store'])->name('pos.store');
        Route::get('/payments/{transaction}', [PaymentController::class, 'show'])->name('payments.show');
        Route::get('/payments/{transaction}/proof', [PaymentController::class, 'proof'])->name('payments.proof');
        Route::get('/payments/{transaction}/proofs/{event}', [PaymentController::class, 'proofEvent'])->name('payments.proof-event');
        Route::post('/payments/{transaction}/proof', [PaymentController::class, 'uploadProof'])->name('payments.proof.upload');
        Route::post('/payments/{transaction}/cancel', [PaymentController::class, 'cancel'])->name('payments.cancel');
    });

    Route::middleware('role:admin')->group(function () {
        Route::post('/payments/{transaction}/reject', [PaymentController::class, 'reject'])->name('payments.reject');
        Route::get('/memberships', [MembershipController::class, 'index'])->name('memberships.index');
        Route::post('/memberships', [MembershipController::class, 'store'])->name('memberships.store');
        Route::get('/memberships/{membership}', [MembershipController::class, 'show'])->name('memberships.show');
        Route::patch('/memberships/{membership}/status', [MembershipController::class, 'updateStatus'])->name('memberships.status');
        Route::post('/memberships/{membership}/points', [MembershipController::class, 'adjustPoints'])->name('memberships.points.adjust');
        Route::put('/membership-settings', [MembershipController::class, 'updateSettings'])->name('memberships.settings.update');
        Route::post('/membership-rewards', [MembershipController::class, 'storeReward'])->name('memberships.rewards.store');
        Route::put('/membership-rewards/{reward}', [MembershipController::class, 'updateReward'])->name('memberships.rewards.update');
        Route::post('/membership-promotions', [MembershipController::class, 'storePromotion'])->name('memberships.promotions.store');
        Route::put('/membership-promotions/{promotion}', [MembershipController::class, 'updatePromotion'])->name('memberships.promotions.update');

        Route::get('/categories', [CategoryController::class, 'index'])->name('categories.index');
        Route::post('/categories', [CategoryController::class, 'store'])->name('categories.store');
        Route::put('/categories/{category}', [CategoryController::class, 'update'])->name('categories.update');
        Route::delete('/categories/{category}', [CategoryController::class, 'destroy'])->name('categories.destroy');

        Route::get('/products', [ProductController::class, 'index'])->name('products.index');
        Route::post('/products', [ProductController::class, 'store'])->name('products.store');
        Route::put('/products/{product}', [ProductController::class, 'update'])->name('products.update');
        Route::delete('/products/{product}', [ProductController::class, 'destroy'])->name('products.destroy');

        Route::post('/customers', [CustomerController::class, 'store'])->name('customers.store');
        Route::put('/customers/{customer}', [CustomerController::class, 'update'])->name('customers.update');
        Route::delete('/customers/{customer}', [CustomerController::class, 'destroy'])->name('customers.destroy');

        Route::get('/suppliers', [SupplierController::class, 'index'])->name('suppliers.index');
        Route::post('/suppliers', [SupplierController::class, 'store'])->name('suppliers.store');
        Route::put('/suppliers/{supplier}', [SupplierController::class, 'update'])->name('suppliers.update');
        Route::delete('/suppliers/{supplier}', [SupplierController::class, 'destroy'])->name('suppliers.destroy');

        Route::get('/purchases', [PurchaseController::class, 'index'])->name('purchases.index');
        Route::post('/purchases', [PurchaseController::class, 'store'])->name('purchases.store');
        Route::get('/expenses', [ExpenseController::class, 'index'])->name('expenses.index');
        Route::post('/expenses', [ExpenseController::class, 'store'])->name('expenses.store');
        Route::post('/expense-categories', [ExpenseCategoryController::class, 'store'])->name('expense-categories.store');

        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::post('/users', [UserController::class, 'store'])->name('users.store');
        Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
        Route::put('/users/{user}/role', [UserController::class, 'updateRole'])->name('users.update-role');

    });

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/rfid', [ProfileController::class, 'updateRfid'])->name('profile.rfid.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
