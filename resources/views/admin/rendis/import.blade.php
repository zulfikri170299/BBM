<x-app-layout>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <div class="mb-6 flex items-center justify-between">
            <div>
                <h2 class="text-2xl font-bold text-gray-900 dark:text-white">Import Rendis BBM</h2>
                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Buat Rendis BBM massal menggunakan file Excel</p>
            </div>
            <a href="{{ route('admin.rendis.index') }}" class="text-sm font-medium text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-300">&larr; Kembali ke Daftar</a>
        </div>

        @if(session('error'))
            <div class="mb-6 bg-rose-50 dark:bg-rose-900/30 border border-rose-200 dark:border-rose-800 text-rose-600 dark:text-rose-400 px-4 py-3 rounded-xl shadow-sm">
                {{ session('error') }}
            </div>
        @endif

        @if($pendingImport)
            <dialog open x-data="{ processing: false, action: null }"
                x-init="if (typeof $el.showModal === 'function') { $el.close(); $el.showModal() }"
                @cancel.prevent="if (!processing) $refs.cancelImport.click()"
                aria-labelledby="rendis-conflict-title" aria-describedby="rendis-conflict-description"
                class="m-auto max-h-[calc(100%-2rem)] w-[calc(100%-2rem)] max-w-md overflow-y-auto rounded-2xl border border-slate-200 bg-white p-0 text-slate-900 shadow-2xl backdrop:bg-slate-950/65 backdrop:backdrop-blur-sm dark:border-white/10 dark:bg-slate-800 dark:text-white">
                <div class="p-5 sm:p-6">
                    <div class="flex items-start gap-3.5">
                        <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-amber-100 text-amber-700 dark:bg-amber-400/15 dark:text-amber-300">
                            <svg aria-hidden="true" class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m0 3.75h.01M10.29 4.86 2.82 17.37A1.75 1.75 0 0 0 4.32 20h15.36a1.75 1.75 0 0 0 1.5-2.63L13.71 4.86a2 2 0 0 0-3.42 0Z" />
                            </svg>
                        </span>
                        <div class="min-w-0">
                            <h3 id="rendis-conflict-title" class="text-lg font-black leading-tight">Data Rendis Sudah Ada</h3>
                            <p class="mt-1.5 text-sm font-semibold text-slate-700 dark:text-slate-200">{{ $pendingImport['message'] }}</p>
                        </div>
                    </div>
                    <p id="rendis-conflict-description" class="mt-4 text-sm leading-relaxed text-slate-600 dark:text-slate-400">
                        Perbarui data periode ini dengan file Excel yang baru diunggah?
                    </p>
                </div>

                <form action="{{ route('admin.rendis.import.resolve') }}" method="POST" data-turbo="false"
                    :aria-busy="processing"
                    @submit="if (processing) { $event.preventDefault() } else { action = $event.submitter?.value; processing = true }"
                    class="flex flex-col-reverse gap-2.5 border-t border-slate-200 bg-slate-50 px-5 py-4 dark:border-white/10 dark:bg-slate-900/35 sm:flex-row sm:justify-end sm:px-6">
                    @csrf
                    <input type="hidden" name="token" value="{{ $pendingImport['token'] }}">
                    <button type="submit" name="action_type" value="cancel" x-ref="cancelImport" autofocus
                        :class="{ 'pointer-events-none opacity-60': processing }"
                        class="rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-bold text-slate-700 transition hover:bg-slate-200/70 dark:border-slate-600 dark:text-slate-200 dark:hover:bg-slate-700">
                        Batal
                    </button>
                    <button type="submit" name="action_type" value="update" :class="{ 'pointer-events-none opacity-60': processing }"
                        class="rounded-xl bg-brand-primary px-4 py-2.5 text-sm font-bold text-white transition hover:brightness-110">
                        <span x-show="!processing || action !== 'update'">Perbarui Data Rendis</span>
                        <span x-show="processing && action === 'update'" x-cloak>Memproses…</span>
                    </button>
                </form>
            </dialog>
        @endif

        <div class="bg-white dark:bg-gray-800 shadow-sm rounded-xl border border-gray-200 dark:border-gray-700 p-8">
            
            <div class="mb-8 p-6 bg-blue-50 dark:bg-blue-900/20 border border-blue-200 dark:border-blue-800 rounded-xl">
                <h3 class="text-lg font-semibold text-blue-900 dark:text-blue-100 mb-2">Langkah 1: Download Template</h3>
                <p class="text-blue-700 dark:text-blue-300 text-sm mb-4">
                    Unduh template Excel yang sudah berisi seluruh data kendaraan aktif. Anda hanya perlu mengisi <strong>Triwulan, Tahun, Susut, Hari Operasional</strong> di bagian atas, serta angka <strong>Liter per Hari</strong> untuk masing-masing kendaraan. (Harap <strong>jangan mengubah ID Kendaraan</strong>).
                </p>
                <a href="{{ route('admin.rendis.import.template') }}" class="inline-flex items-center px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium rounded-lg shadow-sm transition-colors">
                    <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path>
                    </svg>
                    Download Template Excel
                </a>
            </div>

            <div class="p-6 bg-gray-50 dark:bg-gray-900/50 border border-gray-200 dark:border-gray-700 rounded-xl">
                <h3 class="text-lg font-semibold text-gray-900 dark:text-gray-100 mb-4">Langkah 2: Upload File Excel</h3>
                <form action="{{ route('admin.rendis.import.process') }}" method="POST" enctype="multipart/form-data" data-turbo="false"
                    x-data="{ showPinModal: false, pinValue: '', processing: false }"
                    @submit="if (processing) { $event.preventDefault() } else { processing = true }">
                    @csrf
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Pilih File Excel (.xlsx)</label>
                        <input type="file" name="file_excel" x-ref="excel" accept=".xlsx, .xls" required class="block w-full text-sm text-gray-500 dark:text-gray-400
                            file:mr-4 file:py-2 file:px-4
                            file:rounded-lg file:border-0
                            file:text-sm file:font-semibold
                            file:bg-red-600 file:text-white
                            hover:file:bg-red-700
                            border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700">
                        @error('file_excel')
                            <p class="mt-1 text-sm text-rose-500">{{ $message }}</p>
                        @enderror
                    </div>
                    @error('pin')
                        <p class="mt-1 text-sm text-rose-500" role="alert">{{ $message }}</p>
                    @enderror
                    <div class="flex justify-end mt-6">
                        <button type="button" @click="if ($refs.excel.reportValidity()) { showPinModal = true; $nextTick(() => $refs.pin.focus()) }" class="inline-flex items-center px-5 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-medium rounded-lg shadow-sm transition-colors">
                            <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"></path>
                            </svg>
                            Upload dan Proses Rendis
                        </button>

                        {{-- MODAL PIN VERIFICATION --}}
                        <div x-show="showPinModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center" x-transition>
                            <div class="fixed inset-0 bg-black/50 backdrop-blur-sm" @click="if (!processing) { showPinModal = false; pinValue = '' }"></div>
                            <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-xl w-full max-w-sm mx-4 z-10 overflow-hidden" @click.stop>
                                <div class="px-6 py-4 border-b border-gray-100 dark:border-gray-700 bg-gray-50/50 dark:bg-gray-800/50">
                                    <h3 class="text-lg font-bold text-gray-900 dark:text-white">Verifikasi PIN</h3>
                                    <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">Masukkan PIN Top Up untuk Proses Import</p>
                                </div>
                                <div class="p-6">
                                    <div class="mb-5">
                                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">PIN Top Up</label>
                                        <input type="password" name="pin" x-model="pinValue" x-ref="pin" :required="showPinModal" autocomplete="off" placeholder="Masukkan PIN..." class="w-full px-4 py-3 text-center text-lg tracking-widest rounded-xl border-gray-300 dark:border-gray-600 bg-white text-slate-900 dark:bg-gray-700 dark:text-white focus:border-emerald-500 focus:ring-emerald-500 shadow-sm">
                                    </div>
                                    <div class="flex gap-3">
                                        <button type="button" @click="if (!processing) { showPinModal = false; pinValue = '' }" class="flex-1 px-4 py-2.5 text-sm font-medium rounded-xl border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">Batal</button>
                                        <button type="submit" :disabled="!pinValue || processing" class="flex-1 px-4 py-2.5 text-sm font-medium rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white shadow-sm transition-colors disabled:opacity-50 disabled:cursor-not-allowed">
                                            <span x-show="!processing">Proses</span>
                                            <span x-show="processing" x-cloak>Memproses file…</span>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </form>
            </div>

        </div>
    </div>

</x-app-layout>
