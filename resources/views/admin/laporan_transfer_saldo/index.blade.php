<x-app-layout>
    <div class="p-4 lg:p-6 space-y-4">
        <!-- Page Header -->
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
            <div>
                <h1 class="text-xl font-bold text-slate-800 dark:text-white tracking-tight">Laporan Transfer Saldo</h1>
                <p class="mt-1 text-xs text-slate-600 dark:text-slate-400">Riwayat transfer saldo BBM kendaraan atau ke personel.</p>
            </div>
            <a href="{{ route('admin.laporan-transfer-saldo.print', request()->query()) }}" target="_blank"
                class="w-full sm:w-auto inline-flex items-center justify-center px-4 py-2 bg-rose-600 text-white rounded-xl font-semibold text-[11px] uppercase tracking-wider hover:bg-rose-700 shadow-lg shadow-rose-200 transition-all active:scale-95 gap-2">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                        d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z">
                    </path>
                </svg>
                Cetak PDF
            </a>
        </div>

        <!-- Filter Card -->
        <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-white/10 rounded-2xl shadow-sm p-4 sm:p-5 relative z-30">
            <form action="{{ route('admin.laporan-transfer-saldo.index') }}" method="GET" class="space-y-4">
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 sm:gap-4 items-end">
                    <!-- Mulai Tanggal (3 cols) -->
                    <div class="lg:col-span-3">
                        <label class="block text-[10px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-1.5 ml-0.5">Mulai Tanggal</label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400 z-10">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                </svg>
                            </div>
                            <input type="text" name="start_date" value="{{ request('start_date') }}" placeholder="Dari Tanggal"
                                style="padding-left: 2.35rem !important;"
                                class="flatpickr w-full h-10 !pl-9 pr-2.5 bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-white/10 rounded-xl text-xs font-semibold text-slate-800 dark:text-white focus:ring-2 focus:ring-rose-500/20 focus:border-rose-500 transition">
                        </div>
                    </div>

                    <!-- Sampai Tanggal (3 cols) -->
                    <div class="lg:col-span-3">
                        <label class="block text-[10px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-1.5 ml-0.5">Sampai Tanggal</label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400 z-10">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                </svg>
                            </div>
                            <input type="text" name="end_date" value="{{ request('end_date') }}" placeholder="Sampai Tanggal"
                                style="padding-left: 2.35rem !important;"
                                class="flatpickr w-full h-10 !pl-9 pr-2.5 bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-white/10 rounded-xl text-xs font-semibold text-slate-800 dark:text-white focus:ring-2 focus:ring-rose-500/20 focus:border-rose-500 transition">
                        </div>
                    </div>

                    <!-- Satker (4 cols) -->
                    <div class="lg:col-span-4">
                        <label class="block text-[10px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-1.5 ml-0.5">Satker</label>
                        <x-filter-select 
                            name="satker_id" 
                            :value="request('satker_id')" 
                            placeholder="Semua Satker" 
                            search-placeholder="Cari nama satker..." 
                            icon="building" 
                            :options="$satkers" 
                        />
                    </div>

                    <!-- Tombol Filter & Reset (2 cols) -->
                    <div class="lg:col-span-2 flex items-center gap-1.5">
                        <button type="submit"
                            class="flex-1 h-10 bg-rose-600 hover:bg-rose-700 active:scale-95 text-white rounded-xl text-xs font-bold shadow-sm shadow-rose-600/20 transition-all flex items-center justify-center gap-1.5 px-3">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z" />
                            </svg>
                            <span>Filter</span>
                        </button>
                        <a href="{{ route('admin.laporan-transfer-saldo.index') }}"
                            class="h-10 px-3 bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 active:scale-95 text-slate-600 dark:text-slate-300 rounded-xl text-xs font-bold border border-slate-200 dark:border-white/10 transition-all flex items-center justify-center gap-1"
                            title="Reset Filter">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                            </svg>
                            <span>Reset</span>
                        </a>
                    </div>
                </div>
            </form>
        </div>

        <!-- Table Card -->
        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-white/10 shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full whitespace-nowrap">
                    <thead>
                        <tr class="bg-slate-50 dark:bg-slate-800/50">
                            <th class="px-4 py-3 text-center text-[11px] font-medium tracking-wider text-slate-600 dark:text-slate-400 uppercase w-12">No</th>
                            <th class="px-4 py-3 text-left text-[11px] font-medium tracking-wider text-slate-600 dark:text-slate-400 uppercase">Waktu</th>
                            <th class="px-4 py-3 text-left text-[11px] font-medium tracking-wider text-slate-600 dark:text-slate-400 uppercase">Satker</th>
                            <th class="px-4 py-3 text-left text-[11px] font-medium tracking-wider text-slate-600 dark:text-slate-400 uppercase">Tipe Tujuan</th>
                            <th class="px-4 py-3 text-left text-[11px] font-medium tracking-wider text-slate-600 dark:text-slate-400 uppercase">Dari</th>
                            <th class="px-4 py-3 text-left text-[11px] font-medium tracking-wider text-slate-600 dark:text-slate-400 uppercase">Ke</th>
                            <th class="px-4 py-3 text-center text-[11px] font-medium tracking-wider text-slate-600 dark:text-slate-400 uppercase">BBM</th>
                            <th class="px-4 py-3 text-right text-[11px] font-medium tracking-wider text-slate-600 dark:text-slate-400 uppercase">Jumlah</th>
                            <th class="px-4 py-3 text-left text-[11px] font-medium tracking-wider text-slate-600 dark:text-slate-400 uppercase">Keterangan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 dark:divide-white/5">
                        @forelse($riwayat as $r)
                            <tr class="hover:bg-slate-50 dark:bg-slate-800/50 transition-colors">
                                <td class="px-4 py-3 text-center">
                                    <span class="text-xs font-medium text-slate-600 dark:text-slate-400">{{ $loop->iteration + ($riwayat->currentPage() - 1) * $riwayat->perPage() }}</span>
                                </td>
                                <td class="px-4 py-3">
                                    <span class="text-xs text-slate-800 dark:text-slate-200">{{ $r->created_at->setTimezone('Asia/Makassar')->format('d/m/Y H:i') }}</span>
                                </td>
                                <td class="px-4 py-3">
                                    <span class="text-xs font-medium text-slate-700 dark:text-slate-300">
                                        {{ $r->satker->nama_satker ?? '-' }}
                                    </span>
                                </td>
                                <td class="px-4 py-3">
                                    @php
                                        $nopolAsal = null;
                                        if (!$r->kendaraan_id && !empty($r->keterangan)) {
                                            if (preg_match('/dari\s+Kendaraan\s*(?:\(([^)]+)\)|([A-Za-z0-9\s-]+))/i', $r->keterangan, $matches)) {
                                                $nopolAsal = trim($matches[1] ?? $matches[2] ?? '');
                                            }
                                        }
                                    @endphp
                                    @if($r->isTransferKePersonel())
                                        <span class="px-2 py-1 bg-blue-500/20 text-blue-600 dark:text-blue-400 text-[10px] uppercase font-bold rounded-full">KE PERSONEL</span>
                                    @elseif($nopolAsal && $r->tujuan_kendaraan_id)
                                        <span class="px-2 py-1 bg-emerald-500/20 text-emerald-600 dark:text-emerald-400 text-[10px] uppercase font-bold rounded-full">ANTAR KENDARAAN</span>
                                    @elseif(!$r->kendaraan_id && $r->tujuan_kendaraan_id)
                                        <span class="px-2 py-1 bg-amber-500/20 text-amber-600 dark:text-amber-400 text-[10px] uppercase font-bold rounded-full">PUSAT -> KENDARAAN</span>
                                    @else
                                        <span class="px-2 py-1 bg-slate-500/20 text-slate-600 dark:text-slate-400 text-[10px] uppercase font-bold rounded-full">LAINNYA</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    @if($r->kendaraan)
                                        <span class="text-xs font-semibold text-slate-800 dark:text-slate-200">{{ $r->kendaraan->no_polisi }}</span>
                                    @else
                                        @if($nopolAsal)<span class="text-xs font-semibold text-slate-800 dark:text-slate-200">{{ $nopolAsal }}</span>@else<span class="text-xs text-slate-500 italic">Pusat</span>@endif
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    @if($r->isTransferKePersonel())
                                        <span class="text-xs font-semibold text-slate-800 dark:text-slate-200">{{ $r->personel?->nama ?? 'Personel dihapus' }}</span>
                                    @elseif($r->tujuanKendaraan)
                                        <span class="text-xs font-semibold text-slate-800 dark:text-slate-200">{{ $r->tujuanKendaraan->no_polisi }}</span>
                                    @else
                                        <span class="text-xs text-slate-500">-</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-center">
                                    <span class="px-2 py-1 rounded-md bg-rose-500/10 text-[11px] font-medium text-rose-600 dark:text-rose-400">
                                        {{ $r->jenis_bbm }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-right">
                                        {{ number_format($r->jumlah, 0, ',', '.') }} L
                                </td>
                                <td class="px-4 py-3">
                                    <p class="text-xs text-slate-600 dark:text-slate-400 max-w-xs truncate" title="{{ $r->keterangan }}">
                                        {{ $r->keterangan ?? '-' }}
                                    </p>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="px-6 py-12 text-center text-slate-600 dark:text-slate-400">Belum ada data transfer saldo.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            @if($riwayat->hasPages())
                <div class="bg-white dark:bg-slate-900 dark:text-white px-3 sm:px-4 py-3 border-t border-slate-200 dark:border-white/5">
                    {{ $riwayat->links() }}
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
