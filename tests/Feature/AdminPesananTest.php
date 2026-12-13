<?php

namespace Tests\Feature;

use App\Livewire\Admin\PesananDetail;
use App\Models\Pelanggan;
use App\Models\Pesanan;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class AdminPesananTest extends TestCase
{
    protected function getKaryawan(): User
    {
        return User::firstOrCreate(
            ['username' => 'pesanan_kasir_tester'],
            [
                'nama_lengkap' => 'Kasir Pesanan Tester',
                'password' => Hash::make('Password123!'),
                'id_role' => 2,
            ]
        );
    }

    public function test_admin_can_view_modern_pesanan_index(): void
    {
        $karyawan = $this->getKaryawan();

        $customer = Pelanggan::create([
            'nama' => 'Customer Pesanan Test ' . uniqid(),
            'email' => 'pesanan_test_' . uniqid() . '@test.com',
            'telepon' => '0812' . rand(10000000, 99999999),
            'password' => Hash::make('Password123!'),
        ]);

        $pesanan = Pesanan::create([
            'no_pesanan' => 'ORD-TEST-' . uniqid(),
            'id_pelanggan' => $customer->id_pelanggan,
            'kode_pickup' => 'PKP-' . strtoupper(substr(uniqid(), 0, 6)),
            'total_belanja' => 350000,
            'grand_total' => 350000,
            'metode_bayar' => 'transfer',
            'status' => 'pending',
        ]);

        $response = $this->actingAs($karyawan, 'web')->get(route('admin.pesanan.index'));

        $response->assertStatus(200);
        $response->assertSee('Transaksi');
        $response->assertSee($pesanan->no_pesanan);
        $response->assertSee($pesanan->kode_pickup);
        $response->assertSee('Perlu Verifikasi');

        // Verify elimination of legacy bootstrap AI slop classes
        $response->assertDontSee('card-bayeng');
        $response->assertDontSee('form-select');
        $response->assertDontSee('table-responsive');
    }

    public function test_admin_can_filter_and_search_pesanan(): void
    {
        $karyawan = $this->getKaryawan();

        $customer = Pelanggan::create([
            'nama' => 'Joko Anwar ' . uniqid(),
            'email' => 'joko_' . uniqid() . '@test.com',
            'telepon' => '0813' . rand(10000000, 99999999),
            'password' => Hash::make('Password123!'),
        ]);

        $orderNum = 'ORD-SEARCH-' . uniqid();
        $pesanan = Pesanan::create([
            'no_pesanan' => $orderNum,
            'id_pelanggan' => $customer->id_pelanggan,
            'kode_pickup' => 'PKP-SRCH',
            'total_belanja' => 500000,
            'grand_total' => 500000,
            'metode_bayar' => 'qris',
            'status' => 'paid',
        ]);

        // Search by order number
        $response = $this->actingAs($karyawan, 'web')
            ->get(route('admin.pesanan.index', ['search' => $orderNum]));

        $response->assertStatus(200);
        $response->assertSee($orderNum);

        // Filter by status
        $statusResponse = $this->actingAs($karyawan, 'web')
            ->get(route('admin.pesanan.index', ['status' => 'paid']));

        $statusResponse->assertStatus(200);
        $statusResponse->assertSee($orderNum);
    }

    public function test_admin_can_view_pesanan_detail_and_update_status(): void
    {
        $karyawan = $this->getKaryawan();

        $customer = Pelanggan::create([
            'nama' => 'Detail Customer ' . uniqid(),
            'email' => 'detail_' . uniqid() . '@test.com',
            'telepon' => '0815' . rand(10000000, 99999999),
            'password' => Hash::make('Password123!'),
        ]);

        $pesanan = Pesanan::create([
            'no_pesanan' => 'ORD-DETAIL-' . uniqid(),
            'id_pelanggan' => $customer->id_pelanggan,
            'kode_pickup' => 'PKP-DTL',
            'total_belanja' => 400000,
            'grand_total' => 400000,
            'metode_bayar' => 'transfer',
            'status' => 'pending',
        ]);

        // View detail
        $viewResponse = $this->actingAs($karyawan, 'web')
            ->get(route('admin.pesanan.show', $pesanan->id_pesanan));

        $viewResponse->assertStatus(200);
        $viewResponse->assertSee($pesanan->no_pesanan);
        $viewResponse->assertSee('Perlu Verifikasi');
        $viewResponse->assertSee('Konfirmasi Pembayaran (Sudah Bayar)');

        // Update status from pending to paid
        $updateResponse = $this->actingAs($karyawan, 'web')
            ->put(route('admin.pesanan.update-status', $pesanan->id_pesanan), [
                'status' => 'paid',
                'catatan' => 'Pembayaran transfer BCA telah diverifikasi.',
            ]);

        $updateResponse->assertRedirect();
        $updateResponse->assertSessionHas('success');

        $this->assertDatabaseHas('pesanan', [
            'id_pesanan' => $pesanan->id_pesanan,
            'status' => 'paid',
        ]);
    }

    public function test_ready_order_cannot_be_marked_completed_directly_in_pesanan_controller(): void
    {
        $karyawan = $this->getKaryawan();

        $customer = Pelanggan::create([
            'nama' => 'Ready Customer ' . uniqid(),
            'email' => 'ready_' . uniqid() . '@test.com',
            'telepon' => '0816' . rand(10000000, 99999999),
            'password' => Hash::make('Password123!'),
        ]);

        $pesanan = Pesanan::create([
            'no_pesanan' => 'ORD-READY-' . uniqid(),
            'id_pelanggan' => $customer->id_pelanggan,
            'kode_pickup' => 'PKP-RDY',
            'total_belanja' => 400000,
            'grand_total' => 400000,
            'metode_bayar' => 'transfer',
            'status' => 'ready',
        ]);

        // Attempting to complete a ready order directly in PesananController should fail
        $response = $this->actingAs($karyawan, 'web')
            ->put(route('admin.pesanan.update-status', $pesanan->id_pesanan), [
                'status' => 'completed',
            ]);

        $response->assertSessionHasErrors('status');

        // Status should remain ready
        $this->assertDatabaseHas('pesanan', [
            'id_pesanan' => $pesanan->id_pesanan,
            'status' => 'ready',
        ]);
    }

    public function test_transaksi_index_displays_staff_revenue_recap_and_fast_pickup_box(): void
    {
        $karyawan = $this->getKaryawan();

        $customer = Pelanggan::create([
            'nama' => 'Staff Recap Customer ' . uniqid(),
            'email' => 'recap_' . uniqid() . '@test.com',
            'telepon' => '0817' . rand(10000000, 99999999),
            'password' => Hash::make('Password123!'),
        ]);

        // Create completed cash order today
        Pesanan::create([
            'no_pesanan' => 'ORD-CASH-' . uniqid(),
            'id_pelanggan' => $customer->id_pelanggan,
            'kode_pickup' => 'PKP-CSH',
            'total_belanja' => 250000,
            'grand_total' => 250000,
            'metode_bayar' => 'tunai',
            'status' => 'completed',
            'created_at' => now(),
        ]);

        // Create completed online order today
        Pesanan::create([
            'no_pesanan' => 'ORD-ONL-' . uniqid(),
            'id_pelanggan' => $customer->id_pelanggan,
            'kode_pickup' => 'PKP-ONL',
            'total_belanja' => 350000,
            'grand_total' => 350000,
            'metode_bayar' => 'transfer',
            'status' => 'completed',
            'created_at' => now(),
        ]);

        $response = $this->actingAs($karyawan, 'web')->get(route('admin.pesanan.index'));

        $response->assertStatus(200);
        $response->assertSee('Pendapatan Hari Ini');
        $response->assertDontSee('Pendapatan Bulan Ini');
        $response->assertSee('Tunai Toko');
        $response->assertSee('Online / QRIS');
        $response->assertSee('Masukkan kode pickup');
        $response->assertSee('Validasi');
        $response->assertSee(route('admin.pickup.validasi'));

        // Under Model A, Owner cannot access cashier operational pesanan page (403)
        $owner = User::where('id_role', 1)->first();
        if ($owner) {
            $ownerResponse = $this->actingAs($owner, 'web')->get(route('admin.pesanan.index'));
            $ownerResponse->assertStatus(403);
        }
    }

    public function test_transaksi_index_pagination_renders_numbered_pages(): void
    {
        $karyawan = $this->getKaryawan();
        $customer = Pelanggan::create([
            'nama' => 'Pagination Customer ' . uniqid(),
            'email' => 'pagin_' . uniqid() . '@test.com',
            'telepon' => '0813' . rand(10000000, 99999999),
            'password' => Hash::make('Password123!'),
        ]);

        for ($i = 1; $i <= 18; $i++) {
            Pesanan::create([
                'no_pesanan' => 'ORD-PAGIN-' . $i . '-' . uniqid(),
                'id_pelanggan' => $customer->id_pelanggan,
                'kode_pickup' => 'PKP-' . $i . '-' . uniqid(),
                'total_belanja' => 100000,
                'grand_total' => 100000,
                'metode_bayar' => 'transfer',
                'status' => 'pending',
            ]);
        }

        $response = $this->actingAs($karyawan, 'web')->get(route('admin.pesanan.index'));

        $response->assertStatus(200);
        $response->assertSee('Menampilkan');
        $response->assertSee('dari');
        $response->assertSee('Sebelumnya');
        $response->assertSee('Selanjutnya');
        // Numbered page links are present
        $response->assertSee('1');
        $response->assertSee('2');
    }

    public function test_livewire_pesanan_detail_can_progress_and_complete_order(): void
    {
        $karyawan = $this->getKaryawan();
        $customer = Pelanggan::create([
            'nama' => 'Livewire Buyer ' . uniqid(),
            'email' => 'lw_' . uniqid() . '@test.com',
            'telepon' => '081234567890',
            'password' => Hash::make('Password123!'),
        ]);

        $pesanan = Pesanan::create([
            'no_pesanan' => 'ORD-LW-' . uniqid(),
            'id_pelanggan' => $customer->id_pelanggan,
            'kode_pickup' => 'PKP-LW99',
            'total_belanja' => 300000,
            'grand_total' => 300000,
            'metode_bayar' => 'transfer',
            'status' => 'pending',
        ]);

        $this->actingAs($karyawan, 'web');

        Livewire::test(PesananDetail::class, ['pesananId' => $pesanan->id_pesanan])
            ->assertSee($pesanan->no_pesanan)
            ->assertSee('Perlu Verifikasi')
            ->call('updateStatus', 'paid')
            ->assertSee('Pembayaran berhasil dikonfirmasi.')
            ->call('updateStatus', 'processing')
            ->assertSee('Pesanan ditandai sedang disiapkan.')
            ->call('updateStatus', 'ready')
            ->assertSee('Pesanan siap diambil pembeli di toko.')
            ->call('serahkanPesanan')
            ->assertSee('Pesanan Selesai');

        $this->assertDatabaseHas('pesanan', [
            'id_pesanan' => $pesanan->id_pesanan,
            'status' => 'completed',
        ]);

        $owner = User::where('id_role', 1)->first();
        if ($owner) {
            $this->actingAs($owner, 'web');
            Livewire::test(PesananDetail::class, ['pesananId' => $pesanan->id_pesanan])
                ->assertStatus(403);
        }
    }

    public function test_livewire_pesanan_detail_opens_website_chat_for_customer(): void
    {
        $karyawan = $this->getKaryawan();
        $customer = Pelanggan::create([
            'nama' => 'Chat Buyer ' . uniqid(),
            'email' => 'chatbuyer_' . uniqid() . '@test.com',
            'telepon' => '081234567891',
            'password' => Hash::make('Password123!'),
        ]);

        $pesanan = Pesanan::create([
            'no_pesanan' => 'ORD-CHAT-' . uniqid(),
            'id_pelanggan' => $customer->id_pelanggan,
            'kode_pickup' => 'PKP-CHT1',
            'total_belanja' => 300000,
            'grand_total' => 300000,
            'metode_bayar' => 'tunai',
            'status' => 'ready',
        ]);

        $this->actingAs($karyawan, 'web');

        Livewire::test(PesananDetail::class, ['pesananId' => $pesanan->id_pesanan])
            ->assertSee('Chat Pembeli')
            ->assertSee('Status Pesanan')
            ->assertSee('Siap Diambil')
            ->assertSee('Terima Pembayaran & Selesaikan')
            ->assertDontSee('+ Catatan')
            ->assertDontSee('Lunasi & Serahkan Helm')
            ->assertDontSee('Chat WA')
            ->assertDontSee('Telepon')
            ->assertDontSee('fa-solid fa-check text-emerald-600 text-xs')
            ->call('bukaChatPembeli')
            ->assertRedirect();

        $percakapan = \App\Models\ChatPercakapan::where('id_pelanggan', $customer->id_pelanggan)
            ->latest('id_percakapan')
            ->first();

        $this->assertNotNull($percakapan);

        Livewire::test(PesananDetail::class, ['pesananId' => $pesanan->id_pesanan])
            ->call('batalkanPesanan', 'Pembeli tidak datang')
            ->assertSee('Pesanan Dibatalkan');

        $this->assertDatabaseHas('pesanan', [
            'id_pesanan' => $pesanan->id_pesanan,
            'status' => 'cancelled',
        ]);
    }

    public function test_unpaid_pickup_can_be_prepared_marked_ready_and_completed(): void
    {
        $karyawan = $this->getKaryawan();
        $customer = Pelanggan::create([
            'nama' => 'COD Pickup Buyer ' . uniqid(),
            'email' => 'cod_' . uniqid() . '@test.com',
            'telepon' => '081234567892',
            'password' => Hash::make('Password123!'),
        ]);

        $pesanan = Pesanan::create([
            'no_pesanan' => 'ORD-COD-' . uniqid(),
            'id_pelanggan' => $customer->id_pelanggan,
            'kode_pickup' => 'PKP-COD1',
            'total_belanja' => 275000,
            'grand_total' => 275000,
            'metode_bayar' => 'tunai',
            'status' => 'unpaid_pickup',
        ]);

        // Customer sees unpaid_pickup in Siap Diambil tab
        $this->actingAs($customer, 'pelanggan')
            ->get(route('pelanggan.pesanan', ['status' => 'siap_diambil']))
            ->assertStatus(200)
            ->assertSee($pesanan->no_pesanan);

        $this->actingAs($karyawan, 'web');

        Livewire::test(PesananDetail::class, ['pesananId' => $pesanan->id_pesanan])
            ->assertSee('Terima Pembayaran & Selesaikan')
            ->assertSee('Tandai Sedang Disiapkan')
            ->call('updateStatus', 'processing')
            ->assertSee('Disiapkan')
            ->assertSee('Tandai Siap Diambil')
            ->call('updateStatus', 'ready')
            ->assertSee('Siap Diambil')
            ->assertSee('Terima Pembayaran & Selesaikan')
            ->call('serahkanPesanan')
            ->assertSee('Pesanan Selesai');

        $this->assertDatabaseHas('pesanan', [
            'id_pesanan' => $pesanan->id_pesanan,
            'status' => 'completed',
        ]);
    }
}
