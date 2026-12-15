<?php

namespace App\Services;

use App\Models\Hutang;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class LaporanBulananBon
{
    public static function outstanding($satkerId, Carbon $periodEnd): Collection
    {
        $now = Carbon::now($periodEnd->getTimezone());
        $cutoff = $now->lessThan($periodEnd) ? $now : $periodEnd;

        return Hutang::withoutGlobalScopes()
            ->where('satker_id', $satkerId)
            ->where('tanggal_bon', '<=', $cutoff->toDateString())
            ->where('status', 'belum_dibayar')
            ->get(['nopol', 'jenis_bbm', 'jenis_kendaraan', 'jumlah_bon'])
            ->groupBy(fn (Hutang $bon) => self::key($bon->nopol, $bon->jenis_bbm));
    }

    public static function takenDuring($satkerId, Carbon $start, Carbon $end): Collection
    {
        return Hutang::withoutGlobalScopes()
            ->where('satker_id', $satkerId)
            ->whereBetween('tanggal_bon', [$start->toDateString(), $end->toDateString()])
            ->get(['nopol', 'jenis_bbm', 'tanggal_bon', 'jumlah_bon', 'status', 'tanggal_bayar'])
            ->groupBy(fn (Hutang $bon) => self::key($bon->nopol, $bon->jenis_bbm));
    }

    public static function outgoingBalance(Collection $outgoing, Collection $monthlyBon): float
    {
        $settlements = $monthlyBon
            ->where('status', 'sudah_dibayar')
            ->whereNotNull('tanggal_bayar')
            ->countBy(fn (Hutang $bon) => $bon->tanggal_bayar.'|'.(float) $bon->jumlah_bon);

        return $outgoing->sum(function ($entry) use ($settlements) {
            if (Str::startsWith(strtolower($entry->keterangan ?? ''), ['pelunasan bon hutang', 'pelunasan otomatis bon hutang'])) {
                $amount = (float) $entry->jumlah;
                $paymentTime = Carbon::parse($entry->getRawOriginal('created_at'));
                // The BON status may be saved one second before its balance entry.
                $paymentKeys = [
                    $paymentTime->toDateTimeString().'|'.$amount,
                    $paymentTime->subSecond()->toDateTimeString().'|'.$amount,
                ];

                foreach ($paymentKeys as $key) {
                    $remaining = $settlements->get($key, 0);
                    if ($remaining > 0) {
                        $settlements->put($key, $remaining - 1);

                        return 0;
                    }
                }
            }

            return $entry->jumlah;
        });
    }

    public static function key(?string $nopol, ?string $jenisBbm): string
    {
        return preg_replace('/[^A-Z0-9]/', '', strtoupper($nopol ?? ''))
            .'|'.strtoupper(trim($jenisBbm ?? ''));
    }
}
