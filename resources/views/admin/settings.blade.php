@extends('layouts.admin')

@section('title', 'Pengaturan Sistem')
@section('subtitle', 'Konfigurasi profil sekolah, koneksi Hyperledger Fabric, dan mesin OCR')

@section('content')
<div style="max-width:760px">
    <form action="{{ route('admin.settings.update') }}" method="POST" enctype="multipart/form-data" style="display:flex;flex-direction:column;gap:20px">
        @csrf

        <!-- Logo & Identitas Visual -->
        <div style="background:#fff;border:1.5px solid #e0e7ff;border-radius:14px;padding:22px;box-shadow:0 1px 6px rgba(37,99,235,0.07)">
            <h3 style="font-family:'Plus Jakarta Sans',sans-serif;font-weight:700;color:#1e3a8a;font-size:14px;display:flex;align-items:center;gap:10px;margin:0 0 8px">
                <div style="width:36px;height:36px;border-radius:10px;background:#eff6ff;border:1.5px solid #bfdbfe;display:flex;align-items:center;justify-content:center;flex-shrink:0">
                    <i data-lucide="image" style="width:16px;height:16px;color:#2563eb"></i>
                </div>
                Logo Aplikasi &amp; Tengah QR Code
            </h3>
            <p style="font-size:12px;color:#64748b;margin:0 0 16px">
                Unggah logo PNG transparan (maks. 2 MB). Gambar otomatis dikonversi ke format PNG agar langsung tampil di website dan tengah QR Code.
            </p>

            @php
                $schoolLogoVer = file_exists(public_path('images/school-logo.png')) ? filemtime(public_path('images/school-logo.png')) : time();
                $barcodeLogoVer = file_exists(public_path('images/barcode-logo.png')) ? filemtime(public_path('images/barcode-logo.png')) : time();
            @endphp

            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:16px">
                <!-- Logo Utama -->
                <div style="padding:14px;background:#f8faff;border:1.5px solid #dbeafe;border-radius:12px;display:flex;flex-direction:column;gap:10px"
                     x-data="{ preview: '{{ asset('images/school-logo.png') }}?v={{ $schoolLogoVer }}' }">
                    <div style="display:flex;align-items:center;gap:12px">
                        <div style="width:56px;height:56px;border-radius:10px;background:#fff;border:1px solid #cbd5e1;display:flex;align-items:center;justify-content:center;padding:6px;flex-shrink:0">
                            <img :src="preview" alt="Logo Utama" style="max-width:100%;max-height:100%;object-fit:contain">
                        </div>
                        <div>
                            <div style="font-size:12.5px;font-weight:700;color:#1e3a8a">Logo Utama Aplikasi</div>
                            <div style="font-size:11px;color:#64748b">Navbar, Login, Sidebar &amp; Favicon</div>
                        </div>
                    </div>
                    <input type="file" name="logo_utama" accept="image/png,image/jpeg,image/webp"
                           @change="if ($event.target.files[0]) preview = URL.createObjectURL($event.target.files[0])"
                           style="font-size:12px;color:#475569;width:100%">
                    <label style="display:flex;align-items:center;gap:8px;cursor:pointer;font-size:11.5px;color:#334155;font-weight:600">
                        <input type="checkbox" name="sync_barcode_logo" value="1" checked style="accent-color:#2563eb;cursor:pointer">
                        <span>Gunakan juga untuk logo tengah QR Code</span>
                    </label>
                </div>

                <!-- Logo Barcode -->
                <div style="padding:14px;background:#f8faff;border:1.5px solid #dbeafe;border-radius:12px;display:flex;flex-direction:column;gap:10px"
                     x-data="{ preview: '{{ asset('images/barcode-logo.png') }}?v={{ $barcodeLogoVer }}' }">
                    <div style="display:flex;align-items:center;gap:12px">
                        <div style="width:56px;height:56px;border-radius:10px;background:#fff;border:1px solid #cbd5e1;display:flex;align-items:center;justify-content:center;padding:6px;flex-shrink:0">
                            <img :src="preview" alt="Logo Barcode" style="max-width:100%;max-height:100%;object-fit:contain">
                        </div>
                        <div>
                            <div style="font-size:12.5px;font-weight:700;color:#1e3a8a">Logo Tengah QR Code</div>
                            <div style="font-size:11px;color:#64748b">Opsional jika ingin berbeda dari logo utama</div>
                        </div>
                    </div>
                    <input type="file" name="logo_barcode" accept="image/png,image/jpeg,image/webp"
                           @change="if ($event.target.files[0]) preview = URL.createObjectURL($event.target.files[0])"
                           style="font-size:12px;color:#475569;width:100%">
                </div>
            </div>
        </div>
        
        <!-- Profile Sekolah -->
        <div style="background:#fff;border:1.5px solid #e0e7ff;border-radius:14px;padding:22px;box-shadow:0 1px 6px rgba(37,99,235,0.07)">
            <h3 style="font-family:'Plus Jakarta Sans',sans-serif;font-weight:700;color:#1e3a8a;font-size:14px;display:flex;align-items:center;gap:10px;margin:0 0 18px">
                <div style="width:36px;height:36px;border-radius:10px;background:#f0fdf4;border:1.5px solid #86efac;display:flex;align-items:center;justify-content:center;flex-shrink:0">
                    <i data-lucide="shield" style="width:16px;height:16px;color:#16a34a"></i>
                </div>
                Profil Sekolah / Institusi
            </h3>
            
            <div style="display:flex;flex-direction:column;gap:14px">
                <div>
                    <label style="font-size:11px;font-weight:700;color:#475569;display:block;margin-bottom:5px">Nama Sekolah / Institusi</label>
                    <input type="text" name="sekolah_nama" value="{{ $settings['sekolah_nama'] ?? '' }}"
                           style="width:100%;padding:10px 14px;background:#fff;border:1.5px solid #cbd5e1;border-radius:9px;font-size:13px;color:#1e3a8a;font-weight:600;outline:none">
                </div>
                
                <div>
                    <label style="font-size:11px;font-weight:700;color:#475569;display:block;margin-bottom:5px">NPSN Sekolah</label>
                    <input type="text" name="sekolah_npsn" value="{{ $settings['sekolah_npsn'] ?? '' }}"
                           style="width:100%;padding:10px 14px;background:#fff;border:1.5px solid #cbd5e1;border-radius:9px;font-size:13px;color:#1e3a8a;font-family:'Courier New',monospace;outline:none">
                </div>

                <div>
                    <label style="font-size:11px;font-weight:700;color:#475569;display:block;margin-bottom:5px">Alamat Sekolah</label>
                    <input type="text" name="sekolah_alamat" value="{{ $settings['sekolah_alamat'] ?? '' }}"
                           style="width:100%;padding:10px 14px;background:#fff;border:1.5px solid #cbd5e1;border-radius:9px;font-size:13px;color:#1e3a8a;outline:none">
                </div>

                <div>
                    <label style="font-size:11px;font-weight:700;color:#475569;display:block;margin-bottom:5px">Email Resmi</label>
                    <input type="email" name="sekolah_email" value="{{ $settings['sekolah_email'] ?? '' }}"
                           style="width:100%;padding:10px 14px;background:#fff;border:1.5px solid #cbd5e1;border-radius:9px;font-size:13px;color:#1e3a8a;font-family:'Courier New',monospace;outline:none">
                </div>
            </div>
        </div>

        <!-- Fabric configs -->
        <div style="background:#fff;border:1.5px solid #e0e7ff;border-radius:14px;padding:22px;box-shadow:0 1px 6px rgba(37,99,235,0.07)">
            <h3 style="font-family:'Plus Jakarta Sans',sans-serif;font-weight:700;color:#1e3a8a;font-size:14px;display:flex;align-items:center;gap:10px;margin:0 0 18px">
                <div style="width:36px;height:36px;border-radius:10px;background:#eff6ff;border:1.5px solid #bfdbfe;display:flex;align-items:center;justify-content:center;flex-shrink:0">
                    <i data-lucide="link-2" style="width:16px;height:16px;color:#2563eb"></i>
                </div>
                Konfigurasi Hyperledger Fabric
            </h3>
            
            <div style="display:flex;flex-direction:column;gap:14px">
                <div>
                    <label style="font-size:11px;font-weight:700;color:#475569;display:block;margin-bottom:5px">Fabric Channel ID</label>
                    <input type="text" name="fabric_channel" value="{{ $settings['fabric_channel'] ?? '' }}"
                           style="width:100%;padding:10px 14px;background:#fff;border:1.5px solid #cbd5e1;border-radius:9px;font-size:13px;color:#1d4ed8;font-family:'Courier New',monospace;outline:none">
                </div>

                <div>
                    <label style="font-size:11px;font-weight:700;color:#475569;display:block;margin-bottom:5px">Chaincode Name</label>
                    <input type="text" name="chaincode_name" value="{{ $settings['chaincode_name'] ?? '' }}"
                           style="width:100%;padding:10px 14px;background:#fff;border:1.5px solid #cbd5e1;border-radius:9px;font-size:13px;color:#1d4ed8;font-family:'Courier New',monospace;outline:none">
                </div>

                <div>
                    <label style="font-size:11px;font-weight:700;color:#475569;display:block;margin-bottom:5px">Peer Endpoints (GRPCS)</label>
                    <input type="text" name="peer_endpoint" value="{{ $settings['peer_endpoint'] ?? '' }}"
                           style="width:100%;padding:10px 14px;background:#fff;border:1.5px solid #cbd5e1;border-radius:9px;font-size:13px;color:#1d4ed8;font-family:'Courier New',monospace;outline:none">
                </div>

                <div>
                    <label style="font-size:11px;font-weight:700;color:#475569;display:block;margin-bottom:5px">Local MSP ID</label>
                    <input type="text" name="msp_id" value="{{ $settings['msp_id'] ?? '' }}"
                           style="width:100%;padding:10px 14px;background:#fff;border:1.5px solid #cbd5e1;border-radius:9px;font-size:13px;color:#1d4ed8;font-family:'Courier New',monospace;outline:none">
                </div>
            </div>
        </div>

        <!-- OCR Configs -->
        <div style="background:#fff;border:1.5px solid #e0e7ff;border-radius:14px;padding:22px;box-shadow:0 1px 6px rgba(37,99,235,0.07)">
            <h3 style="font-family:'Plus Jakarta Sans',sans-serif;font-weight:700;color:#1e3a8a;font-size:14px;display:flex;align-items:center;gap:10px;margin:0 0 18px">
                <div style="width:36px;height:36px;border-radius:10px;background:#f3e8ff;border:1.5px solid #d8b4fe;display:flex;align-items:center;justify-content:center;flex-shrink:0">
                    <i data-lucide="cpu" style="width:16px;height:16px;color:#9333ea"></i>
                </div>
                Konfigurasi OCR Engine
            </h3>
            
            <div style="display:flex;flex-direction:column;gap:14px">
                <div>
                    <label style="font-size:11px;font-weight:700;color:#475569;display:block;margin-bottom:5px">Engine</label>
                    <input type="text" name="ocr_engine" value="{{ $settings['ocr_engine'] ?? '' }}"
                           style="width:100%;padding:10px 14px;background:#fff;border:1.5px solid #cbd5e1;border-radius:9px;font-size:13px;color:#1e3a8a;font-family:'Courier New',monospace;outline:none">
                </div>

                <div>
                    <label style="font-size:11px;font-weight:700;color:#475569;display:block;margin-bottom:5px">Language Model</label>
                    <input type="text" name="ocr_lang" value="{{ $settings['ocr_lang'] ?? '' }}"
                           style="width:100%;padding:10px 14px;background:#fff;border:1.5px solid #cbd5e1;border-radius:9px;font-size:13px;color:#1e3a8a;font-family:'Courier New',monospace;outline:none">
                </div>

                <div>
                    <label style="font-size:11px;font-weight:700;color:#475569;display:block;margin-bottom:5px">Min. Confidence Threshold (%)</label>
                    <input type="text" name="ocr_threshold" value="{{ $settings['ocr_threshold'] ?? '' }}"
                           style="width:100%;padding:10px 14px;background:#fff;border:1.5px solid #cbd5e1;border-radius:9px;font-size:13px;color:#1e3a8a;font-family:'Courier New',monospace;outline:none">
                </div>

                <div>
                    <label style="font-size:11px;font-weight:700;color:#475569;display:block;margin-bottom:5px">Max File Size (MB)</label>
                    <input type="text" name="max_file_size" value="{{ $settings['max_file_size'] ?? '' }}"
                           style="width:100%;padding:10px 14px;background:#fff;border:1.5px solid #cbd5e1;border-radius:9px;font-size:13px;color:#1e3a8a;font-family:'Courier New',monospace;outline:none">
                </div>
            </div>
        </div>

        <!-- Google Drive Configs -->
        <div style="background:#fff;border:1.5px solid #e0e7ff;border-radius:14px;padding:22px;box-shadow:0 1px 6px rgba(37,99,235,0.07)">
            <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;margin:0 0 18px">
                <h3 style="font-family:'Plus Jakarta Sans',sans-serif;font-weight:700;color:#1e3a8a;font-size:14px;display:flex;align-items:center;gap:10px;margin:0">
                    <div style="width:36px;height:36px;border-radius:10px;background:#ecfdf5;border:1.5px solid #a7f3d0;display:flex;align-items:center;justify-content:center;flex-shrink:0">
                        <i data-lucide="hard-drive" style="width:16px;height:16px;color:#059669"></i>
                    </div>
                    Konfigurasi Google Drive (Cloud Storage)
                </h3>

                @if($gdriveReady)
                    <span style="padding:4px 10px;border-radius:999px;font-size:11px;font-weight:700;background:#dcfce7;color:#15803d;border:1px solid #86efac">
                        Terhubung
                    </span>
                @elseif($gdriveConfigured)
                    <span style="padding:4px 10px;border-radius:999px;font-size:11px;font-weight:700;background:#fef9c3;color:#a16207;border:1px solid #fde047">
                        Siap Dihubungkan
                    </span>
                @else
                    <span style="padding:4px 10px;border-radius:999px;font-size:11px;font-weight:700;background:#f1f5f9;color:#475569;border:1px solid #cbd5e1">
                        Belum Dikonfigurasi
                    </span>
                @endif
            </div>

            <div style="display:flex;flex-direction:column;gap:14px">
                <label style="display:flex;align-items:center;gap:10px;cursor:pointer;padding:10px 14px;background:#f8faff;border:1px solid #e0e7ff;border-radius:9px">
                    <input type="checkbox" name="gdrive_enabled" value="1"
                           {{ ($settings['gdrive_enabled'] ?? '0') === '1' ? 'checked' : '' }}
                           style="width:16px;height:16px;accent-color:#2563eb;cursor:pointer">
                    <span style="font-size:12.5px;font-weight:600;color:#1e3a8a">Aktifkan Google Drive sebagai opsi penyimpanan</span>
                </label>

                <div>
                    <label style="font-size:11px;font-weight:700;color:#475569;display:block;margin-bottom:5px">Google Client ID</label>
                    <input type="text" name="gdrive_client_id" value="{{ $settings['gdrive_client_id'] ?? '' }}"
                           placeholder="contoh: 123456789-xxxx.apps.googleusercontent.com"
                           style="width:100%;padding:10px 14px;background:#fff;border:1.5px solid #cbd5e1;border-radius:9px;font-size:13px;color:#1e3a8a;font-family:'Courier New',monospace;outline:none">
                </div>

                <div>
                    <label style="font-size:11px;font-weight:700;color:#475569;display:block;margin-bottom:5px">Google Client Secret</label>
                    <input type="password" name="gdrive_client_secret" value="{{ $settings['gdrive_client_secret'] ?? '' }}"
                           placeholder="GOCSPX-..."
                           style="width:100%;padding:10px 14px;background:#fff;border:1.5px solid #cbd5e1;border-radius:9px;font-size:13px;color:#1e3a8a;font-family:'Courier New',monospace;outline:none">
                </div>

                <div>
                    <label style="font-size:11px;font-weight:700;color:#475569;display:block;margin-bottom:5px">Google Drive Folder ID</label>
                    <input type="text" name="gdrive_folder_id" value="{{ $settings['gdrive_folder_id'] ?? '' }}"
                           placeholder="ID folder tujuan di Google Drive"
                           style="width:100%;padding:10px 14px;background:#fff;border:1.5px solid #cbd5e1;border-radius:9px;font-size:13px;color:#1e3a8a;font-family:'Courier New',monospace;outline:none">
                </div>

                <div>
                    <label style="font-size:11px;font-weight:700;color:#475569;display:block;margin-bottom:5px">OAuth Redirect URI</label>
                    <input type="text" name="gdrive_redirect_uri" value="{{ $settings['gdrive_redirect_uri'] ?? $defaultRedirectUri }}"
                           placeholder="{{ $defaultRedirectUri }}"
                           style="width:100%;padding:10px 14px;background:#fff;border:1.5px solid #cbd5e1;border-radius:9px;font-size:13px;color:#1d4ed8;font-family:'Courier New',monospace;outline:none">
                    <p style="font-size:11px;color:#64748b;margin:5px 0 0">Daftarkan URI ini di Google Cloud Console → Authorized redirect URIs.</p>
                </div>

                <div>
                    <label style="font-size:11px;font-weight:700;color:#475569;display:block;margin-bottom:5px">Google API Key (Opsional)</label>
                    <input type="text" name="gdrive_api_key" value="{{ $settings['gdrive_api_key'] ?? '' }}"
                           placeholder="AIza..."
                           style="width:100%;padding:10px 14px;background:#fff;border:1.5px solid #cbd5e1;border-radius:9px;font-size:13px;color:#1e3a8a;font-family:'Courier New',monospace;outline:none">
                </div>

                @if($gdriveConfigured)
                    <div style="display:flex;align-items:center;gap:10px;padding-top:4px;flex-wrap:wrap">
                        @if($gdriveConnected)
                            <a href="{{ route('admin.gdrive.disconnect') }}"
                               onclick="return confirm('Putuskan koneksi Google Drive?')"
                               style="display:inline-flex;align-items:center;gap:8px;padding:9px 16px;background:#fef2f2;color:#dc2626;border:1.5px solid #fecaca;border-radius:10px;font-size:12.5px;font-weight:700;text-decoration:none">
                                <i data-lucide="unlink" style="width:15px;height:15px"></i>
                                Putuskan Koneksi Google Drive
                            </a>
                        @else
                            <a href="{{ route('admin.gdrive.connect') }}"
                               style="display:inline-flex;align-items:center;gap:8px;padding:9px 16px;background:#059669;color:#fff;border:none;border-radius:10px;font-size:12.5px;font-weight:700;text-decoration:none;box-shadow:0 3px 10px rgba(5,150,105,0.22)">
                                <i data-lucide="link" style="width:15px;height:15px"></i>
                                Hubungkan Akun Google Drive
                            </a>
                        @endif
                    </div>
                @endif
            </div>
        </div>

        <!-- Document Types Config -->
        <div x-data="{
                types: @js($documentTypesList),
                newType: '',
                addType() {
                    const val = this.newType.trim();
                    if (!val) return;
                    if (!this.types.some(t => t.toLowerCase() === val.toLowerCase())) {
                        this.types.push(val);
                    }
                    this.newType = '';
                    this.$nextTick(() => lucide.createIcons());
                },
                removeType(idx) {
                    if (this.types.length <= 1) return;
                    this.types.splice(idx, 1);
                }
             }"
             style="background:#fff;border:1.5px solid #e0e7ff;border-radius:14px;padding:22px;box-shadow:0 1px 6px rgba(37,99,235,0.07)">
            <h3 style="font-family:'Plus Jakarta Sans',sans-serif;font-weight:700;color:#1e3a8a;font-size:14px;display:flex;align-items:center;gap:10px;margin:0 0 8px">
                <div style="width:36px;height:36px;border-radius:10px;background:#eef2ff;border:1.5px solid #c7d2fe;display:flex;align-items:center;justify-content:center;flex-shrink:0">
                    <i data-lucide="tags" style="width:16px;height:16px;color:#4f46e5"></i>
                </div>
                Daftar Jenis Dokumen
            </h3>
            <p style="font-size:12px;color:#64748b;margin:0 0 16px">
                Tambah atau hapus jenis dokumen yang muncul di dropdown Upload, Manajemen Dokumen, Filter, dan Dashboard.
            </p>

            <div style="display:flex;gap:8px;margin-bottom:14px">
                <input type="text" x-model="newType" @keydown.enter.prevent="addType()"
                       placeholder="Contoh: Surat Keluar"
                       style="flex:1;padding:10px 14px;background:#fff;border:1.5px solid #cbd5e1;border-radius:9px;font-size:13px;color:#1e3a8a;outline:none">
                <button type="button" @click="addType()"
                        style="padding:10px 18px;background:#4f46e5;color:#fff;border:none;border-radius:9px;font-size:12.5px;font-weight:700;cursor:pointer;display:inline-flex;align-items:center;gap:6px">
                    <i data-lucide="plus" style="width:15px;height:15px"></i>
                    Tambah
                </button>
            </div>

            <div style="display:flex;flex-wrap:wrap;gap:8px">
                <template x-for="(type, idx) in types" :key="idx">
                    <div style="display:inline-flex;align-items:center;gap:8px;padding:6px 12px;background:#f8faff;border:1.5px solid #bfdbfe;border-radius:999px;font-size:12px;font-weight:600;color:#1e3a8a">
                        <input type="hidden" name="document_types[]" :value="type">
                        <span x-text="type"></span>
                        <button type="button" @click="removeType(idx)"
                                x-show="types.length > 1"
                                title="Hapus jenis dokumen"
                                style="background:none;border:none;color:#dc2626;cursor:pointer;padding:0;display:inline-flex;align-items:center">
                            <i data-lucide="x" style="width:13px;height:13px"></i>
                        </button>
                    </div>
                </template>
            </div>
        </div>

        <!-- Save Button -->
        <div style="display:flex;gap:12px">
            <button type="submit"
                    style="padding:12px 28px;background:linear-gradient(135deg,#2563eb,#1d4ed8);color:#fff;border:none;border-radius:12px;font-size:13px;font-weight:700;cursor:pointer;box-shadow:0 4px 14px rgba(37,99,235,0.28);font-family:'Plus Jakarta Sans',sans-serif"
                    onmouseover="this.style.opacity='.9'" onmouseout="this.style.opacity='1'">
                Simpan Pengaturan
            </button>
        </div>
    </form>
</div>
@endsection
