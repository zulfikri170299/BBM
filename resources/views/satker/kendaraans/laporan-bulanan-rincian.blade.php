@php
    $formatLiter = static fn ($liter) => rtrim(rtrim(number_format($liter, 2, ',', '.'), '0'), ',');
@endphp

@include('satker.kendaraans.laporan-bulanan-keterangan')

<table class="laporan-tbl" style="min-width: 820px;">
    <caption class="px-4 pb-2 text-left text-sm font-semibold">Saldo dan sisa utang per kendaraan (liter)</caption>
    <thead>
        <tr>
            <th scope="col">Kendaraan</th>
            <th scope="col">Nopol</th>
            <th scope="col">Jenis BBM</th>
            <th scope="col">Saldo awal</th>
            <th scope="col">Top up</th>
            <th scope="col">Transfer masuk</th>
            <th scope="col">Transfer keluar / potongan</th>
            <th scope="col">Pakai dari saldo</th>
            <th scope="col">Saldo akhir</th>
            <th scope="col">Sisa utang</th>
        </tr>
    </thead>
    <tbody>
        @forelse($rows as $row)
            <tr>
                <td class="text-left">{{ $row['jenis_kendaraan'] }}</td>
                <td>{{ $row['no_polisi'] }}</td>
                <td>{{ $row['jenis_bbm'] }}</td>
                <td>{{ $formatLiter($row['sisa_bulan_lalu']) }}</td>
                <td>{{ $formatLiter($row['topup_bulan_ini']) }}</td>
                <td>{{ $formatLiter($row['tm_bulan_ini']) }}</td>
                <td>{{ $formatLiter($row['tk_bulan_ini']) }}</td>
                <td>{{ $formatLiter($row['pemakaian_dari_saldo']) }}</td>
                <td class="font-semibold {{ $row['saldo_akhir'] < 0 ? 'text-red-700 dark:text-red-300' : '' }}">
                    {{ $row['saldo_akhir'] === null ? '—' : $formatLiter($row['saldo_akhir']) }}
                </td>
                <td class="font-semibold {{ $row['sisa_hutang'] > 0 ? 'text-amber-800 dark:text-amber-300' : '' }}">
                    {{ $formatLiter($row['sisa_hutang']) }}
                </td>
            </tr>
        @empty
            <tr><td colspan="10">Belum ada data kendaraan.</td></tr>
        @endforelse
    </tbody>
    <tfoot>
        @foreach($summaryByBbm as $jenisBbm => $summary)
            <tr class="bold">
                <th scope="row" colspan="3" class="text-left">Total {{ $jenisBbm }}</th>
                @foreach(['sisa_bulan_lalu', 'topup_bulan_ini', 'tm_bulan_ini', 'tk_bulan_ini', 'pemakaian_dari_saldo', 'saldo_akhir', 'sisa_hutang'] as $kolom)
                    <td>{{ $formatLiter($summary[$kolom]) }}</td>
                @endforeach
            </tr>
        @endforeach
    </tfoot>
</table>

@if(count($rows) > 0)
    <details class="border-t border-slate-200 dark:border-white/10">
        <summary class="cursor-pointer px-4 py-3 text-sm font-semibold">Rincian pemakaian harian (pengisian dan bon)</summary>
        <table class="laporan-tbl" style="min-width: 1050px;">
            <thead>
                <tr>
                    <th scope="col">Nopol</th>
                    <th scope="col">Jenis BBM</th>
                    <th scope="col">Total pakai</th>
                    @for($d = 1; $d <= $daysInMonth; $d++)
                        <th scope="col">{{ $d }}</th>
                    @endfor
                </tr>
            </thead>
            <tbody>
                @foreach($rows as $row)
                    <tr>
                        <td>{{ $row['no_polisi'] }}</td>
                        <td>{{ $row['jenis_bbm'] }}</td>
                        <td>{{ $formatLiter($row['total_pemakaian']) }}</td>
                        @for($d = 1; $d <= $daysInMonth; $d++)
                            <td>{{ isset($row['daily_usage'][$d]) ? $formatLiter($row['daily_usage'][$d]) : '' }}</td>
                        @endfor
                    </tr>
                @endforeach
            </tbody>
        </table>
    </details>
@endif
