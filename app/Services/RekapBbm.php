<?php

namespace App\Services;

use App\Models\Hutang;
use App\Models\RendisBbm;
use App\Models\RendisKendaraan;
use App\Models\RiwayatTopup;
use App\Models\RiwayatTransferAntarPersonel;
use App\Models\RiwayatTransferSaldoPersonel;
use App\Models\Satker;
use App\Models\TransaksiBbm;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class RekapBbm
{
    private const REFERENSI_TOPUP = ['kendaraan_id' => 'kendaraans', 'personel_id' => 'personels'];

    private const REFERENSI_TRANSFER = [
        'tujuan_kendaraan_id' => 'kendaraans',
        'kendaraan_id' => 'kendaraans',
        'personel_id' => 'personels',
    ];

    private const REFERENSI_ANTAR_PERSONEL = [
        'sender_id' => 'personels',
        'receiver_id' => 'personels',
        'target_kendaraan_id' => 'kendaraans',
    ];

    public function tahunan(Request $request): array
    {
        $request->validate(['year' => 'sometimes|required|integer|between:1900,9998']);

        $year = $this->tahun($request, 'year');
        $start = CarbonImmutable::create($year, 1, 1, 0, 0, 0, 'Asia/Makassar');
        $data = $this->hitung($request->user(), $start, $start->addYear());

        return $data + compact('year') + ['availableYears' => $this->pilihanTahun($year)];
    }

    public function triwulan(Request $request): array
    {
        [$tahun, $triwulan, $start, $end] = $this->periodeTriwulan($request, 1);
        $periodeLabel = $start->translatedFormat('F').'-'.$end->subDay()->translatedFormat('F Y');
        $data = $this->hitung($request->user(), $start, $end);

        return $data + [
            'tahun' => $tahun,
            'triwulan' => $triwulan,
            'periodeLabel' => $periodeLabel,
            'availableYears' => $this->pilihanTahun($tahun),
        ];
    }

    public function pendapatanTriwulanSatker(Request $request): array
    {
        $user = $request->user();
        abort_unless($user->role === 'admin_satker' && $user->satker, 403);

        $satker = $user->satker;
        [$tahun, $triwulan, $start] = $this->periodeTriwulan($request, now('Asia/Makassar')->quarter);
        $months = [];
        for ($offset = 0; $offset < 3; $offset++) {
            $month = $start->addMonths($offset);
            $months[$month->format('Y-m')] = $month->translatedFormat('F');
        }

        $triwulanRendis = collect(array_keys(RendisBbm::$twBulanMap))
            ->keyBy(fn (string $label, int $offset) => $offset + 1);
        $rendisTahun = RendisBbm::withoutGlobalScope('year_filter')
            ->where('tahun', $tahun)
            ->where(fn (Builder $query) => $query->whereNull('satker_id')->orWhere('satker_id', $satker->id));
        $rencana = (clone $rendisTahun)->where('triwulan', $triwulanRendis[$triwulan])
            ->latest('created_at')->orderByDesc('id')->first(['id']);
        $rendisKendaraan = RendisKendaraan::where('rendis_bbm_id', $rencana?->id)
            ->whereHas('kendaraan', fn (Builder $query) => $query->where('satker_id', $satker->id))
            ->with('kendaraan:id,kategori_kendaraan,jenis_kendaraan,no_polisi')
            ->orderBy('id')
            ->get([
                'id', 'kendaraan_id', 'uraian', 'jenis_bbm',
                'liter_per_hari', 'liter_per_hari_b2', 'liter_per_hari_b3',
                'bulan1_total', 'bulan2_total', 'bulan3_total',
            ]);

        $allBbmTypes = ['Pertamax', 'Pertamina Dex'];
        $totals = [];
        $monthKeys = array_keys($months);
        $rows = $rendisKendaraan->map(function (RendisKendaraan $rendis) use ($monthKeys, &$totals) {
            $kendaraan = $rendis->kendaraan;
            $jenis = $rendis->jenis_bbm === 'pertamax' ? 'Pertamax' : 'Pertamina Dex';
            $volume = [];
            foreach ([$rendis->bulan1_total, $rendis->bulan2_total, $rendis->bulan3_total] as $offset => $liter) {
                $bulan = $monthKeys[$offset];
                $volume[$bulan] = [$jenis => $liter];
                $totals[$bulan][$jenis] = ($totals[$bulan][$jenis] ?? 0) + $liter;
            }

            return [
                'uraian' => $rendis->uraian ?? $kendaraan?->kategori_kendaraan ?? 'Operasional',
                'nama' => $kendaraan?->jenis_kendaraan,
                'nopol' => $kendaraan?->no_polisi,
                'indeks' => array_combine($monthKeys, $rendis->indeksPerBulan()),
                'volume' => $volume,
            ];
        });

        $adaIndeksRendis = $rendisKendaraan->isNotEmpty();
        $triwulanDenganIndeks = collect();
        if (!$adaIndeksRendis) {
            $tersedia = $rendisTahun
                ->whereHas('rendisKendaraans.kendaraan', fn (Builder $query) => $query->where('satker_id', $satker->id))
                ->distinct()->pluck('triwulan');
            $triwulanDenganIndeks = $triwulanRendis->filter(fn (string $label) => $tersedia->contains($label));
        }

        return compact('satker', 'tahun', 'triwulan', 'months', 'allBbmTypes', 'rows', 'totals', 'adaIndeksRendis', 'triwulanDenganIndeks')
            + ['availableYears' => $this->pilihanTahun($tahun)];
    }

    private function periodeTriwulan(Request $request, int $defaultTriwulan): array
    {
        $request->validate([
            'tahun' => 'sometimes|required|integer|between:1900,9998',
            'triwulan' => 'sometimes|required|integer|between:1,4',
        ]);

        $tahun = $this->tahun($request, 'tahun');
        $triwulan = $request->integer('triwulan', $defaultTriwulan);
        $bulan = ($triwulan - 1) * 3 + 1;
        $start = CarbonImmutable::create($tahun, $bulan, 1, 0, 0, 0, 'Asia/Makassar');

        return [$tahun, $triwulan, $start, $start->addMonths(3)];
    }

    private function sumberPendapatan(): array
    {
        return [
            [$this->riwayatTopup()->where('riwayat_topups.tipe', 'masuk'), self::REFERENSI_TOPUP],
            [RiwayatTransferSaldoPersonel::withoutGlobalScope('year_filter'), self::REFERENSI_TRANSFER],
            [RiwayatTransferAntarPersonel::withoutGlobalScope('year_filter'), self::REFERENSI_ANTAR_PERSONEL],
        ];
    }

    private function riwayatTopup(): Builder
    {
        return RiwayatTopup::withoutGlobalScopes(['year_filter', 'hide_developer_topup_history']);
    }

    private function tahun(Request $request, string $key): int
    {
        return $request->integer($key, (int) $request->session()->get('filter_tahun', now('Asia/Makassar')->year));
    }

    private function pilihanTahun(int $tahun): Collection
    {
        $sekarang = now('Asia/Makassar')->year;

        return collect(range($sekarang - 5, $sekarang))
            ->push($tahun)
            ->unique()
            ->sortDesc()
            ->values();
    }

    private function hitung(User $user, CarbonImmutable $start, CarbonImmutable $end): array
    {
        $semuaSatker = $user->role === 'super_admin';
        abort_unless($semuaSatker || $user->satker, 403);

        $satkers = $semuaSatker
            ? Satker::orderBy('nama_satker')->get()
            : collect([$user->satker]);
        $satkerName = $semuaSatker ? 'Seluruh Satker' : $user->satker->nama_satker;
        $satkerIds = $satkers->pluck('id');
        $transfer = RiwayatTransferSaldoPersonel::withoutGlobalScope('year_filter');
        $masukPerSumber = [];
        foreach ($this->sumberPendapatan() as [$query, $referensi]) {
            $masukPerSumber[$query->getModel()->getTable()] = $this->jumlah(
                $query, 'created_at', 'jumlah', $satkerIds, $start, $end, $referensi
            );
        }
        $masuk = collect($masukPerSumber)->collapse();

        // Transfer internal dicatat pada kedua sisi agar tidak menambah saldo total Satker.
        $transferKeluar = $transfer->where(function (Builder $query) {
            $query->whereNotNull('riwayat_transfer_saldo_personels.kendaraan_id')
                ->orWhereNotNull('riwayat_transfer_saldo_personels.personel_id')
                // Sumber kendaraan dapat kosong pada riwayat kendaraan yang sudah dihapus.
                ->orWhereRaw('LOWER(riwayat_transfer_saldo_personels.keterangan) LIKE ?', ['transfer saldo bbm dari kendaraan (%']);
        });

        // Pemakaian BON dicatat pada tanggal pengambilan. Pelunasan hanya mengurangi saldo kendaraan.
        $potong = $this->riwayatTopup()->where('riwayat_topups.tipe', 'keluar')
            ->whereRaw("LOWER(TRIM(COALESCE(riwayat_topups.keterangan, ''))) NOT LIKE ?", ['pelunasan bon hutang%'])
            ->whereRaw("LOWER(TRIM(COALESCE(riwayat_topups.keterangan, ''))) NOT LIKE ?", ['pelunasan otomatis bon hutang%']);

        $keluar = collect([
            $this->jumlah(TransaksiBbm::withoutGlobalScope('year_filter'), 'tanggal', 'liter', $satkerIds, $start, $end, self::REFERENSI_TOPUP),
            $this->jumlah(Hutang::withoutGlobalScope('year_filter'), 'tanggal_bon', 'jumlah_bon', $satkerIds, $start, $end),
            $this->jumlah($potong, 'created_at', 'jumlah', $satkerIds, $start, $end, self::REFERENSI_TOPUP),
            $this->jumlah($transferKeluar, 'created_at', 'jumlah', $satkerIds, $start, $end, self::REFERENSI_TRANSFER),
            $masukPerSumber['riwayat_transfer_antar_personels'],
        ])->collapse();

        $allBbmTypes = $this->jenisBbm($masuk->concat($keluar));

        $pendapatan = $this->perSatker($masuk);
        $pemakaian = $this->perSatker($keluar);
        $sisaBbm = [];
        $total = [];
        foreach ($allBbmTypes as $jenis) {
            $total['pendapatan'][$jenis] = 0;
            $total['pemakaian'][$jenis] = 0;
            foreach ($satkers as $satker) {
                $masukLiter = $pendapatan[$satker->id][$jenis] ?? 0;
                $keluarLiter = $pemakaian[$satker->id][$jenis] ?? 0;
                $sisaBbm[$satker->id][$jenis] = round($masukLiter - $keluarLiter, 2);
                $total['pendapatan'][$jenis] += $masukLiter;
                $total['pemakaian'][$jenis] += $keluarLiter;
            }
            $total['pendapatan'][$jenis] = round($total['pendapatan'][$jenis], 2);
            $total['pemakaian'][$jenis] = round($total['pemakaian'][$jenis], 2);
            $total['sisa'][$jenis] = round($total['pendapatan'][$jenis] - $total['pemakaian'][$jenis], 2);
        }

        return compact('satkers', 'satkerName', 'allBbmTypes', 'pendapatan', 'pemakaian', 'sisaBbm', 'total');
    }

    private function jumlah(
        Builder $query,
        string $tanggal,
        string $volume,
        Collection $satkerIds,
        CarbonImmutable $start,
        CarbonImmutable $end,
        array $referensi = [],
    ): Collection {
        $table = $query->getModel()->getTable();

        return $this->kueriMutasi($query, $tanggal, $satkerIds, $start, $end, $referensi)
            ->selectRaw("SUM($table.$volume) AS total")
            ->groupBy("$table.satker_id", 'bbm')
            ->toBase()->get();
    }

    private function kueriMutasi(
        Builder $query,
        string $tanggal,
        Collection $satkerIds,
        CarbonImmutable $start,
        CarbonImmutable $end,
        array $referensi,
    ): Builder {
        $table = $query->getModel()->getTable();
        $jenis = "NULLIF(TRIM($table.jenis_bbm), '')";
        foreach ($referensi as $foreignKey => $relatedTable) {
            $alias = 'bbm_'.$foreignKey;
            $query->leftJoin("$relatedTable as $alias", "$alias.id", '=', "$table.$foreignKey");
            $jenis .= ", NULLIF(TRIM($alias.jenis_bbm), '')";
        }
        $jenis = "UPPER(COALESCE($jenis, 'TANPA JENIS'))";

        return $query->whereIn("$table.satker_id", $satkerIds)
            ->where("$table.$tanggal", '>=', $start->toDateString())
            ->where("$table.$tanggal", '<', $end->toDateString())
            ->selectRaw("$table.satker_id, $jenis AS bbm");
    }

    private function perSatker(Collection $rows): array
    {
        return $rows->groupBy('satker_id')->map(fn (Collection $satker) => $satker->groupBy('bbm')
            ->mapWithKeys(fn (Collection $bbm, string $jenis) => [
                $this->labelBbm($jenis) => round($bbm->sum('total'), 2),
            ]))->toArray();
    }

    private function jenisBbm(Collection $mutasi): array
    {
        return $mutasi->pluck('bbm')->merge(['PERTAMAX', 'PERTAMINA DEX'])->unique()->sort()->values()
            ->map($this->labelBbm(...))->all();
    }

    private function labelBbm(string $jenis): string
    {
        return match ($jenis) {
            'PERTAMAX' => 'Pertamax',
            'PERTAMINA DEX' => 'Pertamina Dex',
            default => $jenis,
        };
    }
}
