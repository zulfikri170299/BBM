@php($isianKosong = $kendaraan->dataWajibYangBelumLengkap())

@if($isianKosong)
    @php($peringatan = 'Data kendaraan belum lengkap. Lengkapi '.implode(', ', $isianKosong).'.')
    @if($blokirKendaraanAktif ?? false)
        @php($peringatan = 'Penggunaan saldo diblokir. Top up dan transfer antar kendaraan tetap bisa diterima. '.$peringatan)
    @endif
    <svg class="h-4 w-4 shrink-0" role="img" aria-label="{{ $peringatan }}"
        viewBox="0 0 24 24" fill="#facc15">
        <title>{{ $peringatan }}</title>
        <path d="M10.3 4.4a2 2 0 0 1 3.4 0l8.4 14a2 2 0 0 1-1.7 3H3.6a2 2 0 0 1-1.7-3l8.4-14Z"/>
        <path d="M12 8.5v5m0 3.5h.01" fill="none" stroke="#422006" stroke-linecap="round" stroke-width="2"/>
    </svg>
    @if($blokirKendaraanAktif ?? false)
        <span class="hidden shrink-0 text-xs font-semibold text-amber-700 dark:text-amber-300 sm:inline">Diblokir</span>
    @endif
@endif
