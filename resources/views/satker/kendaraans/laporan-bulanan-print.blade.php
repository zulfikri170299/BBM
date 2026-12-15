<!DOCTYPE html>
<html>

<head>
    <meta charset="utf-8">
    <title>Laporan BBM {{ $satkerName ?? '-' }} - {{ $namaBulan }} {{ $tahun }}</title>
    <style>
        @page {
            margin: 8mm;
        }

        body {
            font-family: Arial, Helvetica, sans-serif;
            margin: 0;
            padding: 0;
            background: #fff;
        }

        .laporan-title {
            text-align: center;
            padding-bottom: 8pt;
        }

        .laporan-title h2 {
            font-size: 11pt;
            font-weight: bold;
            text-transform: uppercase;
            margin: 0 0 4px 0;
        }

        .laporan-title h3 {
            font-size: 11pt;
            font-weight: bold;
            text-transform: uppercase;
            margin: 0;
        }

        .laporan-tbl {
            border-collapse: collapse;
            width: 100%;
            font-size: 6pt;
        }

        .laporan-tbl th,
        .laporan-tbl td {
            border: 0.45pt solid #000;
            padding: 1.5pt 1.25pt;
            text-align: center;
            vertical-align: middle;
        }

        .laporan-tbl th {
            font-weight: bold;
        }

        .laporan-tbl .text-left {
            text-align: left;
            padding-left: 2.5pt;
        }

        .laporan-tbl .bold {
            font-weight: bold;
        }

        .laporan-tbl .day {
            width: 10pt;
            padding-right: 0;
            padding-left: 0;
            font-size: 5.25pt;
        }

        .footer-sig {
            margin-top: 30px;
            width: 100%;
            page-break-inside: avoid;
        }

        .footer-sig table {
            border: none;
            width: 100%;
        }

        .footer-sig th,
        .footer-sig td {
            border: none;
            text-align: center;
            font-size: 10pt;
            padding: 0;
        }
    </style>
</head>

<body>
    @include('components.pdf-header', ['logoWidth' => '85px', 'headerMargin' => '12px', 'headerFontSize' => '9pt'])
    <div class="laporan-title">
        <h2>LAPORAN BBM BULAN {{ strtoupper($namaBulan) }} TAHUN {{ $tahun }}</h2>
    </div>

    <table class="laporan-tbl">
        <thead>
            <tr>
                <th rowspan="2" style="width:16pt;">NO</th>
                <th rowspan="2" style="width:69pt;">JENIS KENDARAAN</th>
                <th rowspan="2" style="width:47pt;">NOPOL</th>
                <th rowspan="2" style="width:44pt;">JENIS BBM</th>
                <th rowspan="2" style="width:40pt;">SISA BBM<br>BULAN<br>{{ strtoupper($namaBulanSebelumnya) }}</th>
                <th rowspan="2" style="width:40pt;">TOP UP BBM<br>BULAN<br>{{ strtoupper($namaBulan) }}</th>
                <th rowspan="2" style="width:24pt;">TM</th>
                <th rowspan="2" style="width:25pt;">TK</th>
                <th rowspan="2" style="width:25pt;">BON</th>
                <th rowspan="2" style="width:29pt;">TOTAL<br>BBM</th>
                <th colspan="{{ $daysInMonth }}">LAPORAN PEMAKAIAN BULAN {{ strtoupper($namaBulan) }}</th>
                <th rowspan="2" style="width:29pt;">TOTAL<br>PAKAI</th>
                <th rowspan="2" style="width:29pt;">SISA<br>BBM</th>
            </tr>
            <tr>
                @for($d = 1; $d <= $daysInMonth; $d++)
                    <th class="day">{{ $d }}</th>
                @endfor
            </tr>
        </thead>
        <tbody>
            @forelse($rows as $index => $row)
                <tr>
                    <td>{{ $index + 1 }}</td>
                    <td class="text-left">{{ strtoupper($row['jenis_kendaraan']) }}</td>
                    <td>{{ strtoupper($row['no_polisi']) }}</td>
                    <td>{{ strtoupper($row['jenis_bbm']) }}</td>
                    <td>{{ $row['sisa_bulan_lalu'] != 0 ? number_format($row['sisa_bulan_lalu'], 0, ',', '.') : '' }}</td>
                    <td>{{ $row['topup_bulan_ini'] > 0 ? number_format($row['topup_bulan_ini'], 0, ',', '.') : '' }}</td>
                    <td>{{ $row['tm_bulan_ini'] > 0 ? number_format($row['tm_bulan_ini'], 0, ',', '.') : '' }}</td>
                    <td>{{ $row['tk_bulan_ini'] > 0 ? number_format($row['tk_bulan_ini'], 0, ',', '.') : '' }}
                    </td>
                    <td>{{ $row['bon_bulan_lalu'] != 0 ? number_format($row['bon_bulan_lalu'], 0, ',', '.') : '' }}</td>
                    <td>{{ number_format($row['total_bbm'], 0, ',', '.') }}</td>
                    @for($d = 1; $d <= $daysInMonth; $d++)
                        <td class="day">
                            {{ $row['daily_usage'][$d] ? number_format($row['daily_usage'][$d], 0, ',', '.') : '' }}
                        </td>
                    @endfor
                    <td class="bold">
                        {{ $row['total_pemakaian'] > 0 ? number_format($row['total_pemakaian'], 0, ',', '.') : '' }}
                    </td>
                    <td class="bold">{{ number_format($row['sisa_bbm'], 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="{{ 10 + $daysInMonth + 2 }}" style="padding:20px; color:#999;">Belum ada data kendaraan</td>
                </tr>
            @endforelse

            <!-- Summary Rows -->
            @foreach($summaryByBbm as $jenisBbm => $summary)
                <tr class="bold">
                    <td colspan="4" class="text-left">TOTAL {{ strtoupper($jenisBbm) }}</td>
                    <td>{{ $summary['sisa_bulan_lalu'] == 0 ? '0' : number_format($summary['sisa_bulan_lalu'], 0, ',', '.') }}
                    </td>
                    <td>{{ $summary['topup_bulan_ini'] == 0 ? '0' : number_format($summary['topup_bulan_ini'], 0, ',', '.') }}
                    </td>
                    <td>{{ $summary['tm_bulan_ini'] == 0 ? '0' : number_format($summary['tm_bulan_ini'], 0, ',', '.') }}
                    </td>
                    <td>{{ $summary['tk_bulan_ini'] == 0 ? '0' : number_format($summary['tk_bulan_ini'], 0, ',', '.') }}
                    </td>
                    <td>{{ number_format($summary['bon_bulan_lalu'], 0, ',', '.') }}</td>
                    <td>{{ number_format($summary['total_bbm'], 0, ',', '.') }}</td>
                    @for($d = 1; $d <= $daysInMonth; $d++)
                        <td class="day"></td>
                    @endfor
                    <td>{{ $summary['total_pemakaian'] == 0 ? '0' : number_format($summary['total_pemakaian'], 0, ',', '.') }}
                    </td>
                    <td>{{ $summary['sisa_bbm'] == 0 ? '0' : number_format($summary['sisa_bbm'], 0, ',', '.') }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    @include('components.pdf-signature', [
        'satkerId' => $satkerId ?? ($satker->id ?? null),
        'useGlobalSigner' => false,
    ])
</body>

</html>
