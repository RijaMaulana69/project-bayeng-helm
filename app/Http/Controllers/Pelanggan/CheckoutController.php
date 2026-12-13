<?php

namespace App\Http\Controllers\Pelanggan;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Cart;
use App\Models\DetailPesanan;
use App\Models\LogStatusPesanan;
use App\Models\Pesanan;
use App\Models\Toko;
use App\Models\VarianHelm;
use App\Models\Helm;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class CheckoutController extends Controller
{
    public function index()
    {
        $pelanggan = Auth::guard('pelanggan')->user();
        $carts = Cart::with(['helm.varians', 'varian'])
            ->where('id_pelanggan', $pelanggan->id_pelanggan)
            ->where('selected', 1)
            ->get()
            ->filter(fn ($item) => $item->helm !== null)
            ->values();

        if ($carts->isEmpty()) {
            return redirect()->route('pelanggan.cart')->with('error', 'Pilih minimal 1 helm untuk checkout.');
        }

        foreach ($carts as $item) {
            $qty = (int) $item->qty;
            if ($qty < 1) {
                return redirect()->route('pelanggan.cart')->with('error', "Jumlah {$item->helm->nama_helm} tidak valid.");
            }

            if ($item->id_varian) {
                if (! $item->varian) {
                    return redirect()->route('pelanggan.cart')->with('error', "Varian {$item->helm->nama_helm} sudah tidak tersedia. Silakan perbarui keranjang.");
                }
                if ((int) $item->varian->stok < $qty) {
                    return redirect()->route('pelanggan.cart')->with('error', "Stok {$item->helm->nama_helm} ({$item->varian->warna} · {$item->varian->ukuran}) tersisa {$item->varian->stok} unit.");
                }
            } else {
                if ($item->helm->varians->isNotEmpty()) {
                    return redirect()->route('pelanggan.cart')->with('error', "Silakan pilih varian untuk {$item->helm->nama_helm} terlebih dahulu.");
                }
                if ((int) $item->helm->stok < $qty) {
                    return redirect()->route('pelanggan.cart')->with('error', "Stok {$item->helm->nama_helm} tersisa {$item->helm->stok} unit.");
                }
            }
        }

        $total = $carts->sum(function ($item) {
            return ($item->helm->harga_jual ?? 0) * $item->qty;
        });
        $toko = Toko::first();

        return view('pelanggan.checkout.index', compact('carts', 'total', 'pelanggan', 'toko'));
    }

    public function store(Request $request)
    {
        $cleanPhone = preg_replace('/[^0-9]/', '', (string) $request->input('telepon', ''));
        if (str_starts_with($cleanPhone, '62')) {
            $cleanPhone = '0' . substr($cleanPhone, 2);
        } elseif (str_starts_with($cleanPhone, '8')) {
            $cleanPhone = '0' . $cleanPhone;
        }
        $request->merge([
            'penerima' => trim(preg_replace('/\s+/', ' ', (string) $request->input('penerima', ''))),
            'telepon'  => $cleanPhone,
        ]);

        $request->validate([
            'penerima'     => 'required|string|min:2|max:100',
            'telepon'      => 'required|string|min:10|max:15|regex:/^[0-9]+$/',
            'metode_bayar' => 'required|in:transfer,qris,bayar_di_toko',
            'catatan'      => 'nullable|string|max:255',
        ], [
            'penerima.required'     => 'Nama penerima wajib diisi.',
            'penerima.min'          => 'Nama penerima minimal 2 karakter.',
            'telepon.required'      => 'Nomor WhatsApp / telepon wajib diisi.',
            'telepon.min'           => 'Nomor WhatsApp minimal 10 digit angka.',
            'telepon.max'           => 'Nomor WhatsApp maksimal 15 digit angka.',
            'telepon.regex'         => 'Nomor WhatsApp hanya boleh berisi angka.',
            'metode_bayar.required' => 'Pilih metode pembayaran terlebih dahulu.',
        ]);

        $pelanggan = Auth::guard('pelanggan')->user();

        try {
            DB::beginTransaction();

            $carts = Cart::with(['helm', 'varian'])
                ->where('id_pelanggan', $pelanggan->id_pelanggan)
                ->where('selected', 1)
                ->lockForUpdate()
                ->get();

            if ($carts->isEmpty()) {
                DB::rollBack();
                return redirect()->route('pelanggan.cart')->with('error', 'Pilih minimal 1 helm untuk checkout.');
            }

            $total_belanja = 0;
            $preparedItems = [];

            foreach ($carts as $item) {
                $qty = (int) $item->qty;
                if ($qty < 1) {
                    DB::rollBack();
                    return redirect()->route('pelanggan.cart')->with('error', 'Jumlah pembelian tidak valid.');
                }

                $helm = Helm::where('id_helm', $item->id_helm)->lockForUpdate()->first();
                if (!$helm) {
                    DB::rollBack();
                    return redirect()->route('pelanggan.cart')->with('error', 'Salah satu produk di keranjang sudah tidak tersedia.');
                }

                $varian = null;
                if ($item->id_varian) {
                    $varian = VarianHelm::where('id_varian', $item->id_varian)
                        ->where('id_helm', $helm->id_helm)
                        ->lockForUpdate()
                        ->first();

                    if (!$varian) {
                        DB::rollBack();
                        return redirect()->route('pelanggan.cart')->with('error', "Varian untuk {$helm->nama_helm} sudah tidak tersedia.");
                    }

                    if ((int) $varian->stok < $qty) {
                        DB::rollBack();
                        return redirect()->route('pelanggan.cart')->with('error', "Stok {$helm->nama_helm} ({$varian->warna} · {$varian->ukuran}) tidak mencukupi (tersisa {$varian->stok} pcs).");
                    }
                } elseif ($helm->varians()->exists()) {
                    DB::rollBack();
                    return redirect()->route('pelanggan.cart')->with('error', "Silakan pilih varian untuk {$helm->nama_helm} di keranjang.");
                } elseif ((int) $helm->stok < $qty) {
                    DB::rollBack();
                    return redirect()->route('pelanggan.cart')->with('error', "Stok {$helm->nama_helm} tidak mencukupi (tersisa {$helm->stok} pcs).");
                }

                $harga = (float) $helm->harga_jual;
                $subtotal = $harga * $qty;
                $total_belanja += $subtotal;

                $preparedItems[] = [
                    'helm'     => $helm,
                    'varian'   => $varian,
                    'qty'      => $qty,
                    'harga'    => $harga,
                    'subtotal' => $subtotal,
                ];
            }

            $isBayarDiToko = $request->metode_bayar === 'bayar_di_toko';
            $status = $isBayarDiToko ? 'unpaid_pickup' : 'pending';
            $metode_bayar_db = $isBayarDiToko ? 'tunai' : ($request->metode_bayar === 'qris' ? 'qris' : 'transfer');

            $pesanan = Pesanan::create([
                'no_pesanan'          => generate_order_number(),
                'id_pelanggan'        => $pelanggan->id_pelanggan,
                'penerima'            => trim($request->penerima),
                'telepon'             => trim($request->telepon),
                'batas_ambil'         => now()->addDays(3)->toDateString(),
                'kode_pickup'         => generate_pickup_code(),
                'total_belanja'       => $total_belanja,
                'biaya_admin'         => 0,
                'grand_total'         => $total_belanja,
                'metode_bayar'        => $metode_bayar_db,
                'metode_bayar_detail' => $request->metode_bayar,
                'status'              => $status,
                'catatan'             => $request->filled('catatan') ? trim($request->catatan) : null,
            ]);

            foreach ($preparedItems as $row) {
                $helm = $row['helm'];
                $varian = $row['varian'];
                $qty = $row['qty'];

                DetailPesanan::create([
                    'id_pesanan' => $pesanan->id_pesanan,
                    'id_helm'    => $helm->id_helm,
                    'id_varian'  => $varian?->id_varian,
                    'nama_helm'  => $helm->nama_helm,
                    'warna'      => $varian->warna ?? '-',
                    'ukuran'     => $varian->ukuran ?? '-',
                    'harga'      => $row['harga'],
                    'qty'        => $qty,
                    'subtotal'   => $row['subtotal'],
                ]);

                if ($varian) {
                    $varian->decrement('stok', $qty);
                    $totalStokHelm = (int) VarianHelm::where('id_helm', $helm->id_helm)->sum('stok');
                    $helm->update(['stok' => max(0, $totalStokHelm)]);
                } else {
                    $helm->decrement('stok', $qty);
                }
            }

            // Log status pesanan
            LogStatusPesanan::create([
                'id_pesanan'  => $pesanan->id_pesanan,
                'status_dari' => '-',
                'status_ke'   => $status,
                'catatan'     => 'Pesanan baru dibuat oleh pelanggan.',
                'diubah_oleh' => 'pelanggan',
            ]);

            // Hapus hanya item keranjang yang benar-benar diproses pada transaksi ini
            Cart::where('id_pelanggan', $pelanggan->id_pelanggan)
                ->whereIn('id_cart', $carts->pluck('id_cart'))
                ->delete();

            ActivityLog::log('checkout', "Pesanan baru {$pesanan->no_pesanan} oleh {$pelanggan->nama} (total: " . format_rupiah($pesanan->grand_total) . ")", 'pelanggan', $pelanggan->id_pelanggan, $pelanggan->nama);

            DB::commit();

            return redirect()->route('pelanggan.checkout.sukses', $pesanan->id_pesanan)
                ->with('success', 'Pesanan berhasil dibuat!');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Terjadi kesalahan saat memproses pesanan. Silakan coba lagi.');
        }
    }

    public function sukses(Pesanan $pesanan)
    {
        $pelanggan = Auth::guard('pelanggan')->user();

        if ($pesanan->id_pelanggan !== $pelanggan->id_pelanggan) {
            abort(403, 'Anda tidak memiliki akses ke pesanan ini.');
        }

        $pesanan->load(['details.helm']);
        $toko = Toko::first();

        return view('pelanggan.checkout.sukses', compact('pesanan', 'toko'));
    }
}
