<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Riwayat Pengisian BBM</title>
    <style>
        @page { size: 330mm 215mm; margin: 10mm; }
        body { font-family: sans-serif; font-size: 11px; }
        table { width: 100%; border-collapse: collapse; margin-top: 15px; }
        th, td { border: 1px solid #444; padding: 6px; text-align: left; }
        th { background-color: #f0f0f0; text-align: center; }
        .header { text-align: center; margin-bottom: 20px; }
        .header h1 { margin: 0; font-size: 16px; text-transform: uppercase; }
        .header p { margin: 3px 0; color: #333; }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .summary-box { margin-top: 20px; width: 40%; margin-left: auto; page-break-inside: avoid; }
        .footer { margin-top: 30px; font-size: 9px; text-align: right; color: #666; font-style: italic; }
        @if($browserPrint ?? false)
            .print-actions { margin: 12px 0 20px; text-align: right; }
            .print-actions button { padding: 8px 14px; cursor: pointer; }
            .history-table { table-layout: fixed; overflow-wrap: anywhere; }
            @media print {
                .print-actions { display: none; }
                thead { display: table-header-group; }
                tr { break-inside: avoid; }
            }
        @endif
    </style>
</head>
<body>
    @if($browserPrint ?? false)
        <div class="print-actions">
            <button type="button" onclick="window.print()">Cetak / Simpan PDF</button>
        </div>
    @endif
    @include('components.pdf-header', ['logoSrc' => ($browserPrint ?? false) ? asset('TRIBRATA.png') : null])
    <div class="header">
        <h1>Laporan Riwayat Pengisian BBM</h1>

        
        @if(request('dari') || request('sampai'))
            <p>Periode: 
                {{ request('dari') ? date('d/m/Y', strtotime(request('dari'))) : 'Awal' }} 
                s.d. 
                {{ request('sampai') ? date('d/m/Y', strtotime(request('sampai'))) : 'Sekarang' }}
            </p>
        @endif


    </div>

    <table class="history-table">
        <thead>
            <tr>
                <th width="4%">No</th>
                <th width="11%">Waktu</th>
                @if(!isset($satker))
                    <th width="15%">Satker</th>
                @endif
                <th width="13%">Kendaraan</th>
                <th width="11%">No. Polisi</th>
                <th width="9%">Jenis BBM</th>
                <th width="15%">Nama Driver</th>
                <th width="10%" class="text-right">Jumlah (L)</th>
                <th width="12%">Petugas</th>
            </tr>
        </thead>
        <tbody>
            @forelse($transaksis as $index => $trx)
            @php
                $isPotong = ($trx->row_type ?? 'pengisian') === 'potong_saldo';
            @endphp
            <tr style="{{ $isPotong ? 'background-color: #fff9e6;' : '' }}">
                <td class="text-center">{{ $index + 1 }}</td>
                <td>
                    {{ \Carbon\Carbon::parse($trx->tanggal)->format('d/m/Y') }}<br>
                    <small>{{ \Carbon\Carbon::parse($trx->tanggal)->format('H:i') }}</small>
                </td>
                @if(!isset($satker))
                    <td>
                        {{ $trx->satker->nama_satker ?? ($trx->kendaraan->satker->nama_satker ?? ($trx->personel->satker->nama_satker ?? '-')) }}
                        @if($isPotong)
                            <br><small style="color: #b7791f; font-weight: bold;">(POTONG SALDO)</small>
                        @endif
                    </td>
                @endif
                <td>{{ $trx->kendaraan?->jenis_kendaraan ?? '-' }}</td>
                <td class="text-center"><b>{{ $trx->kendaraan?->no_polisi ?? $trx->nopol ?? '-' }}</b></td>
                <td class="text-center">{{ $trx->jenis_bbm ?? '-' }}</td>
                <td>
                    @if($isPotong)
                        <small style="color: #666; font-style: italic;">{{ $trx->keterangan }}</small>
                    @else
                        {{ $trx->nama_driver ?? ($trx->personel->nama ?? '-') }}
                    @endif
                </td>
                <td class="text-right">
                    <strong style="color: {{ $isPotong ? '#e53e3e' : '#2f855a' }}">
                        {{ $isPotong ? '-' : '' }}{{ number_format($trx->liter, 0, ',', '.') }}
                    </strong>
                </td>
                <td>{{ $trx->petugas->name ?? ($trx->user->name ?? '-') }}</td>
            </tr>
            @empty
            <tr>
                <td colspan="{{ isset($satker) ? 8 : 9 }}" class="text-center" style="padding: 20px;">Tidak ada data transaksi.</td>
            </tr>
            @endforelse
        </tbody>
    </table>

    <!-- Summary Box -->
    @if(isset($summaryBbm) && $summaryBbm->isNotEmpty())
    <div class="summary-box">
        <table>
            <tr style="background-color: #e0e0e0;">
                <td colspan="2" style="font-weight: bold; text-align: center;">Total Pengisian per Jenis BBM</td>
            </tr>
            @foreach($summaryBbm as $jenis => $total)
            <tr>
                <td>{{ $jenis }}</td>
                <td class="text-right" style="font-weight: bold;">{{ rtrim(rtrim(number_format($total, 2, ',', '.'), '0'), ',') }} L</td>
            </tr>
            @endforeach
        </table>
    </div>
    @endif


    @include('components.pdf-signature')
</body>
</html>
