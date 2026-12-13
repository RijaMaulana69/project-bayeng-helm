<?php

namespace Tests\Feature;

use App\Livewire\CustomerChatWidget;
use App\Models\Pelanggan;
use App\Models\Pesanan;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Livewire;
use Tests\TestCase;

class SecurityTest extends TestCase
{
    public function test_security_headers_are_present(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('X-XSS-Protection', '1; mode=block');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
    }

    public function test_guest_cannot_access_admin_dashboard(): void
    {
        $response = $this->get('/admin/dashboard');

        $response->assertRedirect('/admin/login');
    }

    public function test_guest_cannot_access_customer_orders(): void
    {
        $response = $this->get('/pelanggan/pesanan');

        $response->assertRedirect('/pelanggan/login');
    }

    public function test_idor_protection_prevents_viewing_other_customers_orders(): void
    {
        // Customer 1 and Customer 2
        $customer1 = Pelanggan::firstOrCreate(
            ['email' => 'customer1@test.com'],
            ['nama' => 'Customer 1', 'telepon' => '081234567891', 'password' => Hash::make('Password123!')]
        );

        $customer2 = Pelanggan::firstOrCreate(
            ['email' => 'customer2@test.com'],
            ['nama' => 'Customer 2', 'telepon' => '081234567892', 'password' => Hash::make('Password123!')]
        );

        // Order belonging to Customer 1
        $pesanan = Pesanan::firstOrCreate(
            ['no_pesanan' => 'ORD-TEST-IDOR-01'],
            [
                'id_pelanggan'  => $customer1->id_pelanggan,
                'kode_pickup'   => 'PKP-TEST01',
                'total_belanja' => 350000,
                'grand_total'   => 350000,
                'metode_bayar'  => 'tunai',
                'status'        => 'pending',
            ]
        );

        // Customer 2 attempts to view Customer 1's order
        $response = $this->actingAs($customer2, 'pelanggan')
            ->get('/pelanggan/pesanan/' . $pesanan->id_pesanan);

        $response->assertStatus(403);
    }

    public function test_karyawan_cannot_access_owner_only_routes(): void
    {
        // Role 2 is Karyawan
        $karyawan = User::where('id_role', 2)->first();

        if ($karyawan) {
            $this->actingAs($karyawan, 'web')
                ->get('/admin/user')
                ->assertStatus(403);

            $this->actingAs($karyawan, 'web')
                ->get('/admin/atribut')
                ->assertStatus(403);

            $this->actingAs($karyawan, 'web')
                ->delete('/admin/produk/1')
                ->assertStatus(403);

            $this->actingAs($karyawan, 'web')
                ->get('/admin/laporan-penjualan')
                ->assertStatus(403);

            $this->actingAs($karyawan, 'web')
                ->get('/admin/activity-log')
                ->assertStatus(403);

            $this->actingAs($karyawan, 'web')
                ->get('/admin/pengaturan')
                ->assertStatus(403);

            $this->actingAs($karyawan, 'web')
                ->get('/admin/transaksi-karyawan')
                ->assertStatus(403);

            $this->actingAs($karyawan, 'web')
                ->get('/admin/barang-masuk')
                ->assertStatus(403);

            // Karyawan cannot access Owner catalog/price CRUD
            $this->actingAs($karyawan, 'web')
                ->get('/admin/produk')
                ->assertStatus(403);

            $this->actingAs($karyawan, 'web')
                ->get('/admin/produk/create')
                ->assertStatus(403);

            // But karyawan CAN access operational routes including Cek & Restok
            $this->actingAs($karyawan, 'web')
                ->get('/admin/stok')
                ->assertStatus(200);

            $this->actingAs($karyawan, 'web')
                ->get('/admin/pesanan')
                ->assertStatus(200);

            $this->actingAs($karyawan, 'web')
                ->get('/admin/pickup')
                ->assertRedirect(route('admin.pesanan.index', ['status' => 'ready']));
        } else {
            $this->markTestSkipped('No user with id_role = 2 (Karyawan) found.');
        }
    }

    public function test_owner_can_access_user_management(): void
    {
        // Role 1 is Owner
        $owner = User::where('id_role', 1)->first();

        if ($owner) {
            $response = $this->actingAs($owner, 'web')
                ->get('/admin/user');

            $response->assertStatus(200);
        } else {
            $this->markTestSkipped('No user with id_role = 1 (Owner) found.');
        }
    }

