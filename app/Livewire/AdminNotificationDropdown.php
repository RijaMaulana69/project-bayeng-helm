<?php

namespace App\Livewire;

use App\Models\ChatPercakapan;
use App\Models\Pesanan;
use App\Models\VarianHelm;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Livewire\Component;

class AdminNotificationDropdown extends Component
{
    public bool $isOpen = false;

    public function openDropdown(): void
    {
        $this->isOpen = true;
    }

    public function closeDropdown(): void
    {
        $this->isOpen = false;
    }

    public function render()
    {
        $admin = Auth::guard('web')->user();

        if (! $admin) {
            return <<<'BLADE'
            <div></div>
            BLADE;
        }

        $isOwner = $admin->isOwner();

        $pickupCount = Pesanan::whereIn('status', ['ready', 'unpaid_pickup'])->count();
        $pendingCount = Pesanan::where('status', 'pending')->count();
        $stockCount = VarianHelm::where('stok', '<=', 3)->count();
        $chatCount = (! $isOwner && Schema::hasTable('chat_percakapan'))
            ? (int) ChatPercakapan::sum('unread_karyawan')
            : 0;

        $items = [];

        if ($pickupCount > 0) {
            $items[] = [
                'icon'      => 'fa-solid fa-box-open',
                'iconClass' => 'bg-emerald-50 text-emerald-600',
                'label'     => 'Pesanan siap diambil',
                'count'     => $pickupCount,
                'dotClass'  => 'bg-emerald-500',
            ];
        }

        if ($pendingCount > 0) {
            $items[] = [
                'icon'      => 'fa-solid fa-file-invoice',
                'iconClass' => 'bg-amber-50 text-amber-600',
                'label'     => 'Pembayaran perlu dicek',
                'count'     => $pendingCount,
                'dotClass'  => 'bg-amber-500',
            ];
        }

        if ($stockCount > 0) {
            $items[] = [
                'icon'      => 'fa-solid fa-triangle-exclamation',
                'iconClass' => 'bg-rose-50 text-rose-600',
                'label'     => 'Varian perlu restok',
                'count'     => $stockCount,
                'dotClass'  => 'bg-rose-500',
            ];
        }

        if (! $isOwner && $chatCount > 0) {
            $items[] = [
                'icon'      => 'fa-solid fa-comments',
                'iconClass' => 'bg-blue-50 text-blue-600',
                'label'     => 'Pesan baru pelanggan',
                'count'     => $chatCount,
                'dotClass'  => 'bg-blue-600',
            ];
        }

        return view('livewire.admin-notification-dropdown', [
            'items'      => $items,
            'alertCount' => count($items),
        ]);
    }
}
