@php
    $formatLiter = fn ($volume) => rtrim(rtrim(number_format($volume, 2, ',', '.'), '0'), ',');
    $quarterLabels = [
        1 => 'TW I · Januari–Maret',
        2 => 'TW II · April–Juni',
        3 => 'TW III · Juli–September',
        4 => 'TW IV · Oktober–Desember',
    ];
    $fuelColors = [
        'Pertamax' => 'text-blue-700 dark:text-blue-400',
        'Pertamina Dex' => 'text-emerald-700 dark:text-emerald-400',
    ];
    $columnsPerMonth = 1 + count($allBbmTypes);
    $totalColumns = 4 + count($months) * $columnsPerMonth;
    $quarterTotal = array_sum(array_map('array_sum', $totals));
@endphp

<section data-pendapatan-report class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-white/10 dark:bg-slate-900">
    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 px-4 py-3 dark:border-white/10">
        <h2 id="pendapatan-period" class="text-sm font-bold text-slate-800 dark:text-slate-200 sm:text-base">
            {{ $quarterLabels[$triwulan] }} {{ $tahun }}
        </h2>
        <div class="text-right text-sm font-bold tabular-nums text-slate-800 dark:text-slate-200">
            Total Rendis {{ $formatLiter($quarterTotal) }} L
        </div>
    </div>

    @unless($adaIndeksRendis)
        <div class="flex flex-wrap items-center gap-x-4 gap-y-1 border-b border-amber-200 bg-amber-50 px-4 py-2 text-xs text-amber-900 dark:border-amber-500/20 dark:bg-amber-500/10 dark:text-amber-200">
            <p>Indeks Rendis belum tersedia untuk Satker ini pada triwulan yang dipilih.</p>
            @foreach($triwulanDenganIndeks as $value => $label)
                <a class="font-bold underline"
                    href="{{ route('satker.jumlah-pendapatan.index', ['tahun' => $tahun, 'triwulan' => $value]) }}">
                    Lihat indeks {{ $label }}
                </a>
            @endforeach
        </div>
    @endunless

    <div class="overflow-x-auto focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-brand-primary"
        tabindex="0" role="region" aria-labelledby="pendapatan-period">
        <table class="w-full min-w-[960px] border-collapse text-xs" aria-labelledby="pendapatan-period">
            <colgroup span="4"></colgroup>
            @foreach($months as $month)
                <colgroup span="{{ $columnsPerMonth }}"></colgroup>
            @endforeach
            <thead class="bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-200">
                <tr>
                    <th scope="col" rowspan="2" class="border border-slate-200 px-2.5 py-1.5 text-center dark:border-slate-700">NO</th>
                    <th scope="col" rowspan="2" class="border border-slate-200 px-2.5 py-1.5 text-left dark:border-slate-700">URAIAN</th>
                    <th scope="col" rowspan="2" class="border border-slate-200 px-2.5 py-1.5 text-left dark:border-slate-700">JENIS RANDIS</th>
                    <th scope="col" rowspan="2" class="border border-slate-200 px-2.5 py-1.5 text-center dark:border-slate-700">NOPOL</th>
                    @foreach($months as $month)
                        <th scope="colgroup" colspan="{{ $columnsPerMonth }}"
                            class="border border-slate-200 px-2.5 py-1.5 text-center uppercase dark:border-slate-700">{{ $month }}</th>
                    @endforeach
                </tr>
                <tr>
                    @foreach($months as $month)
                        <th scope="col" class="whitespace-nowrap border border-slate-200 px-2.5 py-1.5 text-center dark:border-slate-700">
                            Indeks<br><span class="font-normal">(Liter × Hari)</span>
                        </th>
                        @foreach($allBbmTypes as $fuel)
                            <th scope="col" class="whitespace-nowrap border border-slate-200 px-2.5 py-1.5 text-center dark:border-slate-700 {{ $fuelColors[$fuel] ?? '' }}">
                                {{ $fuel }} (L)
                            </th>
                        @endforeach
                    @endforeach
                </tr>
            </thead>
            <tbody class="text-slate-700 dark:text-slate-200">
                <tr class="bg-amber-50 font-bold text-amber-800 dark:bg-amber-500/10 dark:text-amber-300">
                    <th scope="rowgroup" colspan="{{ $totalColumns }}" class="border border-slate-200 px-2.5 py-1.5 text-left dark:border-slate-700">
                        {{ $satker->nama_satker }}
                    </th>
                </tr>
                @forelse($rows as $row)
                    <tr class="even:bg-slate-50 hover:bg-blue-50 dark:even:bg-white/[0.02] dark:hover:bg-blue-500/10">
                        <td class="border border-slate-200 px-2.5 py-1.5 text-center tabular-nums dark:border-slate-700">{{ $loop->iteration }}</td>
                        <td class="whitespace-nowrap border border-slate-200 px-2.5 py-1.5 dark:border-slate-700">{{ $row['uraian'] }}</td>
                        <th scope="row" class="border border-slate-200 px-2.5 py-1.5 text-left font-semibold dark:border-slate-700">{{ $row['nama'] }}</th>
                        <td class="whitespace-nowrap border border-slate-200 px-2.5 py-1.5 text-center font-semibold dark:border-slate-700">{{ $row['nopol'] ?? '—' }}</td>
                        @foreach($months as $key => $month)
                            <td class="whitespace-nowrap border border-slate-200 px-2.5 py-1.5 text-center tabular-nums text-slate-500 dark:border-slate-700 dark:text-slate-400">
                                @isset($row['indeks'][$key])
                                    {{ $formatLiter($row['indeks'][$key]['liter'] ?? 0) }} × {{ $row['indeks'][$key]['hari'] }}
                                @else
                                    <span aria-label="Indeks belum tersedia">—</span>
                                @endisset
                            </td>
                            @foreach($allBbmTypes as $fuel)
                                @php
                                    $volume = $row['volume'][$key][$fuel] ?? 0;
                                @endphp
                                <td class="border border-slate-200 px-2.5 py-1.5 text-right font-semibold tabular-nums dark:border-slate-700 {{ $volume ? ($fuelColors[$fuel] ?? '') : 'text-slate-500' }}">
                                    {{ $volume ? $formatLiter($volume) : '—' }}

                                </td>
                            @endforeach
                        @endforeach
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ $totalColumns }}" class="border border-slate-200 px-4 py-8 text-center text-slate-500 dark:border-slate-700 dark:text-slate-400">
                            Belum ada data kendaraan di Rendis triwulan ini.
                        </td>
                    </tr>
                @endforelse
            </tbody>
            <tfoot class="bg-slate-100 font-bold tabular-nums text-slate-800 dark:bg-slate-800 dark:text-slate-200">
                <tr>
                    <th scope="row" colspan="4" class="border border-slate-200 px-2.5 py-1.5 text-left dark:border-slate-700">JUMLAH (L)</th>
                    @foreach($months as $key => $month)
                        <td aria-hidden="true" class="border border-slate-200 dark:border-slate-700"></td>
                        @foreach($allBbmTypes as $fuel)
                            <td class="border border-slate-200 px-2.5 py-1.5 text-right dark:border-slate-700 {{ $fuelColors[$fuel] ?? '' }}">
                                {{ $formatLiter($totals[$key][$fuel] ?? 0) }}

                            </td>
                        @endforeach
                    @endforeach
                </tr>
            </tfoot>
        </table>
    </div>

    <p class="border-t border-slate-200 px-4 py-3 text-xs text-slate-600 dark:border-white/10 dark:text-slate-400">
        Indeks dan volume mengikuti dokumen Rendis terbaru untuk Satker dan triwulan yang dipilih.
    </p>
</section>
