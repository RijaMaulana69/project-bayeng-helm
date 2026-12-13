<?php

namespace App\Livewire;

use App\Models\Helm;
use Livewire\Component;

class QuickViewHelm extends Component
{
    public ?int $helmId = null;
    public bool $isOpen = false;
    public int $openVersion = 0;

    public function openHelm(?int $helmId = null): void
    {
        if (! $helmId || $helmId <= 0) {
            return;
        }

        $this->helmId = $helmId;
        $this->openVersion++;
        $this->isOpen = true;
    }

    public function closeHelm(): void
    {
        $this->isOpen = false;
    }

    public function render()
    {
        $helm = ($this->isOpen && $this->helmId)
            ? Helm::with(['merk', 'kategori', 'varians'])->find($this->helmId)
            : null;

        return view('livewire.quick-view-helm', [
            'helm' => $helm,
        ]);
    }
}
