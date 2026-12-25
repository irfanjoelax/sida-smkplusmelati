@extends('layouts.public')

@section('title', (($isValid ?? $valid ?? false)) ? 'Dokumen Terverifikasi' : (($isPending ?? false) ? 'Menunggu Validasi' : 'Dokumen Tidak Ditemukan'))

@section('content')
@php
    $isValid         = ($isValid ?? $valid ?? false);
    $hasPreviewFile  = $hasPreviewFile ?? false;
    $previewUrl      = $previewUrl ?? null;
    $previewType     = $previewType ?? 'none';
    $previewFileName = $previewFileName ?? ($fileName ?? 'Dokumen');

    if (!$hasPreviewFile && !empty($matchedDoc['id'])) {
        $hasPreviewFile  = true;
        $previewUrl      = route('verify.preview', ['id' => $matchedDoc['id']]);
        $docExt          = strtolower(pathinfo($matchedDoc['file_name'] ?? '', PATHINFO_EXTENSION));
        $previewType     = ($docExt === 'pdf' || str_contains(strtolower($matchedDoc['file_mime'] ?? ''), 'pdf')) ? 'pdf' : 'image';
        $previewFileName = $matchedDoc['file_name'] ?? 'Dokumen Resmi';
    }

    $instansiNama = \App\Models\SystemSetting::getValue('sekolah_nama', 'SMK Plus Melati');
    $nowWita      = now()->timezone('Asia/Makassar')->locale('id')->translatedFormat('d F Y, H.i') . ' WITA';

    // Ekstrak metadata tambahan dari field description jika tersedia (tanpa mengubah backend)
    $rawDesc       = trim((string)($matchedDoc['description'] ?? ''));
    $signerName    = $instansiNama;
    $issuedDateStr = '';
    $cleanNote     = $rawDesc;

    if ($rawDesc !== '') {
        if (preg_match('/Pihak Pengirim\/Penandatangan:\s*([^|]+)/i', $rawDesc, $m)) {
            $parsedSigner = trim($m[1]);
            if ($parsedSigner !== '' && $parsedSigner !== '—') {
                $signerName = $parsedSigner;
            }
        }
        if (preg_match('/Tanggal Surat:\s*([0-9]{4}-[0-9]{2}-[0-9]{2})/i', $rawDesc, $m)) {
            try {
                $issuedDateStr = \Carbon\Carbon::parse($m[1])->locale('id')->translatedFormat('d F Y');
            } catch (\Throwable $e) {
                $issuedDateStr = $m[1];
            }
        }
        if (str_contains($rawDesc, 'Pihak Pengirim/Penandatangan:')) {
            $cleanNote = '';
        }
    }

    if ($issuedDateStr === '' && !empty($matchedDoc['created_at'])) {
        try {
            $issuedDateStr = \Carbon\Carbon::parse($matchedDoc['created_at'])->timezone('Asia/Makassar')->locale('id')->translatedFormat('d F Y');
        } catch (\Throwable $e) {
            $issuedDateStr = (string)($matchedDoc['year'] ?? '');
        }
    } elseif ($issuedDateStr === '' && !empty($matchedDoc['year'])) {
        $issuedDateStr = (string)$matchedDoc['year'];
    }

    $registeredWita = '';
    if (!empty($matchedDoc['created_at'])) {
        try {
            $registeredWita = \Carbon\Carbon::parse($matchedDoc['created_at'])->timezone('Asia/Makassar')->locale('id')->translatedFormat('d F Y, H.i') . ' WITA';
        } catch (\Throwable $e) {
            $registeredWita = (string)$matchedDoc['created_at'];
        }
    }

    // Deteksi versi dokumen (misal akhiran -R1 / -R2 pada nomor dokumen)
    $docVersion = '1.0 (Original)';
    if (!empty($matchedDoc['document_number']) && preg_match('/-(R\d+)$/i', trim($matchedDoc['document_number']), $vm)) {
        $docVersion = strtoupper($vm[1]) . (strtoupper($vm[1]) === 'R1' ? ' (Original)' : ' (Revisi)');
    }
@endphp

