<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Kendaraan extends Model
{
    use HasFactory, SoftDeletes;

    protected $guarded = ['id'];

    protected $casts = [
        'saldo' => 'integer',
        'pending_changes' => 'array',
        'disetujui_pada' => 'datetime',
        'bebas_bon' => 'boolean',
        'bebas_bon_updated_at' => 'datetime',
    ];

    public function dataWajibYangBelumLengkap(): array
    {
        $fields = [
            'no_polisi' => 'Nomor Polisi',
            'jenis_kendaraan' => 'Jenis Kendaraan',
            'nomor_rangka' => 'Nomor Rangka',
            'nomor_mesin' => 'Nomor Mesin',
            'roda' => 'Roda Kendaraan',
            'cc' => 'CC Kendaraan',
            'jenis_bbm' => 'Jenis BBM',
            'kode_barang_siman' => 'Kode Barang SIMAN',
            'nup_siman' => 'NUP SIMAN',
            'foto_path' => 'Foto Kendaraan',
        ];

        $missing = [];
        foreach ($fields as $field => $label) {
            $value = $this->getAttribute($field);
            if (blank($value) || in_array(trim((string) $value), ['-', '–', '—'], true)) {
                $missing[] = $label;
            }
        }

        return $missing;
    }

    public function alasanBlokirTransaksi(?bool $aturanAktif = null): ?string
    {
        if (!($aturanAktif ?? Setting::blokirKendaraanTidakLengkapAktif())) {
            return null;
        }

        $kolomKosong = $this->dataWajibYangBelumLengkap();
        if (!$kolomKosong) {
            return null;
        }

        return "Transaksi kendaraan {$this->no_polisi} diblokir. Lengkapi data: ".implode(', ', $kolomKosong).'.';
    }

    public function bebasBonBy()
    {
        return $this->belongsTo(User::class, 'bebas_bon_by');
    }

    public function isBebasBon(): bool
    {
        return (bool) ($this->bebas_bon ?? false);
    }

    public function scopeBebasBon($query)
    {
        return $query->where('bebas_bon', true);
    }

    public function diajukanOleh()
    {
        return $this->belongsTo(User::class, 'diajukan_oleh');
    }

    public function disetujuiOleh()
    {
        return $this->belongsTo(User::class, 'disetujui_oleh');
    }

    public function scopeDaftarKendaraan($query, ?string $search = null)
    {
        if (\Illuminate\Support\Facades\Schema::hasColumn('kendaraans', 'status_approval')) {
            $query->where(function ($q) {
                $q->where('status_approval', 'disetujui')
                  ->orWhereNull('status_approval')
                  ->orWhere(function ($sub) {
                      $sub->where('status_approval', 'ditolak')
                          ->where('aksi_approval', 'edit');
                  });
            });
        }

        if (filled($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('no_polisi', 'like', "%{$search}%")
                    ->orWhere('kode_kendaraan', 'like', "%{$search}%")
                    ->orWhere('jenis_kendaraan', 'like', "%{$search}%");
            });
        }

        return $query->latest();
    }

    public function scopeDisetujui($query)
    {
        return $query->where('status_approval', 'disetujui');
    }

    public function scopePending($query)
    {
        return $query->where('status_approval', 'pending');
    }

    public function scopeDitolak($query)
    {
        return $query->where('status_approval', 'ditolak');
    }

    protected static function booted()
    {
        static::deleting(function ($kendaraan) {
            // Hanya jika benar-benar hard delete / force delete dari database
            if (method_exists($kendaraan, 'isForceDeleting') && $kendaraan->isForceDeleting()) {
                // Pertahankan riwayat transaksi BBM agar tidak ikut terhapus
                \App\Models\TransaksiBbm::where('kendaraan_id', $kendaraan->id)->each(function ($t) use ($kendaraan) {
                    $t->update([
                        'nopol' => $t->nopol ?: $kendaraan->no_polisi,
                        'kendaraan_id' => null,
                    ]);
                });

                // Pertahankan riwayat topup
                \App\Models\RiwayatTopup::where('kendaraan_id', $kendaraan->id)->update([
                    'kendaraan_id' => null,
                ]);

                // Pertahankan riwayat transfer saldo keluar agar saldo penerima tetap permanen
                \App\Models\RiwayatTransferSaldoPersonel::where('kendaraan_id', $kendaraan->id)->each(function ($tf) use ($kendaraan) {
                    $ket = $tf->keterangan ?: "Transfer saldo BBM dari Kendaraan ({$kendaraan->no_polisi})";
                    if (!str_contains($ket, $kendaraan->no_polisi)) {
                        $ket .= " ({$kendaraan->no_polisi})";
                    }
                    $tf->update([
                        'kendaraan_id' => null,
                        'keterangan' => $ket,
                    ]);
                });
            } else {
                // Saat soft delete:
                // Seluruh riwayat transaksi, topup, transfer, dan laporan masa lalu TETAP UTUH 100%!
                // Pastikan kolom nopol terisi di transaksi_bbms jika belum terisi sebagai backup
                \App\Models\TransaksiBbm::where('kendaraan_id', $kendaraan->id)
                    ->where(function ($q) {
                        $q->whereNull('nopol')->orWhere('nopol', '');
                    })
                    ->update(['nopol' => $kendaraan->no_polisi]);
            }
        });
    }

    public function satker()
    {
        return $this->belongsTo(Satker::class);
    }

    public function hutangs()
    {
        return $this->hasMany(Hutang::class, 'satker_id', 'satker_id')
            ->where('nopol', $this->no_polisi);
    }

    public function hutangBelumLunas()
    {
        $cleanNopol = preg_replace('/[^A-Za-z0-9]/', '', strtoupper($this->no_polisi));
        return Hutang::where('satker_id', $this->satker_id)
            ->where('status', 'belum_dibayar')
            ->where(function ($q) use ($cleanNopol) {
                $q->where('nopol', $this->no_polisi)
                  ->orWhereRaw("TRIM(UPPER(nopol)) = ?", [trim(strtoupper($this->no_polisi))])
                  ->orWhereRaw("REPLACE(REPLACE(REPLACE(UPPER(nopol), ' ', ''), '-', ''), '.', '') = ?", [$cleanNopol]);
            });
    }

    public function hasUnpaidBon(): bool
    {
        if (array_key_exists('has_unpaid_bon', $this->attributes)) {
            return (bool) $this->attributes['has_unpaid_bon'];
        }
        $exists = $this->hutangBelumLunas()->exists();
        $this->attributes['has_unpaid_bon'] = $exists;
        return $exists;
    }

    public function totalUnpaidBon(): int
    {
        if (array_key_exists('unpaid_bon_total', $this->attributes)) {
            return (int) $this->attributes['unpaid_bon_total'];
        }
        $total = (int) $this->hutangBelumLunas()->sum('jumlah_bon');
        $this->attributes['unpaid_bon_total'] = $total;
        return $total;
    }

    public function getIsLockedAttribute(): bool
    {
        return $this->hasUnpaidBon();
    }

    public function getUnpaidBonTotalAttribute(): int
    {
        return $this->totalUnpaidBon();
    }

    /**
     * Melunasi BON / hutang secara otomatis jika saldo kendaraan mencukupi
     * Dipotong berurutan (FIFO: tanggal_bon terlama / id terlama)
     *
     * @param int|null $userId User pemroses / pemotong
     * @return array Data bon yang berhasil dilunasi
     */
    public function autoSettleBon($userId = null): array
    {
        if ($this->alasanBlokirTransaksi()) {
            return [];
        }

        $cleanNopol = preg_replace('/[^A-Za-z0-9]/', '', strtoupper($this->no_polisi));
        $unpaidHutangs = Hutang::where('satker_id', $this->satker_id)
            ->where('status', 'belum_dibayar')
            ->where(function ($q) use ($cleanNopol) {
                $q->where('nopol', $this->no_polisi)
                  ->orWhereRaw("TRIM(UPPER(nopol)) = ?", [trim(strtoupper($this->no_polisi))])
                  ->orWhereRaw("REPLACE(REPLACE(REPLACE(UPPER(nopol), ' ', ''), '-', ''), '.', '') = ?", [$cleanNopol]);
            })
            ->orderBy('tanggal_bon', 'asc')
            ->orderBy('id', 'asc')
            ->get();

        if ($unpaidHutangs->isEmpty()) {
            return [];
        }

        $adminUser = $userId ? User::find($userId) : (auth()->user() ?? User::where('role', 'super_admin')->first());
        $adminUserId = $adminUser?->id;

        $settled = [];

        foreach ($unpaidHutangs as $hutang) {
            $this->refresh();
            if ($this->saldo < $hutang->jumlah_bon) {
                continue;
            }

            \Illuminate\Support\Facades\DB::transaction(function () use ($hutang, $adminUserId, &$settled) {
                // 1. Potong saldo kendaraan
                $this->decrement('saldo', $hutang->jumlah_bon);

                // 2. Tandai hutang sebagai sudah dibayar
                $hutang->update([
                    'status' => 'sudah_dibayar',
                    'admin_bayar_id' => $adminUserId,
                    'tanggal_bayar' => now(),
                ]);

                // 3. Catat di RiwayatTopup untuk laporan mutasi dan riwayat pengurangan saldo
                RiwayatTopup::create([
                    'satker_id' => $hutang->satker_id,
                    'kendaraan_id' => $this->id,
                    'user_id' => $adminUserId,
                    'jumlah' => $hutang->jumlah_bon,
                    'tipe' => 'keluar',
                    'metode' => 'Potong Saldo',
                    'status' => 'success',
                    'jenis_bbm' => $this->jenis_bbm ?: $hutang->jenis_bbm,
                    'keterangan' => "Pelunasan otomatis bon hutang (Nopol: {$hutang->nopol}, Jenis BBM: {$hutang->jenis_bbm})",
                ]);

                // 4. Catat ke Log Aktivitas
                LogAktivitas::create([
                    'user_id' => $adminUserId,
                    'aktivitas' => "Sistem otomatis memotong saldo kendaraan {$this->no_polisi} sebesar {$hutang->jumlah_bon} L untuk pelunasan BON (ID: {$hutang->id})"
                ]);

                $settled[] = [
                    'hutang_id' => $hutang->id,
                    'jumlah_bon' => $hutang->jumlah_bon,
                    'nopol' => $hutang->nopol,
                ];
            });
        }

        return $settled;
    }

    /**
     * Memproses pelunasan otomatis untuk seluruh kendaraan yang memenuhi syarat
     *
     * @param int|null $satkerId Batasi ke satker tertentu jika diisi
     * @return int Jumlah total BON yang berhasil dilunasi
     */
    public static function autoSettleAllEligible($satkerId = null): int
    {
        $query = Hutang::where('status', 'belum_dibayar');
        if ($satkerId) {
            $query->where('satker_id', $satkerId);
        }
        $unpaidList = $query->select('satker_id', 'nopol')->distinct()->get();

        $totalSettled = 0;
        foreach ($unpaidList as $item) {
            $cleanNopol = preg_replace('/[^A-Za-z0-9]/', '', strtoupper($item->nopol));
            $kendaraan = self::where('satker_id', $item->satker_id)
                ->where(function ($q) use ($item, $cleanNopol) {
                    $q->where('no_polisi', $item->nopol)
                      ->orWhereRaw("TRIM(UPPER(no_polisi)) = ?", [trim(strtoupper($item->nopol))])
                      ->orWhereRaw("REPLACE(REPLACE(REPLACE(UPPER(no_polisi), ' ', ''), '-', ''), '.', '') = ?", [$cleanNopol]);
                })
                ->first();

            if ($kendaraan && $kendaraan->saldo > 0) {
                $settled = $kendaraan->autoSettleBon();
                $totalSettled += count($settled);
            }
        }

        return $totalSettled;
    }

    public static function generateUniquePin()
    {
        do {
            $pin = sprintf("%06d", mt_rand(0, 999999));
        } while (self::where('pin', $pin)->exists());

        return $pin;
    }
}
