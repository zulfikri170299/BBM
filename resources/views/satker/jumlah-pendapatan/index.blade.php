<x-app-layout>
    @php
        $quarterLabels = [
            1 => 'TW I · Januari–Maret',
            2 => 'TW II · April–Juni',
            3 => 'TW III · Juli–September',
            4 => 'TW IV · Oktober–Desember',
        ];
    @endphp

    <div class="space-y-4 p-3.5 sm:space-y-6 sm:p-6 lg:p-8">
        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm dark:border-white/10 dark:bg-slate-900 sm:p-6">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h1 class="text-xl font-black text-slate-900 dark:text-white sm:text-2xl">Jumlah Pendapatan</h1>
                    <p class="mt-1 text-sm text-slate-600 dark:text-slate-400">{{ $satker->nama_satker }}</p>
                </div>
                <a href="{{ route('satker.jumlah-pendapatan.print', ['tahun' => $tahun, 'triwulan' => $triwulan]) }}"
                    target="_blank" rel="noopener"
                    class="inline-flex items-center gap-2 rounded-lg border border-rose-200 bg-rose-50 px-4 py-2.5 text-sm font-bold text-rose-700 hover:bg-rose-100 dark:border-rose-500/30 dark:bg-rose-500/10 dark:text-rose-300 dark:hover:bg-rose-500/20">
                    <svg aria-hidden="true" class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 9V3h12v6M6 18H3V9h18v9h-3M6 14h12v7H6z" />
                    </svg>
                    Cetak PDF
                </a>
            </div>

            <form x-data action="{{ route('satker.jumlah-pendapatan.index') }}" method="GET"
                class="mt-4 flex flex-wrap items-end gap-3">
                <div class="w-24 sm:w-32">
                    <label for="pendapatan-tahun" class="mb-1 block text-xs font-bold text-slate-600 dark:text-slate-400">Tahun</label>
                    <select id="pendapatan-tahun" name="tahun" @change="$el.form.requestSubmit()"
                        class="w-full rounded-lg border-slate-300 bg-white text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                        @foreach($availableYears as $year)
                            <option value="{{ $year }}" @selected($year === $tahun)>{{ $year }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="min-w-0 flex-1 sm:max-w-xs">
                    <label for="pendapatan-triwulan" class="mb-1 block text-xs font-bold text-slate-600 dark:text-slate-400">Triwulan</label>
                    <select id="pendapatan-triwulan" name="triwulan" @change="$el.form.requestSubmit()"
                        class="w-full rounded-lg border-slate-300 bg-white text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                        @foreach($quarterLabels as $value => $label)
                            <option value="{{ $value }}" @selected($value === $triwulan)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <button type="submit" class="rounded-lg bg-brand-primary px-4 py-2.5 text-sm font-bold text-white">Tampilkan</button>
            </form>
        </div>

        <div x-data="{
            timer: null,
            pending: null,
            init() {
                this.timer = setInterval(() => this.refresh(), 30000);
            },
            destroy() {
                clearInterval(this.timer);
                this.pending?.abort();
            },
            async refresh() {
                if (document.hidden || this.pending) return;

                this.pending = new AbortController();
                try {
                    const response = await fetch(@js(route('satker.jumlah-pendapatan.tabel', ['tahun' => $tahun, 'triwulan' => $triwulan])), {
                        signal: this.pending.signal,
                        cache: 'no-store',
                    });
                    if (!response.ok || !this.$el.isConnected) return;

                    const html = await response.text();
                    if (!this.$el.isConnected) return;

                    const next = new DOMParser().parseFromString(html, 'text/html').querySelector('[data-pendapatan-report]');
                    const current = this.$refs.report.firstElementChild;
                    if (!next || !current || current.isEqualNode(next)) return;

                    const scrollLeft = current.querySelector('[role=region]')?.scrollLeft ?? 0;
                    current.replaceWith(next);
                    const updatedRegion = next.querySelector('[role=region]');
                    if (updatedRegion) updatedRegion.scrollLeft = scrollLeft;
                } catch {
                    // Pertahankan tabel yang sedang ditampilkan jika pembaruan tidak berhasil.
                } finally {
                    this.pending = null;
                }
            }
        }" @visibilitychange.document="refresh()">
            <div x-ref="report">
                @include('satker.jumlah-pendapatan.tabel')
            </div>
        </div>
    </div>
</x-app-layout>
