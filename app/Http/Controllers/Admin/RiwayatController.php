<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\RiwayatTopup;
use App\Models\TransaksiBbm;
use App\Models\Satker;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\LazyCollection;
use Barryvdh\DomPDF\Facade\Pdf;

use App\Traits\PaginatesTables;

class RiwayatController extends Controller
{
    use PaginatesTables;

    // Dompdf keeps the document layout in memory. Use browser printing for longer reports.
    private const MAX_PDF_ROWS = 500;

    public function index(Request $request)
    {
        // 1. Query TransaksiBbm (tanpa eager loading relasi di awal agar ringan dan cepat)
        $queryTrx = TransaksiBbm::query();
        $personelAccessControl = \App\Models\Setting::where('key', 'personel_access_control')->value('value') ?? '1';
        if ($personelAccessControl == '0') {
            $queryTrx->whereNull('personel_id');
        }
        if ($request->filled('dari')) $queryTrx->whereDate('tanggal', '>=', $request->dari);
        if ($request->filled('sampai')) $queryTrx->whereDate('tanggal', '<=', $request->sampai);
        if ($request->filled('satker_id')) $queryTrx->where('satker_id', $request->satker_id);
        if ($request->filled('search')) {
            $search = $request->search;
            $queryTrx->where(function ($q) use ($search) {
                $q->whereHas('kendaraan', function ($sub) use ($search) { $sub->where('no_polisi', 'like', "%$search%"); })
                  ->orWhereHas('personel', function ($sub) use ($search) { $sub->where('nama', 'like', "%$search%"); });
            });
        }

        // Hitung statistik langsung di Database (kecepatan tinggi, tanpa load ribuan objek ke RAM PHP)
        $totalLiterMurni = (clone $queryTrx)->sum('liter') ?: 0;
        $summaryBbm = (clone $queryTrx)
            ->selectRaw('jenis_bbm, SUM(liter) as total')
            ->groupBy('jenis_bbm')
            ->pluck('total', 'jenis_bbm')
            ->sortKeys();

        $trxs = $queryTrx->get()->map(function($item) {
            $item->row_type = 'pengisian';
            $item->sort_date = $item->tanggal;
            return $item;
        });

        // 2. Query RiwayatTopup (Hanya yang keluar / potong saldo, tanpa relasi di awal)
        $queryTopup = \App\Models\RiwayatTopup::query()->where('tipe', 'keluar');
        if ($request->filled('dari')) $queryTopup->whereDate('created_at', '>=', $request->dari);
        if ($request->filled('sampai')) $queryTopup->whereDate('created_at', '<=', $request->sampai);
        if ($request->filled('satker_id')) $queryTopup->where('satker_id', $request->satker_id);
        if ($request->filled('search')) {
            $search = $request->search;
            $queryTopup->whereHas('kendaraan', function ($sub) use ($search) {
                $sub->where('no_polisi', 'like', "%$search%");
            });
        }
        $topups = $queryTopup->get()->map(function($item) {
            $item->row_type = 'potong_saldo';
            $item->sort_date = $item->created_at;
            // Map fields to match TransaksiBbm for view consistency
            $item->tanggal = $item->created_at;
            $item->liter = $item->jumlah;
            $item->nama_driver = "POTONG SALDO";
            return $item;
        });

        // 3. Gabungkan dan Urutkan
        $merged = $trxs->concat($topups)->sortByDesc('sort_date')->values();

        // 4. Paginate Manual
        $currentPage = \Illuminate\Pagination\Paginator::resolveCurrentPage() ?: 1;
        $perPage = $this->getPerPage($request);
        $currentItems = $merged->slice(($currentPage - 1) * $perPage, $perPage)->values();

        // 5. Eager load relasi HANYA untuk 15-25 baris yang ditampilkan di halaman aktif
        $pageTrxs = $currentItems->filter(fn($item) => $item instanceof TransaksiBbm);
        $pageTopups = $currentItems->filter(fn($item) => $item instanceof \App\Models\RiwayatTopup);

        if ($pageTrxs->isNotEmpty()) {
            $pageTrxs->load(['satker', 'kendaraan.satker', 'personel.satker', 'petugas']);
        }
        if ($pageTopups->isNotEmpty()) {
            $pageTopups->load(['satker', 'kendaraan.satker', 'user']);
        }

        $transaksis = new \Illuminate\Pagination\LengthAwarePaginator($currentItems->all(), $merged->count(), $perPage, $currentPage, [
            'path' => \Illuminate\Pagination\Paginator::resolveCurrentPath(),
            'query' => $request->query(),
        ]);

        $satkers = Satker::orderBy('nama_satker')->get();

        $stats = [
            'total_transaksi' => $merged->count(),
            'total_liter' => $totalLiterMurni,
        ];

        return view('admin.riwayat.index', compact('transaksis', 'satkers', 'stats', 'summaryBbm'));
    }