<div class="min-h-[85vh] bg-[#F8FAFC] dark:bg-slate-950 py-7 sm:py-10 transition-colors duration-200">
    <div class="max-w-[1200px] mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

        {{-- Breadcrumb --}}
        <nav aria-label="Breadcrumb" class="flex items-center gap-2 text-xs font-medium text-slate-500 dark:text-slate-400">
            <a href="{{ url('/') }}" class="inline-flex items-center gap-1.5 hover:text-slate-900 dark:hover:text-white transition-colors" style="text-decoration:none">
                <i data-lucide="home" class="w-3.5 h-3.5"></i>
                <span>Beranda</span>
            </a>
            <i data-lucide="chevron-right" class="w-3.5 h-3.5 text-slate-400"></i>
            <a href="{{ route('verify.index') }}" class="hover:text-slate-900 dark:hover:text-white transition-colors" style="text-decoration:none">
                Verifikasi Dokumen
            </a>
            <i data-lucide="chevron-right" class="w-3.5 h-3.5 text-slate-400"></i>
            <span class="font-semibold text-emerald-700 dark:text-emerald-400">Hasil Verifikasi</span>
        </nav>

        {{-- Page Header --}}
        <div class="flex items-start justify-between gap-4 flex-wrap">
            <div class="pl-3.5 border-l-4 border-[#059669]">
                <h1 class="font-heading text-2xl sm:text-3xl font-extrabold text-[#0F172A] dark:text-white tracking-tight m-0">
                    Hasil Verifikasi Dokumen
                </h1>
                <p class="text-sm text-[#64748B] dark:text-slate-400 mt-1 mb-0">
                    Portal autentikasi dokumen resmi {{ $instansiNama }}.
                </p>
            </div>
        </div>

        @if($isValid && $matchedDoc)
            {{-- ═══ STATUS BANNER: DOKUMEN TERVERIFIKASI ═══ --}}
            <div class="rounded-2xl border border-emerald-200 dark:border-emerald-800/70 bg-emerald-50/70 dark:bg-emerald-950/30 p-5 sm:p-6 shadow-xs">
                <div class="flex flex-col sm:flex-row sm:items-center gap-4 sm:gap-5">
                    <div class="w-14 h-14 rounded-2xl bg-[#059669] text-white flex items-center justify-center flex-shrink-0 shadow-sm">
                        <i data-lucide="shield-check" class="w-8 h-8"></i>
                    </div>
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center gap-2 flex-wrap">
                            <h2 class="font-heading text-xl sm:text-[22px] font-extrabold text-[#065F46] dark:text-emerald-300 m-0">
                                Dokumen Terverifikasi
                            </h2>
                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-[#059669] text-white">
                                <i data-lucide="check" class="w-3 h-3"></i> Aktif
                            </span>
                        </div>
                        <p class="text-sm text-emerald-900/80 dark:text-emerald-200/90 mt-1 mb-3 leading-relaxed">
                            Dokumen ini terdaftar sebagai dokumen resmi yang diterbitkan oleh {{ $instansiNama }}.
                        </p>
                        <div class="flex items-center gap-x-5 gap-y-2 flex-wrap text-xs font-semibold text-[#065F46] dark:text-emerald-300">
                            <span class="inline-flex items-center gap-1.5">
                                <i data-lucide="check-circle-2" class="w-4 h-4 text-[#059669]"></i>
                                Penerbit terkonfirmasi
                            </span>
                            <span class="inline-flex items-center gap-1.5">
                                <i data-lucide="check-circle-2" class="w-4 h-4 text-[#059669]"></i>
                                Dokumen terdaftar
                            </span>
                            <span class="inline-flex items-center gap-1.5">
                                <i data-lucide="check-circle-2" class="w-4 h-4 text-[#059669]"></i>
                                Integritas terjaga
                            </span>
                        </div>
                    </div>
                </div>
            </div>

        @elseif($isPending ?? false)
            {{-- ═══ STATUS BANNER: MENUNGGU VALIDASI RESMI ═══ --}}
            <div class="rounded-2xl border border-amber-200 dark:border-amber-800/70 bg-amber-50/80 dark:bg-amber-950/30 p-5 sm:p-6 shadow-xs">
                <div class="flex flex-col sm:flex-row sm:items-center gap-4 sm:gap-5">
                    <div class="w-14 h-14 rounded-2xl bg-amber-500 text-white flex items-center justify-center flex-shrink-0 shadow-sm">
                        <i data-lucide="clock" class="w-8 h-8"></i>
                    </div>
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center gap-2 flex-wrap">
                            <h2 class="font-heading text-xl sm:text-[22px] font-extrabold text-amber-900 dark:text-amber-300 m-0">
                                Menunggu Validasi Resmi
                            </h2>
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-amber-600 text-white">
                                Belum Final
                            </span>
                        </div>
                        <p class="text-sm text-amber-900/80 dark:text-amber-200/90 mt-1 mb-0 leading-relaxed">
                            Dokumen ini tercatat dalam sistem, namun belum disahkan secara final oleh pihak berwenang {{ $instansiNama }}.
                        </p>
                    </div>
                </div>
            </div>

        @else
            {{-- ═══ STATUS BANNER: DOKUMEN TIDAK DITEMUKAN ═══ --}}
            <div class="rounded-2xl border border-rose-200 dark:border-rose-800/70 bg-rose-50/80 dark:bg-rose-950/30 p-5 sm:p-6 shadow-xs">
                <div class="flex flex-col sm:flex-row sm:items-center gap-4 sm:gap-5">
                    <div class="w-14 h-14 rounded-2xl bg-rose-600 text-white flex items-center justify-center flex-shrink-0 shadow-sm">
                        <i data-lucide="shield-alert" class="w-8 h-8"></i>
                    </div>
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center gap-2 flex-wrap">
                            <h2 class="font-heading text-xl sm:text-[22px] font-extrabold text-rose-900 dark:text-rose-300 m-0">
                                Dokumen Tidak Ditemukan
                            </h2>
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-rose-600 text-white">
                                Tidak Terdaftar
                            </span>
                        </div>
                        <p class="text-sm text-rose-900/80 dark:text-rose-200/90 mt-1 mb-0 leading-relaxed">
                            Identitas atau hash berkas yang diperiksa tidak cocok dengan catatan dokumen resmi {{ $instansiNama }}. Pastikan berkas tidak diubah atau hubungi admin penerbit.
                        </p>
                    </div>
                </div>
            </div>
        @endif

        @if($matchedDoc)
            {{-- ═══ BARIS UTAMA: 2 KOLOM (40:60) ═══ --}}
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

                {{-- KOLOM KIRI (5/12 ~ 40%): Informasi Dokumen --}}
                <div class="lg:col-span-5 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-xs overflow-hidden">
                    <div class="px-5 py-4 border-b border-slate-100 dark:border-slate-800 flex items-center gap-2.5">
                        <i data-lucide="file-text" class="w-4.5 h-4.5 text-[#143B60] dark:text-blue-400"></i>
                        <h3 class="font-heading text-[15px] font-bold text-[#0F172A] dark:text-white m-0">Informasi Dokumen</h3>
                    </div>

                    @php
                        // Standarisasi metadata: sembunyikan NIS/NISN/NIM & sembunyikan field yang kosong
                        $docInfoRows = array_values(array_filter([
                            ['label' => 'Nama Penerima',      'value' => trim((string)($matchedDoc['owner_name'] ?? ''))],
                            ['label' => 'Jenis Dokumen',      'value' => trim((string)($matchedDoc['document_type'] ?? ''))],
                            ['label' => 'Keterangan',         'value' => $cleanNote],
                            ['label' => 'Nomor Dokumen',      'value' => trim((string)($matchedDoc['document_number'] ?? ''))],
                            ['label' => 'Instansi Penerbit',  'value' => $instansiNama],
                            ['label' => 'Tanggal Penerbitan', 'value' => $issuedDateStr],
                            ['label' => 'Versi Dokumen',      'value' => $docVersion],
                            ['label' => 'Status Dokumen',     'value' => $isValid ? 'Terverifikasi (Aktif)' : (($isPending ?? false) ? 'Menunggu Validasi' : trim((string)($matchedDoc['status'] ?? '')))],
                        ], fn($item) => $item['value'] !== ''));
                    @endphp

                    <div class="divide-y divide-slate-100 dark:divide-slate-800">
                        @foreach($docInfoRows as $row)
                            <div class="px-5 py-3 flex items-start justify-between gap-4">
                                <span class="text-xs font-medium text-[#64748B] dark:text-slate-400 flex-shrink-0 w-[132px]">
                                    {{ $row['label'] }}
                                </span>
                                <span class="text-[13px] font-semibold text-[#0F172A] dark:text-slate-100 text-right break-words min-w-0">
                                    {{ $row['value'] }}
                                </span>
                            </div>
                        @endforeach
                    </div>
                </div>

                {{-- KOLOM KANAN (7/12 ~ 60%): Pratinjau Dokumen --}}
                <div class="lg:col-span-7 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-xs overflow-hidden">
                    <div class="px-5 py-3.5 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between gap-3 flex-wrap">
                        <div class="flex items-center gap-2.5">
                            <i data-lucide="image" class="w-4.5 h-4.5 text-[#143B60] dark:text-blue-400"></i>
                            <h3 class="font-heading text-[15px] font-bold text-[#0F172A] dark:text-white m-0">Pratinjau Dokumen</h3>
                        </div>
                        @if($hasPreviewFile && !empty($previewUrl))
                            <div class="flex items-center gap-2">
                                <button type="button" onclick="openFullscreenPreview()"
                                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold cursor-pointer transition-colors">
                                    <i data-lucide="maximize-2" class="w-3.5 h-3.5"></i>
                                    <span>Layar Penuh</span>
                                </button>
                                <a href="{{ $previewUrl }}" target="_blank"
                                   class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-[#2563EB] hover:bg-blue-700 text-white text-xs font-semibold transition-colors"
                                   style="text-decoration:none">
                                    <i data-lucide="external-link" class="w-3.5 h-3.5"></i>
                                    <span>Buka Tab Baru</span>
                                </a>
                            </div>
                        @endif
                    </div>

                    <div class="p-4">
                        @if($hasPreviewFile && !empty($previewUrl))
                            @if($previewType === 'pdf')
                                <div id="inlinePdfContainer"
                                     class="w-full h-[460px] overflow-y-auto rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-100 dark:bg-slate-950 p-3 flex flex-col items-center gap-3">
                                    <div id="inlinePdfLoading" class="m-auto text-center text-slate-500 dark:text-slate-400 text-xs font-semibold">
                                        Memuat pratinjau dokumen...
                                    </div>
                                </div>
                            @else
                                <div class="w-full rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950 p-3 flex items-center justify-center">
                                    <img src="{{ $previewUrl }}" alt="{{ $previewFileName }}" class="max-w-full max-h-[460px] object-contain rounded-lg">
                                </div>
                            @endif
                        @else
                            <div class="h-[320px] rounded-xl border border-dashed border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950 flex flex-col items-center justify-center text-center p-6">
                                <i data-lucide="file-x" class="w-10 h-10 text-slate-400 mb-2"></i>
                                <p class="text-sm font-semibold text-slate-700 dark:text-slate-300 m-0">Pratinjau tidak tersedia</p>
                                <p class="text-xs text-slate-500 dark:text-slate-400 mt-1 mb-0">Berkas digital tidak dilampirkan pada catatan arsip ini.</p>
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            {{-- ═══ BARIS BAWAH: PENANDATANGAN & KEAMANAN DIGITAL (40:60) ═══ --}}
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

                {{-- KIRI (5/12): Informasi Penandatangan --}}
                <div class="lg:col-span-5 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-xs overflow-hidden">
                    <div class="px-5 py-4 border-b border-slate-100 dark:border-slate-800 flex items-center gap-2.5">
                        <i data-lucide="pen-tool" class="w-4.5 h-4.5 text-[#143B60] dark:text-blue-400"></i>
                        <h3 class="font-heading text-[15px] font-bold text-[#0F172A] dark:text-white m-0">Informasi Penandatangan</h3>
                    </div>
                    <div class="p-4 space-y-3">
                        <div class="flex items-center gap-3.5 p-3 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-100 dark:border-slate-800">
                            <div class="w-10 h-10 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 flex items-center justify-center text-slate-600 dark:text-slate-300 flex-shrink-0">
                                <i data-lucide="user-check" class="w-5 h-5"></i>
                            </div>
                            <div class="min-w-0">
                                <div class="text-sm font-bold text-[#0F172A] dark:text-white truncate">{{ $signerName }}</div>
                                <div class="text-xs text-[#64748B] dark:text-slate-400">Lembaga / Pejabat Penerbit Resmi</div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- KANAN (7/12): Informasi Keamanan Digital (Collapsible) --}}
                <div class="lg:col-span-7 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-xs overflow-hidden"
                     x-data="{ openSecurity: true }">
                    <button type="button"
                            @click="openSecurity = !openSecurity"
                            class="w-full px-5 py-4 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between gap-3 bg-transparent text-left cursor-pointer">
                        <div class="flex items-center gap-2.5">
                            <i data-lucide="fingerprint" class="w-4.5 h-4.5 text-[#143B60] dark:text-blue-400"></i>
                            <h3 class="font-heading text-[15px] font-bold text-[#0F172A] dark:text-white m-0">Informasi Keamanan Digital</h3>
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-50 dark:bg-emerald-950/60 text-[#059669] dark:text-emerald-400 border border-emerald-200 dark:border-emerald-800">
                                Teknologi Blockchain
                            </span>
                            <i data-lucide="chevron-up" class="w-4 h-4 text-slate-400 transition-transform duration-200" :class="openSecurity ? '' : 'rotate-180'"></i>
                        </div>
                    </button>

                    <div x-show="openSecurity" x-transition class="divide-y divide-slate-100 dark:divide-slate-800">
                        <div class="px-5 py-3 flex items-center justify-between gap-4">
                            <span class="text-xs font-medium text-[#64748B] dark:text-slate-400 w-[140px] flex-shrink-0">Jaringan Blockchain</span>
                            <span class="text-[13px] font-semibold text-[#0F172A] dark:text-slate-100">Hyperledger Fabric</span>
                        </div>
                        <div class="px-5 py-3 flex items-center justify-between gap-4">
                            <span class="text-xs font-medium text-[#64748B] dark:text-slate-400 w-[140px] flex-shrink-0">Algoritma Hash</span>
                            <span class="text-[13px] font-semibold text-[#0F172A] dark:text-slate-100">SHA-256</span>
                        </div>
                        @if(!empty($hash))
                            <div class="px-5 py-3 flex items-center justify-between gap-3">
                                <span class="text-xs font-medium text-[#64748B] dark:text-slate-400 w-[140px] flex-shrink-0">Hash Dokumen</span>
                                <div class="flex items-center gap-2 min-w-0 flex-1 justify-end">
                                    <code class="text-xs font-mono text-[#0F172A] dark:text-slate-200 truncate" title="{{ $hash }}">{{ $hash }}</code>
                                    <button type="button" onclick="copyTextValue(@js($hash), this)"
                                            class="p-1.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 hover:bg-slate-100 dark:hover:bg-slate-700 text-slate-600 dark:text-slate-300 cursor-pointer flex-shrink-0"
                                            title="Salin Hash Dokumen">
                                        <i data-lucide="copy" class="w-3.5 h-3.5"></i>
                                    </button>
                                </div>
                            </div>
                        @endif
                        @if(!empty($matchedDoc['blockchain_tx_id']))
                            <div class="px-5 py-3 flex items-center justify-between gap-3">
                                <span class="text-xs font-medium text-[#64748B] dark:text-slate-400 w-[140px] flex-shrink-0">Transaction ID</span>
                                <div class="flex items-center gap-2 min-w-0 flex-1 justify-end">
                                    <code class="text-xs font-mono text-[#0F172A] dark:text-slate-200 truncate" title="{{ $matchedDoc['blockchain_tx_id'] }}">{{ $matchedDoc['blockchain_tx_id'] }}</code>
                                    <button type="button" onclick="copyTextValue(@js($matchedDoc['blockchain_tx_id']), this)"
                                            class="p-1.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 hover:bg-slate-100 dark:hover:bg-slate-700 text-slate-600 dark:text-slate-300 cursor-pointer flex-shrink-0"
                                            title="Salin Transaction ID">
                                        <i data-lucide="copy" class="w-3.5 h-3.5"></i>
                                    </button>
                                </div>
                            </div>
                        @endif
                        @if($registeredWita !== '')
                            <div class="px-5 py-3 flex items-center justify-between gap-4">
                                <span class="text-xs font-medium text-[#64748B] dark:text-slate-400 w-[140px] flex-shrink-0">Waktu Registrasi</span>
                                <span class="text-[13px] font-semibold text-[#0F172A] dark:text-slate-100">{{ $registeredWita }}</span>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        @endif

        {{-- ═══ BAR AKSI BAWAH ═══ --}}
        <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl px-5 py-4 shadow-xs flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
            <div class="flex items-center gap-2 text-xs font-medium text-[#64748B] dark:text-slate-400">
                <i data-lucide="clock" class="w-4 h-4 text-slate-400"></i>
                <span>Diverifikasi pada {{ $nowWita }}</span>
            </div>

            <div class="flex items-center gap-3 w-full sm:w-auto flex-wrap">
                <button type="button" onclick="shareVerificationLink(this)"
                        class="flex-1 sm:flex-initial inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-white dark:bg-slate-800 hover:bg-slate-50 dark:hover:bg-slate-700 border border-slate-200 dark:border-slate-700 text-[#0F172A] dark:text-slate-100 text-xs font-bold cursor-pointer transition-colors">
                    <i data-lucide="share-2" class="w-4 h-4"></i>
                    <span>Bagikan Hasil</span>
                </button>
                <a href="{{ route('verify.index') }}"
                   class="flex-1 sm:flex-initial inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl bg-[#059669] hover:bg-emerald-700 text-white text-xs font-bold shadow-xs transition-colors"
                   style="text-decoration:none">
                    <i data-lucide="refresh-cw" class="w-4 h-4"></i>
                    <span>Verifikasi Dokumen Lain</span>
                </a>
            </div>
        </div>

    </div>
</div>

{{-- ═══ MODAL FULLSCREEN PRATINJAU DOKUMEN ═══ --}}
@if($hasPreviewFile && !empty($previewUrl))
<div id="previewModal"
     style="display:none;position:fixed;inset:0;z-index:99999;background:rgba(15,23,42,0.92);backdrop-filter:blur(6px);flex-direction:column;align-items:center;justify-content:center;padding:16px">
    <div style="position:fixed;top:0;left:0;right:0;height:60px;background:rgba(15,23,42,0.95);border-bottom:1px solid rgba(255,255,255,0.1);display:flex;align-items:center;justify-content:space-between;padding:0 20px;z-index:10">
        <div style="display:flex;align-items:center;gap:10px;color:#ffffff;min-width:0">
            <i data-lucide="file-check" style="width:18px;height:18px;color:#34d399;flex-shrink:0"></i>
            <span style="font-size:13.5px;font-weight:700;font-family:'Plus Jakarta Sans',sans-serif;white-space:nowrap;overflow:hidden;text-overflow:ellipsis">{{ $previewFileName }}</span>
        </div>
        <div style="display:flex;align-items:center;gap:8px;flex-shrink:0">
            <a href="{{ $previewUrl }}" target="_blank"
               style="display:inline-flex;align-items:center;gap:6px;padding:8px 14px;background:rgba(255,255,255,0.12);border:1px solid rgba(255,255,255,0.2);border-radius:10px;color:#ffffff;font-size:12px;font-weight:700;text-decoration:none">
                <i data-lucide="external-link" style="width:14px;height:14px"></i>
                <span class="hidden sm:inline">Buka di Tab Baru</span>
            </a>
            <button type="button" onclick="closeFullscreenPreview()"
                    style="display:inline-flex;align-items:center;gap:6px;padding:8px 14px;background:#ef4444;border:none;border-radius:10px;color:#ffffff;font-size:12px;font-weight:700;cursor:pointer">
                <i data-lucide="x" style="width:15px;height:15px"></i>
                <span>Tutup</span>
            </button>
        </div>
    </div>

    <div style="width:96vw;max-width:1100px;height:calc(88vh - 40px);margin-top:48px;display:flex;align-items:center;justify-content:center;position:relative">
        @if($previewType === 'pdf')
            <div id="modalPdfContainer"
                 style="width:100%;height:100%;overflow-y:auto;border-radius:14px;background:#1e293b;padding:20px;display:flex;flex-direction:column;align-items:center;gap:16px;box-shadow:0 20px 50px rgba(0,0,0,0.5)">
                <div id="modalPdfLoading" style="margin:auto;color:#cbd5e1;font-size:13px;font-weight:600">
                    Memuat pratinjau layar penuh...
                </div>
            </div>
        @else
            <img src="{{ $previewUrl }}" alt="{{ $previewFileName }}" style="max-width:100%;max-height:100%;object-fit:contain;border-radius:12px;box-shadow:0 20px 50px rgba(0,0,0,0.5)">
        @endif
    </div>
</div>

@if($previewType === 'pdf')
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js"></script>
<script>
    (function() {
        const pdfUrl = @json($previewUrl);
        let cachedPdfDoc = null;
        let modalRendered = false;

        if (window.pdfjsLib) {
            window.pdfjsLib.GlobalWorkerOptions.workerSrc = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js';
        }

        async function loadPdfDocument() {
            if (cachedPdfDoc) return cachedPdfDoc;
            const res = await fetch(pdfUrl, { credentials: 'same-origin' });
            if (!res.ok) throw new Error('HTTP ' + res.status);
            const buffer = await res.arrayBuffer();
            cachedPdfDoc = await window.pdfjsLib.getDocument({ data: buffer }).promise;
            return cachedPdfDoc;
        }

        async function renderPdfToContainer(containerId, loadingId, targetWidth) {
            const container = document.getElementById(containerId);
            const loading = document.getElementById(loadingId);
            if (!container || !window.pdfjsLib) return;

            try {
                const pdf = await loadPdfDocument();
                if (loading) loading.remove();

                for (let pageNum = 1; pageNum <= pdf.numPages; pageNum++) {
                    const page = await pdf.getPage(pageNum);
                    const baseViewport = page.getViewport({ scale: 1 });
                    const scale = Math.min(2.2, Math.max(1.0, targetWidth / baseViewport.width));
                    const viewport = page.getViewport({ scale });

                    const canvas = document.createElement('canvas');
                    canvas.width = viewport.width;
                    canvas.height = viewport.height;
                    canvas.style.maxWidth = '100%';
                    canvas.style.height = 'auto';
                    canvas.style.borderRadius = '8px';
                    canvas.style.boxShadow = '0 4px 16px rgba(15,23,42,0.12)';
                    canvas.style.background = '#ffffff';

                    container.appendChild(canvas);
                    await page.render({ canvasContext: canvas.getContext('2d'), viewport }).promise;
                }
            } catch (err) {
                if (loading) {
                    loading.innerHTML = 'Gagal memuat pratinjau PDF. Silakan klik <strong>Buka Tab Baru</strong> di atas.';
                }
            }
        }

        document.addEventListener('DOMContentLoaded', function() {
            const inlineEl = document.getElementById('inlinePdfContainer');
            if (inlineEl) {
                const w = Math.max(320, inlineEl.clientWidth - 28);
                renderPdfToContainer('inlinePdfContainer', 'inlinePdfLoading', w);
            }
        });

        window.renderModalPdfOnce = function() {
            if (modalRendered) return;
            modalRendered = true;
            const modalEl = document.getElementById('modalPdfContainer');
            const w = modalEl ? Math.max(480, modalEl.clientWidth - 48) : 900;
            renderPdfToContainer('modalPdfContainer', 'modalPdfLoading', w);
        };
    })();
</script>
@endif

<script>
    function openFullscreenPreview() {
        const modal = document.getElementById('previewModal');
        if (modal) {
            modal.style.display = 'flex';
            document.body.style.overflow = 'hidden';
            if (typeof window.renderModalPdfOnce === 'function') {
                window.renderModalPdfOnce();
            }
            if (window.lucide) window.lucide.createIcons();
        }
    }

    function closeFullscreenPreview() {
        const modal = document.getElementById('previewModal');
        if (modal) {
            modal.style.display = 'none';
            document.body.style.overflow = '';
        }
    }

    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') closeFullscreenPreview();
    });
</script>
@endif

<script>
    function copyTextValue(text, btn) {
        if (!navigator.clipboard) return;
        navigator.clipboard.writeText(text).then(function() {
            const origHtml = btn.innerHTML;
            btn.innerHTML = '<span style="font-size:11px;font-weight:700;color:#059669">✓</span>';
            setTimeout(function() {
                btn.innerHTML = origHtml;
                if (window.lucide) window.lucide.createIcons();
            }, 1500);
        });
    }

    function shareVerificationLink(btn) {
        const url = window.location.href;
        if (navigator.share) {
            navigator.share({ title: document.title, url: url }).catch(function() {});
            return;
        }
        if (navigator.clipboard) {
            navigator.clipboard.writeText(url).then(function() {
                const span = btn.querySelector('span');
                if (!span) return;
                const orig = span.textContent;
                span.textContent = 'Tautan Disalin!';
                setTimeout(function() { span.textContent = orig; }, 1800);
            });
        }
    }
</script>
@endsection
