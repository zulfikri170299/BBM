@php
    $fuelSeries = [
        'pertamax' => ['label' => 'Pertamax', 'short' => 'Ptx', 'color' => 'var(--pimpinan-pertamax)'],
        'dex' => ['label' => 'Pertamina Dex', 'short' => 'Dex', 'color' => 'var(--pimpinan-dex)'],
        'other' => ['label' => 'Lainnya', 'short' => 'Lain', 'color' => 'var(--pimpinan-other)'],
    ];
    $seriesFor = fn ($rows) => $rows->contains(fn ($row) => $row['other'] != 0)
        ? $fuelSeries
        : array_intersect_key($fuelSeries, ['pertamax' => true, 'dex' => true]);
    $fuelColumns = fn ($rows) => array_map(fn ($series) => $series['label'], $seriesFor($rows));
    $format = fn ($value) => rtrim(rtrim(number_format((float) $value, 2, ',', '.'), '0'), ',');
    $fuelSummary = fn ($valueFor) => collect($fuelSeries)->map(fn ($series, $key) => [
        'name' => $series['label'],
        'value' => $valueFor($key),
    ])->reject(fn ($item, $key) => $key === 'other' && $item['value'] == 0);
    $tankByFuel = $tank->pluck('value', 'name');
    $tankVolumes = ['pertamax' => $tankByFuel->get('Pertamax', 0), 'dex' => $tankByFuel->get('Pertamina Dex', 0)];
    $wheelTotal = $wheels->sum('value');
    $reportPeriod = $calendar[$selectedMonth] . ' ' . $year;
    $metrics = [
        'tangki' => [
            'title' => 'Sisa BBM di Tangki', 'unit' => 'L', 'rows' => $tank,
            'summary' => $fuelSummary(fn ($key) => $tankVolumes[$key] ?? 0),
            'note' => $sync ? 'Sinkronisasi terakhir ' . $sync->created_at->translatedFormat('d F Y, H:i') . ' WITA' : 'Belum ada sinkronisasi tangki',
            'mobileNote' => $sync ? 'Sinkron ' . $sync->created_at->translatedFormat('d M Y') : 'Belum disinkronkan',
            'columns' => ['initial' => 'Stok awal', 'used' => 'Pemakaian', 'value' => 'Sisa'],
        ],
        'satker' => [
            'title' => 'Sisa BBM Satker', 'unit' => 'L', 'rows' => $balances,
            'summary' => $fuelSummary(fn ($key) => $balances->sum($key)),
            'note' => 'Saldo kendaraan terdaftar di ' . $balances->count() . ' satker',
            'mobileNote' => $balances->count() . ' satker terdaftar',
            'columns' => [...$fuelColumns($balances), 'value' => 'Total'],
            'axis' => 'Satker menurut nama',
        ],
        'pendapatan' => [
            'title' => 'Pendapatan BBM Bulanan', 'unit' => 'L', 'rows' => $receiptChart,
            'note' => 'Semua Satker · ' . $reportPeriod,
            'columns' => [...$fuelColumns($receiptChart), 'value' => 'Total'],
            'axis' => 'Satker',
            'icon' => 'M12 3v12m-4-4 4 4 4-4M4 15v5h16v-5',
        ],
        'pemakaian' => [
            'title' => 'Pemakaian BBM Bulanan', 'unit' => 'L', 'rows' => $usageBySatker,
            'note' => 'Semua Satker · ' . $reportPeriod,
            'columns' => [...$fuelColumns($usageBySatker), 'regular' => 'Reguler', 'bon' => 'Bon', 'value' => 'Total'],
            'axis' => 'Satker',
            'icon' => 'M4 4v16h16M8 14l4-4 3 3 5-6m-4 0h4v4',
        ],
        'bon' => [
            'title' => 'Bon Satker', 'unit' => 'L', 'rows' => $bondRows,
            'summary' => $fuelSummary(fn ($key) => $bondRows->sum($key)),
            'note' => 'Volume bon belum dibayar · ' . $year,
            'mobileNote' => 'Belum dibayar · ' . $year,
            'columns' => [...$fuelColumns($bondRows), 'value' => 'Total'],
            'axis' => 'Satker menurut nama',
        ],
        'kendaraan' => [
            'title' => 'Jumlah Kendaraan', 'unit' => 'unit',
            'rows' => $wheels->map(fn ($row) => [...$row, 'share' => $wheelTotal > 0 ? $row['value'] / $wheelTotal * 100 : 0]),
            'summary' => $wheels->keyBy('key')
                ->reject(fn ($row) => $row['key'] === 'roda-lain' && $row['value'] == 0)
                ->map(fn ($row) => [
                    ...$row,
                    'short' => match ($row['key']) {
                        'r2', 'r4', 'r6' => strtoupper($row['key']),
                        'roda-lain' => 'Lainnya',
                        default => $row['name'],
                    },
                ]),
            'note' => 'Kendaraan terdaftar dan unit non kendaraan',
            'columns' => [...$fuelColumns($wheels), 'value' => 'Jumlah unit', 'share' => 'Persentase'],
            'axis' => 'Tipe roda',
        ],
    ];
    $monthlyCards = ['pendapatan', 'pemakaian'];
    $satkerDetails = [
        'satker' => ['items' => $vehiclesWithBalance, 'plate' => 'no_polisi', 'volume' => 'saldo', 'heading' => 'Saldo'],
        'bon' => ['items' => $unpaidBondsBySatker, 'plate' => 'nopol', 'volume' => 'jumlah_bon', 'heading' => 'Volume Bon'],
    ];
