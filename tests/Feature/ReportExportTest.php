<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\TestCase;

class ReportExportTest extends TestCase
{
    private function getOwnerUser(): ?User
    {
        return User::where('id_role', 1)
            ->orWhereHas('role', fn($q) => $q->whereRaw('LOWER(nama_role) = ?', ['owner']))
            ->first();
    }

    public function test_owner_can_view_sales_report_page(): void
    {
        $owner = $this->getOwnerUser();
        if (!$owner) {
            $this->markTestSkipped('No owner found.');
        }

        // Test Bulanan
        $response = $this->actingAs($owner, 'web')
            ->get(route('admin.laporan.penjualan', ['jenis_laporan' => 'bulanan', 'tahun' => date('Y')]));
        $response->assertStatus(200);
        $response->assertSee('Laporan Penjualan');
        $response->assertSee('Penjualan');
        $response->assertSee('Total Modal');
        $response->assertSee('Cetak PDF');
        $response->assertDontSee('Unduh CSV');

        // Test Harian
        $responseHarian = $this->actingAs($owner, 'web')
            ->get(route('admin.laporan.penjualan', ['jenis_laporan' => 'harian', 'tahun' => date('Y'), 'bulan' => date('n')]));
        $responseHarian->assertStatus(200);
        $responseHarian->assertSee('Per Hari');

        // Test Tahunan
        $responseTahunan = $this->actingAs($owner, 'web')
            ->get(route('admin.laporan.penjualan', ['jenis_laporan' => 'tahunan']));
        $responseTahunan->assertStatus(200);
        $responseTahunan->assertSee('Per Tahun');
    }

    public function test_owner_can_preview_and_export_sales_report_to_pdf(): void
    {
        $owner = $this->getOwnerUser();
        if (!$owner) {
            $this->markTestSkipped('No owner found.');
        }

        // Preview HTML (HP & Desktop)
        $preview = $this->actingAs($owner, 'web')
            ->get(route('admin.laporan.preview-pdf', ['jenis_laporan' => 'bulanan', 'tahun' => date('Y')]));

        $preview->assertStatus(200);
        $preview->assertSee('Pratinjau PDF');
        $preview->assertSee('Laporan Penjualan');
        $preview->assertSee('Metode Pembayaran');
        $preview->assertSee('Rekap Bulanan');
        $preview->assertSee('Rincian Transaksi');
        $preview->assertSee('Unduh PDF');

        // Stream PDF mPDF (Bulanan)
        $response = $this->actingAs($owner, 'web')
            ->get('/admin/laporan-penjualan/export-pdf?jenis_laporan=bulanan&tahun=' . date('Y'));

        $response->assertStatus(200);
        $response->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $response->getContent());

        // Download PDF mPDF (Harian)
        $responseHarian = $this->actingAs($owner, 'web')
            ->get('/admin/laporan-penjualan/export-pdf?jenis_laporan=harian&tahun=' . date('Y') . '&bulan=' . date('n') . '&download=1');

        $responseHarian->assertStatus(200);
        $responseHarian->assertHeader('content-type', 'application/pdf');
        $this->assertStringContainsString('attachment;', (string) $responseHarian->headers->get('content-disposition'));
        $this->assertStringStartsWith('%PDF-', $responseHarian->getContent());
    }

    public function test_karyawan_cannot_access_pdf_report_preview_or_export(): void
    {
        $karyawan = User::where('id_role', 2)
            ->orWhereHas('role', fn($q) => $q->whereRaw('LOWER(nama_role) = ?', ['karyawan']))
            ->first();

        if (!$karyawan) {
            $this->markTestSkipped('No karyawan found.');
        }

        $this->actingAs($karyawan, 'web')
            ->get(route('admin.laporan.preview-pdf'))
            ->assertStatus(403);

        $this->actingAs($karyawan, 'web')
            ->get(route('admin.laporan.export-pdf'))
            ->assertStatus(403);
    }
}
