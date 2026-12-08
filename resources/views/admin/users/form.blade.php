@php
    $editing = $account !== null;
    $roles = [
        'super_admin' => 'Super Admin',
        'pimpinan' => 'Pimpinan',
        'admin_satker' => 'Admin Satker',
        'petugas_bbm' => 'Petugas BBM',
        'personel' => 'Personel',
    ];
@endphp

<x-admin-form-panel :title="$editing ? 'Edit Pengguna' : 'Tambah Pengguna'" class="max-w-3xl">
    <form action="{{ $editing ? route('admin.users.update', $account) : route('admin.users.store') }}" method="POST" class="space-y-5">
        @csrf
        @if ($editing)
            @method('PUT')
        @endif

        <fieldset class="min-w-0">
            <legend class="mb-2.5 text-xs font-bold text-slate-600 dark:text-slate-300">Informasi akun</legend>
            <div class="grid gap-3.5 sm:grid-cols-2">
                <div class="min-w-0">
                    <x-input-label for="name" value="Nama lengkap" />
                    <x-text-input type="text" name="name" id="name" autocomplete="name" maxlength="255" required
                        class="mt-1.5 min-h-11 w-full text-sm" :value="old('name', $account?->name)" />
                    <x-input-error :messages="$errors->get('name')" class="mt-1.5 dark:text-rose-300" />
                </div>
                <div class="min-w-0">
                    <x-input-label for="email" value="Email" />
                    <x-text-input type="email" name="email" id="email" autocomplete="email" maxlength="255" required
                        class="mt-1.5 min-h-11 w-full text-sm" :value="old('email', $account?->email)" />
                    <x-input-error :messages="$errors->get('email')" class="mt-1.5 dark:text-rose-300" />
                </div>
                <div class="min-w-0">
                    <x-input-label for="username" value="Nama pengguna (opsional)" />
                    <x-text-input type="text" name="username" id="username" autocomplete="username"
                        class="mt-1.5 min-h-11 w-full text-sm" :value="old('username', $account?->username)" />
                    <x-input-error :messages="$errors->get('username')" class="mt-1.5 dark:text-rose-300" />
                </div>
            </div>
        </fieldset>

        <fieldset class="min-w-0">
            <legend class="mb-2.5 text-xs font-bold text-slate-600 dark:text-slate-300">Akses</legend>
            <div class="grid gap-3.5 sm:grid-cols-2">
                <div class="min-w-0">
                    <x-input-label for="role" value="Peran" />
                    <div class="mt-1.5">
                        <select name="role" id="role" class="tom-select min-h-11 w-full rounded-xl border-slate-200 bg-white text-sm text-slate-800 dark:border-white/10 dark:bg-slate-800 dark:text-white" required>
                            @foreach ($roles as $role => $name)
                                <option value="{{ $role }}" @selected(old('role', $account?->role ?? 'super_admin') === $role)>{{ $name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <x-input-error :messages="$errors->get('role')" class="mt-1.5 dark:text-rose-300" />
                </div>
                <div class="min-w-0">
                    <x-input-label for="satker_id" value="Satker (opsional)" />
                    <div class="mt-1.5">
                        <select name="satker_id" id="satker_id" class="tom-select min-h-11 w-full rounded-xl border-slate-200 bg-white text-sm text-slate-800 dark:border-white/10 dark:bg-slate-800 dark:text-white">
                            <option value="">Tanpa satker</option>
                            @foreach ($satkers as $satker)
                                <option value="{{ $satker->id }}" @selected((string) old('satker_id', $account?->satker_id) === (string) $satker->id)>{{ $satker->nama_satker }}</option>
                            @endforeach
                        </select>
                    </div>
                    <x-input-error :messages="$errors->get('satker_id')" class="mt-1.5 dark:text-rose-300" />
                </div>
            </div>
        </fieldset>

        <fieldset class="min-w-0">
            <legend class="mb-2.5 text-xs font-bold text-slate-600 dark:text-slate-300">Keamanan</legend>
            <div class="grid gap-3.5 sm:grid-cols-2">
                <div class="min-w-0">
                    <x-input-label for="password" value="Kata sandi" />
                    <x-text-input type="password" name="password" id="password" autocomplete="new-password" minlength="8"
                        aria-describedby="user-password-hint" class="mt-1.5 min-h-11 w-full text-sm" :required="!$editing" />
                    <p id="user-password-hint" class="mt-1.5 text-xs text-slate-500 dark:text-slate-400">
                        {{ $editing ? 'Kosongkan jika kata sandi tetap sama.' : 'Minimal 8 karakter.' }}
                    </p>
                    <x-input-error :messages="$errors->get('password')" class="mt-1.5 dark:text-rose-300" />
                </div>
                <div class="min-w-0">
                    <x-input-label for="password_confirmation" value="Konfirmasi kata sandi" />
                    <x-text-input type="password" name="password_confirmation" id="password_confirmation" autocomplete="new-password"
                        class="mt-1.5 min-h-11 w-full text-sm" :required="!$editing" />
                    <x-input-error :messages="$errors->get('password_confirmation')" class="mt-1.5 dark:text-rose-300" />
                </div>
            </div>
        </fieldset>

        <div class="flex flex-wrap items-center justify-end gap-2 border-t border-slate-200 pt-4 dark:border-white/10">
            <a href="{{ route('admin.users.index') }}" class="inline-flex min-h-11 items-center rounded-xl border border-slate-200 px-4 text-sm font-semibold text-slate-700 hover:bg-slate-50 dark:border-white/10 dark:text-slate-200 dark:hover:bg-slate-800">Batal</a>
            <x-primary-button class="min-h-11 justify-center">{{ $editing ? 'Simpan Perubahan' : 'Tambah Pengguna' }}</x-primary-button>
        </div>
    </form>
</x-admin-form-panel>
