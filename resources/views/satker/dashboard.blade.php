<x-app-layout>
    <div class="p-3 sm:p-6 lg:p-8 space-y-4 sm:space-y-6 w-full max-w-full overflow-x-hidden font-sans">

        @php
            // Konsumsi Total 7 Hari & Quick Stats
            $totalPertamax7Hari = 0;
            $totalDex7Hari = 0;
            $peakDay = '-';
            $peakVal = 0;
            if (!empty($chartData)) {
                $totalPertamax7Hari = array_sum(array_column($chartData, 'pertamax'));
                $totalDex7Hari = array_sum(array_column($chartData, 'dex'));
                $totalVolume7Hari = $totalPertamax7Hari + $totalDex7Hari;
                foreach ($chartData as $cd) {
                    $dayTotal = ($cd['pertamax'] ?? 0) + ($cd['dex'] ?? 0);
                    if ($dayTotal > $peakVal) {
                        $peakVal = $dayTotal;
                        $peakDay = $cd['date'];
                    }
                }
            } else {
                $totalVolume7Hari = 0;
            }
            $avgVolumeHarian = round($totalVolume7Hari / 7, 1);
            $persenPertamax7Hari = $totalVolume7Hari > 0 ? round(($totalPertamax7Hari / $totalVolume7Hari) * 100, 1) : 0;
            $persenDex7Hari = $totalVolume7Hari > 0 ? round(($totalDex7Hari / $totalVolume7Hari) * 100, 1) : 0;
        @endphp

        {{-- ═══════════════════════════════════════════════════════════════════
             SECTION 1: COMPACT SLIM HEADER (MODERN & MINIMALIS)
        ═══════════════════════════════════════════════════════════════════ --}}
        <div class="relative overflow-hidden bg-white/80 dark:bg-slate-900/80 rounded-2xl border border-slate-200/70 dark:border-white/[0.08] px-4 py-3 sm:px-6 sm:py-3.5 shadow-sm dark:shadow-xl dark:shadow-black/20 backdrop-blur-xl">
            {{-- Glowing Accent Top Border --}}
            <div class="absolute inset-x-0 top-0 h-[2px] bg-gradient-to-r from-transparent via-cyan-500 to-transparent opacity-80"></div>
            <div class="absolute -top-16 -right-16 w-44 h-44 bg-cyan-500/10 rounded-full blur-3xl pointer-events-none"></div>

            <div class="relative z-10 flex items-center justify-between gap-3">
                <div class="flex items-center gap-3 min-w-0">
                    <div class="w-9 h-9 rounded-xl bg-gradient-to-br from-cyan-500/20 via-blue-500/20 to-indigo-500/20 border border-cyan-500/30 text-cyan-500 dark:text-cyan-400 flex items-center justify-center shrink-0 shadow-sm shadow-cyan-500/10">
                        <svg class="w-4.5 h-4.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 5a1 1 0 011-1h14a1 1 0 011 1v2a1 1 0 01-1 1H5a1 1 0 01-1-1V5zM4 13a1 1 0 011-1h6a1 1 0 011 1v6a1 1 0 01-1 1H5a1 1 0 01-1-1v-6zM16 13a1 1 0 011-1h2a1 1 0 011 1v6a1 1 0 01-1 1h-2a1 1 0 01-1-1v-6z" />
                        </svg>
                    </div>
                    <div class="min-w-0">
                        <div class="flex items-center gap-2">
                            <h1 class="text-sm sm:text-base font-black text-slate-800 dark:text-white tracking-tight truncate">
                                Dashboard Operasional Satker
                            </h1>
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[9px] font-black uppercase tracking-wider bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border border-emerald-500/20">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                                Realtime
                            </span>
                        </div>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400 truncate">
                            <span class="font-bold text-slate-700 dark:text-slate-300">{{ strtoupper(auth()->user()->satker->nama_satker ?? 'SATKER') }}</span> • Pusat pemantauan armada, sisa saldo BBM & riwayat log
                        </p>
                    </div>
                </div>

                {{-- Tanggal & Status --}}
                <div class="flex items-center gap-2 shrink-0">
                    <div class="hidden sm:inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-slate-100/80 dark:bg-white/[0.04] border border-slate-200/60 dark:border-white/[0.06] text-xs font-semibold text-slate-600 dark:text-slate-300">
                        <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                        </svg>
                        <span>{{ now()->translatedFormat('l, d F Y') }}</span>
                    </div>
                    <div class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-xl bg-cyan-500/10 text-cyan-600 dark:text-cyan-400 border border-cyan-500/20 text-xs font-bold">
                        <span class="relative flex h-2 w-2">
                            <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-cyan-400 opacity-75"></span>
                            <span class="relative inline-flex rounded-full h-2 w-2 bg-cyan-500"></span>
                        </span>
                        <span>Aktif</span>
                    </div>
                </div>
            </div>
        </div>

        {{-- ═══════════════════════════════════════════════════════════════════
             SECTION 2: 4-CARD BENTO GRID (2 KOLOM DI MOBILE, 4 DI DESKTOP)
        ═══════════════════════════════════════════════════════════════════ --}}
        <div class="grid grid-cols-2 auto-rows-fr xl:grid-cols-4 gap-2 sm:gap-4 lg:gap-5 [&>*]:sm:min-h-56">

            <x-bbm-transaction-card
                :history-url="route('satker.riwayat.index')"
                :transaction-count="$totalTransaksi"
                :volume="rtrim(rtrim(number_format($totalLiterTransaksi, 1, ',', '.'), '0'), ',')"
                :debt="rtrim(rtrim(number_format($totalHutang, 2, ',', '.'), '0'), ',')"
            />

            <x-dashboard-summary-card
                label="Hutang BBM"
                :value="rtrim(rtrim(number_format($totalHutang, 2, ',', '.'), '0'), ',')"
                unit="Liter"
                :href="route('satker.hutang.index')"
                action="Kelola"
                icon-path="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"
                theme="blue"
            >
                <dl class="grid grid-cols-2 gap-1 sm:gap-2 text-center">
                    @foreach (['Pertamax', 'Pertamina Dex'] as $jenis)
                        <div class="rounded-md border border-white/15 bg-black/15 px-1 py-1 sm:py-1.5">
                            <dt class="text-[8px] sm:text-[10px] font-bold">{{ $jenis }}</dt>
                            <dd class="font-black tabular-nums text-white">{{ rtrim(rtrim(number_format($hutangPerBbm[$jenis] ?? 0, 2, ',', '.'), '0'), ',') }} L</dd>
                        </div>
                    @endforeach
                </dl>
            </x-dashboard-summary-card>

            <x-dashboard-summary-card
                label="Saldo BBM"
                :value="rtrim(rtrim(number_format($totalSaldoKendaraan, 1, ',', '.'), '0'), ',')"
                unit="Liter"
                :href="route('satker.kendaraans.index')"
                action="Rincian"
                icon-path="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"
                theme="teal"
            >
                <dl class="grid grid-cols-2 gap-1 sm:gap-2 text-center">
                    @foreach (['Pertamax', 'Pertamina Dex'] as $jenis)
                        <div class="rounded-md border border-white/15 bg-black/15 px-1 py-1 sm:py-1.5">
                            <dt class="text-[8px] sm:text-[10px] font-bold">{{ $jenis }}</dt>
                            <dd class="font-black tabular-nums text-white">{{ rtrim(rtrim(number_format($saldoKendaraanPerBbm[$jenis] ?? 0, 1, ',', '.'), '0'), ',') }} L</dd>
                        </div>
                    @endforeach
                </dl>
            </x-dashboard-summary-card>

            <x-dashboard-summary-card
                label="Tipe Armada"
                :value="number_format($totalKendaraan, 0, ',', '.')"
                unit="Unit"
                :href="route('satker.kendaraans.index')"
                action="Kelola"
                icon-path="M3 17V6a1 1 0 011-1h11v12m0-9h3l3 4v5h-2m-4 0H9m-4 0H3m6 0a2 2 0 11-4 0 2 2 0 014 0zm10 0a2 2 0 11-4 0 2 2 0 014 0z"
                theme="orange"
            >
                <dl class="grid grid-cols-4 gap-0.5 sm:gap-1 text-center">
                    @foreach (['R2' => $rodaR2, 'R4' => $rodaR4, 'R6' => $rodaR6, 'Non' => $rodaNon] as $roda => $jumlah)
                        <div class="rounded-md border border-white/15 bg-black/15 px-0.5 py-1 sm:py-1.5">
                            <dt class="text-[8px] sm:text-[10px] font-bold uppercase">{{ $roda }}</dt>
                            <dd class="font-black tabular-nums text-white">{{ $jumlah }}</dd>
                        </div>
                    @endforeach
                </dl>
            </x-dashboard-summary-card>

        </div>

        {{-- ═══════════════════════════════════════════════════════════════════
             SECTION 3: DIAGRAM BATANG & AKTIVITAS PENGISIAN TERKINI
        ═══════════════════════════════════════════════════════════════════ --}}
        <div class="grid grid-cols-1 xl:grid-cols-3 gap-4 sm:gap-5 w-full min-w-0">

            {{-- ── DIAGRAM KONSUMSI BBM (MODERN AREA & PILLAR BAR) ── --}}
            <div class="xl:col-span-2 w-full min-w-0 relative overflow-hidden bg-white dark:bg-slate-900/90 border border-slate-200/80 dark:border-white/[0.08] rounded-2xl p-4 sm:p-6 shadow-sm dark:shadow-xl dark:shadow-black/20 backdrop-blur-xl flex flex-col justify-between">
                {{-- Glow Accent --}}
                <div class="absolute top-0 right-0 w-72 h-72 bg-gradient-to-bl from-blue-500/10 via-emerald-500/5 to-transparent rounded-bl-full pointer-events-none"></div>
                <div class="absolute inset-x-0 top-0 h-[2.5px] bg-gradient-to-r from-blue-500 via-cyan-400 to-emerald-400"></div>

                <div>
                    {{-- Header Diagram --}}
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-3 sm:mb-4">
                        <div class="flex items-center gap-2.5 sm:gap-3 min-w-0">
                            <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl bg-gradient-to-br from-blue-500/15 via-cyan-500/15 to-emerald-500/15 border border-blue-500/20 flex items-center justify-center text-blue-500 dark:text-cyan-400 shadow-sm shadow-blue-500/10 shrink-0">
                                <svg class="w-4.5 h-4.5 sm:w-5 sm:h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6" />
                                </svg>
                            </div>
                            <div class="min-w-0">
                                <div class="flex items-center gap-2">
                                    <h3 class="text-xs sm:text-base font-black text-slate-800 dark:text-white tracking-tight truncate">
                                        Konsumsi BBM Harian Armada
                                    </h3>
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[9px] font-black uppercase tracking-wider bg-slate-100 dark:bg-white/10 text-slate-600 dark:text-slate-300 shrink-0">
                                        7 Hari
                                    </span>
                                </div>
                                <p class="text-[10px] sm:text-[11px] text-slate-400 dark:text-slate-500 mt-0.5 truncate">
                                    Total Konsumsi: <strong class="text-slate-700 dark:text-slate-200 font-bold font-mono">{{ number_format($totalVolume7Hari, 1, ',', '.') }} L</strong> • Akumulasi pengisian BBM armada 7 hari terakhir
                                </p>
                            </div>
                        </div>

                        {{-- Controls: Mode Switcher & Legend --}}
                        <div class="flex items-center justify-between sm:justify-end gap-2 shrink-0 flex-wrap">
                            {{-- View Mode Toggle Switcher --}}
                            <div class="inline-flex items-center p-0.5 rounded-xl bg-slate-100 dark:bg-white/[0.06] border border-slate-200/80 dark:border-white/[0.08] text-[10px] font-bold">
                                <button type="button" id="btnChartModeArea" onclick="setSatkerChartMode('area')"
                                    class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg transition-all duration-200 text-white bg-blue-600 shadow-sm">
                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M7 12l3-3 3 3 4-4M8 21l4-4 4 4M3 4h18"/></svg>
                                    <span>Tren</span>
                                </button>
                                <button type="button" id="btnChartModeBar" onclick="setSatkerChartMode('bar')"
                                    class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg transition-all duration-200 text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white">
                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                                    <span>Pilar</span>
                                </button>
                            </div>

                            {{-- Legend Chips --}}
                            <div class="flex items-center gap-1.5">
                                <span class="inline-flex items-center gap-1 px-2 py-1 rounded-lg text-[10px] font-bold bg-blue-500/10 text-blue-600 dark:text-blue-400 border border-blue-500/20">
                                    <span class="w-2 h-2 rounded-full bg-blue-500 shadow-sm shadow-blue-500/50"></span> Pertamax
                                </span>
                                <span class="inline-flex items-center gap-1 px-2 py-1 rounded-lg text-[10px] font-bold bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border border-emerald-500/20">
                                    <span class="w-2 h-2 rounded-full bg-emerald-500 shadow-sm shadow-emerald-500/50"></span> Dex
                                </span>
                            </div>
                        </div>
                    </div>

                    {{-- Chart Area --}}
                    <div class="w-full min-w-0 overflow-hidden relative">
                        <div id="barConsumptionChart" class="w-full min-h-[290px] sm:min-h-[310px]"></div>
                    </div>
                </div>

                {{-- Micro-Summary 3 Metric Cards di Bawah Bagan --}}
                <div class="mt-3 pt-3 border-t border-slate-100 dark:border-white/[0.06] grid grid-cols-1 sm:grid-cols-3 gap-2">
                    <div class="p-2 sm:p-2.5 rounded-xl bg-blue-50/60 dark:bg-blue-500/10 border border-blue-200/70 dark:border-blue-400/20 flex flex-col justify-between">
                        <div class="flex items-center justify-between">
                            <span class="text-[9px] font-bold text-blue-700 dark:text-blue-300 uppercase tracking-wider">Pertamax (7 Hari)</span>
                            <span class="text-[8px] font-extrabold text-blue-600 dark:text-blue-300 font-mono">{{ $persenPertamax7Hari }}%</span>
                        </div>
                        <span class="text-xs sm:text-sm font-black text-slate-900 dark:text-white font-mono mt-0.5 tabular-nums">
                            {{ number_format($totalPertamax7Hari, 1, ',', '.') }}<span class="text-[9px] font-sans font-bold text-blue-600 dark:text-blue-300"> L</span>
                        </span>
                    </div>

                    <div class="p-2 sm:p-2.5 rounded-xl bg-emerald-50/60 dark:bg-emerald-500/10 border border-emerald-200/70 dark:border-emerald-400/20 flex flex-col justify-between">
                        <div class="flex items-center justify-between">
                            <span class="text-[9px] font-bold text-emerald-700 dark:text-emerald-300 uppercase tracking-wider">Pertamina Dex (7 Hari)</span>
                            <span class="text-[8px] font-extrabold text-emerald-600 dark:text-emerald-300 font-mono">{{ $persenDex7Hari }}%</span>
                        </div>
                        <span class="text-xs sm:text-sm font-black text-slate-900 dark:text-white font-mono mt-0.5 tabular-nums">
                            {{ number_format($totalDex7Hari, 1, ',', '.') }}<span class="text-[9px] font-sans font-bold text-emerald-600 dark:text-emerald-300"> L</span>
                        </span>
                    </div>

                    <div class="p-2 sm:p-2.5 rounded-xl bg-purple-50/60 dark:bg-purple-500/10 border border-purple-200/70 dark:border-purple-400/20 flex flex-col justify-between">
                        <span class="text-[9px] font-bold text-purple-700 dark:text-purple-300 uppercase tracking-wider truncate">Puncak Pengisian</span>
                        <span class="text-xs sm:text-sm font-black text-purple-900 dark:text-purple-200 font-mono mt-0.5 truncate">
                            {{ $peakVal > 0 ? $peakDay . ' (' . number_format($peakVal, 0) . 'L)' : '-' }}
                        </span>
                    </div>
                </div>
            </div>

            {{-- ── AKTIVITAS TRANSAKSI PENGISIAN (1 Kolom di Layar Lebar) ── --}}
            <div class="xl:col-span-1 w-full min-w-0 relative overflow-hidden bg-white dark:bg-slate-900/90 border border-slate-200/80 dark:border-white/[0.08] rounded-2xl shadow-sm dark:shadow-xl dark:shadow-black/20 flex flex-col justify-between backdrop-blur-xl">
                <div>
                    {{-- Header List --}}
                    <div class="p-4 sm:p-5 border-b border-slate-100 dark:border-white/[0.06] flex items-center justify-between">
                        <div class="flex items-center gap-2.5">
                            <div class="w-9 h-9 rounded-xl bg-indigo-500/10 dark:bg-indigo-500/15 border border-indigo-500/20 text-indigo-600 dark:text-indigo-400 flex items-center justify-center shrink-0">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                            </div>
                            <div>
                                <h3 class="text-sm font-black text-slate-800 dark:text-white tracking-tight">Aktivitas Terkini</h3>
                                <p class="text-[10px] text-slate-400 dark:text-slate-500 mt-0.5">Transaksi pengisian terakhir</p>
                            </div>
                        </div>
                        <a href="{{ route('satker.riwayat.index') }}" class="text-[11px] font-bold text-cyan-600 dark:text-cyan-400 hover:underline inline-flex items-center gap-0.5">
                            Semua
                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"/></svg>
                        </a>
                    </div>

                    {{-- Activity List Items --}}
                    <div class="divide-y divide-slate-100 dark:divide-white/[0.04] overflow-y-auto max-h-[310px] custom-scrollbar">
                        @forelse($recentTransactions as $trx)
                            <div class="px-4 py-3 hover:bg-slate-50/70 dark:hover:bg-white/[0.02] transition-colors flex items-center justify-between gap-3 group">
                                <div class="flex items-center gap-3 min-w-0">
                                    <div class="w-8 h-8 rounded-lg bg-blue-500/10 dark:bg-blue-500/15 text-blue-600 dark:text-blue-400 border border-blue-500/20 flex items-center justify-center shrink-0 group-hover:scale-105 transition-transform">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17a2 2 0 11-4 0 2 2 0 014 0zM19 17a2 2 0 11-4 0 2 2 0 014 0z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16V6a1 1 0 00-1-1H4a1 1 0 00-1 1v10a1 1 0 001 1h1m8-1a1 1 0 01-1 1H9m4-1V8a1 1 0 011-1h2.586a1 1 0 01.707.293l3.414 3.414a1 1 0 01.293.707V16a1 1 0 01-1 1h-1" />
                                        </svg>
                                    </div>
                                    <div class="min-w-0">
                                        <p class="text-xs font-mono font-black text-slate-800 dark:text-slate-100 truncate tracking-wide">
                                            {{ $trx->kendaraan?->no_polisi ?? '-' }}
                                        </p>
                                        <p class="text-[10px] text-slate-400 dark:text-slate-500 truncate">
                                            {{ $trx->created_at->diffForHumans() }} • {{ $trx->kendaraan?->jenis_kendaraan ?? '-' }}
                                        </p>
                                    </div>
                                </div>
                                <div class="text-right shrink-0">
                                    <span class="font-mono font-black text-xs text-emerald-600 dark:text-emerald-400 tabular-nums bg-emerald-500/10 px-2 py-0.5 rounded-md border border-emerald-500/20">
                                        {{ number_format($trx->liter, 0, ',', '.') }} L
                                    </span>
                                </div>
                            </div>
                        @empty
                            <div class="p-8 text-center">
                                <div class="w-12 h-12 mx-auto mb-2 rounded-xl bg-slate-100 dark:bg-white/[0.04] flex items-center justify-center text-slate-400">
                                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4" />
                                    </svg>
                                </div>
                                <p class="text-xs text-slate-400 font-medium">Belum ada aktivitas transaksi pengisian.</p>
                            </div>
                        @endforelse
                    </div>
                </div>

                {{-- Footer Link --}}
                <div class="p-3 bg-slate-50/70 dark:bg-white/[0.02] border-t border-slate-100 dark:border-white/[0.06] text-center">
                    <a href="{{ route('satker.riwayat.index') }}" class="text-xs font-bold text-cyan-600 dark:text-cyan-400 hover:text-cyan-700 dark:hover:text-cyan-300 transition-colors inline-flex items-center gap-1 group/btn">
                        Lihat Riwayat Lengkap
                        <svg class="w-3.5 h-3.5 group-hover/btn:translate-x-1 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"/></svg>
                    </a>
                </div>
            </div>

        </div>
    </div>

    {{-- ═══════════════════════════════════════════════════════════════════
         APEXCHARTS SCRIPT (KEKINIAN & HIGHLY REFINED)
    ═══════════════════════════════════════════════════════════════════ --}}
    <script>
        var currentSatkerChartMode = 'area';

        function setSatkerChartMode(mode) {
            currentSatkerChartMode = mode;
            var btnArea = document.querySelector("#btnChartModeArea");
            var btnBar = document.querySelector("#btnChartModeBar");

            if (mode === 'area') {
                if (btnArea) {
                    btnArea.className = "inline-flex items-center gap-1 px-2.5 py-1 rounded-lg transition-all duration-200 text-white bg-blue-600 shadow-sm";
                }
                if (btnBar) {
                    btnBar.className = "inline-flex items-center gap-1 px-2.5 py-1 rounded-lg transition-all duration-200 text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white";
                }
            } else {
                if (btnBar) {
                    btnBar.className = "inline-flex items-center gap-1 px-2.5 py-1 rounded-lg transition-all duration-200 text-white bg-blue-600 shadow-sm";
                }
                if (btnArea) {
                    btnArea.className = "inline-flex items-center gap-1 px-2.5 py-1 rounded-lg transition-all duration-200 text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white";
                }
            }

            renderSatkerConsumptionChart();
        }

        function renderSatkerConsumptionChart() {
            var barEl = document.querySelector("#barConsumptionChart");
            if (!barEl || typeof ApexCharts === 'undefined') return;

            if (window.mySatkerBarChart) {
                try { window.mySatkerBarChart.destroy(); } catch (e) {}
                window.mySatkerBarChart = null;
                barEl.innerHTML = '';
            }

            var isDark = document.documentElement.classList.contains('dark');
            var isArea = currentSatkerChartMode === 'area';
            var pertamaxSeries = {!! json_encode(array_column($chartData, 'pertamax')) !!};
            var dexSeries = {!! json_encode(array_column($chartData, 'dex')) !!};
            var dateCategories = {!! json_encode(array_column($chartData, 'date')) !!};

            var options = {
                chart: {
                    type: isArea ? 'area' : 'bar',
                    height: 310,
                    width: '100%',
                    fontFamily: 'Inter, Outfit, sans-serif',
                    toolbar: { show: false },
                    zoom: { enabled: false },
                    background: 'transparent',
                    animations: {
                        enabled: true,
                        easing: 'easeinout',
                        speed: 550,
                        animateGradually: { enabled: true, delay: 50 }
                    },
                    dropShadow: isArea ? {
                        enabled: true,
                        top: 4,
                        left: 0,
                        blur: 6,
                        opacity: isDark ? 0.25 : 0.15,
                        color: ['#3b82f6', '#10b981']
                    } : { enabled: false }
                },
                series: [
                    { name: 'Pertamax', data: pertamaxSeries },
                    { name: 'Pertamina Dex', data: dexSeries }
                ],
                colors: ['#3b82f6', '#10b981'],
                stroke: {
                    curve: 'smooth',
                    width: isArea ? 3 : 0
                },
                fill: isArea ? {
                    type: 'gradient',
                    gradient: {
                        shade: isDark ? 'dark' : 'light',
                        type: 'vertical',
                        shadeIntensity: 0.5,
                        opacityFrom: isDark ? 0.45 : 0.35,
                        opacityTo: 0.02,
                        stops: [0, 90, 100]
                    }
                } : {
                    type: 'gradient',
                    gradient: {
                        shade: isDark ? 'dark' : 'light',
                        type: 'vertical',
                        shadeIntensity: 0.25,
                        opacityFrom: 0.95,
                        opacityTo: 0.8,
                        stops: [0, 100]
                    }
                },
                plotOptions: {
                    bar: {
                        horizontal: false,
                        columnWidth: '50%',
                        borderRadius: 8,
                        borderRadiusApplication: 'end',
                        dataLabels: { position: 'top' },
                        colors: {
                            backgroundBarColors: [isDark ? 'rgba(255,255,255,0.03)' : 'rgba(0,0,0,0.03)'],
                            backgroundBarRadius: 8,
                            backgroundBarOpacity: 1
                        }
                    }
                },
                markers: isArea ? {
                    size: 4,
                    strokeColors: isDark ? '#0f172a' : '#ffffff',
                    strokeWidth: 2,
                    hover: { size: 6 }
                } : { size: 0 },
                dataLabels: {
                    enabled: !isArea,
                    formatter: function (val) {
                        return val > 0 ? val + 'L' : '';
                    },
                    offsetY: -20,
                    style: {
                        fontSize: '10px',
                        fontFamily: 'Inter, Outfit, sans-serif',
                        fontWeight: 'bold',
                        colors: [isDark ? '#60a5fa' : '#3b82f6', isDark ? '#34d399' : '#10b981']
                    }
                },
                legend: { show: false },
                xaxis: {
                    categories: dateCategories,
                    labels: {
                        style: {
                            colors: isDark ? '#64748b' : '#94a3b8',
                            fontSize: '11px',
                            fontFamily: 'Inter, Outfit, sans-serif',
                            fontWeight: 600
                        }
                    },
                    axisBorder: { show: false },
                    axisTicks: { show: false }
                },
                yaxis: {
                    labels: {
                        style: {
                            colors: isDark ? '#64748b' : '#94a3b8',
                            fontSize: '11px',
                            fontWeight: 500
                        },
                        formatter: function (val) {
                            return val + ' L';
                        }
                    }
                },
                grid: {
                    borderColor: isDark ? 'rgba(255,255,255,0.05)' : 'rgba(0,0,0,0.05)',
                    strokeDashArray: 4,
                    xaxis: { lines: { show: false } },
                    padding: { top: 10, right: 10, bottom: 0, left: 10 }
                },
                tooltip: {
                    theme: isDark ? 'dark' : 'light',
                    shared: true,
                    intersect: false,
                    custom: function({ series, seriesIndex, dataPointIndex, w }) {
                        var pVal = series[0][dataPointIndex] || 0;
                        var dVal = series[1][dataPointIndex] || 0;
                        var totalVal = (pVal + dVal).toFixed(1);
                        var dateLabel = w.globals.labels[dataPointIndex];

                        return `
                            <div class="p-2.5 rounded-xl text-xs font-sans shadow-xl border backdrop-blur-md ${isDark ? 'bg-slate-900/95 border-slate-700/80 text-white' : 'bg-white/95 border-slate-200 text-slate-800'}">
                                <div class="font-black pb-1.5 mb-1.5 border-b ${isDark ? 'border-slate-800 text-slate-300' : 'border-slate-100 text-slate-600'} flex items-center justify-between gap-3">
                                    <span>📅 ${dateLabel}</span>
                                    <span class="font-mono font-bold ${isDark ? 'text-cyan-400' : 'text-blue-600'}">Total: ${totalVal} L</span>
                                </div>
                                <div class="space-y-1">
                                    <div class="flex items-center justify-between gap-4">
                                        <span class="inline-flex items-center gap-1.5 text-blue-500 font-bold">
                                            <span class="w-2 h-2 rounded-full bg-blue-500"></span> Pertamax:
                                        </span>
                                        <span class="font-mono font-black">${pVal} L</span>
                                    </div>
                                    <div class="flex items-center justify-between gap-4">
                                        <span class="inline-flex items-center gap-1.5 text-emerald-500 font-bold">
                                            <span class="w-2 h-2 rounded-full bg-emerald-500"></span> Pertamina Dex:
                                        </span>
                                        <span class="font-mono font-black">${dVal} L</span>
                                    </div>
                                </div>
                            </div>
                        `;
                    }
                }
            };

            window.mySatkerBarChart = new ApexCharts(barEl, options);
            window.mySatkerBarChart.render();
        }

        function destroySatkerCharts() {
            if (window.mySatkerBarChart) {
                try { window.mySatkerBarChart.destroy(); } catch (e) {}
                window.mySatkerBarChart = null;
            }
            var b = document.querySelector("#barConsumptionChart");
            if (b) b.innerHTML = '';
        }

        function initSatkerCharts() {
            destroySatkerCharts();
            renderSatkerConsumptionChart();
        }

        document.addEventListener('DOMContentLoaded', initSatkerCharts);
        document.addEventListener('turbo:load', initSatkerCharts);
        document.addEventListener('turbo:before-cache', destroySatkerCharts);
        if (document.readyState === 'complete' || document.readyState === 'interactive') {
            setTimeout(initSatkerCharts, 50);
        }

        if (!window.satkerThemeObserver) {
            window.satkerThemeObserver = new MutationObserver(function(mutations) {
                mutations.forEach(function(m) {
                    if (m.attributeName === 'class') {
                        setTimeout(initSatkerCharts, 100);
                    }
                });
            });
            window.satkerThemeObserver.observe(document.documentElement, { attributes: true, attributeFilter: ['class'] });
        }
    </script>
</x-app-layout>
