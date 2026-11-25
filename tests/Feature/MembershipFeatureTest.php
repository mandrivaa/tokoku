<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\LoyaltySetting;
use App\Models\Membership;
use App\Models\MembershipPointEntry;
use App\Models\MembershipPromotion;
use App\Models\MembershipReward;
use App\Models\Product;
use App\Models\RewardRedemption;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class MembershipFeatureTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_enroll_an_existing_customer_without_creating_a_duplicate(): void
    {
        $this->createCustomerTable();
        $customer = Customer::create([
            'nama_pelanggan' => 'Pelanggan Uji',
            'phone' => '08123456789',
            'kota' => 'Bandung',
        ]);
        $admin = User::factory()->create([
            'role' => 'admin',
            'email_verified_at' => now(),
        ]);

        $this->actingAs($admin)
            ->post(route('memberships.store'), ['customer_id' => $customer->id_pelanggan])
            ->assertRedirect(route('memberships.index'));

        $this->assertDatabaseCount('tbl_pelanggan', 1);
        $this->assertDatabaseCount('memberships', 1);
        $this->assertDatabaseHas('memberships', [
            'customer_id' => $customer->id_pelanggan,
            'is_active' => true,
        ]);
        $this->assertMatchesRegularExpression('/^TK-\d{4}-\d{6}$/', Membership::firstOrFail()->member_number);

        $membership = Membership::firstOrFail();
        $this->get(route('memberships.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Memberships/Index')
                ->has('members.data', 1));
        $this->get(route('memberships.show', ['membership' => $membership->id]))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Memberships/Show')
                ->where('membership.member_number', $membership->member_number));
        $this->put(route('memberships.settings.update'), [
            'spend_per_point' => 5000,
            'minimum_purchase' => 10000,
            'points_active' => true,
        ])->assertRedirect();
        $this->assertSame(5000, LoyaltySetting::findOrFail(1)->spend_per_point);
    }

    public function test_cashier_checkout_applies_server_side_member_promotion_and_awards_points_once(): void
    {
        $this->createCustomerTable();
        $this->createTransactionTables();
        $customer = Customer::create([
            'nama_pelanggan' => 'Member Uji',
            'phone' => '08123456789',
            'kota' => 'Bandung',
        ]);
        $membership = $this->createMembership($customer);
        LoyaltySetting::updateOrCreate(['id' => 1], [
            'spend_per_point' => 10000,
            'minimum_purchase' => 10000,
            'points_active' => true,
        ]);
        MembershipPromotion::create([
            'name' => 'Diskon Member',
            'discount_type' => 'percentage',
            'discount_value' => 10,
            'minimum_purchase' => 0,
            'maximum_discount' => null,
            'is_active' => true,
        ]);
        $product = Product::create([
            'sku' => 'MEMBER-001',
            'name' => 'Produk Member',
            'price' => 20000,
            'cost_price' => 10000,
            'stock' => 5,
            'is_active' => true,
        ]);
        $cashier = User::factory()->create([
            'role' => 'cashier',
            'email_verified_at' => now(),
        ]);

        $response = $this->actingAs($cashier)->post(route('pos.store'), [
            'customer_id' => $customer->id_pelanggan,
            'diskon' => 0,
            'items' => [['id' => $product->id, 'quantity' => 1]],
        ]);

        $response->assertRedirect(route('payments.show', 1));
        $transactionId = DB::table('tbl_transaksi')->value('id_transaksi');
        $this->assertDatabaseHas('tbl_transaksi', [
            'id_transaksi' => $transactionId,
            'diskon' => 2000,
            'membership_discount' => 2000,
            'total_belanja' => 18000,
            'payment_status' => 'pending',
            'payment_amount' => 0,
            'points_earned' => 0,
        ]);
        $this->assertDatabaseMissing('membership_point_entries', [
            'transaction_id' => $transactionId,
            'entry_type' => 'purchase',
        ]);

        Storage::fake('local');
        $this->actingAs($cashier)
            ->post(route('payments.proof.upload', $transactionId), [
                'proof' => UploadedFile::fake()->create('bukti.png', 100, 'image/png'),
            ])
            ->assertRedirect();
        $this->actingAs($cashier)
            ->post(route('payments.confirm', $transactionId), ['verified' => true])
            ->assertRedirect();

        $this->assertDatabaseHas('tbl_transaksi', [
            'id_transaksi' => $transactionId,
            'payment_status' => 'paid',
            'points_earned' => 1,
        ]);
        $this->assertDatabaseHas('membership_point_entries', [
            'membership_id' => $membership->id,
            'transaction_id' => $transactionId,
            'entry_type' => 'purchase',
            'direction' => 'in',
            'points' => 1,
        ]);
        $this->assertSame(1, MembershipPointEntry::where('transaction_id', $transactionId)->count());

        $this->get(route('transactions.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('transactions.0.member_number', $membership->member_number)
                ->where('transactions.0.points_earned', 1));
        $this->get(route('reports.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('summary.membership_sales', 18000)
                ->where('summary.membership_discounts', 2000)
                ->where('summary.points_earned', 1));
    }

    public function test_reward_redemption_is_idempotent_and_deducts_stock_and_points_once(): void
    {
        $this->createCustomerTable();
        $customer = Customer::create([
            'nama_pelanggan' => 'Member Uji',
            'phone' => '08123456789',
            'kota' => 'Bandung',
        ]);
        $membership = $this->createMembership($customer);
        MembershipPointEntry::create([
            'membership_id' => $membership->id,
            'entry_type' => 'adjustment',
            'direction' => 'in',
            'points' => 10,
            'balance_after' => 10,
            'description' => 'Poin awal untuk pengujian',
        ]);
        $reward = MembershipReward::create([
            'name' => 'Voucher',
            'points_cost' => 5,
            'stock' => 1,
            'is_active' => true,
        ]);
        $admin = User::factory()->create([
            'role' => 'admin',
            'email_verified_at' => now(),
        ]);
        $payload = ['idempotency_key' => 'same-request-identifier'];

        $this->actingAs($admin)
            ->post(route('memberships.redeem', ['membership' => $membership->id, 'reward' => $reward->id]), $payload)
            ->assertRedirect();
        $this->post(route('memberships.redeem', ['membership' => $membership->id, 'reward' => $reward->id]), $payload)
            ->assertRedirect();

        $this->assertDatabaseCount('reward_redemptions', 1);
        $this->assertSame(0, $reward->fresh()->stock);
        $this->assertSame(5, $membership->fresh()->pointBalance());
        $this->assertDatabaseCount('membership_point_entries', 2);
    }

    public function test_cashier_can_search_members_but_cannot_manage_membership_admin_pages(): void
    {
        $this->createCustomerTable();
        $customer = Customer::create([
            'nama_pelanggan' => 'Anggota POS',
            'phone' => '08123456789',
            'kota' => 'Bandung',
        ]);
        $this->createMembership($customer, 'TK-2026-000007');
        $cashier = User::factory()->create([
            'role' => 'cashier',
            'email_verified_at' => now(),
        ]);

        $this->actingAs($cashier)
            ->getJson(route('memberships.customer-search', ['term' => 'TK-2026-000007']))
            ->assertOk()
            ->assertJsonPath('customers.0.membership.member_number', 'TK-2026-000007');

        $this->get(route('memberships.index'))->assertForbidden();
    }

    private function createCustomerTable(): void
    {
        if (Schema::hasTable('tbl_pelanggan')) return;

        Schema::create('tbl_pelanggan', function (Blueprint $table): void {
            $table->increments('id_pelanggan');
            $table->string('nama_pelanggan', 100);
            $table->string('kota', 50);
            $table->string('phone', 30)->nullable();
            $table->string('email')->nullable();
        });
    }

    private function createTransactionTables(): void
    {
        Schema::create('tbl_transaksi', function (Blueprint $table): void {
            $table->increments('id_transaksi');
            $table->string('invoice_number')->nullable()->unique();
            $table->date('tanggal');
            $table->integer('id_pelanggan')->nullable();
            $table->unsignedBigInteger('kasir_id')->nullable();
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
    }

    private function createMembership(Customer $customer, ?string $memberNumber = null): Membership
    {
        return Membership::create([
            'customer_id' => $customer->id_pelanggan,
            'member_number' => $memberNumber ?? 'TK-2026-000001',
            'qr_token' => str_repeat('a', 48),
            'joined_at' => today(),
            'is_active' => true,
        ]);
    }
}
