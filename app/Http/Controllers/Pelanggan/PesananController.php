<?php

namespace App\Http\Controllers\Pelanggan;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Helm;
use App\Models\Pesanan;
use App\Models\Toko;
use App\Models\VarianHelm;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class PesananController extends Controller
{
    public function index(Request $request)
    {
        $pelanggan = Auth::guard('pelanggan')->user();
        
        $query = Pesanan::with(['details.helm'])
            ->where('id_pelanggan', $pelanggan->id_pelanggan);

        $validTabs = ['semua', 'menunggu_bayar', 'diproses', 'siap_diambil', 'selesai', 'dibatalkan'];
        $activeTab = $request->query('status', 'semua');
        if (! in_array($activeTab, $validTabs, true)) {
            $activeTab = 'semua';
        }

        match ($activeTab) {
            'menunggu_bayar' => $query->where('status', 'pending'),
            'diproses'       => $query->whereIn('status', ['paid', 'processing']),
            'siap_diambil'   => $query->whereIn('status', ['ready', 'unpaid_pickup']),
            'selesai'        => $query->where('status', 'completed'),
            'dibatalkan'     => $query->where('status', 'cancelled'),
            default          => null,
        };

        $pesanans = $query->orderByDesc('updated_at')
            ->orderByDesc('id_pesanan')
            ->paginate(10)
            ->withQueryString();

        $rawCounts = Pesanan::where('id_pelanggan', $pelanggan->id_pelanggan)
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->all();

        $counts = [
            'semua'          => array_sum($rawCounts),
            'menunggu_bayar' => (int) ($rawCounts['pending'] ?? 0),
            'diproses'       => (int) (($rawCounts['paid'] ?? 0) + ($rawCounts['processing'] ?? 0)),
            'siap_diambil'   => (int) (($rawCounts['ready'] ?? 0) + ($rawCounts['unpaid_pickup'] ?? 0)),
            'selesai'        => (int) ($rawCounts['completed'] ?? 0),
            'dibatalkan'     => (int) ($rawCounts['cancelled'] ?? 0),
        ];

        return view('pelanggan.pesanan.index', compact('pesanans', 'activeTab', 'counts'));
    }

    public function show(Pesanan $pesanan)
    {
        $pelanggan = Auth::guard('pelanggan')->user();

        // IDOR Protection: pastikan pesanan milik pelanggan yang login
        if ($pesanan->id_pelanggan !== $pelanggan->id_pelanggan) {
            abort(403, 'Anda tidak memiliki akses ke pesanan ini.');
        }

        $pesanan->load(['details.helm', 'logs']);
        $toko = Toko::first();

        return view('pelanggan.pesanan.detail', compact('pesanan', 'toko'));
    }

    public function uploadBukti(Request $request, Pesanan $pesanan)
    {
        $pelanggan = Auth::guard('pelanggan')->user();

        if ($pesanan->id_pelanggan !== $pelanggan->id_pelanggan) {
            abort(403);
        }

        if ($pesanan->status !== 'pending') {
            return back()->with('error', 'Upload bukti hanya untuk pesanan yang menunggu pembayaran.');
        }

        $request->validate([
            'bukti_bayar' => [
                'required',
                'file',
                'mimes:jpg,jpeg,png',
                'max:2048',
            ],
        ], [
            'bukti_bayar.mimes' => 'Format file harus JPG, JPEG, atau PNG.',
            'bukti_bayar.max'   => 'Ukuran file maksimal 2MB.',
        ]);

        // Verify MIME type via finfo (security: anti-bypass extension)
        $file = $request->file('bukti_bayar');
        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $realMime = $finfo->file($file->getPathname());
        $allowedMimes = ['image/jpeg', 'image/png'];

        if (!in_array($realMime, $allowedMimes)) {
            $msg = 'Jenis file tidak diizinkan! Hanya gambar JPG/PNG yang valid.';
            return back()->withErrors(['bukti_bayar' => $msg])->with('error', $msg);
        }

        $uploadDir = public_path('uploads/bukti');
        if (!file_exists($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        $safeExt = $realMime === 'image/png' ? 'png' : 'jpg';
        $filename = 'BUKTI_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $safeExt;
        $file->move($uploadDir, $filename);

        $updated = DB::transaction(function () use ($pesanan, $filename, $uploadDir) {
            $locked = Pesanan::where('id_pesanan', $pesanan->id_pesanan)->lockForUpdate()->firstOrFail();

            if ($locked->status !== 'pending') {
                return false;
            }

            if ($locked->bukti_bayar && $locked->bukti_bayar !== $filename && file_exists($uploadDir . '/' . $locked->bukti_bayar)) {
                @unlink($uploadDir . '/' . $locked->bukti_bayar);
            }

            // Tetap berstatus 'pending' agar kasir memverifikasi bukti bayar sebelum masuk persiapan
            $locked->update([
                'bukti_bayar' => $filename,
            ]);

            $locked->logs()->create([
                'status_dari' => 'pending',
                'status_ke'   => 'pending',
                'catatan'     => 'Bukti pembayaran dikirim oleh pelanggan. Menunggu verifikasi kasir.',
                'diubah_oleh' => 'pelanggan',
            ]);

            return true;
        });

        if (! $updated) {
            if (file_exists($uploadDir . '/' . $filename)) {
                @unlink($uploadDir . '/' . $filename);
            }
            return back()->with('error', 'Pesanan sudah diproses dan tidak memerlukan unggah bukti lagi.');
        }

        ActivityLog::log('upload_bukti', "Bukti bayar diunggah untuk pesanan {$pesanan->no_pesanan}", 'pelanggan', $pelanggan->id_pelanggan, $pelanggan->nama);

        return back()->with('success', 'Bukti pembayaran berhasil dikirim. Kasir kami akan segera memverifikasi pembayaran Anda.');
    }

    public function cancel(Pesanan $pesanan)
    {
        $pelanggan = Auth::guard('pelanggan')->user();

        if ($pesanan->id_pelanggan !== $pelanggan->id_pelanggan) {
            abort(403, 'Anda tidak memiliki akses ke pesanan ini.');
        }

        $result = DB::transaction(function () use ($pesanan, $pelanggan) {
            $locked = Pesanan::with('details')
                ->where('id_pesanan', $pesanan->id_pesanan)
                ->lockForUpdate()
                ->firstOrFail();

            if (! in_array($locked->status, ['pending', 'unpaid_pickup'], true)) {
                return [
                    'ok' => false,
                    'message' => 'Pesanan yang sudah dibayar, diproses, atau selesai tidak dapat dibatalkan.',
                ];
            }

            $statusLama = $locked->status;

            foreach ($locked->details as $detail) {
                if ($detail->id_varian) {
                    VarianHelm::where('id_varian', $detail->id_varian)->increment('stok', $detail->qty);
                    if ($detail->id_helm) {
                        $totalStokHelm = (int) VarianHelm::where('id_helm', $detail->id_helm)->sum('stok');
                        Helm::where('id_helm', $detail->id_helm)->update(['stok' => max(0, $totalStokHelm)]);
                    }
                } elseif ($detail->id_helm) {
                    Helm::where('id_helm', $detail->id_helm)->increment('stok', $detail->qty);
                }
            }

            $locked->update(['status' => 'cancelled']);

            $locked->logs()->create([
                'status_dari' => $statusLama,
                'status_ke'   => 'cancelled',
                'catatan'     => 'Pesanan dibatalkan oleh pelanggan.',
                'diubah_oleh' => 'pelanggan',
            ]);

            ActivityLog::log(
                'cancel_pesanan_pelanggan',
                "Pesanan {$locked->no_pesanan} dibatalkan oleh {$pelanggan->nama}",
                'pelanggan',
                $pelanggan->id_pelanggan,
                $pelanggan->nama
            );

            return ['ok' => true];
        });

        if (! $result['ok']) {
            return back()->with('error', $result['message']);
        }

        return back()->with('success', 'Pesanan berhasil dibatalkan dan stok helm dikembalikan.');
    }
}
