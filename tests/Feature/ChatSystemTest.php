<?php

namespace Tests\Feature;

use App\Livewire\Admin\KaryawanChat;
use App\Livewire\CustomerChatWidget;
use App\Models\ChatPercakapan;
use App\Models\ChatPesan;
use App\Models\Helm;
use App\Models\Pelanggan;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class ChatSystemTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
    }

    public function test_guest_cannot_access_employee_chat_panel(): void
    {
        $response = $this->get(route('admin.chat.index'));
        $response->assertRedirect(route('admin.login'));
    }

    public function test_karyawan_can_access_chat_panel(): void
    {
        $karyawan = User::firstOrCreate(
            ['username' => 'karyawan_chat_tester'],
            [
                'nama_lengkap' => 'Kasir Chat Tester',
                'password' => Hash::make('Password123!'),
                'id_role' => 2, // Karyawan
            ]
        );

        $response = $this->actingAs($karyawan, 'web')->get(route('admin.chat.index'));
        $response->assertStatus(200);
        $response->assertSee('Chat Pembeli');
    }

    public function test_owner_cannot_access_chat_panel(): void
    {
        $owner = User::where('id_role', 1)->first() ?? User::firstOrCreate(
            ['username' => 'owner_chat_tester'],
            [
                'nama_lengkap' => 'Owner Chat Tester',
                'password' => Hash::make('Password123!'),
                'id_role' => 1,
            ]
        );

        $response = $this->actingAs($owner, 'web')->get(route('admin.chat.index'));
        $response->assertStatus(403);
    }

    public function test_customer_can_send_chat_message(): void
    {
        $helm = Helm::first();

        Livewire::test(CustomerChatWidget::class)
            ->call('openChat', $helm ? ['helm_id' => $helm->id_helm] : null)
            ->assertSet('isOpen', true)
            ->set('chatInput', 'Halo kak, apakah barang ini ready?')
            ->call('sendMessage')
            ->assertSet('chatInput', '');

        $percakapan = ChatPercakapan::latest('id_percakapan')->first();
        $this->assertNotNull($percakapan);
        $this->assertEquals('Halo kak, apakah barang ini ready?', $percakapan->pesan_terakhir);
        $this->assertGreaterThanOrEqual(1, $percakapan->unread_karyawan);

        $pesan = ChatPesan::where('id_percakapan', $percakapan->id_percakapan)
            ->where('pengirim_tipe', 'pelanggan')
            ->latest('id_pesan')
            ->first();
        $this->assertNotNull($pesan);
        $this->assertEquals('Halo kak, apakah barang ini ready?', $pesan->pesan);
    }

    public function test_karyawan_can_reply_to_customer_chat(): void
    {
        $karyawan = User::firstOrCreate(
            ['username' => 'karyawan_chat_tester'],
            [
                'nama_lengkap' => 'Kasir Chat Tester',
                'password' => Hash::make('Password123!'),
                'id_role' => 2,
            ]
        );

        // Create sample conversation with incoming customer message
        $percakapan = ChatPercakapan::create([
            'nama_pengirim' => 'Budi Santoso',
            'email_pengirim' => 'budi@example.com',
            'telepon_pengirim' => '081234567890',
            'pesan_terakhir' => 'Bisa fitting di gerai?',
            'pesan_terakhir_at' => now(),
            'unread_karyawan' => 1,
            'unread_pelanggan' => 0,
            'status' => 'aktif',
        ]);

        ChatPesan::create([
            'id_percakapan' => $percakapan->id_percakapan,
            'pengirim_tipe' => 'pelanggan',
            'pesan' => 'Bisa fitting di gerai?',
            'dibaca' => false,
        ]);

        $this->actingAs($karyawan, 'web');

        Livewire::test(KaryawanChat::class, ['id' => $percakapan->id_percakapan])
            ->assertSee('Budi Santoso')
            ->assertSee('Bisa fitting di gerai?')
            ->set('replyMessage', 'Bisa banget kak! Silakan mampir ke gerai kami di Kuningan.')
            ->call('sendReply')
            ->assertSet('replyMessage', '');

        // Check reply stored
        $reply = ChatPesan::where('id_percakapan', $percakapan->id_percakapan)
            ->where('pengirim_tipe', 'karyawan')
            ->first();
        $this->assertNotNull($reply);
        $this->assertEquals('Bisa banget kak! Silakan mampir ke gerai kami di Kuningan.', $reply->pesan);
        $this->assertEquals($karyawan->id_user, $reply->id_user);

        // Conversation marked as read for employee
        $percakapan->refresh();
        $this->assertEquals(0, $percakapan->unread_karyawan);
        $this->assertEquals(1, $percakapan->unread_pelanggan);
        $this->assertEquals('Bisa banget kak! Silakan mampir ke gerai kami di Kuningan.', $percakapan->pesan_terakhir);

        // Toggle status also clears unread_karyawan when marked selesai
        $percakapan->update(['unread_karyawan' => 2]);
        Livewire::test(KaryawanChat::class)
            ->call('toggleStatus', $percakapan->id_percakapan);

        $percakapan->refresh();
        $this->assertEquals('selesai', $percakapan->status);
        $this->assertEquals(0, $percakapan->unread_karyawan);
    }

    public function test_opening_customer_chat_does_not_create_empty_conversation(): void
    {
        $initialCount = ChatPercakapan::count();

        Livewire::test(CustomerChatWidget::class)
            ->call('openChat')
            ->assertSet('isOpen', true)
            ->assertSet('percakapanId', null);

        $this->assertEquals($initialCount, ChatPercakapan::count());
    }

    public function test_need_reply_filter_keeps_read_unreplied_chats_until_replied(): void
    {
        $karyawan = User::firstOrCreate(
            ['username' => 'karyawan_chat_tester'],
            [
                'nama_lengkap' => 'Kasir Chat Tester',
                'password' => Hash::make('Password123!'),
                'id_role' => 2,
            ]
        );

        $percakapan = ChatPercakapan::create([
            'nama_pengirim' => 'Sari Melati',
            'pesan_terakhir' => 'Helm KYT ukuran L ready?',
            'pesan_terakhir_at' => now(),
            'unread_karyawan' => 1,
            'unread_pelanggan' => 0,
            'status' => 'aktif',
        ]);

        ChatPesan::create([
            'id_percakapan' => $percakapan->id_percakapan,
            'pengirim_tipe' => 'pelanggan',
            'pesan' => 'Helm KYT ukuran L ready?',
            'dibaca' => false,
        ]);

        $this->actingAs($karyawan, 'web');

        // Selecting conversation marks it read, yet it stays in Perlu Dibalas until replied
        $component = Livewire::test(KaryawanChat::class)
            ->set('filterStatus', 'need_reply')
            ->call('selectPercakapan', $percakapan->id_percakapan);

        $percakapan->refresh();
        $this->assertEquals(0, $percakapan->unread_karyawan);
        $component->assertSee('Sari Melati');

        // After replying, it leaves Perlu Dibalas
        $component->set('replyMessage', 'Ready kak, ukuran L masih ada 3 pcs.')
            ->call('sendReply')
            ->assertDontSee('Pencarian tidak ditemukan');

        $this->assertSame(
            0,
            $component->viewData('conversations')->where('id_percakapan', $percakapan->id_percakapan)->count()
        );
    }

    public function test_karyawan_can_initiate_chat_from_order_and_customer_receives_message(): void
    {
        $karyawan = User::firstOrCreate(
            ['username' => 'karyawan_chat_tester'],
            [
                'nama_lengkap' => 'Kasir Chat Tester',
                'password' => Hash::make('Password123!'),
                'id_role' => 2,
            ]
        );

        $customer = Pelanggan::create([
            'nama' => 'Pembeli Pickup ' . uniqid(),
            'email' => 'pembeli_pickup_' . uniqid() . '@test.com',
            'telepon' => '081299988877',
            'password' => Hash::make('Password123!'),
        ]);

        $pesanan = \App\Models\Pesanan::create([
            'no_pesanan' => 'ORD-INIT-' . uniqid(),
            'id_pelanggan' => $customer->id_pelanggan,
            'kode_pickup' => 'PKP-INIT',
            'total_belanja' => 320000,
            'grand_total' => 320000,
            'metode_bayar' => 'tunai',
            'status' => 'ready',
        ]);

        $this->actingAs($karyawan, 'web');

        // Employee initiates chat from order detail
        \Livewire\Livewire::test(\App\Livewire\Admin\PesananDetail::class, ['pesananId' => $pesanan->id_pesanan])
            ->call('bukaChatPembeli')
            ->assertRedirect();

        $percakapan = ChatPercakapan::where('id_pelanggan', $customer->id_pelanggan)
            ->latest('id_percakapan')
            ->first();
        $this->assertNotNull($percakapan);

        // Empty draft is hidden when not selected, visible + linked to order when selected
        $unselected = Livewire::test(KaryawanChat::class);
        $this->assertSame(
            0,
            $unselected->viewData('conversations')->where('id_percakapan', $percakapan->id_percakapan)->count()
        );

        $chat = Livewire::test(KaryawanChat::class, ['id' => $percakapan->id_percakapan, 'pesananId' => $pesanan->id_pesanan])
            ->assertSee($pesanan->no_pesanan)
            ->assertSee('Isi Pesan Pickup')
            ->call('sendQuickReply', "Halo kak, pesanan {$pesanan->no_pesanan} sudah siap diambil.");

        $percakapan->refresh();
        $this->assertEquals(1, $percakapan->unread_pelanggan);

        // Customer opens chat widget and sees employee message
        $this->actingAs($customer, 'pelanggan');
        Livewire::test(CustomerChatWidget::class)
            ->assertViewHas('unreadCount', 1)
            ->call('openChat')
            ->assertSee("Halo kak, pesanan {$pesanan->no_pesanan} sudah siap diambil.");

        $percakapan->refresh();
        $this->assertEquals(0, $percakapan->unread_pelanggan);
    }
}
