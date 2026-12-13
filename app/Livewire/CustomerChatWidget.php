<?php

namespace App\Livewire;

use App\Models\ChatPercakapan;
use App\Models\ChatPesan;
use App\Models\Helm;
use App\Models\Pelanggan;
use App\Models\Pesanan;
use App\Models\Toko;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Component;

class CustomerChatWidget extends Component
{
    public bool $isOpen = false;
    public string $chatInput = '';
    public ?int $idHelm = null;
    public ?int $percakapanId = null;
    public int $lastMessageCount = 0;
    public string $routeName = '';
    public ?string $rateLimitError = null;

    protected $listeners = [
        'close-store-chat' => 'closeChat',
    ];

    public function mount(?int $helmId = null, string $routeName = '')
    {
        if ($helmId) {
            $this->idHelm = $helmId;
        }
        $this->routeName = $routeName ?: (string) optional(request()->route())->getName();
    }

    public static function mergeGuestConversation(string $oldSessionId, string $newSessionId, Pelanggan $pelanggan): void
    {
        if ($oldSessionId === '' || $oldSessionId === $newSessionId) {
            return;
        }

        DB::transaction(function () use ($oldSessionId, $newSessionId, $pelanggan) {
            $guestChat = ChatPercakapan::whereNull('id_pelanggan')
                ->where('session_id', $oldSessionId)
                ->latest('id_percakapan')
                ->first();

            if (! $guestChat) {
                return;
            }

            $memberChat = ChatPercakapan::where('id_pelanggan', $pelanggan->id_pelanggan)
                ->latest('id_percakapan')
                ->first();

            if (! $memberChat) {
                $guestChat->update([
                    'id_pelanggan' => $pelanggan->id_pelanggan,
                    'session_id' => $newSessionId,
                    'nama_pengirim' => $pelanggan->nama,
                    'email_pengirim' => $pelanggan->email,
                    'telepon_pengirim' => $pelanggan->telepon,
                ]);
                return;
            }

            ChatPesan::where('id_percakapan', $guestChat->id_percakapan)
                ->update(['id_percakapan' => $memberChat->id_percakapan]);

            $guestIsNewer = $guestChat->pesan_terakhir_at && (
                ! $memberChat->pesan_terakhir_at || $guestChat->pesan_terakhir_at->gte($memberChat->pesan_terakhir_at)
            );

            $memberChat->update([
                'session_id' => $newSessionId,
                'nama_pengirim' => $pelanggan->nama,
                'email_pengirim' => $pelanggan->email,
                'telepon_pengirim' => $pelanggan->telepon,
                'id_helm_terkait' => $guestChat->id_helm_terkait ?? $memberChat->id_helm_terkait,
                'pesan_terakhir' => $guestIsNewer ? $guestChat->pesan_terakhir : $memberChat->pesan_terakhir,
                'pesan_terakhir_at' => $guestIsNewer ? $guestChat->pesan_terakhir_at : $memberChat->pesan_terakhir_at,
                'unread_karyawan' => $memberChat->unread_karyawan + $guestChat->unread_karyawan,
                'unread_pelanggan' => $memberChat->unread_pelanggan + $guestChat->unread_pelanggan,
                'status' => $guestChat->pesan_terakhir ? 'aktif' : $memberChat->status,
            ]);

            $guestChat->delete();
        });
    }

    public function openChat(int|array|null $helm_id = null, $params = null)
    {
        $resolvedHelmId = null;

        if (is_int($helm_id)) {
            $resolvedHelmId = $helm_id;
        } elseif (is_array($helm_id) && isset($helm_id['helm_id'])) {
            $resolvedHelmId = (int) $helm_id['helm_id'];
        } elseif (is_array($params) && isset($params['helm_id'])) {
            $resolvedHelmId = (int) $params['helm_id'];
        } elseif (is_numeric($params)) {
            $resolvedHelmId = (int) $params;
        }

        $this->idHelm = ($resolvedHelmId && $resolvedHelmId > 0) ? $resolvedHelmId : null;

        $percakapan = $this->findActivePercakapan();
        if ($percakapan) {
            $this->percakapanId = $percakapan->id_percakapan;
            if ($this->idHelm && $percakapan->id_helm_terkait !== $this->idHelm) {
                $percakapan->update(['id_helm_terkait' => $this->idHelm]);
            }
            if ($percakapan->unread_pelanggan > 0) {
                $percakapan->markAsReadByPelanggan();
            }
        }

        $this->isOpen = true;
        $this->dispatch('chat-scrolled-to-bottom');
    }

    public function closeChat()
    {
        $this->isOpen = false;
    }

    public function clearHelmContext()
    {
        $this->idHelm = null;

        $percakapan = $this->findActivePercakapan();
        if ($percakapan && $percakapan->id_helm_terkait !== null) {
            $percakapan->update(['id_helm_terkait' => null]);
        }
    }

