<?php

namespace Tests\Feature;

use App\Models\Helm;
use App\Models\StokMasuk;
use App\Models\User;
use App\Models\VarianHelm;
use Tests\TestCase;

class AdminStokTest extends TestCase
{
    public function test_karyawan_can_view_cek_dan_restok_page_without_hpp(): void
    {
        $karyawan = User::where('id_role', 2)->first();

        if (!$karyawan) {
            $this->markTestSkipped('No user with id_role = 2 (Karyawan) found.');
        }

        $response = $this->actingAs($karyawan, 'web')
            ->get(route('admin.stok.index'));

        $response->assertStatus(200);
        $response->assertSee('Stok Barang');
        $response->assertSee('Daftar Stok');
        $response->assertSee('Riwayat Masuk');
        $response->assertDontSee('Harga Modal (HPP)');
        $response->assertDontSee('Tambah Produk');
    }

    public function test_karyawan_can_filter_variants_and_view_riwayat_restok(): void
    {
        $karyawan = User::where('id_role', 2)->first();

        if (!$karyawan) {
            $this->markTestSkipped('No user with id_role = 2 (Karyawan) found.');
        }

        foreach (['all', 'habis', 'menipis', 'kritis_habis', 'aman'] as $filter) {
            $this->actingAs($karyawan, 'web')
                ->get(route('admin.stok.index', ['stok_filter' => $filter]))
                ->assertStatus(200)
                ->assertSee('Stok Barang');
        }

        $this->actingAs($karyawan, 'web')
            ->get(route('admin.stok.index', ['tab' => 'riwayat']))
            ->assertStatus(200)
            ->assertSee('Riwayat Masuk')
            ->assertSee('Hari Ini')
            ->assertSee('Bulan Ini')
            ->assertDontSee('Modal');

        foreach (['hari_ini', 'bulan_ini'] as $periode) {
            $this->actingAs($karyawan, 'web')
                ->get(route('admin.stok.index', ['tab' => 'riwayat', 'periode' => $periode]))
                ->assertStatus(200)
                ->assertSee('Riwayat Masuk');
        }

        $this->actingAs($karyawan, 'web')
            ->get(route('admin.stok.index', ['tab' => 'riwayat', 'periode' => 'tanggal', 'tanggal' => now()->format('Y-m-d')]))
            ->assertStatus(200)
            ->assertSee('Riwayat Masuk');

        $this->actingAs($karyawan, 'web')
            ->get(route('admin.stok.index', ['tab' => 'riwayat', 'periode' => 'bulan', 'bulan' => now()->format('Y-m')]))
            ->assertStatus(200)
            ->assertSee('Riwayat Masuk');
    }

    public function test_karyawan_can_restok_variant_and_sync_helm_stock(): void
    {
        $karyawan = User::where('id_role', 2)->first();
        $varian = VarianHelm::with('helm')->first();

        if (!$karyawan || !$varian || !$varian->helm) {
            $this->markTestSkipped('Karyawan user or VarianHelm not available.');
        }

        $initialVarianStok = (int) $varian->stok;
        $initialHelmStok = (int) $varian->helm->stok;
        $note = 'Restok uji test ' . uniqid();

        $response = $this->actingAs($karyawan, 'web')
            ->from(route('admin.stok.index'))
            ->post(route('admin.stok.store'), [
                'id_varian'  => $varian->id_varian,
                'jumlah'     => 4,
                'keterangan' => $note,
            ]);

        $response->assertRedirect(route('admin.stok.index'));

        $varian->refresh();
        $varian->helm->refresh();

        $this->assertEquals($initialVarianStok + 4, (int) $varian->stok);
        $this->assertEquals($initialHelmStok + 4, (int) $varian->helm->stok);
        $this->assertDatabaseHas('stok_masuk', [
            'id_helm'    => $varian->id_helm,
            'warna'      => $varian->warna,
            'ukuran'     => $varian->ukuran,
            'jumlah'     => 4,
            'keterangan' => $note,
        ]);

        // Cleanup restored stock & log
        StokMasuk::where('keterangan', $note)->delete();
        $varian->update(['stok' => $initialVarianStok]);
        $varian->helm->update(['stok' => $initialHelmStok]);
    }

    public function test_owner_cannot_access_karyawan_stok_routes(): void
    {
        $owner = User::where('id_role', 1)->first();

        if (!$owner) {
            $this->markTestSkipped('No user with id_role = 1 (Owner) found.');
        }

        $this->actingAs($owner, 'web')
            ->get(route('admin.stok.index'))
            ->assertStatus(403);

        $this->actingAs($owner, 'web')
            ->post(route('admin.stok.store'), ['id_varian' => 1, 'jumlah' => 1])
            ->assertStatus(403);
    }
}
