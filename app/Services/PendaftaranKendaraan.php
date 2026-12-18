<?php

namespace App\Services;

use App\Models\Kendaraan;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

class PendaftaranKendaraan
{
    public function simpan(array $data, array $atribut): Kendaraan
    {
        return $this->denganFoto($data, fn (array $identitas) => Kendaraan::create($atribut + $identitas));
    }

    public function perbarui(Kendaraan $kendaraan, array $data, bool $ajukan = false): void
    {
        $fotoSebelumnya = $kendaraan->foto_path;
        $fotoUsulan = data_get($kendaraan->pending_changes, 'foto_path');

        $this->denganFoto($data, function (array $identitas) use ($kendaraan, $ajukan, $fotoUsulan) {
            if ($ajukan) {
                if ($kendaraan->aksi_approval === 'edit' && $fotoUsulan) {
                    $identitas += ['foto_path' => $fotoUsulan];
                }

                return $kendaraan->update([
                    'status_approval' => 'pending',
                    'aksi_approval' => 'edit',
                    'alasan_penolakan' => null,
                    'diajukan_oleh' => auth()->id(),
                    'pending_changes' => $identitas,
                ]);
            }

            return $kendaraan->update($identitas);
        });

        $kendaraan->refresh();
        $fotoDipakai = [$kendaraan->foto_path, data_get($kendaraan->pending_changes, 'foto_path')];
        foreach (array_diff(array_filter([$fotoSebelumnya, $fotoUsulan]), $fotoDipakai) as $path) {
            Storage::disk('local')->delete($path);
        }
    }

    private function denganFoto(array $data, callable $simpan)
    {
        $identitas = Arr::except($data, ['foto']);
        $foto = $data['foto'] ?? null;

        if (!$foto instanceof UploadedFile) {
            return $simpan($identitas);
        }

        $path = $foto->store('foto-kendaraan', 'local');

        if ($path === false) {
            throw ValidationException::withMessages(['foto' => 'Foto gagal disimpan. Silakan pilih foto dan coba lagi.']);
        }

        try {
            return $simpan(['foto_path' => $path] + $identitas);
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($path);

            throw $exception;
        }
    }
}
