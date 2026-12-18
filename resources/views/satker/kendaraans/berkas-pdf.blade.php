<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Data Kendaraan {{ $kendaraan->no_polisi }}</title>
    <style>
        @page { margin: 36pt; }
        body { margin: 0; color: #0f172a; font-family: 'DejaVu Sans', sans-serif; font-size: 10pt; }
        .berkas-table { width: 100%; table-layout: auto; border-collapse: collapse; }
        .berkas-table tr { page-break-inside: avoid; }
        .berkas-table th, .berkas-table td { border: 1px solid #64748b; padding: 6pt 8pt; vertical-align: middle; word-wrap: break-word; }
        .berkas-table .berkas-nomor { width: 8%; }
        .berkas-table .berkas-label { width: 42%; }
        .berkas-table .berkas-nilai { width: 50%; }
        .berkas-table th { text-align: left; }
        .berkas-table thead th, .berkas-table td:first-child { text-align: center; }
        .berkas-table h1 { font-size: 18pt; margin: 4pt 0; }
        .berkas-table figure { margin: 3pt 0; text-align: center; }
        .berkas-table figcaption { margin-bottom: 9pt; font-weight: bold; }
        .berkas-table img { display: block; margin: 0 auto; max-width: 100%; }
    </style>
</head>
<body>
    @include('satker.kendaraans.berkas-tabel')
</body>
</html>
