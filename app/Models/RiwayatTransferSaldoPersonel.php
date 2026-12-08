<?php

namespace App\Models;

use App\Traits\FilterableByYear;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RiwayatTransferSaldoPersonel extends Model
{
    use HasFactory, FilterableByYear;

    protected $table = 'riwayat_transfer_saldo_personels';

    protected $fillable = [
        'satker_id',
        'kendaraan_id',
        'personel_id',
        'tujuan_kendaraan_id',
        'jumlah',
        'jenis_bbm',
        'keterangan',
    ];

    public function satker()
    {
        return $this->belongsTo(Satker::class);
    }

    public function kendaraan()
    {
        return $this->belongsTo(Kendaraan::class)->withTrashed();
    }

    public function tujuanKendaraan()
    {
        return $this->belongsTo(Kendaraan::class, 'tujuan_kendaraan_id')->withTrashed();
    }

    public function personel()
    {
        return $this->belongsTo(Personel::class);
    }

    public function isTransferKePersonel(): bool
    {
        return $this->tujuan_kendaraan_id === null
            && ($this->personel_id !== null || $this->kendaraan_id !== null);
    }
}
