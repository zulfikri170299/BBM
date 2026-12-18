<x-app-layout>
    <div class="p-2 sm:p-6 lg:p-8 space-y-6">
        <!-- Page Header -->
        <div class="flex items-center gap-4">
            <a href="{{ route('satker.kendaraans.index') }}" class="p-2 bg-slate-50 dark:bg-slate-800 hover:bg-slate-200 rounded-xl text-slate-600 dark:text-slate-400 transition">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path></svg>
            </a>
            <div>
                <h1 class="text-lg sm:text-2xl font-bold text-slate-800 dark:text-white">Tambah Kendaraan</h1>
                <p class="mt-1 text-xs sm:text-base text-slate-600 dark:text-slate-400">Barcode & PIN akan di-generate secara otomatis.</p>
            </div>
        </div>

        <!-- Form Card -->
        <div class="max-w-2xl">
            <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-white/10 shadow-sm p-3 sm:p-8">
                <!-- Auto-generate Info -->
                <div class="mb-3 sm:mb-6 p-2.5 sm:p-4 bg-indigo-50 border border-indigo-100 rounded-xl">
                    <div class="flex items-center gap-3">
                        <div class="p-2 bg-indigo-100 rounded-lg">
                            <svg class="w-5 h-5 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                        </div>
                        <div>
                            <p class="text-sm font-semibold text-indigo-800">Barcode & PIN Otomatis</p>
                            <p class="text-xs text-indigo-600">Barcode dan PIN 6 digit akan di-generate secara otomatis saat kendaraan dibuat.</p>
                        </div>
                    </div>
                </div>

                <form action="{{ route('satker.kendaraans.store') }}" method="POST" enctype="multipart/form-data" class="grid grid-cols-2 gap-x-2 gap-y-3 sm:block sm:space-y-6">
                    @csrf

                    @include('satker.kendaraans.form-identitas')

                    <!-- Submit -->
                    <div class="col-span-full flex items-center gap-3 pt-4">
                        <button type="submit" class="text-sm sm:text-base px-4 py-3 bg-gradient-to-r from-indigo-600 to-indigo-700 text-white font-bold rounded-xl shadow-lg shadow-indigo-500/30 hover:shadow-indigo-500/50 transition-all duration-300 hover:-translate-y-0.5">
                            <span class="flex items-center gap-1.5 sm:gap-2">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                                Tambah Kendaraan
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
