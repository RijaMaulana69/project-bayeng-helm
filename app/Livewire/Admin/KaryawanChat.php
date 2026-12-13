<?php

namespace App\Livewire\Admin;

use App\Models\ChatPercakapan;
use App\Models\ChatPesan;
use App\Models\Pesanan;
use App\Models\Toko;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

class KaryawanChat extends Component
{
    public string $search = '';
    public string $filterStatus = 'all'; // all, need_reply, closed
    public ?int $selectedPercakapanId = null;
    public ?int $pesananId = null;
    public string $replyMessage = '';

    protected $queryString = [
        'selectedPercakapanId' => ['as' => 'id', 'except' => null],
        'pesananId' => ['as' => 'pesanan', 'except' => null],
        'filterStatus' => ['as' => 'status', 'except' => 'all'],
    ];

    protected function authorizeKaryawan(): User
    {
        $user = Auth::guard('web')->user();
        abort_unless($user && $user->isKaryawan(), 403, 'Halaman chat pembeli hanya dapat diakses oleh karyawan gerai.');

        return $user;
    }

    public function mount(?int $id = null)
    {
        $this->authorizeKaryawan();

        if (in_array($this->filterStatus, ['unread', 'active'], true)) {
            $this->filterStatus = 'need_reply';
        }

        $queryPesanan = request()->query('pesanan');
        if ($queryPesanan) {
            $this->pesananId = (int) $queryPesanan;
        }

        $targetId = $id ?? request()->query('id');
        if ($targetId) {
            $this->selectPercakapan((int) $targetId);
        }
    }

    public function backToList()
    {
        $this->selectedPercakapanId = null;
        $this->pesananId = null;
        $this->replyMessage = '';
    }

    public function selectPercakapan(int $id)
    {
        $this->authorizeKaryawan();
        if ($this->selectedPercakapanId !== $id) {
            $this->replyMessage = '';
        }
        $this->selectedPercakapanId = $id;

        $percakapan = ChatPercakapan::find($id);
        if ($percakapan) {
            $percakapan->markAsReadByKaryawan();

            if ($this->pesananId && (! $percakapan->id_pelanggan || ! Pesanan::where('id_pesanan', $this->pesananId)->where('id_pelanggan', $percakapan->id_pelanggan)->exists())) {
                $this->pesananId = null;
            }
        } else {
            $this->pesananId = null;
        }

        $this->dispatch('chat-scrolled-to-bottom');
    }

    public function selectPesanan(int $idPesanan)
    {
        $this->authorizeKaryawan();

        if (! $this->selectedPercakapanId) {
            return;
        }

        $percakapan = ChatPercakapan::find($this->selectedPercakapanId);
        if ($percakapan && $percakapan->id_pelanggan) {
            $exists = Pesanan::where('id_pesanan', $idPesanan)
                ->where('id_pelanggan', $percakapan->id_pelanggan)
                ->exists();

            if ($exists) {
                $this->pesananId = $idPesanan;
            }
        }
    }

    public function sendReply()
    {
        $user = $this->authorizeKaryawan();
        $text = trim($this->replyMessage);

        if ($text === '' || ! $this->selectedPercakapanId) {
            return;
        }

        $text = mb_substr($text, 0, 1000);
        $sent = DB::transaction(function () use ($user, $text) {
            $percakapan = ChatPercakapan::find($this->selectedPercakapanId);
            if (! $percakapan) {
                return false;
            }

            ChatPesan::create([
                'id_percakapan' => $percakapan->id_percakapan,
                'pengirim_tipe' => 'karyawan',
                'id_user' => $user->id_user,
                'pesan' => $text,
                'id_helm' => null,
                'dibaca' => false,
            ]);

            $percakapan->markAsReadByKaryawan();
            $percakapan->increment('unread_pelanggan');
            $percakapan->update([
                'pesan_terakhir' => $text,
                'pesan_terakhir_at' => now(),
                'status' => 'aktif',
            ]);

            return true;
        });

        if (! $sent) {
            return;
        }

        $this->replyMessage = '';

        $this->dispatch('chat-reply-sent');
        $this->dispatch('chat-scrolled-to-bottom');
    }

    public function sendQuickReply(string $text)
    {
        $this->replyMessage = $text;
        $this->sendReply();
    }

    public function toggleStatus(int $id)
    {
        $this->authorizeKaryawan();
        $percakapan = ChatPercakapan::find($id);
        if (! $percakapan) {
            return;
        }

        $newStatus = $percakapan->status === 'aktif' ? 'selesai' : 'aktif';
        if ($newStatus === 'selesai' && $percakapan->unread_karyawan > 0) {
            $percakapan->markAsReadByKaryawan();
        }
        $percakapan->update(['status' => $newStatus]);
    }

    public function deletePercakapan(int $id)
    {
        $this->authorizeKaryawan();
        $percakapan = ChatPercakapan::find($id);
        if ($percakapan) {
            $percakapan->delete();

            if ($this->selectedPercakapanId === $id) {
                $this->selectedPercakapanId = null;
                $this->pesananId = null;
                $this->dispatch('chat-deleted');
            }
        }
    }

