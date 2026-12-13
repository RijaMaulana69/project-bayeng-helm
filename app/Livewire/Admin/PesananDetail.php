<?php

namespace App\Livewire\Admin;

use App\Models\ActivityLog;
use App\Models\ChatPercakapan;
use App\Models\Helm;
use App\Models\Pesanan;
use App\Models\User;
use App\Models\VarianHelm;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

class PesananDetail extends Component
{
    public int $pesananId;
    public string $catatan = '';
    public bool $showNoteInput = false;
    public bool $confirmCancel = false;
    public string $catatanBatal = '';
    public ?string $feedbackMessage = null;
    public string $feedbackType = 'success';

    protected function authorizeKaryawan(): User
    {
        $user = Auth::guard('web')->user();
        abort_unless($user && $user->isKaryawan(), 403);

        return $user;
    }

    public function mount(int $pesananId): void
    {
        $this->authorizeKaryawan();
        $this->pesananId = $pesananId;
    }

    public function bukaChatPembeli(): void
    {
        $this->authorizeKaryawan();

        $pesanan = Pesanan::with(['pelanggan', 'details'])->findOrFail($this->pesananId);

        if (! $pesanan->id_pelanggan) {
            $this->redirect(route('admin.chat.index'), navigate: true);
            return;
        }

        // Gunakan latest('id_percakapan') agar konsisten 100% dengan CustomerChatWidget
        $percakapan = ChatPercakapan::where('id_pelanggan', $pesanan->id_pelanggan)
            ->latest('id_percakapan')
            ->first();

        $helmIdTerkait = $pesanan->details->first()?->id_helm;
        $namaPembeli   = $pesanan->pelanggan->nama ?? ($pesanan->penerima ?? 'Pembeli');
        $emailPembeli  = $pesanan->pelanggan->email ?? null;
        $telpPembeli   = $pesanan->pelanggan->telepon ?? ($pesanan->telepon ?? null);

        if (! $percakapan) {
            $percakapan = ChatPercakapan::create([
                'id_pelanggan'      => $pesanan->id_pelanggan,
                'nama_pengirim'     => $namaPembeli,
                'email_pengirim'    => $emailPembeli,
                'telepon_pengirim'  => $telpPembeli,
                'id_helm_terkait'   => $helmIdTerkait,
                'pesan_terakhir'    => null,
                'pesan_terakhir_at' => now(),
                'unread_karyawan'   => 0,
                'unread_pelanggan'  => 0,
                'status'            => 'aktif',
            ]);
        } else {
            $updates = [];
            if (! $percakapan->telepon_pengirim && $telpPembeli) {
                $updates['telepon_pengirim'] = $telpPembeli;
            }
            if (! $percakapan->email_pengirim && $emailPembeli) {
                $updates['email_pengirim'] = $emailPembeli;
            }
            if ($helmIdTerkait && $percakapan->id_helm_terkait !== $helmIdTerkait) {
                $updates['id_helm_terkait'] = $helmIdTerkait;
            }
            if ($percakapan->status !== 'aktif') {
                $updates['status'] = 'aktif';
            }
            if ($updates !== []) {
                $percakapan->update($updates);
            }
        }

        $this->redirect(
            route('admin.chat.index', [
                'id'      => $percakapan->id_percakapan,
                'pesanan' => $pesanan->id_pesanan,
            ]),
            navigate: true
        );
    }

    public function updateStatus(string $statusBaru): void
    {
        $user = $this->authorizeKaryawan();

        if (! in_array($statusBaru, ['paid', 'processing', 'ready'], true)) {
            $this->setFeedback('Status tujuan tidak valid.', 'error');
            return;
        }

        $allowed = [
            'pending'       => ['paid'],
            'unpaid_pickup' => ['processing', 'ready'],
            'paid'          => ['processing'],
            'processing'    => ['ready'],
        ];

        $catatanBersih = trim($this->catatan);

        $updated = DB::transaction(function () use ($statusBaru, $allowed, $catatanBersih, $user) {
            $pesanan = Pesanan::where('id_pesanan', $this->pesananId)->lockForUpdate()->firstOrFail();
            $statusLama = $pesanan->status;

            if (! isset($allowed[$statusLama]) || ! in_array($statusBaru, $allowed[$statusLama], true)) {
                return false;
            }

            $pesanan->update(['status' => $statusBaru]);

            $pesanan->logs()->create([
                'status_dari' => $statusLama,
                'status_ke'   => $statusBaru,
                'catatan'     => $catatanBersih !== '' ? $catatanBersih : "Status diubah oleh {$user->nama_lengkap}.",
                'diubah_oleh' => $user->username,
            ]);

            ActivityLog::log(
                'update_status_pesanan',
                "Status pesanan {$pesanan->no_pesanan} diubah: {$statusLama} → {$statusBaru}",
                'user',
                $user->id_user,
                $user->username
            );

            return true;
        });

        if (! $updated) {
            $this->setFeedback('Status pesanan sudah berubah. Halaman telah diperbarui.', 'error');
            return;
        }

        $this->reset(['catatan', 'showNoteInput', 'confirmCancel']);

        $pesanSukses = match ($statusBaru) {
            'paid'       => 'Pembayaran berhasil dikonfirmasi.',
            'processing' => 'Pesanan ditandai sedang disiapkan.',
            'ready'      => 'Pesanan siap diambil pembeli di toko.',
            default      => 'Status pesanan berhasil diperbarui.',
        };

        $this->setFeedback($pesanSukses, 'success');
    }

