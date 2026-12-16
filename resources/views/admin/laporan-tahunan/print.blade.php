<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Laporan BBM Tahunan {{ $year }}</title>
    <style>
        body { font-family: Arial, sans-serif; font-size: 11px; }
        .header { text-align: center; margin-bottom: 20px; font-weight: bold; font-size: 14px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
        th, td { border: 1px solid #000; padding: 6px; text-align: center; }
        th { background-color: #f3f4f6; font-weight: bold; }
        .text-left { text-align: left; }
        .font-bold { font-weight: bold; }
    </style>
</head>
<body>
    @include('components.pdf-header')

    <div class="header">
        LAPORAN BBM TAHUN {{ $year }}
    </div>

    @php $formatLiter = fn ($liter) => rtrim(rtrim(number_format($liter, 2, ',', '.'), '0'), ','); @endphp
    <table>
        <thead>
            <tr>
                <th rowspan="2" style="width: 5%;">NO</th>
                <th rowspan="2" style="width: 25%;">SATKER</th>
                <th colspan="{{ count($allBbmTypes) }}">PENDAPATAN (L)</th>
                <th colspan="{{ count($allBbmTypes) }}">PEMAKAIAN (L)</th>
                <th colspan="{{ count($allBbmTypes) }}">SISA SALDO PERIODE (L)</th>
            </tr>
            <tr>
                @foreach($total as $volumes)
                    @foreach($allBbmTypes as $jenis)
                        <th>{{ strtoupper($jenis) }}</th>
                    @endforeach
                @endforeach
            </tr>
        </thead>
        <tbody>
            @foreach($satkers as $satker)
                <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td class="text-left">{{ $satker->nama_satker }}</td>
                    @foreach([$pendapatan, $pemakaian, $sisaBbm] as $volumes)
                        @foreach($allBbmTypes as $jenis)
                            <td>{{ $formatLiter($volumes[$satker->id][$jenis] ?? 0) }}</td>
                        @endforeach
                    @endforeach
                </tr>
            @endforeach
            <tr class="font-bold">
                <td colspan="2">TOTAL</td>
                @foreach($total as $volumes)
                    @foreach($allBbmTypes as $jenis)
                        <td>{{ $formatLiter($volumes[$jenis]) }}</td>
                    @endforeach
                @endforeach
            </tr>
        </tbody>
    </table>

    <p>Pendapatan mencakup top-up otomatis (Rendis), impor, top-up manual, dan transfer masuk kendaraan maupun personel. Pemakaian mencakup pengisian, pengambilan BON, potong saldo, dan transfer keluar. Sisa saldo dihitung dari pendapatan dikurangi pemakaian pada periode yang sama.</p>

    @include('components.pdf-signature')
</body>
</html>