    public function print(Request $request)
    {
        // Ambil TransaksiBbm
        $queryTrx = TransaksiBbm::with(['satker', 'kendaraan.satker', 'personel.satker', 'petugas']);
        $personelAccessControl = \App\Models\Setting::where('key', 'personel_access_control')->value('value') ?? '1';
        if ($personelAccessControl == '0') {
            $queryTrx->whereNull('personel_id');
        }
        if ($request->filled('dari')) $queryTrx->whereDate('tanggal', '>=', $request->dari);
        if ($request->filled('sampai')) $queryTrx->whereDate('tanggal', '<=', $request->sampai);
        if ($request->filled('satker_id')) $queryTrx->where('satker_id', $request->satker_id);
        if ($request->filled('search')) {
            $search = $request->search;
            $queryTrx->where(function ($q) use ($search) {
                $q->whereHas('kendaraan', function ($sub) use ($search) { $sub->where('no_polisi', 'like', "%$search%"); })
                  ->orWhereHas('personel', function ($sub) use ($search) { $sub->where('nama', 'like', "%$search%"); });
            });
        }
        // Ambil RiwayatTopup (keluar)
        $queryTopup = RiwayatTopup::with(['satker', 'kendaraan.satker', 'user'])->where('tipe', 'keluar');
        if ($request->filled('dari')) $queryTopup->whereDate('created_at', '>=', $request->dari);
        if ($request->filled('sampai')) $queryTopup->whereDate('created_at', '<=', $request->sampai);
        if ($request->filled('satker_id')) $queryTopup->where('satker_id', $request->satker_id);
        if ($request->filled('search')) {
            $search = $request->search;
            $queryTopup->whereHas('kendaraan', function ($sub) use ($search) { $sub->where('no_polisi', 'like', "%$search%"); });
        }
        // Keep the totals and all batches on the same SQLite snapshot.
        $report = DB::transaction(function () use ($queryTrx, $queryTopup) {
            $summaryBbm = (clone $queryTrx)
                ->selectRaw('jenis_bbm, SUM(liter) as total')
                ->groupBy('jenis_bbm')
                ->pluck('total', 'jenis_bbm')
                ->sortKeys();

            $transaksis = $this->mergePrintRows(
                $queryTrx->orderByDesc('tanggal')->orderBy('id')->lazy(250),
                $queryTopup->orderByDesc('created_at')->orderBy('id')->lazy(250),
            );

            $pdfRows = $transaksis->take(self::MAX_PDF_ROWS + 1)->collect();
            if ($pdfRows->count() > self::MAX_PDF_ROWS) {
                return response()->view('admin.riwayat.print', compact('transaksis', 'summaryBbm') + ['browserPrint' => true]);
            }

            return ['transaksis' => $pdfRows, 'summaryBbm' => $summaryBbm];
        });

        if ($report instanceof \Illuminate\Http\Response) {
            return $report;
        }

        $pdf = Pdf::loadView('admin.riwayat.print', $report)
            ->setPaper([0, 0, 609.45, 935.43], 'landscape'); // F4 (215mm x 330mm)

        return $pdf->stream('laporan-riwayat-bbm-' . date('Y-m-d_H-i') . '.pdf');
    }

    private function mergePrintRows(LazyCollection $transactions, LazyCollection $deductions): LazyCollection
    {
        return LazyCollection::make(function () use ($transactions, $deductions) {
            $transactionRows = $transactions->getIterator();
            $deductionRows = $deductions->getIterator();

            while ($transactionRows->valid() || $deductionRows->valid()) {
                if ($transactionRows->valid() && (!$deductionRows->valid()
                    || $transactionRows->current()->tanggal >= $deductionRows->current()->getRawOriginal('created_at'))) {
                    yield $transactionRows->current();
                    $transactionRows->next();
                } else {
                    $deduction = $deductionRows->current();
                    $deduction->row_type = 'potong_saldo';
                    $deduction->tanggal = $deduction->created_at;
                    $deduction->liter = $deduction->jumlah;
                    yield $deduction;
                    $deductionRows->next();
                }
            }
        });
    }

    public function destroy(Request $request, TransaksiBbm $transaksi)
    {
        // Validasi Top Up Password Super Admin
        $user = auth()->user();
        if (!\Illuminate\Support\Facades\Hash::check($request->topup_password_confirm, $user->topup_password)) {
            return back()->with('error', 'Gagal membatalkan transaksi! Password Top Up salah.');
        }

        $targetStr = "Tidak diketahui";

        if ($transaksi->kendaraan_id) {
            $kendaraan = $transaksi->kendaraan;
            if ($kendaraan) {
                $kendaraan->saldo += $transaksi->liter;
                $kendaraan->save();
                $targetStr = "Kendaraan ({$kendaraan->no_polisi})";
            }
        } elseif ($transaksi->personel_id) {
            $personel = $transaksi->personel;
            if ($personel) {
                $personel->saldo += $transaksi->liter;
                $personel->save();
                $targetStr = "Personel ({$personel->nama})";
            }
        }

        \App\Models\LogAktivitas::create([
            'user_id' => auth()->id(),
            'aktivitas' => "Membatalkan Transaksi BBM sebesar " . number_format($transaksi->liter, 0, ',', '.') . " L untuk {$targetStr}"
        ]);

        $transaksi->delete();

        return back()->with('success', 'Transaksi berhasil dibatalkan dan saldo dikembalikan sebesar ' . number_format($transaksi->liter, 0, ',', '.') . ' L.');
    }
}
