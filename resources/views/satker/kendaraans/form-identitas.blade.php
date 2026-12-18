@php
    $usulanEdit = $usulanEdit ?? [];
    $nilaiForm = fn ($field) => old($field, $usulanEdit[$field] ?? $kendaraan->{$field} ?? null);
    $fotoAktif = $kendaraan->foto_path ?? null;
    $fotoUsulan = $usulanEdit['foto_path'] ?? null;
    $kunciBbm = $kunciBbm ?? false;
    $statusFoto = $fotoUsulan ? 'Foto pengajuan tersimpan' : ($fotoAktif ? 'Foto saat ini tersimpan' : 'Belum ada foto dipilih');
    $labelClass = 'block text-xs sm:text-sm font-semibold text-slate-700 dark:text-slate-300 mb-2';
    $inputClass = 'w-full min-w-0 px-2 py-3 sm:px-4 bg-white dark:bg-slate-900 border border-slate-200 dark:border-white/10 rounded-xl text-sm text-slate-800 dark:text-slate-200 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20';
@endphp

@foreach([
    ['no_polisi', 'Nomor Polisi', 'Contoh: B 1234 XYZ', 20],
    ['jenis_kendaraan', 'Jenis Kendaraan', 'Contoh: Fortuner', 255],
    ['nomor_rangka', 'Nomor Rangka', '', 100],
    ['nomor_mesin', 'Nomor Mesin', '', 100],
] as [$field, $label, $placeholder, $max])
    <div class="min-w-0">
        <label for="{{ $field }}" class="{{ $labelClass }}">{{ $label }} <span class="text-red-500">*</span></label>
        <input type="text" id="{{ $field }}" name="{{ $field }}" value="{{ $nilaiForm($field) }}" maxlength="{{ $max }}"
            placeholder="{{ $placeholder }}" required class="{{ $inputClass }}">
        @error($field)
            <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
        @enderror
    </div>
@endforeach

<div class="min-w-0">
    <label for="roda" class="{{ $labelClass }}">Roda Kendaraan <span class="text-red-500">*</span></label>
    <select id="roda" name="roda" data-custom-select required class="{{ $inputClass }}">
        <option value="">Pilih jenis roda</option>
        @foreach(['R2', 'R4', 'R6', 'Non Kendaraan'] as $roda)
            <option value="{{ $roda }}" @selected($nilaiForm('roda') === $roda)>{{ $roda }}</option>
        @endforeach
    </select>
    @error('roda')
        <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
    @enderror
</div>

<div class="min-w-0">
    <label for="cc" class="{{ $labelClass }}">CC Kendaraan <span class="text-red-500">*</span></label>
    <input type="text" id="cc" name="cc" value="{{ $nilaiForm('cc') }}" maxlength="50" placeholder="Contoh: 1500" required class="{{ $inputClass }}">
    @error('cc')
        <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
    @enderror
</div>

<fieldset class="min-w-0">
    <legend class="{{ $labelClass }}">Jenis BBM <span class="text-red-500">*</span></legend>
    @if($kunciBbm)
        <p class="{{ $inputClass }}">{{ $kendaraan->jenis_bbm }}</p>
        <input type="hidden" name="jenis_bbm" value="{{ $kendaraan->jenis_bbm }}">
        <p class="mt-2 text-xs text-amber-600">Jenis BBM terkunci selama kendaraan masih memiliki saldo.</p>
    @else
        <div class="grid grid-cols-2 gap-3">
            @foreach(['Pertamax', 'Pertamina Dex'] as $bbm)
                <label class="relative cursor-pointer">
                    <input type="radio" name="jenis_bbm" value="{{ $bbm }}" class="peer sr-only" @checked($nilaiForm('jenis_bbm') === $bbm) required>
                    <span class="flex items-center justify-center px-2 py-3 border-2 border-slate-200 dark:border-white/10 rounded-xl text-sm font-medium text-slate-600 dark:text-slate-400 peer-checked:border-indigo-500 peer-checked:bg-indigo-50 peer-checked:text-indigo-700 peer-focus-visible:ring-2 peer-focus-visible:ring-indigo-500 dark:bg-slate-800/50">{{ $bbm }}</span>
                </label>
            @endforeach
        </div>
    @endif
    @error('jenis_bbm')
        <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
    @enderror
