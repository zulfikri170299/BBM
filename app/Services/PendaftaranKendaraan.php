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

        $this->denganFoto($data, function (array $identitas) use ($kendaraan, $ajukan) {
            if ($ajukan) {
                $pengajuan = [
                    'status_approval' => 'pending',
                    'alasan_penolakan' => null,
                    'disetujui_oleh' => null,
                    'disetujui_pada' => null,
                    'diajukan_oleh' => auth()->id(),
                ];

                // Unit baru belum memiliki data aktif yang perlu dipisahkan dari usulan.
                if (in_array($kendaraan->status_approval, ['pending', 'ditolak'], true)
                    && in_array($kendaraan->aksi_approval, ['tambah', 'import'], true)) {
                    return $kendaraan->update($pengajuan + $identitas);
                }

                $draft = $kendaraan->aksi_approval === 'edit' ? ($kendaraan->pending_changes ?? []) : [];

                return $kendaraan->update($pengajuan + [
                    'aksi_approval' => 'edit',
                    'pending_changes' => $identitas + $draft,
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
