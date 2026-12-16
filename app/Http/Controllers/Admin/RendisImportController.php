<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\ImportConflictException;
use App\Exports\RendisTemplateExport;
use App\Http\Controllers\Controller;
use App\Imports\RendisBbmImport;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Facades\Excel;
use Throwable;

class RendisImportController extends Controller
{
    private const PENDING_IMPORT = 'rendis_import_pending';

    public function showImportForm(Request $request)
    {
        return view('admin.rendis.import', ['pendingImport' => $this->pendingImport($request)]);
    }

    public function downloadTemplate()
    {
        return Excel::download(new RendisTemplateExport, 'Template_Import_Rendis_BBM.xlsx');
    }

    public function processImport(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'file_excel' => 'required|file|mimes:xlsx,xls',
            'pin' => 'required|string',
        ], [
            'file_excel.required' => 'File Excel harus diunggah.',
            'file_excel.uploaded' => 'Unggahan Excel gagal. Periksa ukuran file dan batas unggahan server.',
            'file_excel.mimes' => 'Format file harus .xlsx atau .xls.',
            'pin.required' => 'PIN Top Up wajib diisi.',
        ]);
        if ($validator->fails()) {
            return back()->withErrors($validator);
        }

        $user = $request->user();
        if (!$user->topup_password) {
            return back()->with('error', 'PIN Top Up belum diatur. Buat PIN di pengaturan profil, lalu ulangi impor.');
        }

        $file = $request->file('file_excel');
        try {
            if (!Hash::check($request->input('pin'), $user->topup_password)) {
                return back()->withErrors(['pin' => 'PIN Top Up salah.']);
            }

            $this->clearPendingImport($request);
            Excel::import(new RendisBbmImport, $file);

            return redirect()->route('admin.rendis.index')->with('success', 'Rendis BBM berhasil diimpor.');
        } catch (ImportConflictException $e) {
            $path = $file->store('temp_imports', 'local');
            if ($path === false) {
                return back()->with('error', 'File impor sementara tidak dapat disimpan. Silakan unggah ulang.');
            }

            $request->session()->put(self::PENDING_IMPORT, [
                'user_id' => $user->id,
                'token' => (string) Str::uuid(),
                'path' => $path,
                'message' => $e->getMessage(),
            ]);

            return redirect()->route('admin.rendis.import');
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors());
        } catch (Throwable $e) {
            report($e);

            return back()->with('error', 'Impor Rendis gagal diproses. Pastikan file bisa dibuka dan menggunakan template Rendis.');
        }
    }

    public function resolveImportConflict(Request $request)
    {
        $request->validate([
            'token' => 'required|uuid',
            'action_type' => 'required|in:replace,update,cancel',
        ]);

        $pending = $this->pendingImport($request);
        if (!$pending || $pending['token'] !== $request->input('token')) {
            return redirect()->route('admin.rendis.import')->with('error', 'Sesi impor sudah berakhir. Silakan unggah ulang file.');
        }

        $action = $request->input('action_type');
        if ($action === 'cancel') {
            $this->clearPendingImport($request);

            return redirect()->route('admin.rendis.import')->with('status', 'Impor Rendis dibatalkan.');
        }

        if (!Storage::disk('local')->exists($pending['path'])) {
            $this->clearPendingImport($request);

            return redirect()->route('admin.rendis.import')->with('error', 'File impor sementara tidak ditemukan. Silakan unggah ulang.');
        }

        try {
            Excel::import(new RendisBbmImport($action), $pending['path'], 'local');
            $this->clearPendingImport($request);

            $message = $action === 'replace' ? 'Rendis BBM berhasil diganti.' : 'Rendis BBM berhasil diperbarui.';

            return redirect()->route('admin.rendis.index')->with('success', $message);
        } catch (ValidationException $e) {
            return redirect()->route('admin.rendis.import')->withErrors($e->errors());
        } catch (Throwable $e) {
            report($e);

            return redirect()->route('admin.rendis.import')
                ->with('error', 'Pembaruan Rendis gagal diproses. Silakan coba lagi atau unggah ulang file.');
        }
    }

    private function pendingImport(Request $request): ?array
    {
        $pending = $request->session()->get(self::PENDING_IMPORT);

        return $pending && $pending['user_id'] === $request->user()->id ? $pending : null;
    }

    private function clearPendingImport(Request $request): void
    {
        if ($pending = $this->pendingImport($request)) {
            Storage::disk('local')->delete($pending['path']);
        }
        $request->session()->forget(self::PENDING_IMPORT);
    }
}
