@php
    $toastType = session('error') ? 'error' : (session('success') ? 'success' : null);
    $toastMessage = session('error') ?: session('success');
    $toastTop = $topOffset ?? 'top-4';
    $toastSidebar = !empty($withSidebar);
    $toastDuration = $toastType === 'error' ? 4200 : 3200;
@endphp

@if($toastType && $toastMessage)
    <div x-data="{
            show: false,
            timer: null,
            remaining: {{ $toastDuration }},
            startedAt: 0,
            startTimer() {
                clearTimeout(this.timer);
                this.startedAt = Date.now();
                this.timer = setTimeout(() => { this.show = false; }, this.remaining);
            },
            pause() {
                if (!this.timer) return;
                clearTimeout(this.timer);
                this.timer = null;
                this.remaining = Math.max(400, this.remaining - (Date.now() - this.startedAt));
            },
            resume() {
                if (!this.show) return;
                this.startTimer();
            },
            close() {
                clearTimeout(this.timer);
                this.timer = null;
                this.show = false;
            },
            init() {
                requestAnimationFrame(() => { this.show = true; });
                this.startTimer();
            },
            destroy() {
                clearTimeout(this.timer);
            }
         }"
         x-show="show"
         x-cloak
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0 -translate-y-2 scale-95"
         x-transition:enter-end="opacity-100 translate-y-0 scale-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100 translate-y-0 scale-100"
         x-transition:leave-end="opacity-0 -translate-y-2 scale-95"
         role="{{ $toastType === 'error' ? 'alert' : 'status' }}"
         aria-live="{{ $toastType === 'error' ? 'assertive' : 'polite' }}"
         style="z-index: 9999;"
         class="fixed {{ $toastTop }} inset-x-0 {{ $toastSidebar ? 'lg:left-64' : '' }} flex justify-center px-4 pointer-events-none">
        <div @mouseenter="pause()"
             @mouseleave="resume()"
             class="pointer-events-auto flex items-center gap-2.5 max-w-[92vw] sm:max-w-md px-3.5 py-2.5 rounded-xl bg-white border {{ $toastType === 'error' ? 'border-rose-200' : 'border-slate-200/90' }} shadow-lg">
            @if($toastType === 'error')
                <i class="fa-solid fa-circle-exclamation text-rose-600 text-sm shrink-0" aria-hidden="true"></i>
            @else
                <i class="fa-solid fa-circle-check text-emerald-600 text-sm shrink-0" aria-hidden="true"></i>
            @endif

            <p class="text-xs font-medium text-slate-800 leading-snug">
                {{ $toastMessage }}
            </p>

            <button type="button"
                    @click="close()"
                    aria-label="Tutup notifikasi"
                    class="ml-1 w-6 h-6 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-100 flex items-center justify-center shrink-0 transition-colors cursor-pointer">
                <i class="fa-solid fa-xmark text-[11px]" aria-hidden="true"></i>
            </button>
        </div>
    </div>
@endif
