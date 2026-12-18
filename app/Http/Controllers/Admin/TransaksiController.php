<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Kendaraan;
use App\Models\TransaksiBbm;
use App\Models\Personel;
use App\Models\LogAktivitas;
use Illuminate\Http\Request;

class TransaksiController extends Controller
{
    public function index()
    {
        $personelAccessControl = \App\Models\Setting::where('key', 'personel_access_control')->value('value') ?? '1';
        return view('admin.transaksi.index', compact('personelAccessControl'));
    }

    public function check(Request $request)
    {
        try {
            $mode = $request->input('mode', 'barcode');

            if ($mode === 'manual') {
                $val = str_replace([' ', '-', '.'], '', trim($request->value));
                if (empty($val)) {
                    return response()->json(['success' => false, 'message' => 'Input tidak boleh kosong.'], 422);
                }
                
                // Cari di Kendaraan (Nopol)
                $target = Kendaraan::with('satker')
                    ->whereRaw("REPLACE(REPLACE(REPLACE(no_polisi, ' ', ''), '-', ''), '.', '') LIKE ?", ["%$val%"])
                    ->first();
                
                // Jika tidak ditemukan, cari di Personel (NRP)
                if (!$target) {
                    $target = Personel::with(['satker', 'user'])
                        ->where('nrp', 'like', "%$val%")
                        ->first();
                }
            } elseif ($mode === 'nopol') {
                $request->validate(['nopol' => 'required|string']);
                $target = Kendaraan::with('satker')
                    ->where('no_polisi', 'like', '%' . trim($request->nopol) . '%')
                    ->first();
            } elseif ($mode === 'nrp') {
                $request->validate(['nrp' => 'required|string']);
                $target = Personel::with(['satker', 'user'])
                    ->where('nrp', 'like', '%' . trim($request->nrp) . '%')
                    ->first();
            } else {
                $request->validate(['barcode' => 'required|string']);
                $target = Kendaraan::with('satker')->where('barcode', $request->barcode)->first();
                if (!$target) {
                    $target = Personel::with(['satker', 'user'])->where('barcode', $request->barcode)->first();
                }
            }

            if (!$target) {
                $message = $mode === 'barcode' ? 'Barcode tidak ditemukan.' : 'Data tidak ditemukan.';
                if ($request->wantsJson()) return response()->json(['success' => false, 'message' => $message], 404);
                return back()->withErrors(['error' => $message]);
            }

            if ($target instanceof Kendaraan) {
                if ($alasan = $target->alasanBlokirTransaksi()) {
                    return $request->wantsJson()
                        ? response()->json(['success' => false, 'message' => $alasan], 422)
                        : back()->withErrors(['error' => $alasan]);
                }

                // Coba lunasi otomatis jika saldo saat ini sudah mencukupi
                $target->autoSettleBon();

                // Validasi Saldo Dikunci jika Kendaraan memiliki BON yang belum dibayar (kecuali kendaraan bebas bon)
                if ($target->hasUnpaidBon() && !$target->isBebasBon()) {
                    $totalBon = $target->totalUnpaidBon();
                    $message = "Saldo kendaraan {$target->no_polisi} sedang DIKUNCI karena memiliki BON/Hutang BBM yang belum dibayar sebesar {$totalBon} Liter. Harap lunasi BON terlebih dahulu sebelum menggunakan saldo.";
                    if ($request->wantsJson()) {
                        return response()->json([
                            'success' => false,
                            'message' => $message,
                            'is_bon_locked' => true,
                            'bon_total' => $totalBon,
                        ], 422);
                    }
                    return back()->withErrors(['error' => $message]);
                }
            }

            if ($target instanceof Personel) {
                $personelAccessControl = \App\Models\Setting::where('key', 'personel_access_control')->value('value') ?? '1';
                if ($personelAccessControl == '0') {
                    $message = 'Kartu Anda Sedang di Nonaktifkan';
                    if ($request->wantsJson()) return response()->json(['success' => false, 'message' => $message], 403);
                    return back()->withErrors(['error' => $message]);
                }
            }

            if (!$target->satker) {
                $message = 'Data Satker tidak ditemukan/corrupt.';
                if ($request->wantsJson()) return response()->json(['success' => false, 'message' => $message], 422);
                return back()->withErrors(['error' => $message]);
            }

            if ($request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'data' => $target,
                    'type' => ($target instanceof Kendaraan) ? 'kendaraan' : 'personel',
                    'satker' => $target->satker->nama_satker
                ]);
            }