    public function serahkanPesanan(): void
    {
        $user = $this->authorizeKaryawan();
        $catatanBersih = trim($this->catatan);

        $result = DB::transaction(function () use ($catatanBersih, $user) {
            $pesanan = Pesanan::with('pelanggan')->where('id_pesanan', $this->pesananId)->lockForUpdate()->firstOrFail();

            if (! in_array($pesanan->status, ['ready', 'unpaid_pickup'], true)) {
                return null;
            }

            $statusLama = $pesanan->status;
            $pesanan->update(['status' => 'completed']);

            $pesanan->logs()->create([
                'status_dari' => $statusLama,
                'status_ke'   => 'completed',
                'catatan'     => $catatanBersih !== ''
                    ? $catatanBersih
                    : 'Barang diserahkan ke pelanggan di toko. Kasir: ' . $user->nama_lengkap,
                'diubah_oleh' => $user->username,
            ]);

            ActivityLog::log(
                'pickup_completed',
                "Serah terima pesanan {$pesanan->no_pesanan} oleh kasir {$user->nama_lengkap}",
                'user',
                $user->id_user,
                $user->username
            );

            return $pesanan;
        });

        if (! $result) {
            $this->setFeedback('Pesanan belum dalam status siap diserahkan.', 'error');
            return;
        }

        $this->reset(['catatan', 'showNoteInput', 'confirmCancel']);

        $namaPelanggan = $result->pelanggan->nama ?? ($result->penerima ?? 'Pelanggan');
        $this->setFeedback("Pesanan {$result->no_pesanan} berhasil diserahkan ke {$namaPelanggan}.", 'success');
    }

    public function batalkanPesanan(?string $alasanInput = null): void
    {
        $user = $this->authorizeKaryawan();
        $alasan = trim($alasanInput ?? $this->catatanBatal);

        $cancelled = DB::transaction(function () use ($alasan, $user) {
            $pesanan = Pesanan::with('details')->where('id_pesanan', $this->pesananId)->lockForUpdate()->firstOrFail();
            $statusLama = $pesanan->status;

            if (! in_array($statusLama, ['pending', 'unpaid_pickup', 'paid', 'processing', 'ready'], true)) {
                return false;
            }

            foreach ($pesanan->details as $detail) {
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

            $pesanan->update(['status' => 'cancelled']);

            $pesanan->logs()->create([
                'status_dari' => $statusLama,
                'status_ke'   => 'cancelled',
                'catatan'     => $alasan !== '' ? $alasan : "Dibatalkan oleh {$user->nama_lengkap}.",
                'diubah_oleh' => $user->username,
            ]);

            ActivityLog::log(
                'update_status_pesanan',
                "Status pesanan {$pesanan->no_pesanan} diubah: {$statusLama} → cancelled",
                'user',
                $user->id_user,
                $user->username
            );

            return true;
        });

        if (! $cancelled) {
            $this->setFeedback('Pesanan ini tidak dapat dibatalkan.', 'error');
            $this->confirmCancel = false;
            return;
        }

        $this->reset(['catatan', 'catatanBatal', 'showNoteInput', 'confirmCancel']);
        $this->setFeedback('Pesanan berhasil dibatalkan dan stok helm dikembalikan.', 'success');
    }

    protected function setFeedback(string $message, string $type = 'success'): void
    {
        $this->feedbackMessage = $message;
        $this->feedbackType = $type;
    }

    public function render()
    {
        $pesanan = Pesanan::with(['pelanggan', 'details.helm.merk', 'logs'])
            ->findOrFail($this->pesananId);

        $usernames = ($pesanan->logs ?? collect())
            ->pluck('diubah_oleh')
            ->filter(fn ($u) => $u && ! in_array($u, ['pelanggan', 'system'], true))
            ->unique()
            ->values();

        $actorNames = $usernames->isNotEmpty()
            ? User::whereIn('username', $usernames)->pluck('nama_lengkap', 'username')->all()
            : [];

        return view('livewire.admin.pesanan-detail', compact('pesanan', 'actorNames'));
    }
}
