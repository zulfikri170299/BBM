@php
    $editing = $unit !== null;
@endphp

<x-admin-form-panel :title="$editing ? 'Edit Satker' : 'Tambah Satker'" class="max-w-2xl">
    <form action="{{ $editing ? route('admin.satkers.update', $unit) : route('admin.satkers.store') }}" method="POST" class="space-y-4">
        @csrf
        @if ($editing)
            @method('PUT')
        @endif

        <div>
            <x-input-label for="nama_satker" value="Nama Satker" />
            <x-text-input type="text" name="nama_satker" id="nama_satker" required
                :value="old('nama_satker', $unit?->nama_satker)" class="mt-1.5 min-h-11 w-full text-sm" />
            <x-input-error :messages="$errors->get('nama_satker')" class="mt-1.5 dark:text-rose-300" />
        </div>

        <div>
            <x-input-label for="alamat" value="Alamat (opsional)" />
            <textarea name="alamat" id="alamat" rows="3"
                class="mt-1.5 w-full rounded-xl border border-slate-200 bg-white text-sm text-slate-800 shadow-sm transition-colors focus:border-brand-primary focus:ring-brand-primary dark:border-white/10 dark:bg-slate-900/50 dark:text-white">{{ old('alamat', $unit?->alamat) }}</textarea>
            <x-input-error :messages="$errors->get('alamat')" class="mt-1.5 dark:text-rose-300" />
        </div>

        <div class="flex flex-wrap items-center justify-end gap-2 border-t border-slate-200 pt-4 dark:border-white/10">
            <a href="{{ route('admin.satkers.index') }}" class="inline-flex min-h-11 items-center rounded-xl border border-slate-200 px-4 text-sm font-semibold text-slate-700 hover:bg-slate-50 dark:border-white/10 dark:text-slate-200 dark:hover:bg-slate-800">Batal</a>
            <x-primary-button class="min-h-11 justify-center">{{ $editing ? 'Simpan Perubahan' : 'Tambah Satker' }}</x-primary-button>
        </div>
    </form>
</x-admin-form-panel>
