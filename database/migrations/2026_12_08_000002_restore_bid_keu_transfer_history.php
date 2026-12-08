<?php

use Carbon\CarbonImmutable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const DATE = '2026-06-02';

    private const MARKER = 'Pemulihan transfer BID KEU dari log #';

    public function up(): void
    {
        DB::transaction(function () {
            $satkerId = DB::table('satkers')->where('nama_satker', 'BID KEU')->value('id');
            if ($satkerId === null) {
                return;
            }

            $vehicles = DB::table('kendaraans')->where('satker_id', $satkerId)
                ->whereNull('deleted_at')
                ->whereIn('no_polisi', ['POL 23 XXI', 'POL 2310 XXI', 'POL 233 XXI'])
                ->get(['id', 'no_polisi', 'jenis_bbm'])->keyBy('no_polisi');

            $personnelNames = DB::table('personels')->pluck('nama')
                ->map(fn ($name) => mb_strtoupper(trim($name)))->flip();

            $logs = DB::table('log_aktivitas')->where('aktivitas', 'like', 'Transfer saldo BBM:% dari Kendaraan% ke Personel%')
                ->whereBetween('created_at', [self::DATE . ' 00:00:00', self::DATE . ' 23:59:59'])
                ->orderBy('id')->get(['id', 'aktivitas', 'created_at']);

            foreach ($logs as $log) {
                if (!preg_match('/^Transfer saldo BBM:\s*([\d.]+)\s*L\s*dari Kendaraan\s*\(([^)]+)\)\s*ke Personel\s*\((.+)\)$/i', $log->aktivitas, $matches)) {
                    continue;
                }

                [, $quantity, $plate, $recipient] = $matches;
                $vehicle = $vehicles->get(trim($plate));
                if (!$vehicle || $personnelNames->has(mb_strtoupper(trim($recipient)))) {
                    continue;
                }

                $liters = (float) $quantity;
                $date = CarbonImmutable::parse($log->created_at);
                $note = self::MARKER . $log->id;
                $existing = DB::table('riwayat_transfer_saldo_personels')
                    ->where('satker_id', $satkerId)
                    ->where('kendaraan_id', $vehicle->id)
                    ->whereNull('tujuan_kendaraan_id')
                    ->where(function ($query) use ($note, $liters, $date) {
                        $query->where('keterangan', $note)
                            ->orWhere(function ($query) use ($liters, $date) {
                                $query->where('jumlah', $liters)->whereBetween('created_at', [
                                    $date->subSeconds(2)->toDateTimeString(),
                                    $date->addSeconds(2)->toDateTimeString(),
                                ]);
                            });
                    })->exists();

                if ($existing) {
                    continue;
                }

                DB::table('riwayat_transfer_saldo_personels')->insert([
                    'satker_id' => $satkerId,
                    'kendaraan_id' => $vehicle->id,
                    'personel_id' => null,
                    'tujuan_kendaraan_id' => null,
                    'jumlah' => $liters,
                    'jenis_bbm' => $vehicle->jenis_bbm,
                    'keterangan' => $note,
                    'created_at' => $log->created_at,
                    'updated_at' => $log->created_at,
                ]);
            }
        });
    }

    public function down(): void
    {
        DB::table('riwayat_transfer_saldo_personels')
            ->where('keterangan', 'like', self::MARKER . '%')
            ->whereBetween('created_at', [self::DATE . ' 00:00:00', self::DATE . ' 23:59:59'])
            ->delete();
    }
};
