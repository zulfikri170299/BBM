@push('head')
    <style>
        .dark #tanggal_topup { color-scheme: dark; }
        #topup-jumlah { appearance: textfield; }
        #topup-jumlah::-webkit-inner-spin-button,
        #topup-jumlah::-webkit-outer-spin-button { -webkit-appearance: none; margin: 0; }
    </style>
@endpush

@php
    $satkerTopup = $satkers->map(fn ($satker) => ['id' => $satker->id, 'nama' => $satker->nama_satker])->values();
    $kendaraanTopup = $allKendaraans->map(fn ($kendaraan) => [
        'id' => $kendaraan->id,
        'satkerId' => $kendaraan->satker_id,
        'nopol' => $kendaraan->no_polisi,
        'bbm' => $kendaraan->jenis_bbm,
        'saldo' => $kendaraan->saldo,
    ])->values();
    $stokTopup = $adminStocks->pluck('saldo', 'jenis_bbm');
@endphp

<div x-cloak x-data="{
    terbuka: false,
    pilihKendaraan: false,
    satkerId: '',
    kendaraanId: '',
    jumlah: '',
    password: '',
    tanggal: '',
    fokusSebelumnya: null,
    satkers: @js($satkerTopup),
    kendaraan: @js($kendaraanTopup),
    stok: @js($stokTopup),
    hariIni: @js(now('Asia/Makassar')->toDateString()),
    get daftarKendaraan() {
        return this.kendaraan.filter(item => item.satkerId == this.satkerId);
    },
    get kendaraanAktif() {
        return this.kendaraan.find(item => item.id == this.kendaraanId);
    },
    get stokPusat() {
        return Number(this.stok[this.kendaraanAktif?.bbm] ?? 0);
    },
    get bisaSimpan() {
        const jumlah = Number(this.jumlah);
        return Boolean(this.kendaraanAktif && Number.isInteger(jumlah) && jumlah > 0
            && jumlah <= Math.min(10000, this.stokPusat) && this.password && this.tanggal);
    },
    buka(id = '') {
        this.fokusSebelumnya = document.activeElement;
        this.pilihKendaraan = !id;
        this.kendaraanId = id;
        this.satkerId = this.kendaraanAktif?.satkerId ?? '';
        this.jumlah = '';
        this.password = '';
        this.tanggal = this.hariIni;
        this.terbuka = true;
        this.$nextTick(() => {
            this.$refs.topupIsi.scrollTop = 0;
            this.segarkanPilihan();
            this.$refs.topupTutup.focus();
        });
    },
    tutup() {
        this.terbuka = false;
        this.password = '';
        this.fokusSebelumnya?.focus();
    },
    gantiSatker() {
        this.kendaraanId = '';
        this.$nextTick(() => this.segarkanPilihan());
    },
    segarkanPilihan() {
        for (const select of [this.$refs.topupSatker, this.$refs.topupKendaraan]) {
            select.dispatchEvent(new Event('custom-select:refresh'));
        }
    },
    formatLiter(nilai) {
        return new Intl.NumberFormat('id-ID', { maximumFractionDigits: 2 }).format(nilai) + ' L';
    }
}"
    @open-topup.window="buka($event.detail.id)"
    @open-topup-select.window="buka()"
    @turbo:before-cache.window="tutup()">
    <template x-teleport="body">
        <div :class="{ flex: terbuka, hidden: !terbuka }"
            class="fixed inset-0 z-[9999] hidden items-center justify-center bg-slate-950/60 p-3 sm:p-4"
            @click.self="tutup()" @keydown.escape.window="if (terbuka && !$event.defaultPrevented) tutup()">
            <section role="dialog" aria-modal="true" aria-labelledby="judul-topup-kendaraan"
                class="flex max-h-[95vh] w-full max-w-lg flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl dark:border-white/10 dark:bg-slate-900"
                style="max-height: calc(100dvh - 1.5rem)">
                <header class="flex shrink-0 items-center justify-between gap-3 border-b border-slate-200 px-4 py-3 dark:border-white/10 sm:px-5">
                    <div class="flex min-w-0 items-center gap-3">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-emerald-100 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300">
                            <svg aria-hidden="true" class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 5v14M5 12h14"/>
                            </svg>
                        </span>
                        <div class="min-w-0">
                            <h2 id="judul-topup-kendaraan" class="text-base font-bold text-slate-900 dark:text-white">Top Up Saldo</h2>
                            <p class="truncate text-xs text-slate-600 dark:text-slate-400" x-text="kendaraanAktif?.nopol || 'Pilih kendaraan penerima'"></p>
                        </div>
                    </div>
                    <button x-ref="topupTutup" type="button" @click="tutup()" aria-label="Tutup Top Up Saldo"
                        class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg text-slate-600 transition-colors hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800">
                        <svg aria-hidden="true" class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-width="2" d="m6 6 12 12M18 6 6 18"/>
                        </svg>
                    </button>
                </header>

                <form :action="kendaraanId ? '/admin/kendaraans/' + kendaraanId + '/topup' : ''" method="POST"
                    class="flex min-h-0 flex-1 flex-col" @submit="if (!bisaSimpan) $event.preventDefault()">
                    @csrf
                    <input type="hidden" name="kendaraan_id" :value="kendaraanId">

                    <div x-ref="topupIsi" class="min-h-0 flex-1 space-y-4 overflow-y-auto px-4 py-4 sm:px-5">
                        <div class="grid grid-cols-1 gap-3" :class="pilihKendaraan ? 'sm:grid-cols-2' : ''">
                            <div>
                                <label for="tanggal_topup" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">Tanggal Top Up</label>
                                <input type="date" id="tanggal_topup" name="tanggal_topup" x-model="tanggal" required
                                    class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-900 focus:border-emerald-500 focus:ring-emerald-500 dark:border-white/10 dark:bg-slate-800 dark:text-white">
                            </div>
                            <div :class="{ hidden: !pilihKendaraan }" class="min-w-0">
                                <label for="topup-satker" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">Satuan Kerja</label>
                                <select id="topup-satker" x-ref="topupSatker" data-custom-select class="w-full" x-model="satkerId" @change="gantiSatker()">
                                    <option value="">Pilih Satker</option>
                                    <template x-for="item in satkers" :key="item.id">
                                        <option :value="item.id" x-text="item.nama"></option>
                                    </template>
                                </select>
                            </div>
                            <div :class="{ hidden: !pilihKendaraan || !satkerId }" class="col-span-full min-w-0">
                                <label for="topup-kendaraan" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">Kendaraan</label>
                                <select id="topup-kendaraan" x-ref="topupKendaraan" data-custom-select class="w-full" x-model="kendaraanId" :disabled="daftarKendaraan.length === 0">
                                    <option value="" x-text="daftarKendaraan.length ? 'Pilih kendaraan' : 'Tidak ada kendaraan'"></option>
                                    <template x-for="item in daftarKendaraan" :key="item.id">
                                        <option :value="item.id" x-text="item.nopol + ' · ' + item.bbm"></option>
                                    </template>
                                </select>
                            </div>
                        </div>

                        <dl class="grid grid-cols-2 divide-x divide-slate-200 overflow-hidden rounded-xl border border-slate-200 bg-slate-50 dark:divide-white/10 dark:border-white/10 dark:bg-slate-800/50">
                            <div class="min-w-0 px-3 py-2.5">
                                <dt class="text-xs font-medium text-slate-600 dark:text-slate-400">Saldo kendaraan</dt>
                                <dd class="mt-0.5 text-lg font-bold tabular-nums text-slate-900 dark:text-white" x-text="kendaraanAktif ? formatLiter(kendaraanAktif.saldo) : '—'"></dd>
                            </div>
                            <div class="min-w-0 px-3 py-2.5">
                                <dt class="text-xs font-medium text-slate-600 dark:text-slate-400" x-text="kendaraanAktif ? 'Stok pusat · ' + kendaraanAktif.bbm : 'Stok pusat'"></dt>
                                <dd class="mt-0.5 text-lg font-bold tabular-nums text-emerald-700 dark:text-emerald-300" x-text="kendaraanAktif ? formatLiter(stokPusat) : '—'"></dd>
                            </div>
                        </dl>

                        <div>
                            <label for="topup-jumlah" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">Jumlah Top Up</label>
                            <div class="relative">
                                <input type="number" id="topup-jumlah" name="jumlah" x-model="jumlah" inputmode="numeric" min="1"
                                    :max="kendaraanAktif ? Math.min(10000, stokPusat) : 10000" step="1" required placeholder="0"
                                    aria-describedby="topup-unit topup-batas"
                                    class="w-full rounded-xl border border-slate-200 bg-white py-2 pl-3 pr-16 text-lg font-semibold tabular-nums text-slate-900 placeholder:text-slate-400 focus:border-emerald-500 focus:ring-emerald-500 dark:border-white/10 dark:bg-slate-800 dark:text-white">
                                <span id="topup-unit" class="pointer-events-none absolute inset-y-0 right-3 flex items-center text-xs text-slate-600 dark:text-slate-300">Liter</span>
                            </div>
                            <div class="mt-2 grid grid-cols-4 gap-2" aria-label="Pilihan jumlah cepat">
                                <template x-for="pilihan in [5, 10, 15, 20, 25, 30, 40, 50]" :key="pilihan">
                                    <button type="button" @click="jumlah = pilihan" :aria-pressed="Number(jumlah) === pilihan"
                                        :disabled="!kendaraanAktif || pilihan > stokPusat" x-text="pilihan + ' L'"
                                        class="rounded-lg border px-1 py-1.5 text-xs font-semibold transition-colors disabled:cursor-not-allowed disabled:opacity-50"
                                        :class="Number(jumlah) === pilihan ? 'border-emerald-500 bg-emerald-50 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300' : 'border-slate-200 text-slate-700 hover:bg-slate-100 dark:border-white/10 dark:text-slate-300 dark:hover:bg-slate-800'">
                                    </button>
                                </template>
                            </div>
                            <p id="topup-batas" role="status" x-show="kendaraanAktif && (jumlah > stokPusat || stokPusat === 0)"
                                class="mt-2 text-xs font-medium text-rose-700 dark:text-rose-400"
                                x-text="stokPusat === 0 ? 'Stok pusat untuk jenis BBM ini kosong.' : 'Jumlah melebihi stok pusat.'"></p>
                        </div>

                        <div>
                            <label for="topup_password" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">Password Top Up</label>
                            <input type="password" id="topup_password" name="topup_password" x-model="password" required autocomplete="off"
                                placeholder="Masukkan password Top Up"
                                class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:border-emerald-500 focus:ring-emerald-500 dark:border-white/10 dark:bg-slate-800 dark:text-white">
                        </div>
                    </div>

                    <footer class="flex shrink-0 justify-end gap-2 border-t border-slate-200 bg-white px-4 py-3 dark:border-white/10 dark:bg-slate-900 sm:px-5">
                        <button type="button" @click="tutup()"
                            class="rounded-xl border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-700 transition-colors hover:bg-slate-100 dark:border-white/10 dark:text-slate-200 dark:hover:bg-slate-800">Batal</button>
                        <button type="submit" :disabled="!bisaSimpan"
                            class="rounded-xl bg-emerald-600 px-4 py-2 text-sm font-bold text-white transition-colors hover:bg-emerald-700 disabled:cursor-not-allowed disabled:opacity-50">Simpan Top Up</button>
                    </footer>
                </form>
            </section>
        </div>
    </template>
</div>