</fieldset>

@foreach([
    ['kode_barang_siman', 'Kode Barang pada Aplikasi SIMAN', 64],
    ['nup_siman', 'NUP pada Aplikasi SIMAN', 32],
] as [$field, $label, $max])
    <div class="min-w-0">
        <label for="{{ $field }}" class="{{ $labelClass }}">{{ $label }} <span class="text-red-500">*</span></label>
        <input type="text" id="{{ $field }}" name="{{ $field }}" value="{{ $nilaiForm($field) }}" maxlength="{{ $max }}" required class="{{ $inputClass }}">
        @error($field)
            <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
        @enderror
    </div>
@endforeach

<div class="min-w-0">
    <label for="foto" class="{{ $labelClass }}">Foto Kendaraan Tampak Depan @if(!$fotoAktif && !$fotoUsulan)<span class="text-red-500">*</span>@endif</label>
    <div class="relative" x-data="{ namaFoto: '' }">
        <input type="file" id="foto" name="foto" accept=".jpg,.jpeg,.png,.webp" @required(!$fotoAktif && !$fotoUsulan)
            aria-describedby="foto-keterangan foto-status{{ $errors->has('foto') ? ' foto-error' : '' }}"
            @if($errors->has('foto')) aria-invalid="true" @endif
            class="peer absolute inset-0 z-10 h-full w-full cursor-pointer opacity-0"
            @change="namaFoto = $event.target.files[0]?.name || ''">
        <div class="flex min-w-0 items-center gap-3 rounded-xl border border-slate-200 bg-white p-2 dark:border-white/10 dark:bg-slate-900 peer-focus-visible:ring-2 peer-focus-visible:ring-indigo-500">
            <span class="inline-flex shrink-0 items-center gap-2 rounded-lg bg-indigo-600 px-3 py-2 text-xs font-semibold text-white">
                <svg aria-hidden="true" class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 16V4m-4 4 4-4 4 4M4 16v3a1 1 0 0 0 1 1h14a1 1 0 0 0 1-1v-3"/>
                </svg>
                Pilih Foto
            </span>
            <span id="foto-status" role="status" class="min-w-0 truncate text-xs text-slate-600 dark:text-slate-300"
                x-text="namaFoto || $el.dataset.awal" :title="namaFoto || $el.dataset.awal"
                data-awal="{{ $statusFoto }}"
            >{{ $statusFoto }}</span>
        </div>
    </div>
    <p id="foto-keterangan" class="mt-2 text-xs text-slate-500 dark:text-slate-400">JPG, PNG, atau WebP. Maksimal 5 MB.
        @if($fotoUsulan)
            Foto pengajuan sudah tersimpan. Pilih foto jika ingin menggantinya.
        @elseif($fotoAktif)
            Biarkan kosong untuk memakai foto saat ini.
        @endif
    </p>
    @if($fotoUsulan)
        <a href="{{ route('satker.kendaraans.foto', ['kendaraan' => $kendaraan, 'usulan' => 1]) }}"
            target="_blank" rel="noopener" class="mt-2 inline-block text-sm font-semibold text-indigo-600 dark:text-indigo-400">Lihat foto pengajuan</a>
    @elseif($fotoAktif)
        <a href="{{ route((request()->routeIs('admin.*') ? 'admin' : 'satker').'.kendaraans.foto', $kendaraan) }}"
            target="_blank" rel="noopener" class="mt-2 inline-block text-sm font-semibold text-indigo-600 dark:text-indigo-400">Lihat foto saat ini</a>
    @endif
    @error('foto')
        <p id="foto-error" class="mt-2 text-sm text-red-600">{{ $message }}</p>
    @enderror
</div>
