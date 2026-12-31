<?php

namespace App\Http\Requests;

use App\Models\Kendaraan;
use Illuminate\Foundation\Http\FormRequest;

class StoreKendaraanRequest extends FormRequest
{
    public function rules(): array
    {
        $rules = [
            'no_polisi' => ['bail', 'required', 'string', 'max:20', $this->cekNomorPolisi()],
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

    private function cekNomorPolisi(): \Closure
    {
        return function ($attribute, $value, $fail) {
            $kendaraan = $this->route('kendaraan');
            $query = Kendaraan::where('no_polisi', $value);
            if ($kendaraan instanceof Kendaraan) {
                $query->whereKeyNot($kendaraan->getKey());
            }

            $lain = $query->first();
            if (!$lain) {
                return;
            }

            $user = $this->user();
            if ($user->role !== 'super_admin' && (int) $user->satker_id !== (int) $lain->satker_id) {
                $fail('Nomor polisi ini sudah digunakan oleh Satker lain. Hubungi Super Admin untuk memeriksa data kendaraan.');
                return;
            }

            $identitas = $lain->kode_kendaraan . ' (' . ($lain->satker->nama_satker ?? 'Satker tidak diketahui') . ')';
            $petunjuk = match ($lain->status_approval) {
                'pending' => 'Pengajuan masih menunggu persetujuan. Periksa menu Persetujuan Kendaraan.',
                'ditolak' => 'Pengajuan ditolak. Periksa tab Ditolak di menu Persetujuan Kendaraan.',
                default => 'Periksa menu Data Kendaraan.',
            };
            $fail("Nomor polisi ini sudah terdaftar pada kendaraan {$identitas}. {$petunjuk}");
        };
    }

    public function messages(): array
    {
        return [
            'required' => ':Attribute wajib diisi.',
            'string' => ':Attribute harus berupa teks.',
            'max.string' => ':Attribute maksimal :max karakter.',
            'in' => 'Pilihan :attribute tidak valid.',
            'satker_id.exists' => 'Satuan kerja yang dipilih tidak ditemukan.',
            'foto.image' => 'Foto kendaraan harus berupa gambar.',
            'foto.mimes' => 'Gunakan foto berformat JPG, JPEG, PNG, atau WebP.',
            'foto.max' => 'Ukuran foto kendaraan maksimal 5 MB.',
            'foto.uploaded' => 'Foto gagal diunggah. Pastikan ukurannya tidak melebihi 5 MB.',
            'pin.digits' => 'PIN harus terdiri dari 6 angka.',
        ];
    }

    public function attributes(): array
    {
        return [
            'satker_id' => 'satuan kerja',
            'no_polisi' => 'nomor polisi',
            'jenis_kendaraan' => 'jenis kendaraan',
            'nomor_rangka' => 'nomor rangka',
            'nomor_mesin' => 'nomor mesin',
            'roda' => 'roda kendaraan',
            'jenis_bbm' => 'jenis BBM',
            'cc' => 'CC kendaraan',
            'kode_barang_siman' => 'kode barang pada aplikasi SIMAN',
            'nup_siman' => 'NUP pada aplikasi SIMAN',
            'foto' => 'foto kendaraan',
        ];
    }
}
