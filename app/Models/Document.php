<?php

namespace App\Models;

use App\Services\GoogleDriveService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Support\Facades\Storage;

class Document extends Model
{
    use HasUuids;

    protected $fillable = [
        'id',
        'document_type',
        'owner_name',
        'document_number',
        'nisn',
        'year',
        'description',
        'hash',
        'file_path',
        'file_name',
        'file_mime',
        'uploaded_by',
        'blockchain_tx_id',
        'status',
    ];

    protected $appends = ['is_stamped'];

    // Document types
    const TYPES = [
        'Ijazah',
        'Rapor',
        'Transkrip Nilai',
        'Surat Keterangan',
        'Sertifikat',
        'Surat Tugas',
        'Surat Keputusan',
        'Surat Keluar',
        'Dokumen Lainnya',
    ];

    const TYPE_META = [
        'Ijazah'           => ['emoji' => '🎓', 'color' => 'text-blue-700',   'bg' => 'bg-blue-50',   'border' => 'border-blue-200'],
        'Rapor'            => ['emoji' => '📊', 'color' => 'text-emerald-700','bg' => 'bg-emerald-50','border' => 'border-emerald-200'],
        'Transkrip Nilai'  => ['emoji' => '📋', 'color' => 'text-violet-700', 'bg' => 'bg-violet-50', 'border' => 'border-violet-200'],
        'Surat Keterangan' => ['emoji' => '📄', 'color' => 'text-amber-700',  'bg' => 'bg-amber-50',  'border' => 'border-amber-200'],
        'Sertifikat'       => ['emoji' => '🏆', 'color' => 'text-orange-700', 'bg' => 'bg-orange-50', 'border' => 'border-orange-200'],
        'Surat Tugas'      => ['emoji' => '📝', 'color' => 'text-cyan-700',   'bg' => 'bg-cyan-50',   'border' => 'border-cyan-200'],
        'Surat Keputusan'  => ['emoji' => '⚖️', 'color' => 'text-red-700',    'bg' => 'bg-red-50',    'border' => 'border-red-200'],
        'Surat Keluar'     => ['emoji' => '📤', 'color' => 'text-indigo-700', 'bg' => 'bg-indigo-50', 'border' => 'border-indigo-200'],
        'Dokumen Lainnya'  => ['emoji' => '📁', 'color' => 'text-gray-700',   'bg' => 'bg-gray-50',   'border' => 'border-gray-200'],
    ];

    /**
     * Get dynamic list of document types from SystemSetting, falling back to self::TYPES.
     */
    public static function getTypes(): array
    {
        $raw = SystemSetting::getValue('document_types');
        if ($raw) {
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                $clean = array_values(array_unique(array_filter(array_map(
                    fn($v) => trim((string) $v),
                    $decoded
                ), fn($v) => $v !== '')));

                if (!empty($clean)) {
                    return $clean;
                }
            }
        }

        return self::TYPES;
    }

    /**
     * Get metadata map for all configured document types.
     */
    public static function getTypeMetaMap(): array
    {
        $map = [];
        $defaultMeta = ['emoji' => '📄', 'color' => 'text-indigo-700', 'bg' => 'bg-indigo-50', 'border' => 'border-indigo-200'];

        foreach (self::getTypes() as $type) {
            $map[$type] = self::TYPE_META[$type] ?? $defaultMeta;
        }

        return $map;
    }

    public function blockchainEntry()
    {
        return $this->hasOne(BlockchainEntry::class, 'document_id', 'id');
    }

    public function getTypeMeta(): array
    {
        $map = self::getTypeMetaMap();
        return $map[$this->document_type]
            ?? self::TYPE_META[$this->document_type]
            ?? self::TYPE_META['Dokumen Lainnya'];
    }

    /**
     * Check if the file is stored on Google Drive (not local storage).
     */
    public function isGdriveFile(): bool
    {
        return !empty($this->file_path) && GoogleDriveService::isGdriveFile($this->file_path);
    }

    /**
     * Extract the Google Drive file ID from file_path.
     * Returns null if the file is not a Drive file.
     */
    public function getGdriveFileId(): ?string
    {
        return $this->isGdriveFile() ? GoogleDriveService::parseFileId($this->file_path) : null;
    }

    public function getIsStampedAttribute(): bool
    {
        return $this->isStamped();
    }

    /**
     * Check whether the document already has a stamped barcode file.
     */
    public function isStamped(): bool
    {
        if (empty($this->file_path)) {
            return false;
        }
        $ext = pathinfo($this->file_name ?: 'document.pdf', PATHINFO_EXTENSION) ?: 'pdf';
        return Storage::exists('documents/' . $this->id . '_stamped.' . $ext);
    }

    public function getFormattedUploadedAt(): string
    {
        return $this->created_at
            ? $this->created_at->timezone('Asia/Jakarta')->translatedFormat('d M Y H:i') . ' WIB'
            : '—';
    }
}
