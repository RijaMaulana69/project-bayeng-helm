<?php

namespace Tests\Feature;

use App\Livewire\CartManager;
use App\Models\Cart;
use App\Models\Helm;
use App\Models\Pelanggan;
use App\Models\Pesanan;
use App\Models\Role;
use App\Models\User;
use App\Models\VarianHelm;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class CoreFlowAndSecurityTest extends TestCase
{
    use DatabaseTransactions;

    public function test_public_and_auth_pages_return_200(): void
    {
        $this->get('/')->assertStatus(200);
        $this->get('/katalog')->assertStatus(200);
        $this->get('/pelanggan/login')->assertStatus(200);
        $this->get('/pelanggan/register')->assertStatus(200);
        $this->get('/admin/login')->assertStatus(200);
    }

    public function test_guests_are_redirected_to_appropriate_login_guard(): void
    {
        $this->get('/admin/dashboard')->assertRedirect(route('admin.login'));
        $this->get('/admin/stok')->assertRedirect(route('admin.login'));
        $this->get('/pelanggan/cart')->assertRedirect(route('pelanggan.login'));
        $this->get('/pelanggan/checkout')->assertRedirect(route('pelanggan.login'));
    }

    public function test_role_separation_between_owner_and_karyawan(): void
    {
        $ownerRole = Role::whereRaw('LOWER(nama_role) = ?', ['owner'])->first();
        $karyawanRole = Role::whereRaw('LOWER(nama_role) = ?', ['karyawan'])->first();

        if (! $ownerRole || ! $karyawanRole) {
            $this->markTestSkipped('Data role owner/karyawan belum tersedia di database.');
        }

        $owner = User::create([
            'username'     => 'test_owner_' . uniqid(),
            'password'     => Hash::make('Password123'),
            'nama_lengkap' => 'Test Owner',
            'id_role'      => $ownerRole->id_role,
        ]);

        $karyawan = User::create([
            'username'     => 'test_kasir_' . uniqid(),
            'password'     => Hash::make('Password123'),
            'nama_lengkap' => 'Test Karyawan',
            'id_role'      => $karyawanRole->id_role,
        ]);

        // Karyawan boleh akses stok & pesanan, dilarang akses produk & user
        $this->actingAs($karyawan, 'web')->get('/admin/stok')->assertStatus(200);
        $this->actingAs($karyawan, 'web')->get('/admin/produk')->assertStatus(403);
        $this->actingAs($karyawan, 'web')->get('/admin/user')->assertStatus(403);

        // Owner boleh akses produk & user, dilarang akses stok rak karyawan
        $this->actingAs($owner, 'web')->get('/admin/produk')->assertStatus(200);
        $this->actingAs($owner, 'web')->get('/admin/user')->assertStatus(200);
        $this->actingAs($owner, 'web')->get('/admin/stok')->assertStatus(403);
    }

    public function test_owner_cannot_escalate_or_modify_owner_account_in_user_management(): void
    {
        $ownerRole = Role::whereRaw('LOWER(nama_role) = ?', ['owner'])->first();
        if (! $ownerRole) {
            $this->markTestSkipped('Data role owner belum tersedia di database.');
        }

        $ownerA = User::create([
            'username'     => 'test_owner_a_' . uniqid(),
            'password'     => Hash::make('Password123'),
            'nama_lengkap' => 'Owner A',
            'id_role'      => $ownerRole->id_role,
        ]);

        $ownerB = User::create([
            'username'     => 'test_owner_b_' . uniqid(),
            'password'     => Hash::make('Password123'),
            'nama_lengkap' => 'Owner B',
            'id_role'      => $ownerRole->id_role,
        ]);

        // Tidak boleh membuat akun baru dengan role owner melalui menu karyawan
        $this->actingAs($ownerA, 'web')
            ->post('/admin/user', [
                'nama_lengkap'          => 'User Ilegal',
                'username'              => 'ilegal_' . uniqid(),
                'password'              => 'Password123',
                'password_confirmation' => 'Password123',
                'id_role'               => $ownerRole->id_role,
            ])
            ->assertStatus(403);

        // Tidak boleh mengedit atau menghapus akun owner
        $this->actingAs($ownerA, 'web')
            ->get("/admin/user/{$ownerB->id_user}/edit")
            ->assertStatus(403);

        $this->actingAs($ownerA, 'web')
            ->delete("/admin/user/{$ownerB->id_user}")
            ->assertStatus(403);
    }

    public function test_cart_idor_protection_blocks_toggling_another_customers_cart(): void
    {
        $varian = VarianHelm::whereHas('helm')->first();
        if (! $varian) {
            $this->markTestSkipped('Data helm & varian belum tersedia di database.');
        }

        $pelangganA = Pelanggan::create([
            'nama'     => 'Pelanggan A',
            'email'    => 'pelanggan_a_' . uniqid() . '@example.com',
            'password' => 'Password123',
            'telepon'  => '081234567891',
        ]);

        $pelangganB = Pelanggan::create([
            'nama'     => 'Pelanggan B',
            'email'    => 'pelanggan_b_' . uniqid() . '@example.com',
            'password' => 'Password123',
            'telepon'  => '081234567892',
        ]);

        $cartA = Cart::create([
            'id_pelanggan' => $pelangganA->id_pelanggan,
            'id_helm'      => $varian->id_helm,
            'id_varian'    => $varian->id_varian,
            'qty'          => 1,
            'selected'     => 1,
        ]);

        Livewire::actingAs($pelangganB, 'pelanggan')
            ->test(CartManager::class)
            ->call('toggleSelectItem', $cartA->id_cart);

        $this->assertEquals(1, (int) $cartA->fresh()->selected);
    }

    public function test_checkout_rejects_insufficient_stock_and_prevents_negative_stock(): void
    {
        $varian = VarianHelm::whereHas('helm')->first();
        if (! $varian) {
            $this->markTestSkipped('Data helm & varian belum tersedia di database.');
        }

        $varian->update(['stok' => 1]);
        $helm = Helm::findOrFail($varian->id_helm);
        $helm->update(['stok' => 1]);

        $pelanggan = Pelanggan::create([
            'nama'     => 'Pembeli Test',
            'email'    => 'pembeli_' . uniqid() . '@example.com',
            'password' => 'Password123',
            'telepon'  => '081234567893',
        ]);

        Cart::create([
            'id_pelanggan' => $pelanggan->id_pelanggan,
            'id_helm'      => $helm->id_helm,
            'id_varian'    => $varian->id_varian,
            'qty'          => 2, // melebihi stok (1)
            'selected'     => 1,
        ]);

        $orderCountBefore = Pesanan::count();

        $response = $this->actingAs($pelanggan, 'pelanggan')
            ->post('/pelanggan/checkout', [
                'penerima'     => 'Pembeli Test',
                'telepon'      => '081234567893',
                'metode_bayar' => 'bayar_di_toko',
            ]);

        $response->assertRedirect(route('pelanggan.cart'));
        $response->assertSessionHas('error');
        $this->assertEquals(1, (int) $varian->fresh()->stok);
        $this->assertEquals($orderCountBefore, Pesanan::count());
    }

    public function test_upload_bukti_keeps_order_pending_for_cashier_verification(): void
    {
        $pelanggan = Pelanggan::create([
            'nama'     => 'Pembeli Transfer',
            'email'    => 'transfer_' . uniqid() . '@example.com',
            'password' => 'Password123',
            'telepon'  => '081234567894',
        ]);

        $pesanan = Pesanan::create([
            'no_pesanan'          => 'ORD-TEST-' . strtoupper(bin2hex(random_bytes(3))),
            'id_pelanggan'        => $pelanggan->id_pelanggan,
            'penerima'            => $pelanggan->nama,
            'telepon'             => $pelanggan->telepon,
            'batas_ambil'         => now()->addDays(3)->toDateString(),
            'kode_pickup'         => 'PKP-' . strtoupper(bin2hex(random_bytes(3))),
            'total_belanja'       => 250000,
            'biaya_admin'         => 0,
            'grand_total'         => 250000,
            'metode_bayar'        => 'transfer',
            'metode_bayar_detail' => 'transfer',
            'status'              => 'pending',
        ]);

        $fakeFile = UploadedFile::fake()->image('bukti.jpg', 400, 400);

        $response = $this->actingAs($pelanggan, 'pelanggan')
            ->post("/pelanggan/pesanan/{$pesanan->id_pesanan}/upload-bukti", [
                'bukti_bayar' => $fakeFile,
            ]);

        $response->assertSessionHas('success');
        $pesanan->refresh();

        $this->assertEquals('pending', $pesanan->status);
        $this->assertNotEmpty($pesanan->bukti_bayar);

        // Bersihkan file dummy dari public/uploads/bukti
        $uploadedPath = public_path('uploads/bukti/' . $pesanan->bukti_bayar);
        if (file_exists($uploadedPath)) {
            @unlink($uploadedPath);
        }
    }

    public function test_pelanggan_login_and_profile_validation_consistency(): void
    {
        $pelanggan = Pelanggan::create([
            'nama'     => 'Budi Santoso',
            'email'    => 'budi.panjang.sekali.test@example.com',
            'password' => 'Rahasia123',
            'telepon'  => '081234567895',
        ]);

        // Login menggunakan nomor WhatsApp format 62...
        $this->post('/pelanggan/login', [
            'email'    => '6281234567895',
            'password' => 'Rahasia123',
        ])->assertRedirect(route('home'));

        // Update profil dengan format telepon 62... dan password > 64 karakter harus ditolak
        $this->actingAs($pelanggan, 'pelanggan')
            ->put('/pelanggan/profil', [
                'nama'                  => 'Budi Santoso Updated',
                'telepon'               => '6281234567899',
                'password'              => str_repeat('Ab1', 25), // 75 karakter (> 64)
                'password_confirmation' => str_repeat('Ab1', 25),
            ])
            ->assertSessionHasErrors('password');

        // Update profil dengan input valid menormalisasi telepon menjadi awalan 0
        $this->actingAs($pelanggan, 'pelanggan')
            ->put('/pelanggan/profil', [
                'nama'    => 'budi santoso',
                'telepon' => '6281234567899',
            ])
            ->assertSessionHas('success');

        $pelanggan->refresh();
        $this->assertEquals('Budi Santoso', $pelanggan->nama);
        $this->assertEquals('081234567899', $pelanggan->telepon);
    }
}
