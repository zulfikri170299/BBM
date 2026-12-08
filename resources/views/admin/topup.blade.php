<x-app-layout>
    <x-admin-form-panel title="Top-up BBM Global" class="max-w-2xl">
        @if (session('success'))
            <p role="status" class="mb-4 rounded-xl border border-emerald-200 bg-emerald-50 p-3 text-sm text-emerald-800 dark:border-emerald-500/30 dark:bg-emerald-500/10 dark:text-emerald-200">{{ session('success') }}</p>
        @endif

        <p class="mb-4 rounded-xl border border-amber-200 bg-amber-50 p-3 text-sm text-amber-900 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-200">Saldo BBM akan ditambahkan ke seluruh kendaraan terdaftar.</p>

        <form action="{{ route('admin.topup.process') }}" method="POST" class="space-y-4">
            @csrf
            <div class="grid gap-3.5 sm:grid-cols-2">
                <div class="min-w-0">
                    <x-input-label for="amount" value="Jumlah (liter)" />
                    <x-text-input type="number" name="amount" id="amount" inputmode="numeric" min="1" step="1" required
                        :value="old('amount')" class="mt-1.5 min-h-11 w-full text-sm" />
                    <x-input-error :messages="$errors->get('amount')" class="mt-1.5 dark:text-rose-300" />
                </div>
                <div class="min-w-0">
                    <x-input-label for="topup_password" value="Kata sandi top-up" />
                    <x-text-input type="password" name="topup_password" id="topup_password" required class="mt-1.5 min-h-11 w-full text-sm" />
                    <x-input-error :messages="$errors->get('topup_password')" class="mt-1.5 dark:text-rose-300" />
                    @if (!auth()->user()->topup_password)
                        <p class="mt-1.5 text-xs text-red-600 dark:text-rose-300">
                            <a href="{{ route('profile.edit') }}" class="font-semibold underline">Atur kata sandi top-up</a> di profil.
                        </p>
                    @endif
                </div>
            </div>
            <div class="flex justify-end border-t border-slate-200 pt-4 dark:border-white/10">
                <x-primary-button class="min-h-11" data-confirm="Tambahkan saldo BBM ke seluruh kendaraan terdaftar?">Proses Top-up</x-primary-button>
            </div>
        </form>
    </x-admin-form-panel>
</x-app-layout>
