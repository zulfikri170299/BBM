<?php

namespace App\Http\Controllers;

use App\Models\Hutang;
use App\Models\Kendaraan;
use App\Models\RiwayatTopup;
use App\Models\RiwayatTransferAntarPersonel;
use App\Models\RiwayatTransferSaldoPersonel;
use App\Models\Satker;
use App\Models\SinkronisasiBbm;
use App\Models\TransaksiBbm;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class PimpinanDashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        abort_unless($request->user()->isPimpinan(), 403);

        $today = now();
        $currentYear = (int) $today->year;
        $year = filter_var($request->query('tahun'), FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 2020, 'max_range' => $currentYear],
        ]) ?: $currentYear;
        $start = CarbonImmutable::create($year, 1, 1)->startOfDay();
        $end = $start->addYear();
        $selectedMonth = filter_var($request->query('bulan'), FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1, 'max_range' => 12],
        ]) ?: (int) $today->month;
        $reportStart = $start->addMonths($selectedMonth - 1);
        $reportEnd = $reportStart->addMonth();
        $satkers = Satker::orderBy('nama_satker')->get(['id', 'nama_satker']);
        $satkerIds = $satkers->pluck('id');

        $transactions = TransaksiBbm::withoutGlobalScope('year_filter');
        $bonds = Hutang::withoutGlobalScope('year_filter');
        $sync = SinkronisasiBbm::withoutGlobalScope('year_filter')->latest()->latest('id')->first();

        $tank = collect();
        if ($sync) {
            $dispensed = (clone $transactions)->where('created_at', '>=', $sync->created_at);
            $bonDispensed = (clone $bonds)->where('created_at', '>=', $sync->created_at);
            $tank = collect(['Pertamax' => $sync->stok_awal_pertamax, 'Pertamina Dex' => $sync->stok_awal_dex])
                ->map(function ($initial, $fuel) use ($dispensed, $bonDispensed) {
                    $params = [strtoupper($fuel)];
                    $used = (clone $dispensed)->whereRaw('UPPER(TRIM(jenis_bbm)) = ?', $params)->sum('liter')
                        + (clone $bonDispensed)->whereRaw('UPPER(TRIM(jenis_bbm)) = ?', $params)->sum('jumlah_bon');

                    return ['name' => $fuel, 'initial' => $initial, 'used' => $used, 'value' => $initial - $used];
                })->values();
        }

        $fleet = Kendaraan::disetujui()
            ->selectRaw('roda, jenis_bbm, COUNT(*) AS units')
            ->groupBy('roda', 'jenis_bbm')->get();
        $vehiclesWithBalance = Kendaraan::disetujui()
            ->whereIn('satker_id', $satkerIds)
            ->where('saldo', '<>', 0)
            ->orderByDesc('saldo')->orderBy('no_polisi')->orderBy('id')
            ->get(['satker_id', 'no_polisi', 'jenis_kendaraan', 'jenis_bbm', 'saldo'])
            ->groupBy('satker_id');
        $bondDate = 'COALESCE(tanggal_bon, created_at)';
        $yearBonds = (clone $bonds)->whereRaw("$bondDate >= ? AND $bondDate < ?", [$start->toDateString(), $end->toDateString()]);
        $unpaidBondsBySatker = (clone $yearBonds)->where('status', 'belum_dibayar')
            ->whereIn('satker_id', $satkerIds)
            ->select('satker_id', 'nopol', 'jenis_kendaraan', 'jenis_bbm', 'jumlah_bon')
            ->selectRaw("$bondDate AS tanggal_detail")
            ->orderByDesc('tanggal_detail')->orderByDesc('id')
            ->get()->groupBy('satker_id');

        $balances = collect();
        $bondRows = collect();
        foreach ($satkers as $satker) {
            $balances->push([
                'satkerId' => $satker->id,
                'name' => $satker->nama_satker,
                ...$this->fuelSplit($vehiclesWithBalance->get($satker->id, collect()), 'saldo'),
            ]);

            $unpaid = $unpaidBondsBySatker->get($satker->id);
            if ($unpaid) {
                $bondRows->push([
                    'satkerId' => $satker->id,
                    'name' => $satker->nama_satker,
                    ...$this->fuelSplit($unpaid, 'jumlah_bon'),
                ]);
            }
        }

        $transactionDate = 'COALESCE(tanggal, created_at)';
        $regular = $this->volumesBySatker(
            $transactions->whereRaw("$transactionDate >= ? AND $transactionDate < ?", [$reportStart->toDateString(), $reportEnd->toDateString()]),
            'liter',
        );
        $reportBonds = (clone $bonds)->whereRaw("$bondDate >= ? AND $bondDate < ?", [$reportStart->toDateString(), $reportEnd->toDateString()]);
        $bonVolumes = $this->volumesBySatker($reportBonds, 'jumlah_bon');
        $receipts = $this->monthlyReceipts($reportStart, $reportEnd);
        $regularBySatker = $regular->groupBy('satker_id');
        $bonBySatker = $bonVolumes->groupBy('satker_id');
        $usageBySatker = $satkers->map(fn (Satker $satker) => [
            'name' => $satker->nama_satker,
            ...$this->usageSplit($regularBySatker->get($satker->id, collect()), $bonBySatker->get($satker->id, collect())),
        ])->toBase();
        $unassignedRegular = $regular->whereNotIn('satker_id', $satkerIds);
        $unassignedBon = $bonVolumes->whereNotIn('satker_id', $satkerIds);
        if ($unassignedRegular->isNotEmpty() || $unassignedBon->isNotEmpty()) {
            $usageBySatker->push([
                'name' => 'Satker belum tercatat',
                ...$this->usageSplit($unassignedRegular, $unassignedBon),
            ]);
        }
        $usageBySatker = $usageBySatker->sortByDesc('value')->values();
        $calendar = collect(range(1, 12))->mapWithKeys(function ($number) use ($start) {
            return [$number => $start->addMonths($number - 1)->translatedFormat('F')];
        });

        $receiptsBySatker = $receipts->groupBy('satker_id');
        $receiptChart = $satkers->map(fn (Satker $satker) => [
            'name' => $satker->nama_satker,
            ...$this->fuelSplit($receiptsBySatker->get($satker->id, collect()), 'volume'),
        ])->toBase();
        $unassignedReceipts = $receipts->whereNotIn('satker_id', $satkerIds);
        if ($unassignedReceipts->isNotEmpty()) {
            $receiptChart->push([
                'name' => 'Satker belum tercatat',
                ...$this->fuelSplit($unassignedReceipts, 'volume'),
            ]);
        }
        $receiptChart = $receiptChart->sortByDesc('value')->values();

        $wheelTypes = ['r2' => 'Roda 2', 'r4' => 'Roda 4', 'r6' => 'Roda 6', 'non-kendaraan' => 'Non Kendaraan', 'roda-lain' => 'Lainnya / belum diisi'];
        $wheelCounts = $fleet->groupBy(fn ($row) => match (strtoupper(trim($row->roda ?? ''))) {
            'R2', 'R4', 'R6' => strtolower(trim($row->roda)),
            'NON KENDARAAN' => 'non-kendaraan',
            default => 'roda-lain',
        });
        $wheels = collect($wheelTypes)->map(fn ($name, $key) => [
            'key' => $key,
            'name' => $name,
            ...$this->fuelSplit($wheelCounts->get($key, collect()), 'units'),
        ])->values();

        return view('pimpinan.dashboard', compact(
            'year', 'currentYear', 'selectedMonth', 'calendar', 'sync', 'tank', 'balances', 'bondRows',
            'receiptChart', 'wheels', 'usageBySatker', 'vehiclesWithBalance', 'unpaidBondsBySatker',
        ));
    }

    private function monthlyReceipts(CarbonImmutable $start, CarbonImmutable $end): Collection
    {
        // Alokasi masuk dan transfer ke kendaraan mengikuti cakupan pendapatan laporan tahunan satker.
        $sources = [
            [RiwayatTopup::where('tipe', 'masuk'), 'kendaraan_id'],
            [RiwayatTransferSaldoPersonel::whereNotNull('tujuan_kendaraan_id'), 'tujuan_kendaraan_id'],
            [RiwayatTransferAntarPersonel::whereNotNull('target_kendaraan_id'), 'target_kendaraan_id'],
        ];

        return collect($sources)->flatMap(function (array $source) use ($start, $end) {
            [$query, $vehicleKey] = $source;
            $table = $query->getModel()->getTable();
            $date = "$table.created_at";
            $fuel = "COALESCE(NULLIF(NULLIF(UPPER(TRIM($table.jenis_bbm)), ''), 'TANPA JENIS'), tujuan.jenis_bbm)";

            return $this->volumesBySatker(
                $query->withoutGlobalScope('year_filter')
                    ->leftJoin('kendaraans as tujuan', 'tujuan.id', '=', "$table.$vehicleKey")
                    ->where($date, '>=', $start)->where($date, '<', $end),
                "$table.jumlah",
                $fuel,
            );
        });
    }

    private function volumesBySatker(Builder $query, string $volume, ?string $fuel = null): Collection
    {
        $satker = $query->qualifyColumn('satker_id');
        $fuel ??= $query->qualifyColumn('jenis_bbm');

        return $query->selectRaw("$satker AS satker_id, $fuel AS jenis_bbm, SUM($volume) AS volume")
            ->groupByRaw("$satker, $fuel")
            ->get();
    }

    private function usageSplit(Collection $regular, Collection $bon): array
    {
        return [
            ...$this->fuelSplit($regular->concat($bon), 'volume'),
            'regular' => $regular->sum('volume'),
            'bon' => $bon->sum('volume'),
        ];
    }

    private function fuelSplit(Collection $rows, string $quantity): array
    {
        $groups = $rows->groupBy(fn ($row) => match (strtoupper(trim($row->jenis_bbm ?? ''))) {
            'PERTAMAX' => 'pertamax',
            'PERTAMINA DEX' => 'dex',
            default => 'other',
        });

        return [
            'pertamax' => $groups->get('pertamax', collect())->sum($quantity),
            'dex' => $groups->get('dex', collect())->sum($quantity),
            'other' => $groups->get('other', collect())->sum($quantity),
            'value' => $rows->sum($quantity),
        ];
    }
}
