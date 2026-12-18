<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreKendaraanRequest extends FormRequest
{
    public function rules(): array
    {
        $rules = [
            'no_polisi' => 'required|string|max:20|unique:kendaraans',
            'jenis_kendaraan' => 'required|string|max:255',
            'nomor_rangka' => 'required|string|max:100',
            'nomor_mesin' => 'required|string|max:100',
            'roda' => 'required|in:R2,R4,R6,Non Kendaraan',
            'cc' => 'required|string|max:50',
            'jenis_bbm' => 'required|in:Pertamax,Pertamina Dex',
            'kode_barang_siman' => 'required|string|max:64',
            'nup_siman' => 'required|string|max:32',
            'foto' => 'required|image|mimes:jpg,jpeg,png,webp|max:5120',
        ];

        if ($this->routeIs('admin.kendaraans.store')) {
            $rules['satker_id'] = 'required|exists:satkers,id';
        }

        return $rules;
    }

    public function attributes(): array
    {
        return [
            'satker_id' => 'satuan kerja',
            'no_polisi' => 'nomor polisi',
            'cc' => 'CC kendaraan',
            'kode_barang_siman' => 'kode barang pada aplikasi SIMAN',
            'nup_siman' => 'NUP pada aplikasi SIMAN',
            'foto' => 'foto kendaraan',
        ];
    }
}
