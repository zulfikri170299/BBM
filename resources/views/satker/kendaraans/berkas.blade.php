<x-app-layout>
    <main class="mx-auto max-w-4xl px-4 py-6 sm:px-6">
        <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
            <a href="{{ route($routePrefix.'.kendaraans.index') }}"
                class="rounded-lg px-3 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-100 dark:text-slate-200 dark:hover:bg-slate-800">
                &larr; Daftar Kendaraan
            </a>
            <a href="{{ route($routePrefix.'.kendaraans.pdf', $kendaraan) }}"
                class="inline-flex items-center gap-2 rounded-lg bg-brand-primary px-4 py-2 text-sm font-bold text-white transition-colors hover:bg-blue-700">
                <svg aria-hidden="true" class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v12m-4-4 4 4 4-4M4 16v4h16v-4"/>
                </svg>
                Download PDF
            </a>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-3 text-slate-900 shadow-sm sm:p-6">
            @include('satker.kendaraans.berkas-tabel', [
                'fotoSrc' => $kendaraan->foto_path ? route($routePrefix.'.kendaraans.foto', $kendaraan) : null,
            ])
        </div>
    </main>
</x-app-layout>
