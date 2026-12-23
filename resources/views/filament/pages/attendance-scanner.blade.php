<x-filament-panels::page>
    <div
        x-ref="kioskRoot"
        class="{{ $kioskMode ? 'space-y-5 rounded-2xl bg-zinc-50 p-4 sm:p-6 dark:bg-zinc-950' : 'space-y-5' }}"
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
                        this.stopCamera();
                        this.cameraError = 'QR decoder is unavailable. Please reload the page.';
                        return;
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
        @php
            $summary = $this->todaySummary;
            $todayScans = $this->todayScans;
        @endphp

        {{-- Station command bar: live clock + station controls --}}
        <div class="relative overflow-hidden rounded-2xl border border-zinc-800 bg-zinc-900 text-white shadow-sm">
            <div class="pointer-events-none absolute inset-0 bg-linear-to-br from-zinc-900 via-zinc-900 to-zinc-800"></div>
            <div class="pointer-events-none absolute -right-20 -top-24 h-72 w-72 rounded-full bg-orange-500/10 blur-3xl"></div>
            <div class="pointer-events-none absolute inset-x-0 top-0 h-px bg-linear-to-r from-transparent via-orange-400/70 to-transparent"></div>

            <div class="relative flex flex-col gap-5 p-5 sm:p-6 lg:flex-row lg:items-center lg:justify-between">
                <div class="flex min-w-0 items-center gap-4">
                    <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl border border-white/10 bg-white/5 text-orange-400">
                        <x-heroicon-o-qr-code class="h-6 w-6" aria-hidden="true" />
                    </div>
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <p class="text-[11px] font-semibold uppercase tracking-[0.16em] text-zinc-400" x-text="dateLabel || '{{ now()->format('l, M d, Y') }}'"></p>
                            <span class="inline-flex items-center gap-1.5 rounded-full border border-emerald-400/20 bg-emerald-400/10 px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wider text-emerald-300">
                                <span class="h-1.5 w-1.5 rounded-full bg-emerald-400"></span>
                                Station ready
                            </span>
                        </div>
                        <p class="mt-0.5 font-mono text-3xl font-bold leading-tight tracking-tight tabular-nums text-white sm:text-4xl" x-text="clock || '{{ now()->format('h:i:s A') }}'"></p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <button
                        type="button"
                        wire:click="toggleSound"
                        aria-pressed="{{ $soundEnabled ? 'true' : 'false' }}"
                        class="km-touch-target km-focus-ring inline-flex items-center gap-1.5 rounded-lg border px-3 py-2 text-xs font-semibold transition {{ $soundEnabled ? 'border-orange-400/30 bg-orange-400/10 text-orange-200 hover:bg-orange-400/15' : 'border-white/10 bg-white/5 text-zinc-300 hover:bg-white/10' }}"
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
                            aria-pressed="{{ $kioskMode ? 'true' : 'false' }}"
                            class="km-touch-target km-focus-ring inline-flex items-center gap-1.5 rounded-lg border px-3 py-2 text-xs font-semibold transition {{ $kioskMode ? 'border-white/20 bg-white text-zinc-900 hover:bg-zinc-200' : 'border-white/10 bg-white/5 text-zinc-200 hover:bg-white/10' }}"
                        >
                            <x-filament::icon icon="heroicon-o-computer-desktop" class="h-4 w-4" />
                            <span>{{ $kioskMode ? 'Exit Kiosk' : 'Kiosk Mode' }}</span>
                        </button>
                    @endif

                    <button
                        type="button"
                        @click="toggleFullscreen()"
                        :aria-pressed="isFullscreen"
                        class="km-touch-target km-focus-ring inline-flex items-center gap-1.5 rounded-lg border border-white/10 bg-white/5 px-3 py-2 text-xs font-semibold text-zinc-200 transition hover:bg-white/10"
                    >
                        <x-filament::icon icon="heroicon-o-arrows-pointing-out" class="h-4 w-4" />
                        <span x-text="isFullscreen ? 'Exit Full Screen' : 'Full Screen'"></span>
                    </button>
                </div>
            </div>
        </div>

        {{-- Top summary bar --}}
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-3 sm:gap-4">
            <div class="rounded-xl border border-zinc-200 bg-white p-4 shadow-sm sm:p-5 dark:border-zinc-800 dark:bg-zinc-900">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-[11px] font-semibold uppercase leading-snug tracking-wider text-zinc-500 dark:text-zinc-400">Timed In ({{ $this->selectedDateLabel }})</p>
                        <p class="mt-2 text-3xl font-bold leading-none tabular-nums text-zinc-900 dark:text-white">{{ $summary['total_in'] }}</p>
                    </div>
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg border border-zinc-200 bg-zinc-50 text-zinc-600 dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-300">
                        <x-heroicon-o-user-group class="h-5 w-5" aria-hidden="true" />
                    </span>
                </div>
                <p class="mt-2.5 text-xs text-zinc-500 dark:text-zinc-400">Employees who checked in</p>
            </div>

            <div class="rounded-xl border border-zinc-200 bg-white p-4 shadow-sm sm:p-5 dark:border-zinc-800 dark:bg-zinc-900">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-[11px] font-semibold uppercase leading-snug tracking-wider text-zinc-500 dark:text-zinc-400">Late Arrivals</p>
                        <p class="mt-2 text-3xl font-bold leading-none tabular-nums text-amber-600 dark:text-amber-400">{{ $summary['late'] }}</p>
                    </div>
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg border border-amber-200 bg-amber-50 text-amber-600 dark:border-amber-900/60 dark:bg-amber-950/40 dark:text-amber-400">
                        <x-heroicon-o-exclamation-triangle class="h-5 w-5" aria-hidden="true" />
                    </span>
                </div>
                <p class="mt-2.5 text-xs text-zinc-500 dark:text-zinc-400">Checked in past the grace period</p>
            </div>

            <div class="rounded-xl border border-zinc-200 bg-white p-4 shadow-sm sm:p-5 dark:border-zinc-800 dark:bg-zinc-900">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-[11px] font-semibold uppercase leading-snug tracking-wider text-zinc-500 dark:text-zinc-400">Timed Out</p>
                        <p class="mt-2 text-3xl font-bold leading-none tabular-nums text-emerald-600 dark:text-emerald-400">{{ $summary['timed_out'] }}</p>
                    </div>
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg border border-emerald-200 bg-emerald-50 text-emerald-600 dark:border-emerald-900/60 dark:bg-emerald-950/40 dark:text-emerald-400">
                        <x-heroicon-o-check-circle class="h-5 w-5" aria-hidden="true" />
                    </span>
                </div>
                <p class="mt-2.5 text-xs text-zinc-500 dark:text-zinc-400">Completed time-out records</p>
            </div>
        </div>

        {{-- Scanner workstation: manual/USB input + optional camera scanner --}}
        <div class="grid gap-5 lg:grid-cols-12">
            <div class="flex min-w-0 flex-col overflow-hidden rounded-2xl border border-zinc-200 bg-white shadow-sm lg:col-span-8 dark:border-zinc-800 dark:bg-zinc-900">
                <div class="flex flex-wrap items-start justify-between gap-3 p-5 pb-4 sm:p-6 sm:pb-4">
                    <div class="flex min-w-0 items-start gap-3">
                        <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-zinc-900 text-white dark:bg-zinc-100 dark:text-zinc-900">
                            <x-heroicon-o-qr-code class="h-5 w-5" aria-hidden="true" />
                        </div>
                        <div class="min-w-0">
                            <h2 class="{{ $kioskMode ? 'text-xl font-bold' : 'text-base font-bold sm:text-lg' }} text-zinc-900 dark:text-white">
                                QR Attendance Scanner Station
                            </h2>
                            <p class="mt-1 max-w-md text-xs leading-relaxed text-zinc-500 dark:text-zinc-400">
                                Present an employee QR ID badge to the scanner for instant submission, or type the Employee ID manually.
                            </p>
                        </div>
                    </div>
                    <span class="inline-flex items-center gap-1.5 rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-1 text-[11px] font-semibold text-emerald-700 dark:border-emerald-900/60 dark:bg-emerald-950/40 dark:text-emerald-300">
                        <span class="relative flex h-1.5 w-1.5">
                            <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-emerald-400 opacity-75"></span>
                            <span class="relative inline-flex h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                        </span>
                        Listening
                    </span>
                </div>

                <div class="flex flex-1 flex-col p-5 pt-0 sm:p-6 sm:pt-0">
                    <form
                        wire:submit.prevent="processScan"
                        x-on:submit="$nextTick(() => focusInput())"
                        class="flex flex-col gap-3"
                    >
                        <label for="qr-scan-input" class="sr-only">Scan QR badge or type Employee ID</label>
                        <div class="relative">
                            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-zinc-400 dark:text-zinc-500">
                                <x-heroicon-o-qr-code class="h-5 w-5" aria-hidden="true" />
                            </span>
                            <input
                                id="qr-scan-input"
                                x-ref="qrInput"
                                type="text"
                                wire:model="scanInput"
                                placeholder="Scan QR badge or type Employee ID (e.g. STC-2026-0001)..."
                                autocomplete="off"
                                autofocus
                                class="w-full min-w-0 rounded-xl border border-zinc-300 bg-zinc-50 pl-11 pr-4 sm:pr-16 {{ $kioskMode ? 'py-4 text-base' : 'py-3.5 text-sm' }} font-mono text-zinc-900 shadow-sm placeholder-zinc-500 focus:border-zinc-900 focus:bg-white focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-zinc-900 dark:border-zinc-700 dark:bg-zinc-800 dark:text-white dark:placeholder-zinc-400 dark:focus:border-zinc-300 dark:focus-visible:outline-zinc-100"
                            />
                            <span class="pointer-events-none absolute inset-y-0 right-3 hidden items-center sm:flex">
                                <kbd class="rounded-md border border-zinc-200 bg-white px-1.5 py-0.5 font-sans text-[10px] font-semibold text-zinc-600 shadow-sm dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-400">Enter</kbd>
                            </span>
                        </div>

                        <button
                            type="submit"
                            class="km-touch-target km-focus-ring inline-flex items-center justify-center gap-2 rounded-xl bg-zinc-900 px-6 {{ $kioskMode ? 'py-4 text-base' : 'py-3.5 text-sm' }} font-semibold text-white shadow-sm transition hover:bg-zinc-800 active:scale-[0.99] dark:bg-zinc-100 dark:text-zinc-900 dark:hover:bg-zinc-200"
                        >
                            <x-heroicon-o-check-circle class="h-5 w-5" aria-hidden="true" />
                            Record Scan
                        </button>
                    </form>

                    <div class="mt-3 flex flex-wrap items-center gap-x-4 gap-y-1.5 text-[11px] text-zinc-500 dark:text-zinc-400">
                        <span class="inline-flex items-center gap-1.5">
                            <x-heroicon-o-bolt class="h-3.5 w-3.5 text-orange-500" aria-hidden="true" />
                            Auto-submits with USB / Bluetooth QR scanners
                        </span>
                        <span class="inline-flex items-center gap-1.5">
                            <x-heroicon-o-clock class="h-3.5 w-3.5 text-orange-500" aria-hidden="true" />
                            First scan records Time-In, next scan records Time-Out
                        </span>
                    </div>

                    @if ($lastResult)
                        @php
                            $resultTone = match ($lastResult['type']) {
                                'success' => 'border-emerald-200 bg-emerald-50/80 dark:border-emerald-900/60 dark:bg-emerald-950/30',
                                'warning' => 'border-amber-200 bg-amber-50/80 dark:border-amber-900/60 dark:bg-amber-950/30',
                                'info' => 'border-sky-200 bg-sky-50/80 dark:border-sky-900/60 dark:bg-sky-950/30',
                                default => 'border-red-200 bg-red-50/80 dark:border-red-900/60 dark:bg-red-950/30',
                            };
                            $resultTextTone = match ($lastResult['type']) {
                                'success' => 'text-emerald-900 dark:text-emerald-100',
                                'warning' => 'text-amber-900 dark:text-amber-100',
                                'info' => 'text-sky-900 dark:text-sky-100',
                                default => 'text-red-900 dark:text-red-100',
                            };
                            $resultIconTone = match ($lastResult['type']) {
                                'success' => 'bg-emerald-600 text-white dark:bg-emerald-500 dark:text-emerald-950',
                                'warning' => 'bg-amber-500 text-white dark:bg-amber-400 dark:text-amber-950',
                                'info' => 'bg-sky-500 text-white dark:bg-sky-400 dark:text-sky-950',
                                default => 'bg-red-600 text-white dark:bg-red-500 dark:text-red-950',
                            };
                            $resultIcon = match ($lastResult['type']) {
                                'success' => 'heroicon-o-check-circle',
                                'warning' => 'heroicon-o-exclamation-triangle',
                                'info' => 'heroicon-o-information-circle',
                                default => 'heroicon-o-x-circle',
                            };
                        @endphp

                        <div
                            role="status"
                            aria-live="polite"
                            class="km-scan-result mt-5 overflow-hidden rounded-xl border-2 p-4 sm:p-5 {{ $resultTone }}"
                        >
                            <div class="flex flex-col gap-4 sm:flex-row sm:items-center">
                                @if (! empty($lastResult['employee']))
                                    <div class="flex h-16 w-16 shrink-0 items-center justify-center overflow-hidden rounded-xl border border-black/10 bg-white text-xl font-bold text-zinc-700 shadow-sm dark:border-white/10 dark:bg-zinc-900 dark:text-zinc-200">
                                        @if (! empty($lastResult['photo']))
                                            <img src="{{ $lastResult['photo'] }}" alt="{{ $lastResult['employee'] }}" class="h-full w-full object-cover">
                                        @else
                                            {{ $lastResult['initials'] ?? 'ID' }}
                                        @endif
                                    </div>
                                @endif

                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-center gap-2 {{ $resultTextTone }}">
                                        <span class="inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-full {{ $resultIconTone }}">
                                            <x-filament::icon :icon="$resultIcon" class="h-4 w-4" />
                                        </span>
                                        <p class="{{ $kioskMode ? 'text-lg font-bold' : 'text-sm font-bold' }}">{{ $lastResult['title'] }}</p>
                                        @if (! empty($lastResult['time']))
                                            <span class="inline-flex items-center gap-1 rounded-md bg-black/5 px-2 py-0.5 font-mono text-xs font-bold dark:bg-white/10">
                                                <x-heroicon-o-clock class="h-3.5 w-3.5" aria-hidden="true" />
                                                {{ $lastResult['time'] }}
                                            </span>
                                        @endif
                                    </div>

                                    @if (! empty($lastResult['employee']))
                                        <p class="{{ $kioskMode ? 'mt-1.5 text-xl font-bold' : 'mt-1.5 text-base font-bold' }} text-zinc-900 dark:text-white">
                                            {{ $lastResult['employee'] }}
                                            @if (! empty($lastResult['entity']))
                                                <span class="font-normal text-zinc-500 dark:text-zinc-400">· {{ $lastResult['entity'] }}</span>
                                            @endif
                                        </p>
                                        @if (! empty($lastResult['employee_number']))
                                            <p class="mt-0.5 font-mono text-[11px] font-medium uppercase tracking-wider text-zinc-500 dark:text-zinc-400">
                                                {{ $lastResult['employee_number'] }}
                                            </p>
                                        @endif
                                    @endif

                                    <p class="mt-1.5 text-xs leading-relaxed text-zinc-600 sm:text-sm dark:text-zinc-300">{{ $lastResult['message'] }}</p>
                                </div>
                            </div>
                        </div>
                    @endif
                </div>
            </div>

            {{-- Camera scanner panel --}}
            <div class="flex min-w-0 flex-col overflow-hidden rounded-2xl border border-zinc-200 bg-white shadow-sm lg:col-span-4 dark:border-zinc-800 dark:bg-zinc-900">
                <div class="flex items-center justify-between gap-3 border-b border-zinc-200 px-5 py-4 dark:border-zinc-800">
                    <div class="flex min-w-0 items-center gap-2.5">
                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-zinc-100 text-zinc-600 dark:bg-zinc-800 dark:text-zinc-300">
                            <x-heroicon-o-video-camera class="h-4 w-4" aria-hidden="true" />
                        </span>
                        <div class="min-w-0">
                            <h3 class="truncate text-sm font-bold text-zinc-900 dark:text-white">QR Camera Scanner</h3>
                            <p class="truncate text-[11px] text-zinc-500 dark:text-zinc-400" x-text="cameraActive ? 'Scanning live video' : 'Optional — use this device camera'"></p>
                        </div>
                    </div>

                    <button
                        type="button"
                        @click="toggleCamera()"
                        class="km-touch-target km-focus-ring inline-flex shrink-0 items-center gap-1.5 rounded-lg border px-3 py-2 text-xs font-semibold transition"
                        :class="cameraActive ? 'border-red-200 bg-red-50 text-red-700 hover:bg-red-100 dark:border-red-900/60 dark:bg-red-950/40 dark:text-red-300 dark:hover:bg-red-950/60' : 'border-zinc-200 bg-zinc-50 text-zinc-700 hover:bg-zinc-100 dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-200 dark:hover:bg-zinc-700'"
                    >
                        <x-heroicon-o-camera class="h-4 w-4 shrink-0" aria-hidden="true" />
                        <span x-text="cameraActive ? 'Stop Camera' : 'Scan with Camera'"></span>
                    </button>
                </div>

                <div class="flex flex-1 flex-col justify-center p-4 sm:p-5">
                    <div
                        x-show="cameraActive"
                        x-cloak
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

                    <div
                        x-show="!cameraActive"
                        class="mx-auto flex w-full max-w-sm flex-col items-center justify-center rounded-xl border border-dashed border-zinc-300 bg-zinc-50/80 px-6 py-8 text-center dark:border-zinc-700 dark:bg-zinc-800/40"
                        style="aspect-ratio: 4 / 3;"
                    >
                        <div class="flex h-12 w-12 items-center justify-center rounded-xl border border-zinc-200 bg-white text-zinc-400 shadow-sm dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-500">
                            <x-heroicon-o-camera class="h-6 w-6" aria-hidden="true" />
                        </div>
                        <p class="mt-3 text-sm font-semibold text-zinc-700 dark:text-zinc-200">Camera is off</p>
                        <p class="mt-1 max-w-56 text-xs leading-relaxed text-zinc-500 dark:text-zinc-400">
                            Start the camera to scan and auto-submit QR employee IDs using this device.
                        </p>
                    </div>

                    <p
                        x-show="cameraError"
                        x-cloak
                        x-text="cameraError"
                        role="alert"
                        class="mt-3 rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-xs font-medium text-red-700 dark:border-red-900/60 dark:bg-red-950/40 dark:text-red-300"
                    ></p>

                    <p class="mt-3 text-center text-[11px] text-zinc-500 dark:text-zinc-400">
                        Detection runs locally in your browser. Nothing is uploaded.
                    </p>
                </div>
            </div>
        </div>

        @if ($kioskMode)
            <div class="flex justify-end">
                <button
                    type="button"
                    @click="showLogInKiosk = !showLogInKiosk"
                    class="km-touch-target km-focus-ring px-2 text-xs font-semibold text-zinc-600 underline-offset-4 hover:underline dark:text-zinc-400"
                    x-text="showLogInKiosk ? 'Hide today\'s attendance log' : 'Show today\'s attendance log ({{ $todayScans->count() }})'"
                ></button>
            </div>
        @endif

        {{-- Attendance log with quick day presets, search & date navigation --}}
        @php
            $todayStr = now()->toDateString();
            $yesterdayStr = now()->subDay()->toDateString();
            $isToday = $selectedDate === $todayStr;
            $isYesterday = $selectedDate === $yesterdayStr;
        @endphp
        <div
            @if ($kioskMode) x-show="showLogInKiosk" x-cloak @endif
            class="overflow-hidden rounded-2xl border border-zinc-200 bg-white shadow-sm dark:border-zinc-800 dark:bg-zinc-900"
        >
            <div class="flex flex-col gap-4 border-b border-zinc-200 p-4 sm:px-5 sm:py-4 lg:flex-row lg:items-center lg:justify-between dark:border-zinc-800">
                <div class="min-w-0">
                    <div class="flex items-center gap-2">
                        <h3 class="text-sm font-bold text-zinc-900 dark:text-white">Attendance Log</h3>
                        <span class="rounded-full bg-zinc-100 px-2 py-0.5 text-[10px] font-semibold tabular-nums text-zinc-600 dark:bg-zinc-800 dark:text-zinc-300">
                            {{ $todayScans->count() }} {{ $todayScans->count() === 1 ? 'record' : 'records' }}
                        </span>
                    </div>
                    <p class="mt-0.5 text-xs text-zinc-500 dark:text-zinc-400">{{ $this->selectedDateLabel }}</p>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <div class="relative w-full sm:w-48">
                        <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-zinc-400">
                            <x-heroicon-o-magnifying-glass class="h-4 w-4" aria-hidden="true" />
                        </span>
                        <input
                            type="text"
                            wire:model.live.debounce.300ms="search"
                            aria-label="Search employee name or ID"
                            placeholder="Search name or ID..."
                            class="w-full min-w-0 rounded-lg border border-zinc-300 bg-zinc-50 py-1.5 pl-9 pr-3 text-xs text-zinc-900 placeholder-zinc-500 focus:border-zinc-900 focus:bg-white focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-zinc-900 dark:border-zinc-700 dark:bg-zinc-800 dark:text-white dark:placeholder-zinc-400 dark:focus:border-zinc-300 dark:focus-visible:outline-zinc-100"
                        />
                    </div>

                    <div class="inline-flex rounded-lg border border-zinc-200 bg-zinc-50 p-0.5 dark:border-zinc-700 dark:bg-zinc-800">
                        <button
                            type="button"
                            wire:click="goToToday"
                            class="km-touch-target rounded-md px-2.5 py-1 text-xs font-semibold transition {{ $isToday ? 'bg-zinc-900 text-white shadow-sm dark:bg-zinc-100 dark:text-zinc-900' : 'text-zinc-600 hover:text-zinc-900 dark:text-zinc-300 dark:hover:text-white' }}"
                        >
                            Today
                        </button>
                        <button
                            type="button"
                            wire:click="goToYesterday"
                            class="km-touch-target rounded-md px-2.5 py-1 text-xs font-semibold transition {{ $isYesterday ? 'bg-zinc-900 text-white shadow-sm dark:bg-zinc-100 dark:text-zinc-900' : 'text-zinc-600 hover:text-zinc-900 dark:text-zinc-300 dark:hover:text-white' }}"
                        >
                            Yesterday
                        </button>
                    </div>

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
                    <thead class="border-b border-zinc-200 bg-zinc-50 text-[11px] font-semibold uppercase tracking-wider text-zinc-500 dark:border-zinc-800 dark:bg-zinc-800/60 dark:text-zinc-400">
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
                        @forelse ($todayScans as $dtr)
                            @php
                                $statusValue = $dtr->status instanceof \BackedEnum ? $dtr->status->value : (string) $dtr->status;
                                $statusLabel = \App\Enums\AttendanceStatus::tryFrom($statusValue)?->getLabel() ?? ucfirst(str_replace('_', ' ', $statusValue));
                                $statusTone = match ($statusValue) {
                                    'present', 'holiday' => 'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-900/60 dark:bg-emerald-950/40 dark:text-emerald-300',
                                    'late', 'undertime', 'late_and_undertime' => 'border-amber-200 bg-amber-50 text-amber-700 dark:border-amber-900/60 dark:bg-amber-950/40 dark:text-amber-300',
                                    'absent' => 'border-red-200 bg-red-50 text-red-700 dark:border-red-900/60 dark:bg-red-950/40 dark:text-red-300',
                                    'on_leave' => 'border-sky-200 bg-sky-50 text-sky-700 dark:border-sky-900/60 dark:bg-sky-950/40 dark:text-sky-300',
                                    default => 'border-zinc-200 bg-zinc-100 text-zinc-700 dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-300',
                                };
                                $initials = strtoupper(
                                    substr((string) ($dtr->employee?->first_name ?? ''), 0, 1)
                                    .substr((string) ($dtr->employee?->last_name ?? ''), 0, 1)
                                ) ?: '—';
                            @endphp
                            <tr class="transition hover:bg-zinc-50/80 dark:hover:bg-zinc-800/40">
                                <td class="px-5 py-3">
                                    <div class="flex items-center gap-2.5">
                                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-zinc-100 text-[10px] font-bold text-zinc-600 ring-1 ring-zinc-200 dark:bg-zinc-800 dark:text-zinc-300 dark:ring-zinc-700">
                                            {{ $initials }}
                                        </span>
                                        <span class="font-semibold text-zinc-900 dark:text-white">
                                            {{ $dtr->employee?->full_name ?? '—' }}
                                        </span>
                                    </div>
                                </td>
                                <td class="px-5 py-3 font-mono text-xs text-zinc-600 dark:text-zinc-400">
                                    {{ $dtr->employee?->employee_number ?? '—' }}
                                </td>
                                <td class="px-5 py-3 text-zinc-600 dark:text-zinc-400">
                                    {{ $dtr->employee?->entity?->short_name ?? '—' }}
                                </td>
                                <td class="px-5 py-3 font-mono text-xs font-medium text-zinc-900 dark:text-zinc-100">
                                    {{ $dtr->time_in ? \Carbon\Carbon::parse($dtr->time_in)->format('h:i A') : '—' }}
                                </td>
                                <td class="px-5 py-3 font-mono text-xs font-medium text-zinc-900 dark:text-zinc-100">
                                    {{ $dtr->time_out ? \Carbon\Carbon::parse($dtr->time_out)->format('h:i A') : '—' }}
                                </td>
                                <td class="px-5 py-3 text-xs {{ $dtr->late_minutes > 0 ? 'font-semibold text-amber-600 dark:text-amber-400' : 'text-zinc-600 dark:text-zinc-400' }}">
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
                                        <span class="font-semibold text-amber-600 dark:text-amber-400">Missing out</span>
                                    @else
                                        —
                                    @endif
                                </td>
                                <td class="px-5 py-3">
                                    <span class="inline-flex items-center gap-1.5 whitespace-nowrap rounded-full border px-2.5 py-0.5 text-[11px] font-semibold {{ $statusTone }}">
                                        <span class="h-1.5 w-1.5 rounded-full bg-current opacity-70"></span>
                                        {{ $statusLabel }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-5 py-14 text-center">
                                    <div class="mx-auto flex max-w-sm flex-col items-center">
                                        <span class="flex h-12 w-12 items-center justify-center rounded-xl border border-zinc-200 bg-zinc-50 text-zinc-400 dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-500">
                                            <x-heroicon-o-calendar-days class="h-6 w-6" aria-hidden="true" />
                                        </span>
                                        <p class="mt-3 text-sm font-semibold text-zinc-700 dark:text-zinc-200">
                                            No attendance records found for {{ $this->selectedDateLabel }}.
                                        </p>
                                        <p class="mt-1 text-xs text-zinc-500 dark:text-zinc-400">
                                            Scans made at this station will appear here automatically.
                                        </p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-filament-panels::page>
