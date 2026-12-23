<x-filament-panels::page>
    <div class="space-y-4 sm:space-y-6">
        @if ($ranking)
            {{-- Performance Score & Department Rank Header --}}
            <div class="rounded-xl border border-zinc-200 bg-white p-4 shadow-sm sm:p-6 dark:border-zinc-800 dark:bg-zinc-900">
                <div class="flex flex-col gap-6 md:flex-row md:items-center md:justify-between">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="inline-flex items-center rounded-md bg-zinc-200 px-2.5 py-0.5 text-xs font-bold text-zinc-700 dark:bg-zinc-800 dark:text-zinc-300">
                                {{ $ranking->evaluationPeriod?->name ?? 'Current Evaluation Cycle' }}
                            </span>
                            <span class="text-xs text-zinc-600 dark:text-zinc-400">
                                Period: {{ $ranking->evaluationPeriod?->start_date?->format('M Y') }} — {{ $ranking->evaluationPeriod?->end_date?->format('M Y') }}
                            </span>
                        </div>
                        <h2 class="mt-2 text-lg font-bold text-zinc-900 sm:text-xl dark:text-white">
                            Personal Performance Score &amp; Ranking
                        </h2>
                        <p class="text-xs text-zinc-500 dark:text-zinc-400">
                            Evaluated across 5 institutional factors: Supervisor Appraisal (50%), Attendance (20%), Training (15%), Discipline (10%), and Commendations (5%).
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center gap-3 sm:gap-4">
                        <div class="text-right">
                            <span class="block text-xs font-semibold uppercase text-zinc-600 dark:text-zinc-400">Final Weighted Score</span>
                            <span class="text-3xl font-extrabold text-zinc-900 dark:text-zinc-100">
                                {{ number_format($ranking->final_score, 1) }}<span class="text-sm font-medium text-zinc-600 dark:text-zinc-400">/100</span>
                            </span>
                        </div>
                        <div class="rounded-xl bg-zinc-50 p-3 text-center border border-zinc-100 dark:bg-zinc-800/50 dark:border-zinc-800">
                            <span class="block text-[11px] font-bold text-zinc-600 dark:text-zinc-400 uppercase tracking-wider">Department Rank</span>
                            <span class="font-extrabold text-lg text-zinc-800 dark:text-zinc-200">
                                {{ $ranking->rank_department ? "#{$ranking->rank_department}" : '—' }}
                            </span>
                        </div>
                    </div>
                </div>

                {{-- Component Score Breakdown Grid --}}
                <div class="mt-6 grid grid-cols-1 gap-3 border-t border-zinc-100 pt-6 sm:grid-cols-2 sm:gap-4 lg:grid-cols-5 dark:border-zinc-800">
                    <div class="rounded-lg bg-zinc-50/60 p-3.5 border border-zinc-100 dark:bg-zinc-800/30 dark:border-zinc-800">
                        <div class="flex items-center justify-between text-xs">
                            <span class="text-zinc-600 dark:text-zinc-400 font-medium">Supervisor Eval (50%)</span>
                            <span class="font-bold text-zinc-800 dark:text-zinc-200">{{ number_format($ranking->evaluation_score, 1) }}</span>
                        </div>
                        <div class="mt-2 h-1.5 w-full rounded-full bg-zinc-200 dark:bg-zinc-700 overflow-hidden">
                            <div class="h-full bg-zinc-700 dark:bg-zinc-400" style="width: {{ $ranking->evaluation_score }}%"></div>
                        </div>
                    </div>

                    <div class="rounded-lg bg-zinc-50/60 p-3.5 border border-zinc-100 dark:bg-zinc-800/30 dark:border-zinc-800">
                        <div class="flex items-center justify-between text-xs">
                            <span class="text-zinc-600 dark:text-zinc-400 font-medium">Attendance (20%)</span>
                            <span class="font-bold text-zinc-800 dark:text-zinc-200">{{ number_format($ranking->attendance_score, 1) }}</span>
                        </div>
                        <div class="mt-2 h-1.5 w-full rounded-full bg-zinc-200 dark:bg-zinc-700 overflow-hidden">
                            <div class="h-full bg-zinc-600 dark:bg-zinc-500" style="width: {{ $ranking->attendance_score }}%"></div>
                        </div>
                    </div>

                    <div class="rounded-lg bg-zinc-50/60 p-3.5 border border-zinc-100 dark:bg-zinc-800/30 dark:border-zinc-800">
                        <div class="flex items-center justify-between text-xs">
                            <span class="text-zinc-600 dark:text-zinc-400 font-medium">Training (15%)</span>
                            <span class="font-bold text-zinc-800 dark:text-zinc-200">{{ number_format($ranking->training_score, 1) }}</span>
                        </div>
                        <div class="mt-2 h-1.5 w-full rounded-full bg-zinc-200 dark:bg-zinc-700 overflow-hidden">
                            <div class="h-full bg-zinc-500" style="width: {{ $ranking->training_score }}%"></div>
                        </div>
                    </div>

                    <div class="rounded-lg bg-zinc-50/60 p-3.5 border border-zinc-100 dark:bg-zinc-800/30 dark:border-zinc-800">
                        <div class="flex items-center justify-between text-xs">
                            <span class="text-zinc-600 dark:text-zinc-400 font-medium">Discipline (10%)</span>
                            <span class="font-bold text-zinc-800 dark:text-zinc-200">{{ number_format($ranking->discipline_score, 1) }}</span>
                        </div>
                        <div class="mt-2 h-1.5 w-full rounded-full bg-zinc-200 dark:bg-zinc-700 overflow-hidden">
                            <div class="h-full bg-zinc-400 dark:bg-zinc-600" style="width: {{ $ranking->discipline_score }}%"></div>
                        </div>
                    </div>

                    <div class="rounded-lg bg-zinc-50/60 p-3.5 border border-zinc-100 dark:bg-zinc-800/30 dark:border-zinc-800">
                        <div class="flex items-center justify-between text-xs">
                            <span class="text-zinc-600 dark:text-zinc-400 font-medium">Commendations (5%)</span>
                            <span class="font-bold text-zinc-800 dark:text-zinc-200">{{ number_format($ranking->commendation_score, 1) }}</span>
                        </div>
                        <div class="mt-2 h-1.5 w-full rounded-full bg-zinc-200 dark:bg-zinc-700 overflow-hidden">
                            <div class="h-full bg-zinc-300 dark:bg-zinc-600" style="width: {{ $ranking->commendation_score }}%"></div>
                        </div>
                    </div>
                </div>

                @if ($ranking->manual_adjustment_score != 0)
                    <div class="mt-4 rounded-lg bg-zinc-50 p-3 text-xs text-zinc-800 border border-zinc-200 dark:bg-zinc-800/30 dark:border-zinc-700 dark:text-zinc-200 flex items-start gap-2">
                        <x-heroicon-m-information-circle class="h-4 w-4 text-zinc-500 mt-0.5 shrink-0" />
                        <div>
                            <strong>HR Management Adjustment ({{ sprintf('%+0.1f pts', $ranking->manual_adjustment_score) }}):</strong>
                            {{ $ranking->manual_adjustment_reason ?: 'Management calibration.' }}
                        </div>
                    </div>
                @endif
            </div>

            {{-- Peer Performance Leaderboard --}}
            @php
                $leaderboard = $this->leaderboard;
                $availableScopes = $this->availableLeaderboardScopes;
                $scopeLabel = $availableScopes[$leaderboard['scope']] ?? 'Company';
                $scopePhrase = match ($leaderboard['scope']) {
                    'department' => 'your department',
                    'position' => 'your position',
                    default => 'your company',
                };
            @endphp
            <div class="rounded-xl border border-zinc-200 bg-white p-4 shadow-sm sm:p-6 dark:border-zinc-800 dark:bg-zinc-900">
                <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                    <div class="flex items-start gap-3">
                        <div class="rounded-lg bg-zinc-100 p-2 text-zinc-700 dark:bg-zinc-800 dark:text-zinc-300">
                            <x-heroicon-m-trophy class="h-5 w-5" />
                        </div>
                        <div>
                            <h3 class="text-sm font-semibold text-zinc-900 dark:text-white">Performance Leaderboard</h3>
                            <p class="mt-1 text-xs text-zinc-500 dark:text-zinc-400">
                                See how your final score ranks among peers for this evaluation period.
                            </p>
                        </div>
                    </div>

                    @if (count($availableScopes) > 1)
                        <div class="inline-flex max-w-full flex-wrap rounded-lg bg-zinc-100 p-1 dark:bg-zinc-800" role="tablist" aria-label="Leaderboard scope">
                            @foreach ($availableScopes as $scopeKey => $scopeOptionLabel)
                                <button
                                    type="button"
                                    role="tab"
                                    aria-selected="{{ $leaderboard['scope'] === $scopeKey ? 'true' : 'false' }}"
                                    wire:click="setLeaderboardScope('{{ $scopeKey }}')"
                                    @class([
                                        'km-focus-ring rounded-md px-3 py-1.5 text-xs font-semibold transition',
                                        'bg-white text-zinc-900 shadow-sm dark:bg-zinc-700 dark:text-white' => $leaderboard['scope'] === $scopeKey,
                                        'text-zinc-500 hover:text-zinc-900 dark:text-zinc-400 dark:hover:text-white' => $leaderboard['scope'] !== $scopeKey,
                                    ])
                                >
                                    {{ $scopeOptionLabel }}
                                </button>
                            @endforeach
                        </div>
                    @endif
                </div>

                @if ($leaderboard['total_ranked'] === 0)
                    <div class="mt-4 rounded-lg border border-dashed border-zinc-200 p-4 text-center text-xs text-zinc-500 dark:border-zinc-700 dark:text-zinc-400">
                        No peer rankings are available for this group yet.
                    </div>
                @else
                    <div class="mt-5 grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div class="rounded-lg border border-zinc-200 bg-zinc-50/60 p-3.5 dark:border-zinc-800 dark:bg-zinc-800/30">
                            <span class="block text-[11px] font-bold uppercase tracking-wider text-zinc-500 dark:text-zinc-400">
                                Your {{ strtolower($scopeLabel) }} rank
                            </span>
                            <div class="mt-1 flex flex-wrap items-baseline gap-x-2 gap-y-1">
                                <span class="text-2xl font-extrabold text-zinc-900 dark:text-white">
                                    #{{ $leaderboard['own_row']['rank'] ?? '—' }}
                                </span>
                                <span class="text-xs text-zinc-500 dark:text-zinc-400">
                                    of {{ $leaderboard['total_ranked'] }} ranked
                                </span>
                            </div>
                            <p class="mt-1.5 text-xs text-zinc-600 dark:text-zinc-300">
                                @if ($leaderboard['is_top_rank'])
                                    You are #1 in {{ $scopePhrase }}. Keep it up!
                                @elseif ($leaderboard['gap_to_next'])
                                    @if ($leaderboard['gap_to_next']['points'] > 0)
                                        <strong>{{ number_format($leaderboard['gap_to_next']['points'], 1) }} pts</strong>
                                        behind #{{ $leaderboard['gap_to_next']['rank'] }} — one strong push can move you up.
                                    @else
                                        Level on points with #{{ $leaderboard['gap_to_next']['rank'] }} — tie-breakers decide this spot.
                                    @endif
                                @endif
                            </p>
                        </div>

                        <div class="rounded-lg border border-zinc-200 bg-zinc-50/60 p-3.5 dark:border-zinc-800 dark:bg-zinc-800/30">
                            <span class="block text-[11px] font-bold uppercase tracking-wider text-zinc-500 dark:text-zinc-400">
                                Movement vs previous period
                            </span>
                            @if ($leaderboard['movement'])
                                <div class="mt-1 flex items-center gap-2">
                                    @if ($leaderboard['movement']['direction'] === 'up')
                                        <x-heroicon-m-arrow-trending-up class="h-5 w-5 text-emerald-600 dark:text-emerald-400" />
                                        <span class="text-sm font-bold text-emerald-700 dark:text-emerald-400">
                                            Up {{ $leaderboard['movement']['delta'] }} {{ $leaderboard['movement']['delta'] === 1 ? 'spot' : 'spots' }}
                                        </span>
                                    @elseif ($leaderboard['movement']['direction'] === 'down')
                                        <x-heroicon-m-arrow-trending-down class="h-5 w-5 text-rose-600 dark:text-rose-400" />
                                        <span class="text-sm font-bold text-rose-700 dark:text-rose-400">
                                            Down {{ $leaderboard['movement']['delta'] }} {{ $leaderboard['movement']['delta'] === 1 ? 'spot' : 'spots' }}
                                        </span>
                                    @else
                                        <x-heroicon-m-minus class="h-5 w-5 text-zinc-500 dark:text-zinc-400" />
                                        <span class="text-sm font-bold text-zinc-700 dark:text-zinc-200">Holding steady</span>
                                    @endif
                                </div>
                                <p class="mt-1.5 text-xs text-zinc-500 dark:text-zinc-400">
                                    Previously #{{ $leaderboard['movement']['previous_rank'] }}@if ($leaderboard['movement']['previous_period']) in {{ $leaderboard['movement']['previous_period'] }}@endif.
                                </p>
                            @else
                                <p class="mt-1.5 text-xs text-zinc-500 dark:text-zinc-400">
                                    No previous-period ranking available for comparison yet.
                                </p>
                            @endif
                        </div>
                    </div>

                    <div class="mt-4 overflow-hidden rounded-lg border border-zinc-200 dark:border-zinc-800">
                        <div class="grid grid-cols-[3.5rem_1fr_auto] items-center gap-3 bg-zinc-50 px-4 py-2 text-[11px] font-bold uppercase tracking-wider text-zinc-500 dark:bg-zinc-800/50 dark:text-zinc-400">
                            <span>Rank</span>
                            <span>Employee</span>
                            <span class="text-right">Final Score</span>
                        </div>

                        @foreach ($leaderboard['top_rows'] as $row)
                            <div @class([
                                'grid grid-cols-[3.5rem_1fr_auto] items-center gap-3 border-t border-zinc-100 px-4 py-2.5 text-sm dark:border-zinc-800',
                                'bg-zinc-100/80 dark:bg-zinc-800/70' => $row['is_self'],
                            ])>
                                <span class="flex items-center gap-1 font-bold text-zinc-700 tabular-nums dark:text-zinc-200">
                                    @if ($row['rank'] === 1)
                                        <span aria-hidden="true">🥇</span><span class="sr-only">Gold, rank</span> #1
                                    @elseif ($row['rank'] === 2)
                                        <span aria-hidden="true">🥈</span><span class="sr-only">Silver, rank</span> #2
                                    @elseif ($row['rank'] === 3)
                                        <span aria-hidden="true">🥉</span><span class="sr-only">Bronze, rank</span> #3
                                    @else
                                        #{{ $row['rank'] }}
                                    @endif
                                </span>
                                <span class="flex min-w-0 items-center gap-2">
                                    <span @class([
                                        'truncate text-zinc-800 dark:text-zinc-100',
                                        'font-bold' => $row['is_self'],
                                    ])>
                                        {{ $row['name'] }}
                                    </span>
                                    @if ($row['is_self'])
                                        <span class="shrink-0 rounded-full bg-zinc-900 px-2 py-0.5 text-[10px] font-bold uppercase tracking-wide text-white dark:bg-white dark:text-zinc-900">
                                            You
                                        </span>
                                    @endif
                                </span>
                                <span class="text-right font-mono font-bold text-zinc-900 tabular-nums dark:text-white">
                                    {{ number_format($row['score'], 1) }}
                                </span>
                            </div>
                        @endforeach

                        @if ($leaderboard['own_row'] && ! $leaderboard['own_in_top'])
                            <div class="flex items-center gap-2 border-t border-zinc-200 bg-zinc-50 px-4 py-1.5 text-[10px] font-bold uppercase tracking-wider text-zinc-400 dark:border-zinc-800 dark:bg-zinc-800/50 dark:text-zinc-500">
                                <span>Your standing</span>
                                <span class="h-px flex-1 bg-zinc-200 dark:bg-zinc-700"></span>
                            </div>
                            <div class="grid grid-cols-[3.5rem_1fr_auto] items-center gap-3 border-t border-zinc-100 bg-zinc-100/80 px-4 py-2.5 text-sm dark:border-zinc-800 dark:bg-zinc-800/70">
                                <span class="font-bold text-zinc-700 tabular-nums dark:text-zinc-200">#{{ $leaderboard['own_row']['rank'] }}</span>
                                <span class="flex min-w-0 items-center gap-2">
                                    <span class="truncate font-bold text-zinc-800 dark:text-zinc-100">{{ $leaderboard['own_row']['name'] }}</span>
                                    <span class="shrink-0 rounded-full bg-zinc-900 px-2 py-0.5 text-[10px] font-bold uppercase tracking-wide text-white dark:bg-white dark:text-zinc-900">You</span>
                                </span>
                                <span class="text-right font-mono font-bold text-zinc-900 tabular-nums dark:text-white">{{ number_format($leaderboard['own_row']['score'], 1) }}</span>
                            </div>
                        @endif
                    </div>

                    <p class="mt-3 text-[11px] text-zinc-500 dark:text-zinc-400">
                        Showing the top {{ min(5, $leaderboard['total_ranked']) }} of {{ $leaderboard['total_ranked'] }} ranked employees. Only final scores and ranks are shown.
                    </p>
                @endif
            </div>

            {{-- Qualitative Feedback & Recommendations --}}
            @if ($evaluation)
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div class="rounded-xl border border-zinc-200 bg-white p-4 shadow-sm sm:p-6 dark:border-zinc-800 dark:bg-zinc-900">
                        <h3 class="font-semibold text-sm text-zinc-900 dark:text-white flex items-center gap-2">
                            <x-heroicon-m-hand-thumb-up class="h-4 w-4 text-zinc-500" />
                            Key Strengths & Commendations
                        </h3>
                        <p class="mt-3 text-xs text-zinc-600 dark:text-zinc-300 leading-relaxed">
                            {{ $evaluation->strengths ?: 'Consistently demonstrates strong commitment to departmental standards and team collaboration.' }}
                        </p>
                    </div>

                    <div class="rounded-xl border border-zinc-200 bg-white p-4 shadow-sm sm:p-6 dark:border-zinc-800 dark:bg-zinc-900">
                        <h3 class="font-semibold text-sm text-zinc-900 dark:text-white flex items-center gap-2">
                            <x-heroicon-m-arrow-trending-up class="h-4 w-4 text-zinc-500" />
                            Development & Action Plan
                        </h3>
                        <p class="mt-3 text-xs text-zinc-600 dark:text-zinc-300 leading-relaxed">
                            {{ $evaluation->improvements ?: 'Continue pursuing advanced competency certificates and maintain zero-tardiness attendance.' }}
                        </p>
                    </div>
                </div>
            @endif
        @else
            <div class="rounded-xl border border-zinc-200 bg-white p-8 text-center shadow-sm sm:p-12 dark:border-zinc-800 dark:bg-zinc-900">
                <x-heroicon-o-chart-bar-square class="mx-auto h-12 w-12 text-zinc-400 mb-3" />
                <h3 class="font-semibold text-lg text-zinc-800 dark:text-zinc-200">No Ranking Data Yet</h3>
                <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">
                    Performance evaluations and 5-factor rankings for your department are currently in review by HR.
                </p>
            </div>
        @endif
    </div>
</x-filament-panels::page>