@endphp
<!DOCTYPE html>
<html lang="id" class="pimpinan-page dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, interactive-widget=resizes-content">
    <meta name="color-scheme" content="dark light">
    <meta name="turbo-visit-control" content="reload">
    <title>Dashboard Pimpinan | SIM BBM</title>
    <link rel="icon" href="{{ asset('rolog.png') }}">
    <script>
        try {
            if (localStorage.getItem('bbm-pimpinan-theme') === 'light') {
                document.documentElement.classList.remove('dark');
            }
        } catch {
            // The default theme remains available when browser storage is blocked.
        }

        const navigation = performance.getEntriesByType('navigation')[0];
        const isReload = navigation ? navigation.type === 'reload' : performance.navigation?.type === 1;

        if (isReload) {
            const previousRestoration = history.scrollRestoration;
            history.scrollRestoration = 'manual';

            if (location.hash === '#pemakaian-bulanan') {
                history.replaceState(history.state, '', location.pathname + location.search);
            }

            window.addEventListener('pageshow', () => {
                requestAnimationFrame(() => {
                    window.scrollTo(0, 0);
                    history.scrollRestoration = previousRestoration;
                });
            }, { once: true });
        }
    </script>
    @vite(['resources/css/layout.css', 'resources/js/guest.js'])
