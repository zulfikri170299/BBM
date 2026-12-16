<x-app-layout>
    @php
        $formatLiter = fn ($liter) => rtrim(rtrim(number_format($liter, 2, ',', '.'), '0'), ',');
        $grandPendapatan = array_sum($total['pendapatan']);
        $grandPemakaian = array_sum($total['pemakaian']);
        $grandSaldo = array_sum($total['sisa']);
    @endphp

    <div class="p-3.5 sm:p-6 lg:p-8 space-y-3.5 sm:space-y-6">
        <!-- Page Header -->
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3 bg-white dark:bg-slate-900 p-3.5 sm:p-6 rounded-2xl border border-slate-200 dark:border-white/10 shadow-sm">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 sm:w-12 sm:h-12 rounded-xl bg-brand-primary/10 text-brand-primary dark:bg-white/10 dark:text-white flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5 sm:w-6 sm:h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                    </svg>
                </div>
                <div>
                    <div class="flex items-center gap-2">
                        <h1 class="text-base sm:text-2xl font-black text-slate-800 dark:text-white tracking-tight">Laporan Tahunan</h1>
                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider bg-brand-primary/10 text-brand-primary dark:bg-white/10 dark:text-white">
                            Tahun {{ $year }}
                        </span>
                    </div>
                    <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">
                        Rekapitulasi total pendapatan, pemakaian, dan sisa saldo seluruh Satker.
                    </p>
                </div>
            </div>

            <!-- Action Button -->
            <div class="w-full sm:w-auto">
                <a href="{{ route('admin.laporan-tahunan.print', ['year' => $year]) }}" target="_blank"
                    class="w-full sm:w-auto inline-flex items-center justify-center px-4 py-2 sm:py-2.5 bg-rose-600 hover:bg-rose-700 active:scale-95 text-white rounded-xl font-bold text-xs sm:text-sm shadow-md shadow-rose-600/20 transition-all duration-200 gap-1.5">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                    </svg>
                    <span>Cetak PDF</span>
                </a>
            </div>
        </div>

        <!-- Filter Card (Ditempatkan di Atas KPI Cards, 1 Baris Rapi di Mobile) -->
        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-white/10 shadow-sm p-3 sm:p-4 relative z-30">
            @php
                $yearOptions = [];
                foreach($availableYears as $y) {
                    $yearOptions[$y] = 'Tahun ' . $y;
                }
            @endphp
            <form action="{{ route('admin.laporan-tahunan.index') }}" method="GET" class="flex items-end gap-2 sm:gap-3">
                <div class="flex-1 min-w-0">
                    <label class="block text-[10px] sm:text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1">Tahun Laporan</label>
                    <x-filter-select 
                        name="year" 
                        :value="$year" 
                        placeholder="Pilih Tahun" 
                        icon="calendar" 
                        :searchable="false" 
                        :auto-submit="true" 
                        :options="$yearOptions" 
                    />
                </div>

                <div class="shrink-0">
                    <a href="{{ route('admin.laporan-tahunan.index') }}"
                        class="h-10 px-3 bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-600 dark:text-slate-300 rounded-xl font-bold text-xs transition flex items-center justify-center gap-1 border border-slate-200 dark:border-white/10"
                        title="Reset Filter">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                        </svg>
                        <span class="hidden sm:inline">Reset</span>
                    </a>
                </div>
            </form>
        </div>

        <!-- KPI Summary Cards (Compact 3 Kolom di Mobile, Tidak Menghabiskan Layar) -->
        <div class="grid grid-cols-3 gap-2 sm:gap-4">
            <!-- Card 1: Total Pendapatan -->
            <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-white/10 p-2.5 sm:p-5 shadow-sm relative overflow-hidden group hover:border-emerald-500/40 transition-all flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between">
                        <span class="text-[10px] sm:text-xs font-bold text-emerald-600 dark:text-emerald-400 uppercase tracking-wider truncate">Pendapatan</span>
                        <div class="hidden sm:flex w-8 h-8 rounded-xl bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 items-center justify-center">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 14l-7 7m0 0l-7-7m7 7V3" />
                            </svg>
                        </div>
                    </div>
                    <div class="mt-1.5 sm:mt-3 flex items-baseline gap-1">
                        <span class="text-sm sm:text-3xl font-black text-slate-900 dark:text-white tabular-nums">
                            {{ $formatLiter($grandPendapatan) }}
                        </span>
                        <span class="text-[10px] sm:text-xs font-bold text-slate-400">L</span>
                    </div>
                </div>

                <!-- Sub details di mobile -->
                <div class="mt-2 text-[9px] text-slate-400 sm:hidden flex flex-col gap-0.5 border-t border-slate-100 dark:border-white/5 pt-1.5">
                    @foreach($allBbmTypes as $jenis)
                        <span>{{ $jenis }}: {{ $formatLiter($total['pendapatan'][$jenis]) }} L</span>
                    @endforeach
                </div>

                <!-- Pills di Desktop -->
                <div class="hidden sm:flex mt-3.5 pt-3 border-t border-slate-100 dark:border-white/5 flex-wrap gap-1.5">
                    @foreach($allBbmTypes as $jenis)
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-lg text-[11px] font-semibold bg-emerald-500/10 text-emerald-700 dark:text-emerald-300 border border-emerald-500/20">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                            {{ $jenis }}: {{ $formatLiter($total['pendapatan'][$jenis]) }} L
                        </span>
                    @endforeach
                </div>
            </div>

            <!-- Card 2: Total Pemakaian -->
            <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-white/10 p-2.5 sm:p-5 shadow-sm relative overflow-hidden group hover:border-blue-500/40 transition-all flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between">
                        <span class="text-[10px] sm:text-xs font-bold text-blue-600 dark:text-blue-400 uppercase tracking-wider truncate">Pemakaian</span>
                        <div class="hidden sm:flex w-8 h-8 rounded-xl bg-blue-500/10 text-blue-600 dark:text-blue-400 items-center justify-center">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
                            </svg>
                        </div>
                    </div>
                    <div class="mt-1.5 sm:mt-3 flex items-baseline gap-1">
                        <span class="text-sm sm:text-3xl font-black text-slate-900 dark:text-white tabular-nums">
                            {{ $formatLiter($grandPemakaian) }}
                        </span>
                        <span class="text-[10px] sm:text-xs font-bold text-slate-400">L</span>
                    </div>
                </div>

                <!-- Sub details di mobile -->
                <div class="mt-2 text-[9px] text-slate-400 sm:hidden flex flex-col gap-0.5 border-t border-slate-100 dark:border-white/5 pt-1.5">
                    @foreach($allBbmTypes as $jenis)
                        <span>{{ $jenis }}: {{ $formatLiter($total['pemakaian'][$jenis]) }} L</span>
                    @endforeach
                </div>

                <!-- Pills di Desktop -->
                <div class="hidden sm:flex mt-3.5 pt-3 border-t border-slate-100 dark:border-white/5 flex-wrap gap-1.5">
                    @foreach($allBbmTypes as $jenis)
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-lg text-[11px] font-semibold bg-blue-500/10 text-blue-700 dark:text-blue-300 border border-blue-500/20">
                        <span class="w-1.5 h-1.5 rounded-full bg-blue-500"></span>
                            {{ $jenis }}: {{ $formatLiter($total['pemakaian'][$jenis]) }} L
                        </span>
                    @endforeach
                </div>
            </div>

            <!-- Card 3: Sisa Saldo Periode -->
            <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-white/10 p-2.5 sm:p-5 shadow-sm relative overflow-hidden group hover:border-purple-500/40 transition-all flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between">
                        <span class="text-[10px] sm:text-xs font-bold text-purple-600 dark:text-purple-400 uppercase tracking-wider">Sisa Saldo Periode</span>
                        <div class="hidden sm:flex w-8 h-8 rounded-xl {{ $grandSaldo < 0 ? 'bg-rose-500/10 text-rose-600 dark:text-rose-400' : 'bg-purple-500/10 text-purple-600 dark:text-purple-400' }} items-center justify-center">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M3 6l3 1m0 0l-3 9a5.002 5.002 0 006.001 0M6 7l3 9M6 7l6-2m6 2l3-1m-3 1l-3 9a5.002 5.002 0 006.001 0M18 7l3 9m-3-9l-6-2" />
                            </svg>
                        </div>
                    </div>
                    <div class="mt-1.5 sm:mt-3 flex items-baseline gap-1">
                        <span class="text-sm sm:text-3xl font-black tabular-nums {{ $grandSaldo < 0 ? 'text-rose-600 dark:text-rose-400' : 'text-emerald-600 dark:text-emerald-400' }}">
                            {{ $formatLiter($grandSaldo) }}
                        </span>
                        <span class="text-[10px] sm:text-xs font-bold text-slate-400">L</span>
                    </div>
                </div>

                <!-- Sub details di mobile -->
                <div class="mt-2 text-[9px] text-slate-400 sm:hidden flex flex-col gap-0.5 border-t border-slate-100 dark:border-white/5 pt-1.5">
                    @foreach($allBbmTypes as $jenis)
                        <span>{{ $jenis }}: {{ $formatLiter($total['sisa'][$jenis]) }} L</span>
                    @endforeach
                </div>

                <!-- Pills di Desktop -->
                <div class="hidden sm:flex mt-3.5 pt-3 border-t border-slate-100 dark:border-white/5 flex-wrap gap-1.5">
                    @foreach($allBbmTypes as $jenis)
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-lg text-[11px] font-semibold {{ $total['sisa'][$jenis] < 0 ? 'bg-rose-500/10 text-rose-700 dark:text-rose-300 border-rose-500/20' : 'bg-emerald-500/10 text-emerald-700 dark:text-emerald-300 border-emerald-500/20' }} border">
                        <span class="w-1.5 h-1.5 rounded-full {{ $total['sisa'][$jenis] < 0 ? 'bg-rose-500' : 'bg-emerald-500' }}"></span>
                            {{ $jenis }}: {{ $formatLiter($total['sisa'][$jenis]) }} L
                        </span>
                    @endforeach
                </div>
            </div>
        </div>

        <!-- Table Card -->
        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-white/10 shadow-sm overflow-hidden">
            <!-- Table Header Bar -->
            <div class="px-3.5 py-3 sm:px-5 sm:py-4 border-b border-slate-200 dark:border-white/10 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-2.5 sm:gap-3">
                <div class="flex items-center gap-2.5 sm:gap-3 min-w-0 w-full sm:w-auto">
                    <div class="w-8 h-8 sm:w-9 sm:h-9 rounded-xl bg-brand-primary/10 text-brand-primary dark:bg-white/10 dark:text-white flex items-center justify-center shrink-0">
                        <svg class="w-4 h-4 sm:w-5 sm:h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M3 10h18M3 14h18m-9-4v8m-7 4h14a2 2 0 002-2V6a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                        </svg>
                    </div>
                    <div class="min-w-0 flex-1">
                        <h2 class="text-xs sm:text-base font-black text-slate-800 dark:text-white tracking-tight leading-snug">
                            Rekapan BBM: <span class="text-brand-primary dark:text-blue-400">Tahun {{ $year }}</span>
                        </h2>
                        <p class="text-[11px] sm:text-xs text-slate-500 dark:text-slate-400 mt-0.5 hidden sm:block">
                            Menampilkan rekapitulasi data seluruh Satker ({{ count($satkers) }} Satker).
                        </p>
                    </div>
                </div>

                <div class="flex items-center gap-2 self-start sm:self-auto">
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] sm:text-xs font-bold bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-white/10">
                        <span class="w-1.5 h-1.5 rounded-full bg-brand-primary"></span>
                        Total Satker: {{ count($satkers) }}
                    </span>
                </div>
            </div>

            <!-- Table Responsive Wrapper -->
            <div class="overflow-x-auto">
                <table class="min-w-full text-left text-xs border-collapse">
                    <thead>
                        <!-- Header Level 1: Category Groups -->
                        <tr class="border-b border-slate-200 dark:border-white/10">
                            <th rowspan="2"
                                class="px-3 py-3.5 text-center bg-slate-50/80 dark:bg-slate-800/50 text-slate-600 dark:text-slate-300 font-black uppercase tracking-wider text-[11px] w-12 align-middle border-r border-slate-200 dark:border-white/10">
                                NO
                            </th>
                            <th rowspan="2"
                                class="px-5 py-3.5 bg-slate-50/80 dark:bg-slate-800/50 text-slate-600 dark:text-slate-300 font-black uppercase tracking-wider text-[11px] align-middle border-r border-slate-200 dark:border-white/10">
                                SATKER
                            </th>
                            <th colspan="{{ count($allBbmTypes) }}"
                                class="px-4 py-2.5 text-center font-black uppercase tracking-wider text-[11px] bg-emerald-500/10 text-emerald-700 dark:text-emerald-400 border-r border-slate-200 dark:border-white/10">
                                <span class="inline-flex items-center gap-1.5">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 14l-7 7m0 0l-7-7m7 7V3" />
                                    </svg>
                                    JUMLAH PENDAPATAN (L)
                                </span>
                            </th>
                            <th colspan="{{ count($allBbmTypes) }}"
                                class="px-4 py-2.5 text-center font-black uppercase tracking-wider text-[11px] bg-blue-500/10 text-blue-700 dark:text-blue-400 border-r border-slate-200 dark:border-white/10">
                                <span class="inline-flex items-center gap-1.5">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
                                    </svg>
                                    PEMAKAIAN (L)
                                </span>
                            </th>
                            <th colspan="{{ count($allBbmTypes) }}"
                                class="px-4 py-2.5 text-center font-black uppercase tracking-wider text-[11px] bg-purple-500/10 text-purple-700 dark:text-purple-400">
                                <span class="inline-flex items-center gap-1.5">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 6l3 1m0 0l-3 9a5.002 5.002 0 006.001 0M6 7l3 9M6 7l6-2m6 2l3-1m-3 1l-3 9a5.002 5.002 0 006.001 0M18 7l3 9m-3-9l-6-2" />
                                    </svg>
                                    SISA SALDO PERIODE (L)
                                </span>
                            </th>
                        </tr>
                        <!-- Header Level 2: BBM Types -->
                        <tr class="border-b border-slate-200 dark:border-white/10 bg-slate-50/50 dark:bg-slate-800/30">
                            @foreach($total as $volumes)
                                @foreach($allBbmTypes as $jenis)
                                    <th class="px-4 py-2.5 text-center text-[10px] font-black uppercase tracking-wider text-slate-500 dark:text-slate-400 border-r border-slate-200 dark:border-white/10 whitespace-nowrap">
                                        {{ $jenis }}
                                    </th>
                                @endforeach
                            @endforeach
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-white/5 bg-white dark:bg-slate-900">
                        @forelse($satkers as $satker)
                            <tr class="hover:bg-slate-50/50 dark:hover:bg-white/[0.02] transition-colors">
                                <!-- No -->
                                <td class="px-3 py-3.5 whitespace-nowrap text-center font-mono font-bold text-slate-500 dark:text-slate-400 border-r border-slate-200 dark:border-white/10">
                                    {{ $loop->iteration }}
                                </td>

                                <!-- Satker Column with Avatar -->
                                <td class="px-5 py-3.5 whitespace-nowrap border-r border-slate-200 dark:border-white/10">
                                    <div class="flex items-center gap-3">
                                        <div class="w-8 h-8 rounded-xl bg-brand-primary/10 text-brand-primary dark:bg-white/10 dark:text-white flex items-center justify-center font-black text-xs shrink-0">
                                            {{ substr(trim($satker->nama_satker), 0, 2) }}
                                        </div>
                                        <div>
                                            <div class="font-bold text-slate-800 dark:text-white text-xs sm:text-sm">
                                                {{ strtoupper($satker->nama_satker) }}
                                            </div>
                                        </div>
                                    </div>
                                </td>

                                @foreach([$pendapatan, $pemakaian] as $volumes)
                                    @foreach($allBbmTypes as $jenis)
                                        <td class="px-4 py-3.5 whitespace-nowrap text-center border-r border-slate-200 dark:border-white/10">
                                            <span class="font-mono font-bold text-sm text-slate-800 dark:text-slate-200 tabular-nums">
                                                {{ $formatLiter($volumes[$satker->id][$jenis] ?? 0) }}
                                            </span>
                                            <span class="text-[10px] font-medium text-slate-400 ml-0.5">L</span>
                                        </td>
                                    @endforeach
                                @endforeach
                                @foreach($allBbmTypes as $jenis)
                                    <td class="px-4 py-3.5 whitespace-nowrap text-center font-mono font-bold text-sm text-purple-700 dark:text-purple-300 tabular-nums border-r border-slate-200 dark:border-white/10">
                                        {{ $formatLiter($sisaBbm[$satker->id][$jenis] ?? 0) }} L
                                    </td>
                                @endforeach
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ 2 + 3 * count($allBbmTypes) }}" class="px-6 py-12 text-center">
                                    <div class="flex flex-col items-center justify-center">
                                        <div class="w-12 h-12 bg-slate-100 dark:bg-slate-800 text-slate-400 rounded-2xl flex items-center justify-center mb-3">
                                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                            </svg>
                                        </div>
                                        <p class="text-sm font-bold text-slate-600 dark:text-slate-400">Tidak ada data rekapitulasi untuk tahun ini</p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    <!-- Table Footer: TOTAL -->
                    @if(count($satkers) > 0)
                        <tfoot class="bg-slate-50/90 dark:bg-slate-800/80 border-t-2 border-slate-300 dark:border-white/20 font-black">
                            <tr>
                                <td colspan="2" class="px-5 py-4 whitespace-nowrap text-center text-xs font-black uppercase tracking-wider text-slate-800 dark:text-white border-r border-slate-200 dark:border-white/10">
                                    TOTAL REKAPITULASI
                                </td>
                                @foreach($total as $volumes)
                                    @foreach($allBbmTypes as $jenis)
                                        <td class="px-4 py-4 whitespace-nowrap text-center text-sm font-black font-mono tabular-nums border-r border-slate-200 dark:border-white/10">
                                            {{ $formatLiter($volumes[$jenis]) }} L
                                        </td>
                                    @endforeach
                                @endforeach
                            </tr>
                        </tfoot>
                    @endif
                </table>
            </div>

            <!-- Table Note Footer -->
            <div class="px-5 py-3.5 bg-slate-50/50 dark:bg-slate-800/30 border-t border-slate-200 dark:border-white/10 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-2 text-xs text-slate-500 dark:text-slate-400">
                <div class="flex items-center gap-2">
                    <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <span><strong>Keterangan:</strong> Pendapatan mencakup top-up otomatis (Rendis), impor, top-up manual, dan transfer masuk kendaraan maupun personel. Pemakaian mencakup pengisian, pengambilan BON, potong saldo, dan transfer keluar. Sisa saldo dihitung dari pendapatan dikurangi pemakaian pada periode yang sama.</span>
                </div>
                <div class="text-[11px] font-semibold text-slate-400">
                    Tahun Anggaran: {{ $year }}
                </div>
            </div>
        </div>
    </div>
</x-app-layout>

