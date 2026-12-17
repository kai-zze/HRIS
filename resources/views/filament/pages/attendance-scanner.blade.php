<x-filament-panels::page>
    <div
        x-ref="kioskRoot"
        class="{{ $kioskMode ? 'space-y-6 rounded-2xl bg-zinc-50 p-4 sm:p-6 dark:bg-zinc-950' : 'space-y-6' }}"
        :class="isFullscreen ? 'bg-zinc-50 p-4 sm:p-6 overflow-y-auto dark:bg-zinc-950' : ''"
        x-data="{
            clock: '',
            dateLabel: '',
            showLogInKiosk: false,
            isFullscreen: false,
            soundOn: @entangle('soundEnabled'),
            cameraActive: false,
            cameraError: '',
            cameraStream: null,
            scanTimer: null,
            scanCooldownUntil: 0,
            qrDetector: null,
            scanCanvas: null,
            scanCtx: null,
            updateClock() {
                const now = new Date();
                this.clock = now.toLocaleTimeString('en-PH', { hour: '2-digit', minute: '2-digit', second: '2-digit' });
                this.dateLabel = now.toLocaleDateString('en-PH', { weekday: 'long', month: 'short', day: 'numeric', year: 'numeric' });
            },
            focusInput() {
                this.$nextTick(() => {
                    if (this.$refs.qrInput) {
                        this.$refs.qrInput.focus();
                    }
                });
            },
            playTone(type) {
                if (!this.soundOn) return;
                const Ctx = window.AudioContext || window.webkitAudioContext;
                if (!Ctx) return;
                try {
                    const ctx = new Ctx();
                    const osc = ctx.createOscillator();
                    const gain = ctx.createGain();
                    osc.connect(gain);
                    gain.connect(ctx.destination);
                    osc.type = type === 'error' ? 'sawtooth' : 'sine';
                    osc.frequency.value = type === 'error' ? 240 : (type === 'warning' ? 520 : 880);
                    gain.gain.setValueAtTime(0.12, ctx.currentTime);
                    gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + 0.18);
                    osc.start();
                    osc.stop(ctx.currentTime + 0.18);
                } catch (_) {}
            },
            toggleFullscreen() {
                if (!document.fullscreenElement) {
                    this.$refs.kioskRoot?.requestFullscreen?.().catch(() => {});
                } else {
                    document.exitFullscreen?.().catch(() => {});
                }
                this.focusInput();
            },
            async toggleCamera() {
                if (this.cameraActive) {
                    this.stopCamera();
                    return;
                }
                await this.startCamera();
            },
            async startCamera() {
                this.cameraError = '';
                if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                    this.cameraError = 'Camera access requires HTTPS or localhost in a supported browser.';
                    return;
                }
                try {
                    const stream = await navigator.mediaDevices.getUserMedia({
                        video: { facingMode: { ideal: 'environment' }, width: { ideal: 1280 }, height: { ideal: 720 } },
                        audio: false,
                    });
                    this.cameraStream = stream;
                    this.cameraActive = true;
                    await this.$nextTick();
                    const video = this.$refs.cameraVideo;
                    if (video) {
                        video.srcObject = stream;
                        await video.play();
                    }
                    if ('BarcodeDetector' in window) {
                        this.qrDetector = new window.BarcodeDetector({ formats: ['qr_code'] });
                    } else if (!window.jsQR) {
                        await new Promise((resolve, reject) => {
                            const s = document.createElement('script');
                            s.src = 'https://cdn.jsdelivr.net/npm/jsqr@1.4.0/dist/jsQR.min.js';
                            s.onload = resolve;
                            s.onerror = () => reject(new Error('Could not load QR decoder.'));
                            document.head.appendChild(s);
                        });
                    }
                    this.scanLoop();
                } catch (err) {
                    this.stopCamera();
                    this.cameraError = err?.message || 'Unable to access camera. Please allow camera permission.';
                }
            },
            stopCamera() {
                if (this.scanTimer) {
                    cancelAnimationFrame(this.scanTimer);
                    this.scanTimer = null;
                }
                if (this.cameraStream) {
                    this.cameraStream.getTracks().forEach((t) => t.stop());
                    this.cameraStream = null;
                }
                if (this.$refs.cameraVideo) {
                    this.$refs.cameraVideo.srcObject = null;
                }
                this.cameraActive = false;
            },
            async scanLoop() {
                if (!this.cameraActive) return;
                const video = this.$refs.cameraVideo;
                if (video && video.readyState >= 2 && Date.now() >= this.scanCooldownUntil) {
                    try {
                        let code = null;
                        if (this.qrDetector) {
                            const hits = await this.qrDetector.detect(video);
                            if (hits && hits.length > 0) {
                                code = hits[0].rawValue;
                            }
                        } else if (window.jsQR && video.videoWidth > 0) {
                            if (!this.scanCanvas) {
                                this.scanCanvas = document.createElement('canvas');
                                this.scanCtx = this.scanCanvas.getContext('2d', { willReadFrequently: true });
                            }
                            this.scanCanvas.width = video.videoWidth;
                            this.scanCanvas.height = video.videoHeight;
                            this.scanCtx.drawImage(video, 0, 0, video.videoWidth, video.videoHeight);
                            const img = this.scanCtx.getImageData(0, 0, video.videoWidth, video.videoHeight);
                            const hit = window.jsQR(img.data, img.width, img.height, { inversionAttempts: 'dontInvert' });
                            if (hit?.data) {
                                code = hit.data;
                            }
                        }
                        if (code && code.trim() !== '') {
                            this.scanCooldownUntil = Date.now() + 2000;
                            this.$wire.set('scanInput', code.trim());
                            await this.$wire.processScan();
                        }
                    } catch (_) {}
                }
                this.scanTimer = requestAnimationFrame(() => this.scanLoop());
            }
        }"
        x-init="
            updateClock();
            setInterval(() => updateClock(), 1000);
            focusInput();
            document.addEventListener('fullscreenchange', () => { isFullscreen = Boolean(document.fullscreenElement); });
            document.addEventListener('livewire:navigating', () => stopCamera());
            window.addEventListener('beforeunload', () => stopCamera());
        "
        @scan-processed.window="playTone($event.detail?.type || 'success'); focusInput();"
    >
        {{-- Kiosk Toolbar: Live Clock + Sound + Kiosk/Fullscreen Controls --}}
        <div class="flex flex-col gap-3 rounded-xl border border-zinc-200 bg-white p-4 sm:flex-row sm:items-center sm:justify-between sm:px-5 sm:py-4 dark:border-zinc-800 dark:bg-zinc-900">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-zinc-500 dark:text-zinc-400" x-text="dateLabel || '{{ now()->format('l, M d, Y') }}'"></p>
                <p class="mt-0.5 font-mono text-2xl font-bold tabular-nums text-zinc-900 sm:text-3xl dark:text-white" x-text="clock || '{{ now()->format('h:i:s A') }}'"></p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <button
                    type="button"
                    wire:click="toggleSound"
                    class="km-touch-target inline-flex items-center gap-1.5 rounded-lg border border-zinc-200 bg-zinc-50 px-3 py-2 text-xs font-semibold text-zinc-700 transition hover:bg-zinc-100 dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-200 dark:hover:bg-zinc-700"
                >
                    <x-filament::icon
                        :icon="$soundEnabled ? 'heroicon-o-speaker-wave' : 'heroicon-o-speaker-x-mark'"
                        class="h-4 w-4"
                    />
                    <span>{{ $soundEnabled ? 'Beep On' : 'Beep Off' }}</span>
                </button>

                @if (! auth()->user()?->hasRole(\App\Enums\RoleName::AttendanceKiosk->value))
                    <button
                        type="button"
                        wire:click="toggleKioskMode"
                        class="km-touch-target inline-flex items-center gap-1.5 rounded-lg border px-3 py-2 text-xs font-semibold transition {{ $kioskMode ? 'border-zinc-900 bg-zinc-900 text-white dark:border-zinc-100 dark:bg-zinc-100 dark:text-zinc-900' : 'border-zinc-200 bg-zinc-50 text-zinc-700 hover:bg-zinc-100 dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-200 dark:hover:bg-zinc-700' }}"
                    >
                        <x-filament::icon icon="heroicon-o-computer-desktop" class="h-4 w-4" />
                        <span>{{ $kioskMode ? 'Exit Kiosk' : 'Kiosk Mode' }}</span>
                    </button>
                @endif

                <button
                    type="button"
                    @click="toggleFullscreen()"
                    class="km-touch-target inline-flex items-center gap-1.5 rounded-lg border border-zinc-200 bg-zinc-50 px-3 py-2 text-xs font-semibold text-zinc-700 transition hover:bg-zinc-100 dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-200 dark:hover:bg-zinc-700"
                >
                    <x-filament::icon icon="heroicon-o-arrows-pointing-out" class="h-4 w-4" />
                    <span x-text="isFullscreen ? 'Exit Full Screen' : 'Full Screen'"></span>
                </button>
            </div>
        </div>

        {{-- Top Summary Bar --}}
        @php
            $summary = $this->todaySummary;
        @endphp
        <div class="grid grid-cols-3 gap-2 sm:gap-4">
            <div class="min-w-0 rounded-xl border border-zinc-200 bg-white p-3 sm:p-4 dark:border-zinc-800 dark:bg-zinc-900">
                <p class="text-[10px] leading-snug font-medium uppercase tracking-wider text-zinc-500 sm:text-xs">Timed In ({{ $this->selectedDateLabel }})</p>
                <p class="mt-1 text-xl font-bold tabular-nums text-zinc-900 sm:text-2xl dark:text-white">{{ $summary['total_in'] }}</p>
            </div>
            <div class="min-w-0 rounded-xl border border-zinc-200 bg-white p-3 sm:p-4 dark:border-zinc-800 dark:bg-zinc-900">
                <p class="text-[10px] leading-snug font-medium uppercase tracking-wider text-zinc-500 sm:text-xs">Late Arrivals</p>
                <p class="mt-1 text-xl font-bold tabular-nums text-amber-600 sm:text-2xl dark:text-amber-400">{{ $summary['late'] }}</p>
            </div>
            <div class="min-w-0 rounded-xl border border-zinc-200 bg-white p-3 sm:p-4 dark:border-zinc-800 dark:bg-zinc-900">
                <p class="text-[10px] leading-snug font-medium uppercase tracking-wider text-zinc-500 sm:text-xs">Timed Out</p>
                <p class="mt-1 text-xl font-bold tabular-nums text-emerald-600 sm:text-2xl dark:text-emerald-400">{{ $summary['timed_out'] }}</p>
            </div>
        </div>

        {{-- USB HID & Manual QR Scanner Station --}}
        <div class="rounded-xl border border-zinc-200 bg-white p-4 sm:p-6 dark:border-zinc-800 dark:bg-zinc-900">
            <div class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
                <div class="flex items-start gap-3 sm:items-center">
                    <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-zinc-900 text-white dark:bg-zinc-100 dark:text-zinc-900">
                        <x-heroicon-o-qr-code class="h-6 w-6" />
                    </div>
                    <div class="min-w-0">
                        <h2 class="{{ $kioskMode ? 'text-xl font-bold' : 'text-base font-bold' }} text-zinc-900 dark:text-white">
                            QR Attendance Scanner Station
                        </h2>
                        <p class="text-xs text-zinc-500 dark:text-zinc-400">
                            Present employee QR ID badge to the scanner (auto-submits) or type Employee ID
                        </p>
                    </div>
                </div>
            </div>

            <form
                wire:submit.prevent="processScan"
                x-on:submit="$nextTick(() => focusInput())"
                class="mt-5 flex flex-col gap-3 sm:flex-row"
            >
                <input
                    x-ref="qrInput"
                    type="text"
                    wire:model="scanInput"
                    placeholder="Scan QR badge or type Employee ID (e.g. STC-2026-0001)..."
                    autocomplete="off"
                    autofocus
                    class="w-full min-w-0 flex-1 rounded-lg border border-zinc-300 bg-zinc-50 px-4 {{ $kioskMode ? 'py-4 text-base' : 'py-3 text-sm' }} font-mono text-zinc-900 placeholder-zinc-500 focus:border-zinc-900 focus:bg-white focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-zinc-900 dark:border-zinc-700 dark:bg-zinc-800 dark:text-white dark:focus-visible:outline-zinc-100"
                />
                <button
                    type="submit"
                    class="km-touch-target inline-flex items-center justify-center gap-2 rounded-lg bg-zinc-900 px-6 {{ $kioskMode ? 'py-4 text-base' : 'py-3 text-sm' }} font-semibold text-white transition hover:bg-zinc-800 dark:bg-zinc-100 dark:text-zinc-900 dark:hover:bg-zinc-200"
                >
                    Record Scan
                </button>
                <button
                    type="button"
                    @click="toggleCamera()"
                    class="km-touch-target inline-flex items-center justify-center gap-2 rounded-lg border px-4 {{ $kioskMode ? 'py-4 text-base' : 'py-3 text-sm' }} font-semibold transition"
                    :class="cameraActive ? 'border-red-300 bg-red-50 text-red-700 hover:bg-red-100 dark:border-red-800 dark:bg-red-950/40 dark:text-red-300' : 'border-zinc-300 bg-white text-zinc-800 hover:bg-zinc-50 dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-200 dark:hover:bg-zinc-700'"
                >
                    <x-heroicon-o-camera class="h-4 w-4 shrink-0" />
                    <span x-text="cameraActive ? 'Stop Camera' : 'Scan with Camera'"></span>
                </button>
            </form>

            <p x-show="cameraError" x-cloak x-text="cameraError" class="mt-3 text-xs font-medium text-red-600 dark:text-red-400"></p>

            <div x-show="cameraActive" x-cloak class="mt-5">
                <div
                    class="km-camera-frame relative mx-auto w-full overflow-hidden rounded-xl border border-zinc-200 bg-black dark:border-zinc-700"
                    style="max-width: min(420px, 100%); max-height: 46dvh; aspect-ratio: 4 / 3;"
                >
                    <video x-ref="cameraVideo" playsinline muted autoplay class="h-full w-full object-cover"></video>
                    <div class="pointer-events-none absolute inset-0 flex items-center justify-center">
                        <div class="km-qr-reticle" style="width: 150px; height: 150px; border-radius: 1rem; border: 2px solid rgba(255,255,255,0.85); box-shadow: 0 0 0 9999px rgba(0,0,0,0.38);"></div>
                    </div>
                    <span class="pointer-events-none absolute bottom-2.5 left-1/2 -translate-x-1/2 whitespace-nowrap rounded-full bg-black/70 px-3 py-1 text-[11px] font-medium text-white">
                        Hold QR ID inside the frame
                    </span>
                </div>
            </div>

            @if ($lastResult)
                @php
                    $bannerClasses = match ($lastResult['type']) {
                        'success' => 'border-emerald-300 bg-emerald-50 text-emerald-950 dark:border-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-100',
                        'warning' => 'border-amber-300 bg-amber-50 text-amber-950 dark:border-amber-800 dark:bg-amber-950/40 dark:text-amber-100',
                        'info' => 'border-sky-300 bg-sky-50 text-sky-950 dark:border-sky-800 dark:bg-sky-950/40 dark:text-sky-100',
                        default => 'border-red-300 bg-red-50 text-red-950 dark:border-red-800 dark:bg-red-950/40 dark:text-red-100',
                    };
                @endphp
                <div
                    role="status"
                    aria-live="polite"
                    class="km-scan-result mt-5 flex flex-col gap-4 rounded-xl border-2 p-5 sm:flex-row sm:items-center {{ $bannerClasses }}"
                >
                    @if (! empty($lastResult['employee']))
                        <div class="flex h-16 w-16 shrink-0 items-center justify-center overflow-hidden rounded-xl border border-black/10 bg-white text-xl font-bold text-zinc-700 dark:border-white/10 dark:bg-zinc-900 dark:text-zinc-200">
                            @if (! empty($lastResult['photo']))
                                <img src="{{ $lastResult['photo'] }}" alt="{{ $lastResult['employee'] }}" class="h-full w-full object-cover">
                            @else
                                {{ $lastResult['initials'] ?? 'ID' }}
                            @endif
                        </div>
                    @endif

                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <p class="{{ $kioskMode ? 'text-lg font-bold' : 'text-sm font-bold' }}">{{ $lastResult['title'] }}</p>
                            @if (! empty($lastResult['time']))
                                <span class="rounded-md bg-black/10 px-2 py-0.5 font-mono text-xs font-bold dark:bg-white/10">{{ $lastResult['time'] }}</span>
                            @endif
                        </div>

                        @if (! empty($lastResult['employee']))
                            <p class="{{ $kioskMode ? 'mt-1 text-xl font-bold' : 'mt-0.5 text-sm font-semibold' }}">
                                {{ $lastResult['employee'] }}
                                @if (! empty($lastResult['entity']))
                                    <span class="font-normal opacity-80">· {{ $lastResult['entity'] }}</span>
                                @endif
                            </p>
                        @endif

                        <p class="mt-0.5 text-sm opacity-90">{{ $lastResult['message'] }}</p>
                    </div>
                </div>
            @endif
        </div>

        @if ($kioskMode)
            <div class="flex justify-end">
                <button
                    type="button"
                    @click="showLogInKiosk = !showLogInKiosk"
                    class="km-touch-target px-2 text-xs font-semibold text-zinc-600 underline-offset-4 hover:underline dark:text-zinc-400"
                    x-text="showLogInKiosk ? 'Hide today\'s attendance log' : 'Show today\'s attendance log ({{ count($this->todayScans) }})'"
                ></button>
            </div>
        @endif

        {{-- Attendance Log with Improved Calendar & Search --}}
        @php
            $todayStr = now()->toDateString();
            $yesterdayStr = now()->subDay()->toDateString();
            $isToday = $selectedDate === $todayStr;
            $isYesterday = $selectedDate === $yesterdayStr;
        @endphp
        <div
            @if ($kioskMode) x-show="showLogInKiosk" x-cloak @endif
            class="rounded-xl border border-zinc-200 bg-white dark:border-zinc-800 dark:bg-zinc-900"
        >
            <div class="flex flex-col gap-4 border-b border-zinc-200 p-4 lg:flex-row lg:items-center lg:justify-between sm:px-5 sm:py-4 dark:border-zinc-800">
                <div>
                    <h3 class="text-sm font-bold text-zinc-900 dark:text-white">Attendance Log</h3>
                    <p class="text-xs text-zinc-500 dark:text-zinc-400">{{ $this->selectedDateLabel }}</p>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    {{-- Search Employee --}}
                    <input
                        type="text"
                        wire:model.live.debounce.300ms="search"
                        aria-label="Search employee name or ID"
                        placeholder="Search name or ID..."
                        class="w-full min-w-0 rounded-lg border border-zinc-300 bg-zinc-50 px-3 py-1.5 text-xs text-zinc-900 placeholder-zinc-500 focus:border-zinc-900 focus:bg-white focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-zinc-900 sm:w-44 dark:border-zinc-700 dark:bg-zinc-800 dark:text-white dark:focus-visible:outline-zinc-100"
                    />

                    {{-- Quick Day Presets --}}
                    <div class="inline-flex rounded-lg border border-zinc-200 bg-zinc-50 p-0.5 dark:border-zinc-700 dark:bg-zinc-800">
                        <button
                            type="button"
                            wire:click="goToToday"
                            class="km-touch-target rounded-md px-2.5 py-1 text-xs font-semibold transition {{ $isToday ? 'bg-zinc-900 text-white dark:bg-zinc-100 dark:text-zinc-900' : 'text-zinc-600 hover:text-zinc-900 dark:text-zinc-300' }}"
                        >
                            Today
                        </button>
                        <button
                            type="button"
                            wire:click="goToYesterday"
                            class="km-touch-target rounded-md px-2.5 py-1 text-xs font-semibold transition {{ $isYesterday ? 'bg-zinc-900 text-white dark:bg-zinc-100 dark:text-zinc-900' : 'text-zinc-600 hover:text-zinc-900 dark:text-zinc-300' }}"
                        >
                            Yesterday
                        </button>
                    </div>

                    {{-- Prev / Calendar / Next --}}
                    <div class="inline-flex items-center overflow-hidden rounded-lg border border-zinc-300 bg-white dark:border-zinc-700 dark:bg-zinc-800">
                        <button
                            type="button"
                            wire:click="previousDay"
                            title="Previous Day"
                            aria-label="Previous day"
                            class="km-focus-ring km-touch-target border-r border-zinc-200 px-2.5 py-1.5 text-xs font-bold text-zinc-700 transition hover:bg-zinc-100 dark:border-zinc-700 dark:text-zinc-200 dark:hover:bg-zinc-700"
                        >
                            ‹
                        </button>
                        <input
                            id="attendance-date-filter"
                            type="date"
                            wire:model.live="selectedDate"
                            aria-label="Filter attendance date"
                            max="{{ $todayStr }}"
                            class="km-focus-ring min-w-0 border-0 bg-transparent px-2.5 py-1 text-xs font-semibold text-zinc-900 dark:text-white"
                        />
                        <button
                            type="button"
                            wire:click="nextDay"
                            title="Next Day"
                            aria-label="Next day"
                            @disabled($isToday)
                            class="km-focus-ring km-touch-target border-l border-zinc-200 px-2.5 py-1.5 text-xs font-bold text-zinc-700 transition hover:bg-zinc-100 disabled:cursor-not-allowed disabled:opacity-40 dark:border-zinc-700 dark:text-zinc-200 dark:hover:bg-zinc-700"
                        >
                            ›
                        </button>
                    </div>
                </div>
            </div>

            <div class="km-table-scroll km-table-scroll--wide">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-zinc-200 bg-zinc-50 text-xs uppercase text-zinc-500 dark:border-zinc-800 dark:bg-zinc-800/60">
                        <tr>
                            <th class="px-5 py-3">Employee</th>
                            <th class="px-5 py-3">ID</th>
                            <th class="px-5 py-3">Company</th>
                            <th class="px-5 py-3">Time In</th>
                            <th class="px-5 py-3">Time Out</th>
                            <th class="px-5 py-3">Late</th>
                            <th class="px-5 py-3">Hours</th>
                            <th class="px-5 py-3">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-200 dark:divide-zinc-800">
                        @forelse ($this->todayScans as $dtr)
                            <tr>
                                <td class="px-5 py-3 font-medium text-zinc-900 dark:text-white">
                                    {{ $dtr->employee?->full_name ?? '—' }}
                                </td>
                                <td class="px-5 py-3 font-mono text-xs text-zinc-600 dark:text-zinc-400">
                                    {{ $dtr->employee?->employee_number ?? '—' }}
                                </td>
                                <td class="px-5 py-3 text-zinc-600 dark:text-zinc-400">
                                    {{ $dtr->employee?->entity?->short_name ?? '—' }}
                                </td>
                                <td class="px-5 py-3 font-mono text-xs text-zinc-900 dark:text-zinc-100">
                                    {{ $dtr->time_in ? \Carbon\Carbon::parse($dtr->time_in)->format('h:i A') : '—' }}
                                </td>
                                <td class="px-5 py-3 font-mono text-xs text-zinc-900 dark:text-zinc-100">
                                    {{ $dtr->time_out ? \Carbon\Carbon::parse($dtr->time_out)->format('h:i A') : '—' }}
                                </td>
                                <td class="px-5 py-3 text-xs text-zinc-600 dark:text-zinc-400">
                                    {{ $dtr->late_minutes > 0 ? \App\Filament\Pages\Attendance::formatMinutes((int) $dtr->late_minutes) : '—' }}
                                </td>
                                <td class="px-5 py-3 text-xs font-medium text-zinc-700 dark:text-zinc-300">
                                    @if ($dtr->time_in && $dtr->time_out)
                                        @php
                                            $workedMins = (float) $dtr->regular_hours > 0
                                                ? (int) round((float) $dtr->regular_hours * 60)
                                                : max(0, (int) \Carbon\Carbon::parse($dtr->time_in)->diffInMinutes(\Carbon\Carbon::parse($dtr->time_out), false));
                                        @endphp
                                        {{ \App\Filament\Pages\Attendance::formatMinutes($workedMins) }}
                                        @if ((float) $dtr->overtime_hours > 0)
                                            <span class="text-sky-600 dark:text-sky-400">(+{{ \App\Filament\Pages\Attendance::formatMinutes((int) round((float) $dtr->overtime_hours * 60)) }} OT)</span>
                                        @endif
                                    @elseif ($dtr->time_in && $isToday)
                                        @php
                                            $timeInAt = \Carbon\Carbon::parse($todayStr.' '.$dtr->time_in);
                                            $elapsedMins = max(0, (int) $timeInAt->diffInMinutes(now(), false));
                                        @endphp
                                        <span class="font-semibold text-emerald-700 dark:text-emerald-400">On duty ({{ \App\Filament\Pages\Attendance::formatMinutes($elapsedMins) }})</span>
                                    @elseif ($dtr->time_in)
                                        <span class="text-amber-600 dark:text-amber-400">Missing out</span>
                                    @else
                                        —
                                    @endif
                                </td>
                                <td class="px-5 py-3">
                                    <span class="inline-flex rounded-full bg-zinc-100 px-2.5 py-0.5 text-xs font-semibold text-zinc-800 dark:bg-zinc-800 dark:text-zinc-200">
                                        {{ $dtr->status instanceof \BackedEnum ? ucfirst(str_replace('_', ' ', $dtr->status->value)) : $dtr->status }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-5 py-8 text-center text-sm text-zinc-500">
                                    No attendance records found for {{ $this->selectedDateLabel }}.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-filament-panels::page>
