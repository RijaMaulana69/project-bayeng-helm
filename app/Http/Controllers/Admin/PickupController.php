<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Pesanan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class PickupController extends Controller
{
    public function index()
    {
        // Alihkan antrean kasir pickup ke menu terpadu Transaksi (Tab Siap Ambil)
        return redirect()->route('admin.pesanan.index', ['status' => 'ready']);
    }

    public function validasi(Request $request)
    {
        $kodePickup = $request->input('kode_pickup') ?? $request->query('kode');

        if (! $kodePickup) {
            return redirect()->route('admin.pickup.index');
        }

        $kodeClean = strtoupper(trim($kodePickup));

        $pesanan = Pesanan::where('kode_pickup', $kodeClean)
            ->orderByRaw("CASE WHEN status IN ('ready', 'unpaid_pickup', 'pending', 'paid', 'processing') THEN 0 ELSE 1 END")
            ->orderByDesc('id_pesanan')
            ->first();

        $redirectBackWithError = function (string $message) use ($request) {
            if ($request->headers->get('referer')) {
                return redirect()->back()->withInput()->with('error', $message);
            }

            return redirect()->route('admin.pickup.index')->with('error', $message);
        };

        if (! $pesanan) {
            return $redirectBackWithError('Kode pickup tidak ditemukan');
        }

        if (! in_array($pesanan->status, ['ready', 'unpaid_pickup', 'completed'], true)) {
            if ($pesanan->status === 'cancelled') {
                return $redirectBackWithError('Pesanan dibatalkan');
            }

            if ($pesanan->status === 'pending') {
                return $redirectBackWithError('Pembayaran belum dikonfirmasi');
            }

            if (in_array($pesanan->status, ['paid', 'processing'], true)) {
                return $redirectBackWithError('Pesanan masih disiapkan');
            }

            return $redirectBackWithError('Pesanan belum siap diambil');
        }

        $redirect = redirect()->route('admin.pesanan.show', $pesanan->id_pesanan);

        if ($pesanan->status === 'completed') {
            return $redirect->with('error', 'Pesanan sudah selesai');
        }

        return $redirect->with('success', 'Pesanan siap diambil');
    }

    public function serahkan(Request $request, Pesanan $pesanan)
    {
        $user = Auth::guard('web')->user();

        $completedPesanan = DB::transaction(function () use ($pesanan, $user) {
            $locked = Pesanan::with('pelanggan')->where('id_pesanan', $pesanan->id_pesanan)->lockForUpdate()->firstOrFail();

            if (! in_array($locked->status, ['ready', 'unpaid_pickup'], true)) {
                return null;
            }

            $statusLama = $locked->status;
            $locked->update(['status' => 'completed']);

            $locked->logs()->create([
                'status_dari' => $statusLama,
                'status_ke'   => 'completed',
                'catatan'     => 'Barang diserahkan ke pelanggan di toko. Kasir: ' . $user->nama_lengkap,
                'diubah_oleh' => $user->username,
            ]);

            ActivityLog::log(
                'pickup_completed',
                "Serah terima pesanan {$locked->no_pesanan} oleh kasir {$user->nama_lengkap}",
                'user',
                $user->id_user,
                $user->username
            );

            return $locked;
        });

        if (! $completedPesanan) {
            return redirect()->route('admin.pickup.index')->with('error', 'Pesanan belum dalam status siap diserahkan.');
        }

        $namaPelanggan = $completedPesanan->pelanggan->nama ?? ($completedPesanan->penerima ?? 'Pelanggan');

        if ($request->input('redirect_to') === 'detail') {
            return redirect()->route('admin.pesanan.show', $completedPesanan->id_pesanan)->with('success', "Pesanan {$completedPesanan->no_pesanan} berhasil diserahkan ke {$namaPelanggan}.");
        }

        return redirect()->route('admin.pickup.index')->with('success', "Pesanan berhasil diserahkan ke {$namaPelanggan}.");
    }
}
