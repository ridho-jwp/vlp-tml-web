<?php

namespace App\Http\Controllers;

use App\Models\M_ActivityLog;
use App\Models\M_SjHrcReceiptImage;
use App\Models\M_StorageSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class C_SuperadminStorage extends Controller
{
    public function index(): View
    {
        $setting = M_StorageSetting::query()->first();

        $projectImages = M_SjHrcReceiptImage::query()
            ->whereNull('storage_root')
            ->get(['id', 'path', 'file_size']);

        $externalImages = M_SjHrcReceiptImage::query()
            ->whereNotNull('storage_root')
            ->get(['id', 'path', 'storage_root', 'file_size']);

        $projectCount = $projectImages->count();
        $projectBytes = (int) $projectImages->sum('file_size');

        $externalCount = $externalImages->count();
        $externalBytes = (int) $externalImages->sum('file_size');

        return view('superadmin.V_storage', [
            'setting' => $setting,
            'projectPath' => Storage::disk('local')->path('sj-hrc'),
            'projectCount' => $projectCount,
            'projectBytes' => $projectBytes,
            'externalCount' => $externalCount,
            'externalBytes' => $externalBytes,
        ]);
    }

    public function updatePath(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'target_path' => ['required', 'string', 'max:500'],
        ]);

        $targetPath = rtrim(trim($validated['target_path']), '/\\');

        if (! is_dir($targetPath) && ! @mkdir($targetPath, 0775, true)) {
            return back()->withErrors([
                'target_path' => 'Folder tujuan tidak dapat dibuat atau diakses. Pastikan drive/path valid dan memiliki izin tulis.',
            ])->withInput();
        }

        if (! is_writable($targetPath)) {
            return back()->withErrors([
                'target_path' => 'Folder tujuan tidak memiliki izin tulis (read-only).',
            ])->withInput();
        }

        $setting = M_StorageSetting::query()->first() ?? new M_StorageSetting();
        $setting->target_path = $targetPath;
        $setting->updated_by = auth()->id();
        $setting->save();

        M_ActivityLog::record(
            'update_storage_path',
            "Mengatur path tujuan penyimpanan gambar: {$targetPath}"
        );

        return redirect()->route('superadmin.storage.index')
            ->with('success', 'Path tujuan penyimpanan berhasil disimpan.');
    }

    public function migrate(Request $request): RedirectResponse
    {
        $setting = M_StorageSetting::query()->first();
        $targetPath = $setting?->target_path;

        if (empty($targetPath)) {
            return back()->withErrors([
                'migrate' => 'Atur dan simpan path tujuan terlebih dahulu sebelum memindahkan gambar.',
            ]);
        }

        if (! is_dir($targetPath) && ! @mkdir($targetPath, 0775, true)) {
            return back()->withErrors([
                'migrate' => 'Folder tujuan tidak dapat diakses.',
            ]);
        }

        $images = M_SjHrcReceiptImage::query()
            ->whereNull('storage_root')
            ->get();

        if ($images->isEmpty()) {
            return redirect()->route('superadmin.storage.index')
                ->with('info', 'Tidak ada gambar di folder project yang perlu dipindahkan.');
        }

        $moved = 0;
        $failed = 0;

        foreach ($images as $image) {
            if (! Storage::disk('local')->exists($image->path)) {
                $failed++;
                continue;
            }

            $sourceFull = Storage::disk('local')->path($image->path);
            $relative = ltrim(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $image->path), DIRECTORY_SEPARATOR);
            $destFull = rtrim($targetPath, '/\\').DIRECTORY_SEPARATOR.$relative;
            $destDir = dirname($destFull);

            if (! is_dir($destDir) && ! @mkdir($destDir, 0775, true)) {
                $failed++;
                continue;
            }

            if (@copy($sourceFull, $destFull) && is_file($destFull) && filesize($destFull) === filesize($sourceFull)) {
                if (! empty($image->original_path) && Storage::disk('local')->exists($image->original_path)) {
                    $origSource = Storage::disk('local')->path($image->original_path);
                    $origRelative = ltrim(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $image->original_path), DIRECTORY_SEPARATOR);
                    $origDest = rtrim($targetPath, '/\\').DIRECTORY_SEPARATOR.$origRelative;
                    $origDestDir = dirname($origDest);

                    if ((is_dir($origDestDir) || @mkdir($origDestDir, 0775, true))
                        && @copy($origSource, $origDest)
                        && is_file($origDest)
                        && filesize($origDest) === filesize($origSource)) {
                        Storage::disk('local')->delete($image->original_path);
                    }
                }

                $image->storage_root = $targetPath;
                $image->save();
                Storage::disk('local')->delete($image->path);
                $moved++;
            } else {
                $failed++;
            }
        }

        M_ActivityLog::record(
            'migrate_storage_images',
            "Memindahkan {$moved} gambar ke {$targetPath}".($failed > 0 ? " ({$failed} gagal)" : '')
        );

        $message = "{$moved} gambar berhasil dipindahkan ke {$targetPath}.";
        if ($failed > 0) {
            $message .= " {$failed} gambar gagal dipindahkan.";
        }

        return redirect()->route('superadmin.storage.index')
            ->with($failed > 0 ? 'warning' : 'success', $message);
    }
}