            $kendaraan = ($target instanceof Kendaraan) ? $target : null;
            $personel = ($target instanceof Personel) ? $target : null;
            
            // Fallback for non-AJAX requests (though unlikely in current SPA design)
            return redirect()->route('admin.transaksi.index')->with([
                'target_data' => $target,
                'target_type' => ($target instanceof Kendaraan) ? 'kendaraan' : 'personel'
            ]);

        } catch (\Throwable $e) {
            if ($request->wantsJson()) return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
            return back()->withErrors(['error' => 'SYSTEM ERROR: ' . $e->getMessage()]);
        }
    }

    public function process(Request $request)
    {
        $request->validate([
            'kendaraan_id' => 'nullable|exists:kendaraans,id',
            'personel_id' => 'nullable|exists:personels,id',
            'liter' => 'required|integer|min:1',
            'nama_driver' => 'required|string|max:255',
            'pin' => 'required|integer',
        ]);

        if (!$request->kendaraan_id && !$request->personel_id) {
            return redirect()->route('admin.transaksi.index')->withErrors(['error' => 'Data tidak valid.']);
        }

        if ($request->kendaraan_id) {
            $target = Kendaraan::findOrFail($request->kendaraan_id);

            if ($alasan = $target->alasanBlokirTransaksi()) {
                return redirect()->route('admin.transaksi.index')->with('error', $alasan);
            }
            $target->autoSettleBon();
            if ($target->hasUnpaidBon()) {
                $totalBon = $target->totalUnpaidBon();
                return redirect()->route('admin.transaksi.index')->with('error', "Transaksi ditolak! Saldo kendaraan {$target->no_polisi} sedang dikunci karena masih memiliki BON belum dibayar sebesar {$totalBon} Liter. Harap lunasi BON terlebih dahulu.");
            }
        } else {
            $personelAccessControl = \App\Models\Setting::where('key', 'personel_access_control')->value('value') ?? '1';
            if ($personelAccessControl == '0') {
                return redirect()->route('admin.transaksi.index')->withErrors(['error' => 'Kartu Anda Sedang di Nonaktifkan']);
            }
            $target = Personel::findOrFail($request->personel_id);
        }

        if ($request->pin !== $target->pin) {
            return redirect()->route('admin.transaksi.index')->withErrors(['pin' => 'PIN Salah!']);
        }

        if ($target->saldo < $request->liter) {
            return redirect()->route('admin.transaksi.index')->with('error', 'Saldo tidak mencukupi! Saldo tersisa: ' . number_format($target->saldo, 0, ',', '.') . ' Liter');
        }

        $prices = [
            'Pertamax' => 12950,
            'Pertamina Dex' => 13900,
        ];

        $hargaPerLiter = $prices[$target->jenis_bbm] ?? 0;
        $totalHarga = $hargaPerLiter * $request->liter;

        if ($target instanceof \App\Models\Personel) {
            $target->saldo -= $request->liter;
            $target->save();
        } else {
            $target->decrement('saldo', $request->liter);
        }

        $transaksi = TransaksiBbm::create([
            'satker_id' => $target->satker_id,
            'kendaraan_id' => $request->kendaraan_id,
            'personel_id' => $request->personel_id,
            'petugas_id' => auth()->id(),
            'nama_driver' => $request->nama_driver,
            'tanggal' => \Carbon\Carbon::now('Asia/Makassar'),
            'liter' => $request->liter,
            'harga_per_liter' => $hargaPerLiter,
            'total' => $totalHarga,
            'jenis_bbm' => $target->jenis_bbm ?: 'TANPA JENIS',
        ]);

        LogAktivitas::create([
            'user_id' => auth()->id(),
            'aktivitas' => "(Admin) Memproses pengisian BBM: {$request->liter} L untuk " . ($request->kendaraan_id ? "Kendaraan ({$target->no_polisi})" : "Personel ({$target->nama})")
        ]);

        return redirect()->route('admin.transaksi.print', $transaksi)->with('success', 'Transaksi pengisian BBM berhasil diproses!');
    }

    public function print(TransaksiBbm $transaksi)
    {
        $transaksi->load('kendaraan.satker', 'personel.satker', 'petugas');
        return view('admin.transaksi.print', compact('transaksi'));
    }
}
