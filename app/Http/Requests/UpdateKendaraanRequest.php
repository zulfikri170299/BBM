<?php

namespace App\Http\Requests;

use App\Models\Kendaraan;
use Illuminate\Validation\Rule;

class UpdateKendaraanRequest extends StoreKendaraanRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $kendaraan = $this->route('kendaraan');

        return $user && $kendaraan instanceof Kendaraan && (
            $user->role === 'super_admin' ||
            ($user->role === 'admin_satker' && $user->satker_id && (int) $user->satker_id === (int) $kendaraan->satker_id)
        );
    }

    public function rules(): array
    {
        $kendaraan = $this->route('kendaraan');
        $rules = parent::rules();
        $rules['no_polisi'] = ['required', 'string', 'max:20', Rule::unique('kendaraans')->ignore($kendaraan)];
        $fotoUsulan = $this->routeIs('satker.*') && $kendaraan->aksi_approval === 'edit'
            ? data_get($kendaraan->pending_changes, 'foto_path')
            : null;

        if ($kendaraan->foto_path || $fotoUsulan) {
            $rules['foto'] = str_replace('required|', 'nullable|', $rules['foto']);
        }

        if ($this->routeIs('admin.*')) {
            $rules['pin'] = 'nullable|digits:6';
        } elseif ($kendaraan->saldo > 0) {
            $rules['jenis_bbm'] = ['required', Rule::in([$kendaraan->jenis_bbm])];
        }

        return $rules;
    }
}
