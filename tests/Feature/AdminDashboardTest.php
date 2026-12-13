<?php

namespace Tests\Feature;

use App\Models\Helm;
use App\Models\Pesanan;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    use DatabaseTransactions;
    public function test_guest_cannot_access_admin_dashboard(): void
    {
        $response = $this->get(route('admin.dashboard'));
        $response->assertRedirect(route('admin.login'));
    }

    public function test_authenticated_admin_can_view_modern_merchant_dashboard(): void
    {
        $user = User::firstOrCreate(
            ['username' => 'admin_dash_test'],
            [
                'nama_lengkap' => 'Admin Dashboard Tester',
                'password' => Hash::make('Admin123!'),
                'id_role' => 1,
            ]
        );

        $response = $this->actingAs($user, 'web')->get(route('admin.dashboard'));

        $response->assertStatus(200);
        $response->assertSee('Beranda');
        $response->assertSee('Admin Dashboard Tester');
        $response->assertSee('Nilai Stok');
        $response->assertSee('Barang Masuk');
        $response->assertSee('Pesanan Aktif');
        $response->assertSee('Penjualan');
        $response->assertSee('Laba Kotor');
        $response->assertSee('Rata-rata');
        $response->assertSee('Pesanan Masuk');
        $response->assertSee('Grafik Penjualan');
        $response->assertSee('Transaksi Terbaru');
        $response->assertSee('Stok Menipis');

        // Owner executive monitoring tools & period filter presence
        $response->assertSee(route('admin.owner.transaksi-karyawan.index'));
        $response->assertSee(route('admin.produk.index'));
        $response->assertSee('Hari Ini');
        $response->assertSee('Bulan Ini');

        // Verify Owner does NOT have cashier pickup tools
        $response->assertDontSee('Cek Kode Pickup');
        $response->assertDontSee('Scan / Kode Pickup (PKP-...)');

        // Verify elimination of AI slop rainbow gradients & legacy classes
        $response->assertDontSee('linear-gradient(135deg, #2563eb, #1d4ed8)');
        $response->assertDontSee('linear-gradient(135deg, #f59e0b, #d97706)');
        $response->assertDontSee('linear-gradient(135deg, #10b981, #059669)');
        $response->assertDontSee('linear-gradient(135deg, #8b5cf6, #7c3aed)');
        $response->assertDontSee('card-bayeng');
    }

    public function test_admin_dashboard_supports_dynamic_period_switching(): void
    {
        $user = User::firstOrCreate(
            ['username' => 'admin_dash_test'],
            [
                'nama_lengkap' => 'Admin Dashboard Tester',
                'password' => Hash::make('Admin123!'),
                'id_role' => 1,
            ]
        );

        foreach (['today', 'yesterday', '7days', '30days', 'this_month', 'all'] as $period) {
            $response = $this->actingAs($user, 'web')->get(route('admin.dashboard', ['period' => $period]));
            $response->assertStatus(200);
            $response->assertSee('Penjualan');
            $response->assertSee('Grafik Penjualan');
        }
    }

    public function test_karyawan_sees_operational_cashier_dashboard_without_financial_data(): void
    {
        $karyawan = User::firstOrCreate(
            ['username' => 'karyawan_test'],
            [
                'nama_lengkap' => 'Kasir Operasional Testing',
                'password' => Hash::make('Admin123!'),
                'id_role' => 2, // role karyawan
            ]
        );

        $response = $this->actingAs($karyawan, 'web')->get(route('admin.dashboard'));

        $response->assertStatus(200);
        $response->assertSee('Beranda');
        $response->assertSee('Meja Kasir');
        $response->assertSee('Kasir Operasional Testing');
        $response->assertSee('Kasir Gerai');
        $response->assertSee('Cek Kode Pickup');
        $response->assertSee('Ringkasan Hari Ini');
        $response->assertSee('Antrean Ambil di Toko');
        $response->assertSee('Stok Perlu Diisi');

        // Security check: Karyawan must NOT see Owner profit/financial analytics or charts
        $response->assertDontSee('Laba Kotor');
        $response->assertDontSee('Nilai Stok');
        $response->assertDontSee('Grafik Penjualan');
        $response->assertDontSee('salesChart');

        // Navigation check: Karyawan must NOT see Owner management links in sidebar/nav
        $response->assertDontSee('Laporan Penjualan');
        $response->assertDontSee('Riwayat Aktivitas');
    }

    public function test_mobile_bottom_navigation_bar_is_rendered(): void
    {
        $owner = User::firstOrCreate(
            ['username' => 'admin_dash_test'],
            [
                'nama_lengkap' => 'Admin Dashboard Tester',
                'password' => Hash::make('Admin123!'),
                'id_role' => 1,
            ]
        );

        // Owner mobile navigation: clean Indonesian labels (Beranda, Transaksi, Produk, Laporan, Lainnya), no Chat
        $response = $this->actingAs($owner, 'web')->get(route('admin.dashboard'));
        $response->assertStatus(200);
        $response->assertSee('lg:hidden fixed bottom-0 inset-x-0');
        $response->assertSee('Beranda');
        $response->assertSee('Transaksi');
        $response->assertSee('Produk');
        $response->assertSee('Laporan');
        $response->assertSee('Lainnya');
        $response->assertDontSee('Chat Pelanggan');
        $response->assertDontSee('Chat Pembeli');

        // Karyawan mobile navigation: all 5 direct tabs (Beranda, Pesanan, Stok, Chat, Riwayat)
        $karyawan = User::where('id_role', 2)->first();
        if ($karyawan) {
            $respKaryawan = $this->actingAs($karyawan, 'web')->get(route('admin.dashboard'));
            $respKaryawan->assertStatus(200);
            $respKaryawan->assertSee('Beranda');
            $respKaryawan->assertSee('Pesanan');
            $respKaryawan->assertSee('Stok');
            $respKaryawan->assertSee('Chat');
            $respKaryawan->assertSee('Riwayat');
        }
    }
}