    public function render()
    {
        $nonEmptyScope = function ($q) {
            $q->where(function ($inner) {
                $inner->whereNotNull('pesan_terakhir')
                    ->orWhereHas('pesans');
                if ($this->selectedPercakapanId) {
                    $inner->orWhere('id_percakapan', $this->selectedPercakapanId);
                }
            });
        };

        $needReplyScope = function ($q) {
            $q->where('status', 'aktif')
                ->where(function ($sub) {
                    $sub->where('unread_karyawan', '>', 0)
                        ->orWhereHas('latestPesan', fn ($lp) => $lp->where('pengirim_tipe', 'pelanggan'));
                });
        };

        $query = ChatPercakapan::query()
            ->with(['helmTerkait', 'pelanggan', 'latestPesan'])
            ->tap($nonEmptyScope);

        if (trim($this->search) !== '') {
            $s = trim($this->search);
            $query->where(function ($q) use ($s) {
                $q->where('nama_pengirim', 'like', "%{$s}%")
                    ->orWhere('telepon_pengirim', 'like', "%{$s}%")
                    ->orWhere('email_pengirim', 'like', "%{$s}%")
                    ->orWhere('pesan_terakhir', 'like', "%{$s}%");
            });
        }

        if ($this->filterStatus === 'need_reply' || $this->filterStatus === 'unread') {
            $needReplyScope($query);
        } elseif ($this->filterStatus === 'active') {
            $query->where('status', 'aktif');
        } elseif ($this->filterStatus === 'closed') {
            $query->where('status', 'selesai');
        }

        $conversations = $query
            ->orderByRaw('CASE WHEN unread_karyawan > 0 THEN 0 ELSE 1 END')
            ->orderByDesc('pesan_terakhir_at')
            ->orderByDesc('id_percakapan')
            ->get();

        $memberIds = $conversations->pluck('id_pelanggan')->filter()->unique()->values();
        $activeOrderPelangganIds = $memberIds->isNotEmpty()
            ? Pesanan::whereIn('id_pelanggan', $memberIds)
                ->whereIn('status', ['ready', 'unpaid_pickup', 'pending', 'paid', 'processing'])
                ->pluck('id_pelanggan')
                ->unique()
                ->all()
            : [];

        $selectedPercakapan = null;
        $relatedPesanan = null;
        $customerOrders = collect();
        $customerOrdersCount = 0;
        $customerCompletedCount = 0;

        if ($this->selectedPercakapanId) {
            $selectedPercakapan = ChatPercakapan::with([
                'helmTerkait.merk',
                'helmTerkait.kategori',
                'helmTerkait.varians',
                'pelanggan',
                'pesans.user',
                'pesans.helm',
            ])->find($this->selectedPercakapanId);

            if ($selectedPercakapan && $selectedPercakapan->unread_karyawan > 0) {
                $selectedPercakapan->markAsReadByKaryawan();
            }

            if ($selectedPercakapan && $selectedPercakapan->id_pelanggan) {
                $customerOrdersQuery = Pesanan::where('id_pelanggan', $selectedPercakapan->id_pelanggan);
                $customerOrdersCount = (clone $customerOrdersQuery)->count();
                $customerCompletedCount = (clone $customerOrdersQuery)->where('status', 'completed')->count();
                $customerOrders = (clone $customerOrdersQuery)
                    ->with('details.helm')
                    ->latest('id_pesanan')
                    ->take(5)
                    ->get();

                if ($this->pesananId) {
                    $relatedPesanan = $customerOrders->firstWhere('id_pesanan', $this->pesananId)
                        ?? Pesanan::with('details.helm')
                            ->where('id_pesanan', $this->pesananId)
                            ->where('id_pelanggan', $selectedPercakapan->id_pelanggan)
                            ->first();
                }

                if (! $relatedPesanan) {
                    $relatedPesanan = $customerOrders->first(fn ($o) => in_array($o->status, ['ready', 'unpaid_pickup', 'pending', 'paid', 'processing'], true))
                        ?? $customerOrders->first();
                }
            }
        }

        $allCount = ChatPercakapan::query()->tap($nonEmptyScope)->count();
        $needReplyCount = ChatPercakapan::query()->tap($nonEmptyScope)->tap($needReplyScope)->count();
        $closedCount = ChatPercakapan::query()->tap($nonEmptyScope)->where('status', 'selesai')->count();
        $totalUnread = (int) ChatPercakapan::sum('unread_karyawan');
        $toko = Toko::first();

        return view('livewire.admin.karyawan-chat', [
            'conversations' => $conversations,
            'activeOrderPelangganIds' => $activeOrderPelangganIds,
            'selectedPercakapan' => $selectedPercakapan,
            'relatedPesanan' => $relatedPesanan,
            'customerOrders' => $customerOrders,
            'customerOrdersCount' => $customerOrdersCount,
            'customerCompletedCount' => $customerCompletedCount,
            'allCount' => $allCount,
            'needReplyCount' => $needReplyCount,
            'closedCount' => $closedCount,
            'totalUnread' => $totalUnread,
            'toko' => $toko,
        ]);
    }
}
