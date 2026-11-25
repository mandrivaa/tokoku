<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class TokokuAppSmokeTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_homepage_redirects_to_login(): void
    {
        $response = $this->get('/');

        $response->assertRedirect(route('login', absolute: false));
    }

    public function test_admin_can_access_dashboard(): void
    {
        $user = User::factory()->create([
            'role' => 'admin',
            'email_verified_at' => now(),
            'is_active' => true,
        ]);

        $response = $this->actingAs($user)->get('/dashboard');

        $response->assertOk();
        $response->assertSee('TOKOKU');
    }

    public function test_dashboard_shows_sales_for_the_last_seven_days(): void
    {
        Schema::create('tbl_pelanggan', function (Blueprint $table): void {
            $table->increments('id_pelanggan');
            $table->string('nama_pelanggan');
            $table->string('kota');
        });

        Schema::create('tbl_transaksi', function (Blueprint $table): void {
            $table->increments('id_transaksi');
            $table->date('tanggal');
            $table->unsignedInteger('id_pelanggan')->nullable();
            $table->decimal('total_belanja', 12, 2);
        });

        Schema::create('tbl_detail_transaksi', function (Blueprint $table): void {
            $table->increments('id_detail');
            $table->unsignedInteger('id_transaksi');
            $table->string('nama_produk');
            $table->unsignedInteger('jumlah');
            $table->decimal('harga', 12, 2);
        });

        $today = today();

        DB::table('tbl_transaksi')->insert([
            ['tanggal' => $today->toDateString(), 'total_belanja' => 25.50],
            ['tanggal' => $today->toDateString(), 'total_belanja' => 50.00],
            ['tanggal' => $today->copy()->subDays(7)->toDateString(), 'total_belanja' => 999.00],
        ]);

        $user = User::factory()->create([
            'role' => 'admin',
            'email_verified_at' => now(),
            'is_active' => true,
        ]);

        $this->actingAs($user)->get('/dashboard')->assertInertia(fn (Assert $page) => $page
            ->component('Dashboard')
            ->has('weeklySales', 7)
            ->where('weeklySales.0.date', $today->copy()->subDays(6)->toDateString())
            ->where('weeklySales.0.total', 0)
            ->where('weeklySales.6.total', 75.5)
            ->where('weeklySales.6.transactions', 2)
        );
    }

    public function test_admin_can_access_categories_page(): void
    {
        $user = User::factory()->create([
            'role' => 'admin',
            'email_verified_at' => now(),
            'is_active' => true,
        ]);

        $response = $this->actingAs($user)->get('/categories');

        $response->assertOk();
        $this->assertNotNull($response->getOriginalContent());
    }

    public function test_admin_can_access_reports_page(): void
    {
        $user = User::factory()->create([
            'role' => 'admin',
            'email_verified_at' => now(),
            'is_active' => true,
        ]);

        $response = $this->actingAs($user)->get('/reports');

        $response->assertOk();
        $response->assertSee('Reports/Index');
    }

    public function test_admin_can_access_supplier_pages(): void
    {
        $user = User::factory()->create([
            'role' => 'admin',
            'email_verified_at' => now(),
            'is_active' => true,
        ]);

        $response = $this->actingAs($user)->get('/suppliers');

        $response->assertOk();
        $this->assertNotNull($response->getOriginalContent());
    }
}
