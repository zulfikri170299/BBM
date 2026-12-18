<table class="berkas-table w-full table-fixed border-collapse text-xs sm:text-sm">
    <colgroup>
        <col style="width: 8%">
        <col style="width: 42%">
        <col style="width: 50%">
    </colgroup>
    <thead>
        <tr>
            <th colspan="3" class="border border-slate-500 px-2 py-4 text-center">
                <h1 class="text-lg font-bold sm:text-2xl">DATA KENDARAAN</h1>
            </th>
        </tr>
    </thead>
    <tbody>
        @foreach([
            'JENIS KENDARAAN' => $kendaraan->jenis_kendaraan,
            'NOMOR POLISI' => $kendaraan->no_polisi,
            'NOMOR RANGKA' => $kendaraan->nomor_rangka,
            'NOMOR MESIN' => $kendaraan->nomor_mesin,
            'BAHAN BAKAR' => $kendaraan->jenis_bbm,
            'KODE BARANG PADA APLIKASI SIMAN' => $kendaraan->kode_barang_siman,
            'NUP PADA APLIKASI SIMAN' => $kendaraan->nup_siman,
            'RODA KENDARAAN' => $kendaraan->roda,
            'CC KENDARAAN' => $kendaraan->cc,
        ] as $label => $value)
            <tr>
                <td class="berkas-nomor border border-slate-500 px-1 py-2 text-center">{{ $loop->iteration }}.</td>
                <th scope="row" class="berkas-label border border-slate-500 px-2 py-2 text-left font-semibold">{{ $label }}</th>
                <td class="berkas-nilai break-words border border-slate-500 px-2 py-2">{{ filled($value) ? $value : '—' }}</td>
            </tr>
        @endforeach
        <tr>
            <td colspan="3" class="border border-slate-500 p-4 text-center">
                <figure>
                    <figcaption class="mb-3 font-bold">FOTO KENDARAAN TAMPAK DEPAN</figcaption>
                    @if($fotoSrc)
                        <img src="{{ $fotoSrc }}"
                            alt="Tampak depan kendaraan {{ $kendaraan->no_polisi }}"
                            class="mx-auto max-w-full object-contain" style="max-height: 26rem">
                    @else
                        <p class="py-8 text-slate-600">Foto belum tersedia.</p>
                    @endif
                </figure>
            </td>
        </tr>
    </tbody>
</table>
