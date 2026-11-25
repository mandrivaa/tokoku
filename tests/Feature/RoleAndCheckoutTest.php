<?php

namespace Tests\Feature;

use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class RoleAndCheckoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_cashier_can_view_customers_but_cannot_create_them(): void
    {
        $cashier = User::factory()->create([
            'role' => 'cashier',
            'email_verified_at' => now(),
        ]);

        $this->actingAs($cashier)
            ->get(route('customers.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Customers/Index')
                ->where('canManageCustomers', false));

        $this->actingAs($cashier)
            ->post(route('customers.store'), [
                'nama_pelanggan' => 'Pelanggan Baru',
                'kota' => 'Bandung',
            ])
            ->assertForbidden()
            ->assertSee('Akses ditolak');
    }

    public function test_admin_can_create_and_update_cashier_and_customer_login_accounts(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'email_verified_at' => now(),
        ]);

        $this->actingAs($admin)
            ->get(route('users.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Users/Index')
                ->where('summary.admin', 1)
                ->where('currentUserId', $admin->id));

        $this->actingAs($admin)
            ->post(route('users.store'), [
                'name' => 'Kasir Baru',
                'email' => 'kasir.baru@example.test',
                'phone' => '08123456789',
                'role' => 'cashier',
                'password' => 'strong-password',
                'password_confirmation' => 'strong-password',
            ])
            ->assertRedirect(route('users.index'));

        $createdUser = User::where('email', 'kasir.baru@example.test')->firstOrFail();
        $this->assertSame('cashier', $createdUser->role);
        $this->assertNotNull($createdUser->email_verified_at);
        $this->assertTrue($createdUser->is_active);

        $this->actingAs($admin)
            ->put(route('users.update', ['user' => $createdUser->id]), [
                'name' => $createdUser->name,
                'email' => $createdUser->email,
                'role' => 'admin',
                'is_active' => true,
            ])
            ->assertSessionHasErrors('role');

        $this->actingAs($admin)
            ->put(route('users.update', ['user' => $createdUser->id]), [
                'name' => 'Pelanggan Baru',
                'email' => 'pelanggan.baru@example.test',
                'phone' => '08111111111',
                'role' => 'pelanggan',
                'is_active' => true,
            ])
            ->assertRedirect(route('users.index'));

        $this->assertDatabaseHas('users', [
            'id' => $createdUser->id,
            'name' => 'Pelanggan Baru',
            'email' => 'pelanggan.baru@example.test',
            'role' => 'pelanggan',
            'phone' => '08111111111',
            'is_active' => true,
        ]);
    }

    public function test_public_registration_always_creates_a_pelanggan_account(): void
    {
        $this->post(route('register'), [
            'name' => 'Pelanggan Daftar',
            'email' => 'pendaftar@example.test',
            'password' => 'strong-password',
            'password_confirmation' => 'strong-password',
            'role' => 'admin',
        ])->assertRedirect(route('pos.index'));

        $this->assertDatabaseHas('users', [
            'email' => 'pendaftar@example.test',
            'role' => 'pelanggan',
        ]);
        $this->assertAuthenticated();
    }

    public function test_admin_can_only_be_created_through_the_artisan_command(): void
    {
        $existingAdmin = User::factory()->create([
            'role' => 'admin',
            'email_verified_at' => now(),
        ]);

        $this->actingAs($existingAdmin)
            ->post(route('users.store'), [
                'name' => 'Admin Tambahan',
                'email' => 'admin.baru@example.test',
                'role' => 'admin',
                'password' => 'strong-password',
                'password_confirmation' => 'strong-password',
            ])
            ->assertSessionHasErrors('role');

        $this->artisan('tokoku:create-admin')
            ->expectsQuestion('Nama admin', 'Admin CLI')
            ->expectsQuestion('Email admin', 'admin.cli@example.test')
            ->expectsQuestion('Password admin', 'strong-password')
            ->expectsQuestion('Ulangi password admin', 'strong-password')
            ->expectsOutputToContain('Akun admin admin.cli@example.test berhasil dibuat.')
            ->assertExitCode(0);

        $this->assertDatabaseHas('users', [
            'email' => 'admin.cli@example.test',
            'role' => 'admin',
            'is_active' => true,
        ]);
        $this->assertNotNull(User::where('email', 'admin.cli@example.test')->value('email_verified_at'));
    }

    public function test_only_admin_can_manage_users_and_an_admin_cannot_disable_themselves(): void
    {
        $cashier = User::factory()->create([
            'role' => 'cashier',
            'email_verified_at' => now(),
        ]);
        $this->actingAs($cashier)->get(route('users.index'))->assertForbidden();
        $this->actingAs($cashier)
            ->post(route('users.store'), [
                'name' => 'Kasir Lain',
                'email' => 'kasir.lain@example.test',
                'role' => 'cashier',
                'password' => 'strong-password',
                'password_confirmation' => 'strong-password',
            ])
            ->assertForbidden();

        $admin = User::factory()->create([
            'role' => 'admin',
            'email_verified_at' => now(),
        ]);
        $this->actingAs($admin)
            ->put(route('users.update-role', ['user' => $admin->id]), ['is_active' => false])
            ->assertForbidden();

        $this->assertTrue($admin->fresh()->is_active);
    }

    public function test_inactive_accounts_cannot_log_in(): void
    {
        $user = User::factory()->create([
            'role' => 'cashier',
            'is_active' => false,
            'email_verified_at' => now(),
            'password' => bcrypt('password'),
        ]);

        $this->post(route('login'), [
            'email' => $user->email,
            'password' => 'password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_deactivated_user_is_logged_out_on_the_next_authenticated_request(): void
    {
        $user = User::factory()->create([
            'role' => 'cashier',
            'is_active' => true,
            'email_verified_at' => now(),
        ]);
        $this->actingAs($user);
        $user->update(['is_active' => false]);

        $this->get(route('dashboard'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_pelanggan_is_forbidden_from_cash_checkout(): void
    {
        $customer = User::factory()->create([
            'role' => 'pelanggan',
            'email_verified_at' => now(),
        ]);

        $this->actingAs($customer)
            ->post(route('pos.store'), ['payment_method' => 'cash'])
            ->assertForbidden()
            ->assertSee('Pelanggan hanya dapat menyelesaikan transaksi menggunakan QRIS.');
    }

    public function test_pelanggan_login_redirects_to_pos(): void
    {
        $customer = User::factory()->create([
            'role' => 'pelanggan',
            'email_verified_at' => now(),
            'password' => bcrypt('password'),
        ]);

        $this->post(route('login'), [
            'email' => $customer->email,
            'password' => 'password',
        ])->assertRedirect(route('pos.index'));
    }

    public function test_pelanggan_only_sees_active_products_with_available_stock_to_buy(): void
    {
        Product::create([
            'sku' => 'AVAILABLE-001',
            'name' => 'Produk Tersedia',
            'price' => 10000,
            'cost_price' => 5000,
            'stock' => 2,
            'is_active' => true,
        ]);
        Product::create([
            'sku' => 'SOLD-OUT-001',
            'name' => 'Produk Habis',
            'price' => 15000,
            'cost_price' => 7000,
            'stock' => 0,
            'is_active' => true,
        ]);

        $customer = User::factory()->create([
            'role' => 'pelanggan',
            'email_verified_at' => now(),
        ]);

        $this->actingAs($customer)
            ->get(route('pos.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('products', 1)
                ->where('products.0.name', 'Produk Tersedia'));
    }

    public function test_pelanggan_qris_checkout_keeps_cashier_audit_id_without_journals(): void
    {
        Schema::create('tbl_transaksi', function (Blueprint $table): void {
            $table->increments('id_transaksi');
            $table->date('tanggal');
            $table->unsignedInteger('id_pelanggan')->nullable();
            $table->unsignedBigInteger('kasir_id')->nullable();
            $table->string('invoice_number')->nullable()->unique();
            $table->decimal('total_belanja', 12, 2);
            $table->decimal('diskon', 12, 2)->default(0);
            $table->decimal('membership_discount', 12, 2)->default(0);
            $table->unsignedInteger('points_earned')->default(0);
            $table->string('payment_method', 20);
            $table->decimal('payment_amount', 12, 2);
            $table->string('payment_status', 32)->default('paid');
            $table->string('payment_proof_path')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->unsignedBigInteger('confirmed_by')->nullable();
            $table->timestamp('confirmed_at')->nullable();
            $table->text('rejection_reason')->nullable();
        });
        Schema::create('tbl_detail_transaksi', function (Blueprint $table): void {
            $table->increments('id_detail');
            $table->unsignedInteger('id_transaksi');
            $table->unsignedBigInteger('id_produk')->nullable();
            $table->string('nama_produk');
            $table->unsignedInteger('jumlah');
            $table->decimal('harga', 12, 2);
        });

        $product = Product::create([
            'sku' => 'TEST-001',
            'name' => 'Produk Tes',
            'price' => 10000,
            'cost_price' => 5000,
            'stock' => 3,
            'is_active' => true,
        ]);
        $customer = User::factory()->create([
            'role' => 'pelanggan',
            'email_verified_at' => now(),
        ]);

        $this->actingAs($customer)
            ->post(route('pos.store'), [
                'items' => [['id' => $product->id, 'quantity' => 1]],
            ])
            ->assertRedirect(route('payments.show', 1));

        $this->assertDatabaseHas('tbl_transaksi', [
            'payment_method' => 'qris',
            'payment_status' => 'pending',
            'payment_amount' => 0,
            'total_belanja' => 10000,
            'kasir_id' => $customer->id,
        ]);
        $this->assertSame(2, $product->fresh()->stock);
        $this->assertDatabaseHas('tbl_detail_transaksi', [
            'id_produk' => $product->id,
            'nama_produk' => 'Produk Tes',
        ]);
        $this->assertFalse(Schema::hasTable('tbl_jurnal_detail'));
    }

    public function test_qris_proof_is_manual_verified_and_transaction_stock_can_be_restored_once(): void
    {
        $this->createSalesReportTables();
        Storage::fake('local');
        $cashier = User::factory()->create(['role' => 'cashier', 'email_verified_at' => now()]);
        $otherCashier = User::factory()->create(['role' => 'cashier', 'email_verified_at' => now()]);
        $admin = User::factory()->create(['role' => 'admin', 'email_verified_at' => now()]);
        $product = Product::create([
            'sku' => 'PAY-001',
            'name' => 'Produk QRIS',
            'price' => 12000,
            'cost_price' => 6000,
            'stock' => 1,
            'is_active' => true,
        ]);

        DB::table('tbl_transaksi')->insert([
            'tanggal' => today()->toDateString(),
            'kasir_id' => $cashier->id,
            'invoice_number' => 'INV/1126/PAY1',
            'total_belanja' => 12000,
            'diskon' => 0,
            'payment_method' => 'qris',
            'payment_amount' => 0,
            'payment_status' => 'pending',
        ]);
        $transactionId = (int) DB::table('tbl_transaksi')->value('id_transaksi');
        DB::table('tbl_detail_transaksi')->insert([
            'id_transaksi' => $transactionId,
            'id_produk' => $product->id,
            'nama_produk' => 'Produk QRIS',
            'jumlah' => 1,
            'harga' => 12000,
        ]);

        $this->actingAs($cashier)
            ->get(route('payments.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Payments/Index')
                ->where('summary.pending', 1)
                ->has('transactions.data', 1));
        $this->actingAs($otherCashier)
            ->get(route('payments.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('summary.pending', 0)
                ->has('transactions.data', 0));
        $this->actingAs($cashier)
            ->get(route('transactions.receipt', $transactionId))
            ->assertForbidden();

        $this->actingAs($cashier)
            ->post(route('payments.proof.upload', $transactionId), [
                'proof' => UploadedFile::fake()->create('bukti.png', 100, 'image/png'),
            ])
            ->assertRedirect();
        $this->assertDatabaseHas('tbl_transaksi', [
            'id_transaksi' => $transactionId,
            'payment_status' => 'pending_verification',
        ]);

        $this->actingAs($otherCashier)
            ->get(route('payments.show', $transactionId))
            ->assertForbidden();
        $this->actingAs($otherCashier)
            ->post(route('payments.confirm', $transactionId), ['verified' => true])
            ->assertForbidden();

        $this->actingAs($cashier)
            ->post(route('payments.confirm', $transactionId), ['verified' => true])
            ->assertRedirect();
        $this->assertDatabaseHas('tbl_transaksi', [
            'id_transaksi' => $transactionId,
            'payment_status' => 'paid',
            'payment_amount' => 12000,
            'confirmed_by' => $cashier->id,
        ]);
        $this->actingAs($cashier)
            ->get(route('transactions.receipt', $transactionId))
            ->assertOk()
            ->assertSee('LUNAS');

        $this->actingAs($cashier)
            ->post(route('payments.cancel', $transactionId), ['reason' => 'Pengembalian disetujui'])
            ->assertForbidden();
        $this->actingAs($admin)
            ->post(route('payments.cancel', $transactionId), ['reason' => 'Pengembalian disetujui'])
            ->assertRedirect();

        $this->assertDatabaseHas('tbl_transaksi', [
            'id_transaksi' => $transactionId,
            'payment_status' => 'cancelled',
        ]);
        $this->assertSame(2, $product->fresh()->stock);
        $this->actingAs($admin)
            ->get(route('transactions.receipt', $transactionId))
            ->assertForbidden();

        $product->decrement('stock');
        DB::table('tbl_transaksi')->insert([
            'tanggal' => today()->toDateString(),
            'kasir_id' => $cashier->id,
            'invoice_number' => 'INV/1126/PAY2',
            'total_belanja' => 12000,
            'diskon' => 0,
            'payment_method' => 'qris',
            'payment_amount' => 0,
            'payment_status' => 'pending_verification',
            'payment_proof_path' => 'payment-proofs/2/bukti.png',
        ]);
        $rejectedTransactionId = (int) DB::table('tbl_transaksi')
            ->where('invoice_number', 'INV/1126/PAY2')
            ->value('id_transaksi');
        DB::table('tbl_detail_transaksi')->insert([
            'id_transaksi' => $rejectedTransactionId,
            'id_produk' => $product->id,
            'nama_produk' => 'Produk QRIS',
            'jumlah' => 1,
            'harga' => 12000,
        ]);

        $this->actingAs($cashier)
            ->post(route('payments.reject', $rejectedTransactionId), ['reason' => 'Bukti tidak sesuai'])
            ->assertForbidden();
        $this->actingAs($admin)
            ->post(route('payments.reject', $rejectedTransactionId), ['reason' => 'Bukti tidak sesuai'])
            ->assertRedirect();
        $this->assertDatabaseHas('tbl_transaksi', [
            'id_transaksi' => $rejectedTransactionId,
            'payment_status' => 'rejected',
            'rejection_reason' => 'Bukti tidak sesuai',
        ]);
        $this->assertSame(2, $product->fresh()->stock);
    }

    public function test_cashier_can_open_pos_transactions_and_sales_report_only(): void
    {
        $cashier = User::factory()->create([
            'role' => 'cashier',
            'email_verified_at' => now(),
        ]);

        $this->actingAs($cashier)->get(route('pos.index'))->assertOk();
        $this->actingAs($cashier)->get(route('transactions.index'))->assertOk();
        $this->actingAs($cashier)
            ->get(route('reports.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Reports/Index')
                ->has('transactions')
                ->has('summary.total_revenue')
                ->has('filters.period'));
    }

    public function test_cashier_report_only_includes_the_authenticated_cashiers_transactions(): void
    {
        $this->createSalesReportTables();
        $cashier = User::factory()->create([
            'role' => 'cashier',
            'email_verified_at' => now(),
        ]);
        $otherCashier = User::factory()->create([
            'role' => 'cashier',
            'email_verified_at' => now(),
        ]);
        DB::table('tbl_pelanggan')->insert([
            'nama_pelanggan' => 'Pelanggan Uji',
            'kota' => 'Bandung',
        ]);
        $customerId = DB::table('tbl_pelanggan')->value('id_pelanggan');

        DB::table('tbl_transaksi')->insert([
            [
                'tanggal' => today()->toDateString(),
                'id_pelanggan' => $customerId,
                'kasir_id' => $cashier->id,
                'invoice_number' => 'INV/1126/0001',
                'total_belanja' => 900,
                'diskon' => 100,
                'payment_method' => 'cash',
                'payment_amount' => 1000,
                'payment_status' => 'paid',
            ],
            [
                'tanggal' => today()->toDateString(),
                'id_pelanggan' => $customerId,
                'kasir_id' => $otherCashier->id,
                'invoice_number' => 'INV/1126/0002',
                'total_belanja' => 5000,
                'diskon' => 0,
                'payment_method' => 'qris',
                'payment_amount' => 5000,
                'payment_status' => 'paid',
            ],
            [
                'tanggal' => today()->toDateString(),
                'id_pelanggan' => $customerId,
                'kasir_id' => $cashier->id,
                'invoice_number' => 'INV/1126/0003',
                'total_belanja' => 4500,
                'diskon' => 0,
                'payment_method' => 'qris',
                'payment_amount' => 0,
                'payment_status' => 'pending',
            ],
        ]);
        DB::table('tbl_detail_transaksi')->insert([
            [
                'id_transaksi' => 1,
                'nama_produk' => 'Produk Milik Saya',
                'jumlah' => 2,
                'harga' => 500,
            ],
            [
                'id_transaksi' => 2,
                'nama_produk' => 'Produk Kasir Lain',
                'jumlah' => 1,
                'harga' => 5000,
            ],
            [
                'id_transaksi' => 3,
                'nama_produk' => 'Produk Belum Dibayar',
                'jumlah' => 1,
                'harga' => 4500,
            ],
        ]);

        $this->actingAs($cashier)
            ->get(route('reports.index', [
                'period' => 'daily',
                'date' => today()->toDateString(),
            ]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('summary.total_revenue', fn ($value) => (float) $value === 900.0)
                ->where('summary.total_discount', fn ($value) => (float) $value === 100.0)
                ->where('summary.total_products', 2)
                ->has('transactions.data', 1)
                ->where('transactions.data.0.invoice_number', 'INV/1126/0001')
                ->where('transactions.data.0.products.0.nama_produk', 'Produk Milik Saya'));

        $this->actingAs($cashier)
            ->get(route('reports.index', [
                'period' => 'daily',
                'date' => today()->toDateString(),
                'payment_status' => 'pending',
            ]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('summary.total_revenue', fn ($value) => (float) $value === 0.0)
                ->has('transactions.data', 1)
                ->where('transactions.data.0.invoice_number', 'INV/1126/0003'));

        $this->actingAs($cashier)
            ->get(route('reports.index', [
                'period' => 'daily',
                'date' => today()->toDateString(),
                'cashier_id' => $otherCashier->id,
            ]))
            ->assertRedirect()
            ->assertSessionHasErrors('cashier_id');
    }

    public function test_admin_sales_report_print_and_pdf_exports_use_filtered_data(): void
    {
        $this->createSalesReportTables();
        $admin = User::factory()->create([
            'role' => 'admin',
            'email_verified_at' => now(),
        ]);
        DB::table('tbl_pelanggan')->insert([
            'nama_pelanggan' => 'Pelanggan Ekspor',
            'kota' => 'Jakarta',
        ]);
        DB::table('tbl_transaksi')->insert([
            'tanggal' => today()->toDateString(),
            'id_pelanggan' => DB::table('tbl_pelanggan')->value('id_pelanggan'),
            'kasir_id' => $admin->id,
            'invoice_number' => 'INV/1126/0010',
            'total_belanja' => 1500,
            'diskon' => 500,
            'payment_method' => 'qris',
            'payment_amount' => 1500,
        ]);
        DB::table('tbl_detail_transaksi')->insert([
            'id_transaksi' => 1,
            'nama_produk' => 'Produk Ekspor',
            'jumlah' => 2,
            'harga' => 1000,
        ]);
        $filters = [
            'period' => 'daily',
            'date' => today()->toDateString(),
        ];

        $this->actingAs($admin)
            ->get(route('reports.print', $filters))
            ->assertOk()
            ->assertSee('INV/1126/0010')
            ->assertSee('Produk Ekspor');

        $this->actingAs($admin)
            ->get(route('reports.pdf', $filters))
            ->assertDownload('laporan-penjualan-' . today()->toDateString() . '-' . today()->toDateString() . '.pdf');
    }

    public function test_purchase_and_expense_records_remain_available_without_journals(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'email_verified_at' => now(),
        ]);
        $product = Product::create([
            'sku' => 'BUY-001',
            'name' => 'Produk Pembelian',
            'price' => 10000,
            'cost_price' => 5000,
            'stock' => 2,
            'is_active' => true,
        ]);
        $category = ExpenseCategory::create([
            'name' => 'Operasional Tes',
            'type' => 'operational',
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->from(route('purchases.index'))
            ->post(route('purchases.store'), [
                'invoice_number' => 'INV-TEST-001',
                'purchase_date' => '2026-11-25',
                'items' => [[
                    'product_id' => $product->id,
                    'quantity' => 2,
                    'cost_price' => 5000,
                ]],
            ])
            ->assertRedirect(route('purchases.index'));

        $this->from(route('expenses.index'))
            ->post(route('expenses.store'), [
                'category_id' => $category->id,
                'description' => 'Biaya operasional',
                'amount' => 2500,
                'expense_date' => '2026-11-25',
                'reference' => 'EXP-TEST-001',
            ])
            ->assertRedirect(route('expenses.index'));

        $this->assertDatabaseCount('purchases', 1);
        $this->assertDatabaseCount('expenses', 1);
        $this->assertSame(4, $product->fresh()->stock);
        $this->assertFalse(Schema::hasTable('tbl_jurnal'));
    }

    public function test_accounting_routes_are_removed(): void
    {
        $this->assertFalse(Route::has('reports.buku-besar'));
        $this->assertFalse(Route::has('reports.buku-besar.pdf'));
        $this->assertFalse(Route::has('accounts.index'));
        $this->assertFalse(Route::has('reports.neraca'));
    }

    public function test_sales_report_excel_export_route_is_removed(): void
    {
        $this->assertFalse(Route::has('reports.excel'));
    }

    private function createSalesReportTables(): void
    {
        Schema::create('tbl_pelanggan', function (Blueprint $table): void {
            $table->increments('id_pelanggan');
            $table->string('nama_pelanggan');
            $table->string('kota');
        });
        Schema::create('tbl_transaksi', function (Blueprint $table): void {
            $table->increments('id_transaksi');
            $table->string('invoice_number')->nullable()->unique();
            $table->date('tanggal');
            $table->unsignedInteger('id_pelanggan')->nullable();
            $table->unsignedBigInteger('kasir_id')->nullable();
            $table->decimal('total_belanja', 12, 2);
            $table->decimal('diskon', 12, 2)->default(0);
            $table->string('payment_method', 20);
            $table->decimal('payment_amount', 12, 2);
            $table->string('payment_status', 32)->default('paid');
            $table->string('payment_proof_path')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->unsignedBigInteger('confirmed_by')->nullable();
            $table->timestamp('confirmed_at')->nullable();
            $table->text('rejection_reason')->nullable();
        });
        Schema::create('tbl_detail_transaksi', function (Blueprint $table): void {
            $table->increments('id_detail');
            $table->unsignedInteger('id_transaksi');
            $table->unsignedBigInteger('id_produk')->nullable();
            $table->string('nama_produk');
            $table->unsignedInteger('jumlah');
            $table->decimal('harga', 12, 2);
        });
    }
}
