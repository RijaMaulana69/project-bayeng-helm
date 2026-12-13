<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pesanan extends Model
{
    protected $table = 'pesanan';
    protected $primaryKey = 'id_pesanan';
    const CREATED_AT = 'created_at';
    const UPDATED_AT = 'updated_at';

    protected $fillable = [
        'no_pesanan',
        'id_pelanggan',
        'penerima',
        'telepon',
        'alamat_lengkap',
        'batas_ambil',
        'kode_pickup',
        'total_belanja',
        'biaya_admin',
        'grand_total',
        'metode_bayar',
        'metode_bayar_detail',
        'status',
        'bukti_bayar',
        'catatan',
    ];

    protected function casts(): array
    {
        return [
            'batas_ambil' => 'date',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
            'total_belanja' => 'decimal:2',
            'biaya_admin' => 'decimal:2',
            'grand_total' => 'decimal:2',
        ];
    }

    public function pelanggan()
    {
        return $this->belongsTo(Pelanggan::class, 'id_pelanggan', 'id_pelanggan');
    }

    public function details()
    {
        return $this->hasMany(DetailPesanan::class, 'id_pesanan', 'id_pesanan');
    }

    public function items()
    {
        return $this->details();
    }

    public function logs()
    {
        return $this->hasMany(LogStatusPesanan::class, 'id_pesanan', 'id_pesanan')->orderBy('created_at', 'desc');
    }

    public function getStatusLabelAttribute(): string
    {
        return match($this->status) {
            'pending' => 'Menunggu Pembayaran',
            'unpaid_pickup' => 'Menunggu Diambil',
            'paid' => 'Sudah Dibayar',
            'processing' => 'Sedang Disiapkan',
            'ready' => 'Siap Diambil',
            'completed' => 'Selesai',
            'cancelled' => 'Dibatalkan',
            default => ucfirst($this->status),
        };
    }

    public function getMetodeBayarLabelAttribute(): string
    {
        return match(strtolower($this->metode_bayar ?? '')) {
            'tunai' => 'Tunai',
            'qris' => 'QRIS',
            'transfer' => 'Transfer',
            'ewallet' => 'E-Wallet',
            default => ucfirst($this->metode_bayar ?? '-'),
        };
    }

    public function getBuktiBayarUrlAttribute(): ?string
    {
        if (! $this->bukti_bayar) {
            return null;
        }

        if (file_exists(public_path('uploads/bukti/' . $this->bukti_bayar))) {
            return asset('uploads/bukti/' . $this->bukti_bayar);
        }

        if (file_exists(public_path('storage/' . $this->bukti_bayar))) {
            return asset('storage/' . $this->bukti_bayar);
        }

        return asset('uploads/bukti/' . $this->bukti_bayar);
    }

    public function getStatusBadgeAttribute(): string
    {
        return match($this->status) {
            'pending' => '<span class="badge bg-warning text-dark"><i class="fa fa-clock me-1"></i> Menunggu Bayar</span>',
            'unpaid_pickup' => '<span class="badge bg-info text-dark"><i class="fa fa-clock me-1"></i> Menunggu Diambil</span>',
            'paid' => '<span class="badge bg-primary"><i class="fa fa-check-circle me-1"></i> Terbayar</span>',
            'processing' => '<span class="badge bg-info text-dark"><i class="fa fa-box me-1"></i> Disiapkan</span>',
            'ready' => '<span class="badge bg-success"><i class="fa fa-bell me-1"></i> Siap Diambil</span>',
            'completed' => '<span class="badge bg-secondary"><i class="fa fa-check-double me-1"></i> Selesai Diambil</span>',
            'cancelled' => '<span class="badge bg-danger"><i class="fa fa-times-circle me-1"></i> Dibatalkan</span>',
            default => '<span class="badge bg-light text-dark">' . ucfirst($this->status) . '</span>',
        };
    }

    public function getTrackingTimelineAttribute(): array
    {
        $events = [];
        $initialLog = $this->logs ? $this->logs->where('status_dari', '-')->first() : null;
        $createdTime = ($initialLog && $initialLog->created_at) ? $initialLog->created_at : $this->created_at;

        // 1. Initial Milestone: Pesanan Dibuat
        $createdDesc = match ($this->metode_bayar) {
            'tunai', 'bayar_di_toko' => 'Bayar di kasir saat ambil.',
            'transfer' => 'Menunggu pembayaran transfer.',
            'qris'     => 'Menunggu pembayaran QRIS.',
            default    => null,
        };
        $createdWib = $createdTime ? $createdTime->copy()->timezone('Asia/Jakarta') : null;

        $events[] = [
            'status'     => 'created',
            'title'      => 'Pesanan dibuat',
            'desc'       => $createdDesc,
            'time'       => $createdWib ? $createdWib->format('d M Y, H:i') : '-',
            'clock'      => $createdWib ? $createdWib->format('H:i') : '-',
            'date'       => $createdWib ? $createdWib->translatedFormat('d M') : '-',
            'created_at' => $createdTime,
        ];

        // 2. Process logs from oldest to newest
        $logs = $this->logs ? $this->logs->sortBy('created_at') : collect();

        foreach ($logs as $log) {
            $isCustomNote = $log->catatan 
                && !str_contains($log->catatan, 'Pesanan baru dibuat')
                && !str_starts_with($log->catatan, 'Status diubah oleh')
                && !str_starts_with($log->catatan, 'Barang diserahkan ke pelanggan')
                && !str_contains($log->catatan, 'Bukti pembayaran diunggah');

            $eventData = match ($log->status_ke) {
                'unpaid_pickup' => [
                    'status' => 'unpaid_pickup',
                    'title'  => 'Siap diambil',
                    'desc'   => $isCustomNote ? $log->catatan : ($this->kode_pickup ? "Bayar di kasir · Kode: {$this->kode_pickup}" : 'Bayar di kasir saat pengambilan.'),
                ],
                'pending' => [
                    'status' => 'pending',
                    'title'  => $log->status_dari === 'pending' ? 'Bukti bayar dikirim' : 'Menunggu pembayaran',
                    'desc'   => $isCustomNote ? $log->catatan : ($log->status_dari === 'pending' ? 'Menunggu pengecekan kasir.' : 'Total ' . format_rupiah($this->grand_total)),
                ],
                'paid' => [
                    'status' => 'paid',
                    'title'  => 'Pembayaran diterima',
                    'desc'   => $isCustomNote ? $log->catatan : null,
                ],
                'processing' => [
                    'status' => 'processing',
                    'title'  => 'Pesanan disiapkan',
                    'desc'   => $isCustomNote ? $log->catatan : null,
                ],
                'ready' => [
                    'status' => 'ready',
                    'title'  => 'Siap diambil di toko',
                    'desc'   => $isCustomNote ? $log->catatan : ($this->kode_pickup ? "Kode pickup: {$this->kode_pickup}" : null),
                ],
                'completed' => [
                    'status' => 'completed',
                    'title'  => 'Pesanan selesai',
                    'desc'   => $isCustomNote ? $log->catatan : 'Helm telah diambil di toko.',
                ],
                'cancelled' => [
                    'status' => 'cancelled',
                    'title'  => 'Pesanan dibatalkan',
                    'desc'   => $isCustomNote ? $log->catatan : null,
                ],
                default => null,
            };

            if ($eventData) {
                // Jangan gandakan log awal checkout (status_dari = '-') dengan milestone "Pesanan dibuat"
                if ($log->status_dari === '-' && in_array($eventData['status'], ['pending', 'unpaid_pickup'], true)) {
                    if ($eventData['status'] === 'pending') {
                        $events[0]['desc'] = 'Total ' . format_rupiah($this->grand_total);
                    }
                    continue;
                }

                $logWib = $log->created_at ? $log->created_at->copy()->timezone('Asia/Jakarta') : null;
                $eventData['time'] = $logWib ? $logWib->format('d M Y, H:i') : '-';
                $eventData['clock'] = $logWib ? $logWib->format('H:i') : '-';
                $eventData['date'] = $logWib ? $logWib->translatedFormat('d M') : '-';
                $eventData['created_at'] = $log->created_at;
                $events[] = $eventData;
            }
        }

        // 3. Fallback: if current status is not represented yet (e.g. status was updated directly)
        $hasCurrentStatus = collect($events)->contains('status', $this->status);
        if (! $hasCurrentStatus) {
            $fallback = match ($this->status) {
                'unpaid_pickup' => [
                    'status' => 'unpaid_pickup',
                    'title'  => 'Siap diambil',
                    'desc'   => $this->kode_pickup ? "Bayar di kasir · Kode: {$this->kode_pickup}" : 'Bayar di kasir saat pengambilan.',
                ],
                'ready' => [
                    'status' => 'ready',
                    'title'  => 'Siap diambil di toko',
                    'desc'   => $this->kode_pickup ? "Kode pickup: {$this->kode_pickup}" : null,
                ],
                'processing' => [
                    'status' => 'processing',
                    'title'  => 'Pesanan disiapkan',
                    'desc'   => null,
                ],
                'paid' => [
                    'status' => 'paid',
                    'title'  => 'Pembayaran diterima',
                    'desc'   => null,
                ],
                'completed' => [
                    'status' => 'completed',
                    'title'  => 'Pesanan selesai',
                    'desc'   => 'Helm telah diambil di toko.',
                ],
                'cancelled' => [
                    'status' => 'cancelled',
                    'title'  => 'Pesanan dibatalkan',
                    'desc'   => null,
                ],
                default => null,
            };

            if ($fallback) {
                $fallbackTime = $this->updated_at ?: $this->created_at;
                $fbWib = $fallbackTime ? $fallbackTime->copy()->timezone('Asia/Jakarta') : null;
                $fallback['time'] = $fbWib ? $fbWib->format('d M Y, H:i') : '-';
                $fallback['clock'] = $fbWib ? $fbWib->format('H:i') : '-';
                $fallback['date'] = $fbWib ? $fbWib->translatedFormat('d M') : '-';
                $fallback['created_at'] = $fallbackTime;
                $events[] = $fallback;
            }
        }

        // Return newest at the top (Tokopedia timeline style: index 0 = latest milestone)
        return array_reverse($events);
    }
}
