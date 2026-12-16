<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Jumlah Pendapatan Kendaraan {{ $satker->nama_satker }} {{ $tahun }}</title>
    <style>
        @page { margin: 22pt 26pt; }
        body { font-family: "DejaVu Sans", sans-serif; font-size: 9pt; color: #172033; }
        h1 { margin: 0 0 4pt; text-align: center; font-size: 13pt; }
        .periode { margin: 0 0 12pt; text-align: center; }
        .rekap { width: 100%; table-layout: fixed; border-collapse: collapse; font-size: 8.5pt; line-height: 1.15; }
        .rekap thead { display: table-header-group; }
        .rekap tfoot { display: table-row-group; }
        .rekap tr { page-break-inside: avoid; }
        .rekap th, .rekap td { border: 0.5pt solid #94a3b8; padding: 2.5pt 4pt; vertical-align: middle; }
        .rekap thead th { background-color: #e8eef6; text-align: center; font-size: 8pt; }
        .satker th { background-color: #f4f6f9; text-align: left; }
        .shade { background-color: #f8fafc; }
        .jumlah th, .jumlah td { background-color: #e8eef6; font-weight: bold; }
        .kiri { text-align: left; }
        .tengah { text-align: center; }
        .kanan { text-align: right; }
        .total-bbm { margin-top: 8pt; border-collapse: collapse; page-break-inside: avoid; }
        .total-bbm th, .total-bbm td { padding: 2pt 8pt 2pt 0; }
        .keterangan { margin: 8pt 0 0; font-size: 8pt; }
    </style>
</head>
<body>
    @php
        $formatLiter = fn ($volume) => rtrim(rtrim(number_format($volume, 2, ',', '.'), '0'), ',');
        $columnsPerMonth = 1 + count($allBbmTypes);
        $totalColumns = 4 + count($months) * $columnsPerMonth;
        $quarterName = ['I', 'II', 'III', 'IV'][$triwulan - 1];
    @endphp

    @include('components.pdf-header', ['logoWidth' => '52px', 'headerMargin' => '8px', 'headerFontSize' => '9pt'])

    <h1>JUMLAH PENDAPATAN RENDIS BBM KENDARAAN</h1>
    <p class="periode">TW {{ $quarterName }} {{ $tahun }} | {{ implode(' - ', array_values($months)) }}</p>

    <table class="rekap">
        <thead>
            <tr>
                <th scope="col" rowspan="2" style="width: 3%;">No.</th>
                <th scope="col" rowspan="2" style="width: 8%;">Uraian</th>
                <th scope="col" rowspan="2" style="width: 14%;">Jenis Randis</th>
                <th scope="col" rowspan="2" style="width: 9%;">Nopol</th>
                @foreach($months as $month)
                    <th colspan="{{ $columnsPerMonth }}">{{ strtoupper($month) }}</th>
                @endforeach
            </tr>
            <tr>
                @foreach($months as $month)
                    <th scope="col">Indeks<br>(Liter × Hari)</th>
                    @foreach($allBbmTypes as $fuel)
                        <th scope="col">{{ $fuel }} (L)</th>
                    @endforeach
                @endforeach
            </tr>
        </thead>
        <tbody>
            <tr class="satker">
                <th colspan="{{ $totalColumns }}">{{ $satker->nama_satker }}</th>
            </tr>
            @forelse($rows as $row)
                <tr @class(['shade' => $loop->even])>
                    <td class="tengah">{{ $loop->iteration }}</td>
                    <td>{{ $row['uraian'] }}</td>
                    <td>{{ $row['nama'] }}</td>
                    <td class="tengah">{{ $row['nopol'] }}</td>
                    @foreach($months as $key => $month)
                        <td class="tengah">
                            @isset($row['indeks'][$key])
                                {{ $formatLiter($row['indeks'][$key]['liter'] ?? 0) }} × {{ $row['indeks'][$key]['hari'] }}
                            @else
                                -
                            @endisset
                        </td>
                        @foreach($allBbmTypes as $fuel)
                            @php
                                $volume = $row['volume'][$key][$fuel] ?? 0;
                            @endphp
                            <td class="kanan">
                                {{ $volume ? $formatLiter($volume) : '-' }}

                            </td>
                        @endforeach
                    @endforeach
                </tr>
            @empty
                <tr>
                    <td colspan="{{ $totalColumns }}" class="tengah">Belum ada data kendaraan di Rendis triwulan ini.</td>
                </tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr class="jumlah">
                <th scope="row" colspan="4" class="kiri">JUMLAH (L)</th>
                @foreach($months as $key => $month)
                    <td></td>
                    @foreach($allBbmTypes as $fuel)
                        <td class="kanan">
                            {{ $formatLiter($totals[$key][$fuel] ?? 0) }}

                        </td>
                    @endforeach
                @endforeach
            </tr>
        </tfoot>
    </table>
    <table class="total-bbm" aria-label="Total triwulan per jenis BBM">
        @foreach($allBbmTypes as $fuel)
            <tr>
                <th scope="row" class="kiri">Total {{ $fuel }}</th>
                <td class="kanan">{{ $formatLiter(array_sum(array_column($totals, $fuel))) }} L</td>
            </tr>
        @endforeach
    </table>

    <p class="keterangan">
        Indeks dan volume mengikuti dokumen Rendis terbaru untuk Satker dan triwulan yang dipilih.
    </p>

    @unless($adaIndeksRendis)
        <p class="keterangan">Indeks Rendis belum tersedia untuk Satker ini pada triwulan yang dipilih.</p>
    @endunless

    @include('components.pdf-signature', ['satkerId' => $satker->id, 'useGlobalSigner' => false, 'marginTop' => '16px', 'ttdGap' => '30px'])
</body>
</html>
