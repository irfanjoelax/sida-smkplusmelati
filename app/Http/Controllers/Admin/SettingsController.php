<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Document;
use App\Models\SystemSetting;
use App\Services\ActivityService;
use App\Services\GoogleDriveService;
use Illuminate\Http\Request;

class SettingsController extends Controller
{
    public function index()
    {
        $settings = array_merge(SystemSetting::defaults(), SystemSetting::getAll());

        // Prefill from .env/config if DB settings are still empty
        $settings['gdrive_client_id']     = $settings['gdrive_client_id'] ?: (config('services.google.client_id') ?? '');
        $settings['gdrive_client_secret'] = $settings['gdrive_client_secret'] ?: (config('services.google.client_secret') ?? '');
        $settings['gdrive_redirect_uri']  = $settings['gdrive_redirect_uri'] ?: (config('services.google.redirect') ?: url('/admin/google-drive/callback'));
        $settings['gdrive_folder_id']     = $settings['gdrive_folder_id'] ?: (config('services.google.folder_id') ?? '');
        $settings['gdrive_api_key']       = $settings['gdrive_api_key'] ?: (config('services.google.api_key') ?? '');

        $gdrive             = new GoogleDriveService();
        $gdriveConfigured   = $gdrive->isConfigured();
        $gdriveConnected    = $gdrive->isConnected();
        $gdriveReady        = $gdrive->isReady();
        $defaultRedirectUri = url('/admin/google-drive/callback');
        $documentTypesList  = Document::getTypes();

        return view('admin.settings', compact(
            'settings',
            'gdriveConfigured',
            'gdriveConnected',
            'gdriveReady',
            'defaultRedirectUri',
            'documentTypesList'
        ));
    }

    public function update(Request $request)
    {
        $request->validate([
            'logo_utama'   => 'nullable|image|mimes:png,jpg,jpeg,webp|max:2048',
            'logo_barcode' => 'nullable|image|mimes:png,jpg,jpeg,webp|max:2048',
        ], [
            'logo_utama.image'   => 'Logo utama harus berupa file gambar (PNG, JPG, WEBP).',
            'logo_utama.max'     => 'Ukuran logo utama maksimal 2 MB.',
            'logo_barcode.image' => 'Logo barcode harus berupa file gambar (PNG, JPG, WEBP).',
            'logo_barcode.max'   => 'Ukuran logo barcode maksimal 2 MB.',
        ]);

        if ($request->hasFile('logo_utama')) {
            $this->saveAsPng($request->file('logo_utama')->getRealPath(), public_path('images/school-logo.png'));
            if ($request->has('sync_barcode_logo')) {
                copy(public_path('images/school-logo.png'), public_path('images/barcode-logo.png'));
            }
        }

        if ($request->hasFile('logo_barcode')) {
            $this->saveAsPng($request->file('logo_barcode')->getRealPath(), public_path('images/barcode-logo.png'));
        }

        $keys = array_keys(SystemSetting::defaults());
        foreach ($keys as $key) {
            if ($key === 'gdrive_enabled') {
                SystemSetting::setValue($key, $request->has('gdrive_enabled') ? '1' : '0');
                continue;
            }
            if ($key === 'document_types') {
                $rawTypes = $request->input('document_types', []);
                $cleanTypes = array_values(array_unique(array_filter(array_map(
                    fn($v) => trim((string) $v),
                    is_array($rawTypes) ? $rawTypes : []
                ), fn($v) => $v !== '')));

                if (empty($cleanTypes)) {
                    $cleanTypes = Document::TYPES;
                }

                SystemSetting::setValue($key, json_encode($cleanTypes));
                continue;
            }
            if ($request->has($key)) {
                SystemSetting::setValue($key, trim((string) $request->input($key)));
            }
        }
        ActivityService::log('Konfigurasi sistem diperbarui', 'admin.settings', 'system');
        return redirect()->route('admin.settings')->with('success', 'Pengaturan berhasil disimpan!');
    }

    /**
     * Simpan gambar upload sebagai PNG dengan dukungan alpha transparency agar kompatibel dengan QrCodeService.
     */
    private function saveAsPng(string $sourcePath, string $targetPath): void
    {
        $dir = dirname($targetPath);
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $raw = file_get_contents($sourcePath);
        $img = $raw !== false ? @imagecreatefromstring($raw) : false;

        if ($img instanceof \GdImage) {
            imagealphablending($img, false);
            imagesavealpha($img, true);
            imagepng($img, $targetPath, 6);
            imagedestroy($img);
            return;
        }

        copy($sourcePath, $targetPath);
    }
}
