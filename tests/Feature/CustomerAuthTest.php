<?php

namespace Tests\Feature;

use App\Models\Pelanggan;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class CustomerAuthTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        RateLimiter::clear('pelanggan-login:testauth@gmail.com|127.0.0.1');
        RateLimiter::clear('pelanggan-login:budi@gmail.com|127.0.0.1');
    }

    private function generateUniquePhone(): string
    {
        do {
            $phone = '0819' . str_pad((string) mt_rand(10000000, 99999999), 8, '0', STR_PAD_LEFT);
        } while (Pelanggan::where('telepon', $phone)->exists());

        return $phone;
    }

    public function test_customer_can_register_with_valid_data(): void
    {
        $uniqueEmail = 'rider_' . uniqid() . '@test.com';
        $uniquePhone = $this->generateUniquePhone();

        $response = $this->post('/pelanggan/register', [
            'nama' => 'budi pratama', // Should be normalized to Title Case "Budi Pratama"
            'email' => $uniqueEmail,
            'telepon' => $uniquePhone,
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
        ]);

        $response->assertRedirect(route('home'));
        $this->assertAuthenticated('pelanggan');

        $this->assertDatabaseHas('pelanggan', [
            'email' => $uniqueEmail,
            'nama' => 'Budi Pratama',
            'telepon' => $uniquePhone,
        ]);
    }

    public function test_customer_registration_fails_if_nama_exceeds_100_characters(): void
    {
        $longName = str_repeat('A', 101); // 101 chars (> 100)

        $response = $this->from('/pelanggan/register')->post('/pelanggan/register', [
            'nama' => $longName,
            'email' => 'longname_' . uniqid() . '@test.com',
            'telepon' => $this->generateUniquePhone(),
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
        ]);

        $response->assertRedirect('/pelanggan/register');
        $response->assertSessionHasErrors(['nama']);
    }

    public function test_customer_registration_fails_if_email_exceeds_100_characters(): void
    {
        $longEmail = str_repeat('a', 60) . '@' . str_repeat('b', 38) . '.com'; // 103 chars (> 100)

        $response = $this->from('/pelanggan/register')->post('/pelanggan/register', [
            'nama' => 'Budi Santoso',
            'email' => $longEmail,
            'telepon' => $this->generateUniquePhone(),
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
        ]);

        $response->assertRedirect('/pelanggan/register');
        $response->assertSessionHasErrors(['email']);
    }

    public function test_customer_registration_fails_if_telepon_exceeds_15_digits(): void
    {
        $longPhone = '081234567890123456'; // 18 digits (> 15)

        $response = $this->from('/pelanggan/register')->post('/pelanggan/register', [
            'nama' => 'Budi Santoso',
            'email' => 'phone1_' . uniqid() . '@test.com',
            'telepon' => $longPhone,
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
        ]);

        $response->assertRedirect('/pelanggan/register');
        $response->assertSessionHasErrors(['telepon']);
    }

    public function test_customer_registration_fails_if_password_is_under_8_characters(): void
    {
        $response = $this->from('/pelanggan/register')->post('/pelanggan/register', [
            'nama' => 'Budi Santoso',
            'email' => 'shortpass_' . uniqid() . '@test.com',
            'telepon' => $this->generateUniquePhone(),
            'password' => 'Pass1', // only 5 chars
            'password_confirmation' => 'Pass1',
        ]);

        $response->assertRedirect('/pelanggan/register');
        $response->assertSessionHasErrors(['password']);
    }

    public function test_customer_registration_fails_if_password_exceeds_64_characters(): void
    {
        $longPassword = 'Pass1' . str_repeat('a', 60); // 65 chars (> 64)

        $response = $this->from('/pelanggan/register')->post('/pelanggan/register', [
            'nama' => 'Budi Santoso',
            'email' => 'longpass_' . uniqid() . '@test.com',
            'telepon' => $this->generateUniquePhone(),
            'password' => $longPassword,
            'password_confirmation' => $longPassword,
        ]);

        $response->assertRedirect('/pelanggan/register');
        $response->assertSessionHasErrors(['password']);
    }

    public function test_customer_registration_fails_if_password_lacks_uppercase_or_number(): void
    {
        $response = $this->from('/pelanggan/register')->post('/pelanggan/register', [
            'nama' => 'Budi Santoso',
            'email' => 'weakpass_' . uniqid() . '@test.com',
            'telepon' => $this->generateUniquePhone(),
            'password' => 'passwordhanya', // lacks uppercase and digits
            'password_confirmation' => 'passwordhanya',
        ]);

        $response->assertRedirect('/pelanggan/register');
        $response->assertSessionHasErrors(['password']);
    }

    public function test_customer_can_login_with_email(): void
    {
        $uniqueEmail = 'u_' . substr(uniqid(), -6) . '_' . mt_rand(10, 99) . '@t.co';

        Pelanggan::create([
            'nama' => 'Rider Satu',
            'email' => $uniqueEmail,
            'telepon' => $this->generateUniquePhone(),
            'password' => 'Secret123',
        ]);

        $response = $this->post('/pelanggan/login', [
            'email' => $uniqueEmail,
            'password' => 'Secret123',
        ]);

        $response->assertRedirect(route('home'));
        $this->assertAuthenticated('pelanggan');
    }

    public function test_customer_can_login_with_whatsapp_number(): void
    {
        $uniquePhone = $this->generateUniquePhone();

        Pelanggan::create([
            'nama' => 'Rider Dua',
            'email' => 'rider_phone_' . uniqid() . '@test.com',
            'telepon' => $uniquePhone,
            'password' => 'Secret123',
        ]);

        // Login using phone with +62 formatting (should be auto normalized to 08...)
        $response = $this->post('/pelanggan/login', [
            'email' => '+62' . substr($uniquePhone, 1),
            'password' => 'Secret123',
        ]);

        $response->assertRedirect(route('home'));
        $this->assertAuthenticated('pelanggan');
    }

    public function test_customer_login_fails_with_invalid_password(): void
    {
        $response = $this->from('/pelanggan/login')->post('/pelanggan/login', [
            'email' => 'budi@gmail.com',
            'password' => 'Salah123',
        ]);

        $response->assertRedirect('/pelanggan/login');
        $response->assertSessionHasErrors(['email']);
        $this->assertGuest('pelanggan');
    }

    public function test_demo_customer_budi_can_login_with_password123(): void
    {
        $response = $this->post('/pelanggan/login', [
            'email' => 'budi@gmail.com',
            'password' => 'Password123',
        ]);

        $response->assertRedirect(route('home'));
        $this->assertAuthenticated('pelanggan');
    }
}
