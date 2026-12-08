<x-app-layout>
    <x-admin-form-panel title="Laporan Transaksi BBM" class="max-w-3xl">
        <form action="{{ route('admin.reports.generate') }}" method="POST" target="_blank" class="space-y-4">
            @csrf
            <div class="grid gap-3.5 sm:grid-cols-2 lg:grid-cols-3">
                <div class="min-w-0">
                    <x-input-label for="start_date" value="Tanggal mulai" />
                    <x-text-input type="date" name="start_date" id="start_date" class="flatpickr mt-1.5 min-h-11 w-full text-sm" required />
                </div>
                <div class="min-w-0">
                    <x-input-label for="end_date" value="Tanggal selesai" />
                    <x-text-input type="date" name="end_date" id="end_date" class="flatpickr mt-1.5 min-h-11 w-full text-sm" required />
                </div>
                <div class="min-w-0">
                    <x-input-label for="type" value="Format" />
                    <div class="mt-1.5">
                        <select name="type" id="type" class="tom-select min-h-11 w-full rounded-xl border-slate-200 bg-white text-sm text-slate-800 dark:border-white/10 dark:bg-slate-800 dark:text-white" required>
                            <option value="pdf">PDF</option>
                            <option value="excel">Excel</option>
                        </select>
                    </div>
                </div>
            </div>
            <div class="flex justify-end border-t border-slate-200 pt-4 dark:border-white/10">
                <x-primary-button class="min-h-11">Unduh Laporan</x-primary-button>
            </div>
        </form>
    </x-admin-form-panel>
</x-app-layout>