    public function test_owner_cannot_access_karyawan_operational_routes(): void
    {
        $owner = User::where('id_role', 1)->first();

        if ($owner) {
            $this->actingAs($owner, 'web')
                ->get('/admin/pesanan')
                ->assertStatus(403);

            $this->actingAs($owner, 'web')
                ->get('/admin/pickup')
                ->assertStatus(403);

            $this->actingAs($owner, 'web')
                ->get('/admin/riwayat-kasir')
                ->assertStatus(403);

            $this->actingAs($owner, 'web')
                ->get('/admin/chat')
                ->assertStatus(403);

            $this->actingAs($owner, 'web')
                ->get('/admin/stok')
                ->assertStatus(403);

            $this->actingAs($owner, 'web')
                ->post('/admin/stok', ['id_varian' => 1, 'jumlah' => 1])
                ->assertStatus(403);

            // Owner CAN still access product & price management
            $this->actingAs($owner, 'web')
                ->get('/admin/produk')
                ->assertStatus(200);
        } else {
            $this->markTestSkipped('No user with id_role = 1 (Owner) found.');
        }
    }

    public function test_pelanggan_register_rejects_weak_password(): void
    {
        $response = $this->post('/pelanggan/register', [
            'nama' => 'Pengguna Uji',
            'telepon' => '089988776655',
            'email' => 'weakpass_' . uniqid() . '@test.com',
            'password' => '12345',
            'password_confirmation' => '12345',
        ]);

        $response->assertSessionHasErrors('password');
    }

    public function test_admin_login_rate_limiter_blocks_after_five_failed_attempts(): void
    {
        $probeUsername = 'probe_bruteforce_' . uniqid();
        $throttleKey = 'admin-login:' . strtolower($probeUsername) . '|127.0.0.1';
        RateLimiter::clear($throttleKey);

        for ($i = 0; $i < 5; $i++) {
            $this->post('/admin/login', [
                'username' => $probeUsername,
                'password' => 'SalahTerus123',
            ])->assertSessionHasErrors('username');
        }

        $blockedResponse = $this->post('/admin/login', [
            'username' => $probeUsername,
            'password' => 'SalahTerus123',
        ]);

        $blockedResponse->assertSessionHasErrors('username');
        $usernameError = session('errors')->first('username');
        $this->assertStringContainsString('Terlalu banyak percobaan login', $usernameError);

        RateLimiter::clear($throttleKey);
    }

    public function test_upload_bukti_rejects_php_payload_disguised_as_image(): void
    {
        $customer = Pelanggan::firstOrCreate(
            ['email' => 'customer1@test.com'],
            ['nama' => 'Customer 1', 'telepon' => '081234567891', 'password' => Hash::make('Password123!')]
        );

        $pesanan = Pesanan::updateOrCreate(
            ['no_pesanan' => 'ORD-TEST-UPLOAD-01'],
            [
                'id_pelanggan'  => $customer->id_pelanggan,
                'kode_pickup'   => 'PKP-TSTUPL',
                'total_belanja' => 350000,
                'grand_total'   => 350000,
                'metode_bayar'  => 'transfer',
                'status'        => 'pending',
            ]
        );

        $fakeScript = UploadedFile::fake()->createWithContent(
            'bukti.php.jpg',
            '<?php system($_GET["cmd"]); ?>'
        );

        $response = $this->actingAs($customer, 'pelanggan')
            ->post('/pelanggan/pesanan/' . $pesanan->id_pesanan . '/upload-bukti', [
                'bukti_bayar' => $fakeScript,
            ]);

        $response->assertSessionHasErrors('bukti_bayar');
    }

    public function test_customer_chat_rate_limiter_blocks_spam(): void
    {
        $throttleKey = 'customer-chat:guest:127.0.0.1';
        RateLimiter::clear($throttleKey);

        for ($i = 0; $i < 10; $i++) {
            RateLimiter::hit($throttleKey, 60);
        }

        Livewire::test(CustomerChatWidget::class)
            ->call('sendMessage', 'Pesan spam bertubi-tubi')
            ->assertDispatched('customer-chat-error')
            ->assertSet('rateLimitError', fn ($val) => is_string($val) && str_contains($val, 'Terlalu banyak pesan dikirim'));

        RateLimiter::clear($throttleKey);
    }
}
