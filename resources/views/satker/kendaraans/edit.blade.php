<x-app-layout>
    <div class="p-2 sm:p-6 lg:p-8 space-y-6">
        <!-- Page Header -->
        <div class="flex items-center gap-4">
            <a href="{{ route('satker.kendaraans.index') }}" class="p-2 bg-slate-50 dark:bg-slate-800 hover:bg-slate-200 rounded-xl text-slate-600 dark:text-slate-400 transition">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path></svg>
            </a>
            <div>
                <h1 class="text-2xl font-bold text-slate-800 dark:text-white">Edit Kendaraan</h1>
                <p class="mt-1 text-slate-600 dark:text-slate-400">Ubah data kendaraan {{ $kendaraan->no_polisi }}</p>
            </div>
        </div>

        <!-- Form Card -->
        <div class="max-w-4xl">
            <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-white/10 shadow-sm p-3 sm:p-8">
                <!-- Info -->
                <div class="mb-6 p-4 bg-amber-50 border border-amber-100 rounded-xl">
                    <div class="flex items-center gap-3">
                        <div class="p-2 bg-amber-100 rounded-lg">
                            <svg class="w-5 h-5 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                        </div>
                        <div>
                            <p class="text-sm font-semibold text-amber-800">Perhatian</p>
                            <p class="text-xs text-amber-600">Perubahan data kendaraan (terutama Jenis BBM) dapat mempengaruhi laporan dan transaksi yang sudah ada.</p>
                        </div>
                    </div>
                </div>

                <form action="{{ route('satker.kendaraans.update', $kendaraan) }}" method="POST" enctype="multipart/form-data" class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    @csrf
                    @method('PUT')

                    @if($kendaraan->status_approval === 'ditolak' || !empty($usulanEdit))
                        <p class="col-span-full rounded-xl border border-amber-200 bg-amber-50 p-3 text-sm text-amber-800">
                            @if($kendaraan->status_approval === 'ditolak')
                                <strong class="block">Alasan penolakan: {{ $kendaraan->alasan_penolakan }}</strong>
                                Isian terakhir sudah tersimpan. Perbaiki bagian yang perlu diubah, lalu ajukan ulang.
                            @else
                                Form ini menampilkan isian yang sudah diajukan dan masih menunggu persetujuan Super Admin.
                            @endif
                        </p>
                    @endif

                    @include('satker.kendaraans.form-identitas', ['kunciBbm' => $kendaraan->saldo > 0])

                    <!-- Submit -->
                    <div class="col-span-full flex items-center gap-3 pt-4">
                        <button type="submit" class="px-4 py-3 bg-gradient-to-r from-amber-500 to-amber-600 text-white font-bold rounded-xl shadow-lg shadow-amber-500/30 hover:shadow-amber-500/50 transition-all duration-300 hover:-translate-y-0.5">
                            <span class="flex items-center gap-2">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"></path></svg>
                                {{ $kendaraan->status_approval === 'ditolak' ? 'Ajukan Ulang' : 'Simpan Perubahan' }}
                            </span>
                        </button>
                        <a href="{{ route('satker.kendaraans.index') }}" class="px-4 py-3 bg-slate-50 dark:bg-slate-800 text-slate-600 dark:text-slate-400 font-semibold rounded-xl hover:bg-slate-200 transition">
                            Batal
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
