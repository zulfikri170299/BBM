<?php

namespace App\Http\Controllers;

use App\Models\Kendaraan;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class BerkasKendaraanController extends Controller
{
    public function show(Request $request, Kendaraan $kendaraan)
    {
        $this->pastikanAkses($request, $kendaraan);

        return view('satker.kendaraans.berkas', [
            'kendaraan' => $kendaraan,
            'routePrefix' => $request->routeIs('admin.*') ? 'admin' : 'satker',
        ]);
    }

    public function downloadPdf(Request $request, Kendaraan $kendaraan)
    {
        $this->pastikanAkses($request, $kendaraan);

        $fotoSrc = null;
        $storage = Storage::disk('local');

        if ($kendaraan->foto_path && $storage->exists($kendaraan->foto_path)) {
            $foto = $storage->get($kendaraan->foto_path);
            $mimeType = $storage->mimeType($kendaraan->foto_path);

            if ($foto && in_array($mimeType, ['image/jpeg', 'image/png', 'image/webp'], true)) {
                $fotoSrc = 'data:'.$mimeType.';base64,'.base64_encode($foto);
            }
        }

        $nomorPolisi = Str::slug($kendaraan->no_polisi) ?: $kendaraan->id;
        $response = Pdf::loadView('satker.kendaraans.berkas-pdf', compact('kendaraan', 'fotoSrc'))
            ->setPaper('a4')
            ->download("data-kendaraan-{$nomorPolisi}.pdf");
        $response->headers->set('Cache-Control', 'private, no-store');

        return $response;
    }

    public function foto(Request $request, Kendaraan $kendaraan)
    {
        $this->pastikanAkses($request, $kendaraan);

        $path = $kendaraan->foto_path;
        if ($request->boolean('usulan')) {
            abort_unless($request->user()->role === 'super_admin' || $request->routeIs('satker.kendaraans.foto'), 403);
            abort_unless($kendaraan->aksi_approval === 'edit'
                && in_array($kendaraan->status_approval, ['pending', 'ditolak'], true), 404);
            $path = data_get($kendaraan->pending_changes, 'foto_path');
        }

        $storage = Storage::disk('local');
        abort_unless($path && $storage->exists($path), 404);

        return $storage->response($path, null, [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function pastikanAkses(Request $request, Kendaraan $kendaraan): void
    {
        $user = $request->user();
        abort_unless($user && ($user->role === 'super_admin' || (
            $user->role === 'admin_satker' && $user->satker_id && (int) $user->satker_id === (int) $kendaraan->satker_id
        )), 403);
    }
}