</head>
<body class="bbm-screen min-h-screen bg-slate-100 font-sans text-slate-900 antialiased dark:bg-[#0a1220] dark:text-slate-100"
    x-data="{ metric: '', title: '', mode: 'grafik', detailSatker: null, detailSatkerName: '', open(id, title) {
        this.metric = id;
        this.title = title;
        this.mode = 'grafik';
        this.$refs.metricDialog.showModal();
    }, openSatkerDetail(id, name) {
        this.detailSatker = id;
        this.detailSatkerName = name;
        this.$refs.satkerDetailDialog.showModal();
        this.$refs.satkerDetailScroll.scrollTop = 0;
    } }">
    <header class="border-b border-slate-200 dark:border-slate-800 bg-white dark:bg-[#0e192a]">
        <div class="mx-auto flex max-w-[120rem] items-center justify-between gap-2 px-3 py-3 sm:px-5 xl:px-6">
            <div class="flex min-w-0 items-center gap-2.5">
                <img src="{{ asset('rolog.png') }}" alt="" class="h-9 w-9 shrink-0 object-contain">
                <div class="min-w-0">
                    <p class="text-sm font-bold">SIM BBM</p>
                    <p class="text-xs text-slate-600 dark:text-slate-400">Biro Logistik Polda NTB</p>
                </div>
            </div>
            <div class="flex shrink-0 items-center gap-2 sm:gap-3">
                <span class="hidden max-w-48 truncate text-sm text-slate-700 dark:text-slate-300 sm:inline">{{ auth()->user()->name }}</span>
                <button type="button" x-data="{ light: !document.documentElement.classList.contains('dark') }"
                    @click="light = !light; document.documentElement.classList.toggle('dark', !light);
                        try { localStorage.setItem('bbm-pimpinan-theme', light ? 'light' : 'dark'); } catch {}"
                    :aria-label="light ? 'Aktifkan mode gelap' : 'Aktifkan mode terang'"
                    :title="light ? 'Aktifkan mode gelap' : 'Aktifkan mode terang'" aria-label="Aktifkan mode terang"
                    class="inline-flex min-h-11 min-w-11 items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-2.5 text-xs font-semibold text-slate-700 hover:bg-slate-100 focus-visible:ring-2 focus-visible:ring-sky-500 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100 dark:hover:bg-slate-700">
                    <svg x-show="!light" class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true">
                        <circle cx="12" cy="12" r="4" /><path d="M12 2v2m0 16v2M2 12h2m16 0h2M5 5l1.5 1.5m11 11L19 19M5 19l1.5-1.5m11-11L19 5" />
                    </svg>
                    <svg x-show="light" x-cloak class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round" aria-hidden="true">
                        <path d="M20.5 14.4A8.5 8.5 0 0 1 9.6 3.5a8.5 8.5 0 1 0 10.9 10.9Z" />
                    </svg>
                    <span class="hidden sm:inline" x-text="light ? 'Gelap' : 'Terang'">Terang</span>
                </button>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="min-h-11 rounded-lg bg-red-700 px-3 text-xs font-semibold text-white hover:bg-red-800 focus-visible:ring-2 focus-visible:ring-red-300">Keluar</button>
                </form>
            </div>
        </div>
    </header>

    <main class="mx-auto max-w-[120rem] px-3 py-4 sm:px-5 sm:py-7 xl:px-6">
        <div class="mb-4 flex items-center justify-between gap-2 rounded-2xl border border-sky-400/20 bg-[radial-gradient(ellipse_at_top_left,_#dbeafe,_#ffffff_75%)] p-3 shadow-lg shadow-black/10 sm:mb-6 sm:gap-3 sm:p-6 dark:bg-[radial-gradient(ellipse_at_top_left,_#1c3c59,_#101c2f_70%)]">
            <h1 class="whitespace-nowrap text-sm font-bold tracking-tight min-[375px]:text-base sm:text-3xl">Dashboard Pimpinan</h1>
            <form method="GET" action="{{ route('pimpinan.dashboard') }}" class="flex shrink-0 items-center gap-1.5 sm:gap-2">
                <input type="hidden" name="bulan" value="{{ $selectedMonth }}">
                <label for="tahun" class="sr-only text-xs text-slate-700 md:not-sr-only dark:text-slate-300">Tahun laporan</label>
                <div class="w-[4.25rem] sm:w-28">
                    <x-filter-select id="tahun" name="tahun" :value="$year" :options="range($currentYear, 2020)"
                        placeholder="Tahun laporan" icon="calendar" :searchable="false" :clearable="false" :compact-trigger="true" />
                </div>
                <button type="submit" class="h-11 rounded-xl bg-sky-400/15 px-2 text-[11px] font-bold text-sky-900 hover:bg-sky-400/25 focus-visible:ring-2 focus-visible:ring-sky-400 sm:px-3 sm:text-xs dark:text-sky-100">Terapkan</button>
            </form>
        </div>

        <div class="mb-3 grid grid-cols-2 gap-2 sm:mb-5 sm:gap-4 lg:grid-cols-4">
            @foreach (\Illuminate\Support\Arr::except($metrics, $monthlyCards) as $id => $card)
                <button type="button" data-metric="{{ $id }}" @click="open(@js($id), @js($card['title']))" aria-haspopup="dialog"
                    class="pimpinan-card group flex min-w-0 flex-col rounded-xl border p-2.5 text-left shadow-lg shadow-black/10 transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-sky-400 sm:rounded-2xl sm:p-4">
                    <span class="mb-1.5 flex w-full items-center justify-between gap-1 sm:mb-2 sm:gap-2">
                        <span class="text-xs font-semibold leading-snug text-slate-800 sm:text-sm dark:text-slate-200">{{ $card['title'] }}</span>
                        <svg class="pimpinan-card-arrow size-3.5 shrink-0 sm:size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <path d="M7 17 17 7M7 7h10v10" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                    </span>
                    @if ($id !== 'tangki' || $sync)
                        <x-pimpinan-summary-donut :items="$card['summary']" :unit="$card['unit']" :compact="true"
                            :inline-legend="$id === 'kendaraan'" />
                    @else
                        <span class="text-2xl font-bold text-slate-950 dark:text-white sm:text-3xl">&mdash;</span>
                    @endif
                    @isset($card['mobileNote'])
                        <span class="pt-2 text-[10px] leading-snug text-slate-600 sm:hidden dark:text-slate-400">{{ $card['mobileNote'] }}</span>
                    @endisset
                    <span class="mt-auto hidden pt-2.5 text-xs leading-relaxed text-slate-600 sm:block dark:text-slate-400">
                        {{ $id === 'tangki' && $sync ? 'Sinkronisasi ' . $sync->created_at->translatedFormat('d M Y, H:i') . ' WITA' : $card['note'] }}
                    </span>
                </button>
            @endforeach
        </div>

        <div id="pemakaian-bulanan">
            <form method="GET" action="{{ route('pimpinan.dashboard') }}#pemakaian-bulanan"
                class="mb-3 flex min-w-0 flex-wrap items-center gap-2 rounded-xl border border-slate-300 dark:border-slate-700/70 bg-white dark:bg-[#101d2f] p-3 sm:mb-4">
                <input type="hidden" name="tahun" value="{{ $year }}">
                <label for="bulan" class="text-xs font-semibold text-slate-700 dark:text-slate-300">Bulan laporan</label>
                <div class="min-w-0 flex-1 basis-28 sm:w-52 sm:flex-none sm:basis-auto">
                    <x-filter-select id="bulan" name="bulan" :value="$selectedMonth" :options="$calendar"
                        placeholder="Bulan laporan" icon="calendar" :searchable="false" :clearable="false" />
                </div>
                <button class="h-11 shrink-0 rounded-xl bg-sky-400/15 px-4 text-xs font-bold text-sky-900 dark:text-sky-100 hover:bg-sky-400/25 focus-visible:ring-2 focus-visible:ring-sky-400">Terapkan</button>
            </form>
            <div class="grid gap-3 lg:grid-cols-2 lg:gap-4">
                @foreach ($monthlyCards as $id)
                    @php
                        $card = $metrics[$id];
                        $totals = $id === 'pendapatan'
                            ? ['value' => 'Total BBM', ...$fuelColumns($card['rows'])]
                            : ['value' => 'Total BBM', 'pertamax' => 'Pertamax', 'dex' => 'Pertamina Dex', 'bon' => 'Bon'];
                    @endphp
                    <section data-metric="{{ $id }}" aria-labelledby="{{ $id }}-title"
                        class="pimpinan-card flex min-w-0 flex-col rounded-2xl border p-3 shadow-lg shadow-black/10 transition-colors sm:p-4">
                        <button type="button" @click="open(@js($id), @js($card['title']))" aria-haspopup="dialog"
                            class="group mb-3 flex min-w-0 flex-wrap items-center justify-between gap-2 rounded-lg text-left focus-visible:ring-2 focus-visible:ring-sky-400">
                            <span class="flex min-w-0 items-center gap-2.5">
                                <span class="pimpinan-card-icon grid size-9 shrink-0 place-items-center rounded-lg">
                                    <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="{{ $card['icon'] }}" />
                                    </svg>
                                </span>
                                <span>
                                    <span id="{{ $id }}-title" class="block text-base font-bold sm:text-lg">{{ $card['title'] }}</span>
                                    <span class="block text-xs text-slate-600 dark:text-slate-400">{{ $card['note'] }}</span>
                                </span>
                            </span>
                            <span class="pimpinan-card-link rounded-lg px-2.5 py-2 text-xs font-semibold transition-colors">
                                Grafik &amp; rincian <span aria-hidden="true">&rarr;</span>
                            </span>
                        </button>
                        @if ($card['rows']->isNotEmpty())
                            <x-pimpinan-line-chart :rows="$card['rows']" :label="$card['title']" :unit="$card['unit']"
                                :series="$seriesFor($card['rows'])" :axis="$card['axis']" :vertical-labels="true" />
                        @endif
                        <dl @class(['mt-auto grid gap-2 pt-3', 'grid-cols-2 sm:grid-cols-4' => $id === 'pemakaian', 'grid-cols-3' => $id === 'pendapatan'])>
                            @foreach ($totals as $key => $name)
                                <div data-total="{{ $key }}" class="pimpinan-card-total min-w-0 rounded-xl border p-2">
                                    <dt class="text-xs">{{ $name }}</dt>
                                    <dd class="mt-1 break-words text-base font-bold tabular-nums">{{ $format($card['rows']->sum($key)) }} <span class="text-xs font-medium text-slate-600 dark:text-slate-400">L</span></dd>
                                </div>
                            @endforeach
                        </dl>
                    </section>
                @endforeach
            </div>
        </div>
    </main>

    <dialog x-ref="metricDialog" @click.self="$el.close()" aria-labelledby="metric-title"
        class="fixed inset-0 m-auto w-[calc(100%-1.5rem)] max-w-3xl overflow-hidden rounded-2xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-[#101d2f] p-0 text-slate-900 dark:text-slate-100 shadow-2xl backdrop:bg-slate-950/75">
        <div class="flex max-h-[calc(var(--bbm-viewport-height)-1.5rem)] flex-col">
            <div class="shrink-0 border-b border-slate-300 dark:border-slate-700 px-3 py-2 sm:px-6 sm:py-4">
                <div class="flex items-center justify-between gap-3">
                    <h2 id="metric-title" x-text="title" class="text-xl font-bold"></h2>
                    <form method="dialog">
                        <button type="submit" autofocus aria-label="Tutup" class="grid size-11 place-items-center rounded-lg text-2xl text-slate-700 dark:text-slate-300 hover:bg-slate-200 dark:hover:bg-slate-700">&times;</button>
                    </form>
                </div>
                <div class="mt-2 inline-flex gap-1 rounded-lg bg-slate-100 dark:bg-slate-950/60 p-1" role="group" aria-label="Tipe tampilan">
                    @foreach (['grafik' => 'Grafik', 'rincian' => 'Rincian'] as $key => $label)
                        <button type="button" @click="mode = @js($key)" :aria-pressed="mode === @js($key)"
                            :class="mode === @js($key) ? 'bg-sky-400/20 text-sky-900 dark:text-sky-100' : 'text-slate-700 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800'"
                            class="min-h-10 rounded-md px-3 text-sm font-semibold focus-visible:ring-2 focus-visible:ring-sky-400">{{ $label }}</button>
                    @endforeach
                </div>
            </div>
            <div class="min-h-0 overflow-y-auto overscroll-contain p-3 sm:p-6">
                @foreach ($metrics as $id => $card)
                    <section x-show="metric === @js($id)" x-cloak>
                        @if ($id === 'bon')
                            <p class="mb-3 text-xs text-slate-700 dark:text-slate-300">Volume BBM yang belum dibayar pada tahun {{ $year }}.</p>
                            <dl class="mb-3 flex flex-wrap gap-2">
                                @foreach ($fuelColumns($bondRows) as $key => $fuel)
                                    <div class="min-w-0 flex-1 rounded-lg border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-900/70 px-3 py-2">
                                        <dt class="text-xs text-slate-700 dark:text-slate-300">{{ $fuel }}</dt>
                                        <dd class="mt-1 text-sm font-semibold text-slate-900 dark:text-slate-100">{{ $format($bondRows->sum($key)) }} L</dd>
                                    </div>
                                @endforeach
                            </dl>
                        @else
                            <p class="mb-3 text-xs text-slate-700 dark:text-slate-300">{{ $card['note'] }}</p>
                        @endif
                        @if ($card['rows']->isEmpty())
                            <p class="rounded-lg bg-slate-100 dark:bg-slate-900 p-3 text-sm text-slate-700 dark:text-slate-300">{{ $id === 'bon' ? 'Tidak ada bon yang belum dibayar pada tahun ini.' : 'Belum ada data.' }}</p>
                        @else
                            @php
                                $detail = [
                                    'rows' => $card['rows'],
                                    'columns' => $card['columns'],
                                    'label' => 'Tabel ' . $card['title'],
                                    'rowLabel' => match ($id) {
                                        'satker', 'bon', 'pendapatan', 'pemakaian' => 'Satker',
                                        'kendaraan' => 'Jenis roda',
                                        default => 'Jenis BBM',
                                    },
                                ];
                            @endphp
                            <div x-show="mode === 'grafik'">
                                @if ($id === 'tangki')
                                    <x-pimpinan-summary-donut :items="$card['summary']" :unit="$card['unit']" />
                                @else
                                    <x-pimpinan-line-chart :rows="$card['rows']" :label="$card['title']" :unit="$card['unit']"
                                        :series="$seriesFor($card['rows'])" :axis="$card['axis']"
                                        :vertical-labels="$detail['rowLabel'] === 'Satker'" />
                                @endif
                            </div>
                            <div x-show="mode === 'rincian'">
                                <div tabindex="0" role="region" aria-label="{{ $detail['label'] }}"
                                    class="max-w-full overflow-x-auto rounded-xl border border-slate-300 dark:border-slate-700 focus-visible:ring-2 focus-visible:ring-sky-400">
                                    <table class="w-full border-collapse text-left text-xs tabular-nums">
                                        <thead class="bg-slate-100 dark:bg-slate-800/80 text-slate-700 dark:text-slate-300">
                                            <tr>
                                                <th scope="col" class="px-2 py-3 sm:px-3">{{ $detail['rowLabel'] }}</th>
                                                @foreach ($detail['columns'] as $label)
                                                    <th scope="col" class="px-2 py-3 text-right sm:px-3">{{ $label }}</th>
                                                @endforeach
                                                @if (isset($satkerDetails[$id]))
                                                    <th scope="col" class="px-2 py-3 text-center">Detail</th>
                                                @endif
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                                            @foreach ($detail['rows'] as $row)
                                                <tr>
                                                    <th scope="row" class="px-2 py-2 font-medium sm:px-3">{{ $row['name'] }}</th>
                                                    @foreach ($detail['columns'] as $key => $label)
                                                        <td class="whitespace-nowrap px-2 py-2 text-right text-slate-700 dark:text-slate-300 sm:px-3">
                                                            @if ($key === 'share')
                                                                {{ $format(round($row[$key], 1)) }}%
                                                            @else
                                                                {{ $format($row[$key]) }}{{ $id === 'bon' ? ' L' : '' }}
                                                            @endif
                                                        </td>
                                                    @endforeach
                                                    @if (isset($satkerDetails[$id]))
                                                        <td class="px-1 py-1 text-center">
                                                            <button type="button" @click="$el.focus(); openSatkerDetail(@js($row['satkerId']), @js($row['name']))"
                                                                aria-haspopup="dialog" aria-controls="satker-detail-dialog"
                                                                aria-label="{{ $id === 'bon' ? 'Lihat bon belum dibayar' : 'Lihat saldo kendaraan' }} {{ $row['name'] }}"
                                                                class="inline-grid size-10 place-items-center rounded-lg text-sky-700 dark:text-sky-300 hover:bg-sky-400/15 focus-visible:ring-2 focus-visible:ring-sky-400">
                                                                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                                    <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z" />
                                                                    <circle cx="12" cy="12" r="3" />
                                                                </svg>
                                                            </button>
                                                        </td>
                                                    @endif
                                                </tr>
                                            @endforeach
                                        </tbody>
                                        <tfoot class="border-t border-slate-300 dark:border-slate-700 bg-slate-100 dark:bg-slate-800/80 font-bold">
                                            <tr>
                                                <th scope="row" class="px-2 py-3 sm:px-3">Total</th>
                                                @foreach ($detail['columns'] as $key => $label)
                                                    <td class="whitespace-nowrap px-2 py-3 text-right sm:px-3">
                                                        @if ($key === 'share')
                                                            {{ $format(round($detail['rows']->sum($key), 1)) }}%
                                                        @else
                                                            {{ $format($detail['rows']->sum($key)) }}{{ $id === 'bon' ? ' L' : '' }}
                                                        @endif
                                                    </td>
                                                @endforeach
                                                @if (isset($satkerDetails[$id]))
                                                    <td></td>
                                                @endif
                                            </tr>
                                        </tfoot>
                                    </table>
                                </div>
                            </div>
                        @endif
                    </section>
                @endforeach
            </div>
        </div>
    </dialog>
    <dialog id="satker-detail-dialog" x-ref="satkerDetailDialog" @click.self="$el.close()" aria-labelledby="satker-detail-title"
        class="fixed inset-0 m-auto w-[calc(100%-1.5rem)] max-w-xl overflow-hidden rounded-2xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-[#101d2f] p-0 text-slate-900 dark:text-slate-100 shadow-2xl backdrop:bg-slate-950/70">
        <div class="flex max-h-[calc(var(--bbm-viewport-height)-1.5rem)] flex-col">
            <div class="flex shrink-0 items-center justify-between gap-3 border-b border-slate-300 dark:border-slate-700 p-3 sm:px-5">
                <div class="min-w-0">
                    <h2 id="satker-detail-title" class="text-base font-bold sm:text-xl"
                        x-text="metric === 'bon' ? 'Bon Belum Dibayar' : 'Saldo BBM Kendaraan'"></h2>
                    <p class="mt-1 break-words text-xs font-medium text-sky-700 dark:text-sky-300"
                        x-text="detailSatkerName + (metric === 'bon' ? ' · ' + @js($year) : '')"></p>
                </div>
                <form method="dialog">
                    <button type="submit" autofocus class="min-h-11 rounded-lg bg-red-700 px-3 text-xs font-semibold text-white hover:bg-red-800 focus-visible:ring-2 focus-visible:ring-red-300">Kembali</button>
                </form>
            </div>
            <div class="min-h-0 overflow-y-auto overscroll-contain p-3 sm:p-5" x-ref="satkerDetailScroll">
                @foreach ($satkerDetails as $type => $config)
                    @foreach ($metrics[$type]['rows'] as $row)
                        @php
                            $items = $config['items']->get($row['satkerId'], collect());
                        @endphp
                        <div x-show="metric === @js($type) && detailSatker === @js($row['satkerId'])" x-cloak>
                            @if ($items->isEmpty())
                                <p class="rounded-lg bg-slate-100 dark:bg-slate-900 p-3 text-sm text-slate-700 dark:text-slate-300">Belum ada kendaraan dengan saldo BBM di satker ini.</p>
                            @else
                                <div tabindex="0" role="region" aria-label="{{ $config['heading'] }} {{ $row['name'] }}"
                                    class="overflow-x-auto rounded-xl border border-slate-300 dark:border-slate-700 focus-visible:ring-2 focus-visible:ring-sky-400">
                                    <table class="w-full border-collapse text-left text-xs tabular-nums">
                                        <thead class="bg-slate-100 dark:bg-slate-800/80 text-slate-700 dark:text-slate-300">
                                            <tr>
                                                <th scope="col" class="px-2 py-3 sm:px-3">Kendaraan</th>
                                                <th scope="col" class="px-2 py-3 sm:px-3">Jenis BBM</th>
                                                <th scope="col" class="px-2 py-3 text-right sm:px-3">{{ $config['heading'] }}</th>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                                            @foreach ($items as $item)
                                                <tr>
                                                    <th scope="row" class="px-2 py-2 font-semibold sm:px-3">
                                                        {{ $item->{$config['plate']} ?: '—' }}
                                                        <span class="block font-normal text-slate-600 dark:text-slate-400">{{ $item->jenis_kendaraan }}</span>
                                                        @if ($type === 'bon')
                                                            <span class="block font-normal text-slate-600 dark:text-slate-400">{{ \Carbon\CarbonImmutable::parse($item->tanggal_detail)->translatedFormat('d M Y') }}</span>
                                                        @endif
                                                    </th>
                                                    <td class="px-2 py-2 text-slate-700 dark:text-slate-300 sm:px-3">{{ $item->jenis_bbm ?: '—' }}</td>
                                                    <td class="whitespace-nowrap px-2 py-2 text-right sm:px-3">{{ $format($item->{$config['volume']}) }} L</td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                        <tfoot class="border-t border-slate-300 dark:border-slate-700 bg-slate-100 dark:bg-slate-800/80 font-bold">
                                            <tr>
                                                <th scope="row" colspan="2" class="px-2 py-3 sm:px-3">Total</th>
                                                <td class="whitespace-nowrap px-2 py-3 text-right sm:px-3">{{ $format($row['value']) }} L</td>
                                            </tr>
                                        </tfoot>
                                    </table>
                                </div>
                            @endif
                        </div>
                    @endforeach
                @endforeach
            </div>
        </div>
    </dialog>
</body>
</html>