    protected function findActivePercakapan(): ?ChatPercakapan
    {
        $pelanggan = Auth::guard('pelanggan')->user();
        $sessionId = session()->getId();

        if ($pelanggan) {
            $percakapan = ChatPercakapan::where('id_pelanggan', $pelanggan->id_pelanggan)
                ->latest('id_percakapan')
                ->first();

            // Jika sebelumnya tamu mengirim chat lalu login di sesi yang sama, tautkan percakapannya
            if (! $percakapan) {
                $guestPercakapan = ChatPercakapan::whereNull('id_pelanggan')
                    ->where('session_id', $sessionId)
                    ->latest('id_percakapan')
                    ->first();

                if ($guestPercakapan) {
                    $guestPercakapan->update([
                        'id_pelanggan' => $pelanggan->id_pelanggan,
                        'nama_pengirim' => $pelanggan->nama,
                        'email_pengirim' => $pelanggan->email,
                        'telepon_pengirim' => $pelanggan->telepon,
                    ]);
                    $percakapan = $guestPercakapan;
                }
            }

            return $percakapan;
        }

        return ChatPercakapan::whereNull('id_pelanggan')
            ->where('session_id', $sessionId)
            ->latest('id_percakapan')
            ->first();
    }

    protected function getOrCreatePercakapan(): ChatPercakapan
    {
        $percakapan = $this->findActivePercakapan();

        if (! $percakapan) {
            $pelanggan = Auth::guard('pelanggan')->user();
            $sessionId = session()->getId();

            $nama = $pelanggan ? $pelanggan->nama : 'Tamu #' . strtoupper(substr(md5($sessionId), 0, 4));
            $email = $pelanggan ? $pelanggan->email : null;
            $telepon = $pelanggan ? $pelanggan->telepon : null;

            $percakapan = ChatPercakapan::create([
                'id_pelanggan' => $pelanggan ? $pelanggan->id_pelanggan : null,
                'session_id' => $sessionId,
                'nama_pengirim' => $nama,
                'email_pengirim' => $email,
                'telepon_pengirim' => $telepon,
                'id_helm_terkait' => $this->idHelm,
                'pesan_terakhir' => null,
                'pesan_terakhir_at' => now(),
                'unread_karyawan' => 0,
                'unread_pelanggan' => 0,
                'status' => 'aktif',
            ]);
        } elseif ($this->idHelm && $percakapan->id_helm_terkait !== $this->idHelm) {
            $percakapan->update(['id_helm_terkait' => $this->idHelm]);
        }

        $this->percakapanId = $percakapan->id_percakapan;

        return $percakapan;
    }

    public function sendMessage(?string $customText = null)
    {
        $this->rateLimitError = null;
        $text = trim($customText ?? $this->chatInput);

        if ($text === '') {
            return;
        }

        $pelangganId = Auth::guard('pelanggan')->id();
        $throttleKey = 'customer-chat:' . ($pelangganId ? 'pelanggan:' . $pelangganId : 'guest:' . request()->ip());

        if (RateLimiter::tooManyAttempts($throttleKey, 10)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            $this->rateLimitError = "Terlalu banyak pesan dikirim. Coba lagi dalam {$seconds} detik.";
            $this->dispatch('customer-chat-error', message: $this->rateLimitError);
            return;
        }

        RateLimiter::hit($throttleKey, 60);

        $text = mb_substr($text, 0, 1000);

        DB::transaction(function () use ($text) {
            $percakapan = $this->getOrCreatePercakapan();

            ChatPesan::create([
                'id_percakapan' => $percakapan->id_percakapan,
                'pengirim_tipe' => 'pelanggan',
                'pesan' => $text,
                'id_helm' => $this->idHelm,
                'dibaca' => false,
            ]);

            $percakapan->increment('unread_karyawan');
            $percakapan->update([
                'id_helm_terkait' => $this->idHelm ?? $percakapan->id_helm_terkait,
                'pesan_terakhir' => $text,
                'pesan_terakhir_at' => now(),
                'status' => 'aktif',
            ]);
        });

        if (! $customText) {
            $this->chatInput = '';
        }

        $this->dispatch('customer-chat-sent');
        $this->dispatch('chat-scrolled-to-bottom');
    }

    public function render()
    {
        $messages = collect();
        $helmContext = null;
        $unreadCount = 0;
        $isClosed = false;

        $pelanggan = Auth::guard('pelanggan')->user();
        $activeOrder = $pelanggan
            ? Pesanan::where('id_pelanggan', $pelanggan->id_pelanggan)
                ->whereIn('status', ['ready', 'unpaid_pickup', 'pending', 'paid', 'processing'])
                ->latest('id_pesanan')
                ->first()
            : null;
        $toko = Toko::first();

        $percakapan = $this->findActivePercakapan();

        if ($percakapan) {
            $this->percakapanId = $percakapan->id_percakapan;
            $messages = $percakapan->pesans()->with('helm')->get();
            $unreadCount = $percakapan->unread_pelanggan;
            $isClosed = $percakapan->status === 'selesai';

            if ($this->isOpen) {
                if ($unreadCount > 0) {
                    $percakapan->markAsReadByPelanggan();
                    $unreadCount = 0;
                }
                if ($messages->count() > $this->lastMessageCount) {
                    $this->dispatch('chat-scrolled-to-bottom');
                }
            }
            $this->lastMessageCount = $messages->count();

            if ($this->idHelm) {
                $helmContext = Helm::with('varians')->find($this->idHelm);
            }
        } elseif ($this->idHelm) {
            $helmContext = Helm::with('varians')->find($this->idHelm);
        }

        return view('livewire.customer-chat-widget', [
            'messages' => $messages,
            'helmContext' => $helmContext,
            'activeOrder' => $activeOrder,
            'toko' => $toko,
            'unreadCount' => $unreadCount,
            'isClosed' => $isClosed,
        ]);
    }
}
