<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/**
 * Professional licence record for a staff member.
 *
 * Extended to capture licence type, registration authority, uploaded document,
 * verification workflow, and historical tracking (old rows are kept when renewed).
 */
class StaffLicence extends Model
{
    use Auditable;

    protected $guarded = ['id'];

    // Licence type constants
    public const TYPE_PHARMACIST         = 'pharmacist_licence';
    public const TYPE_PHARMACY_TECHNICIAN = 'pharmacy_technician_licence';
    public const TYPE_OTHER              = 'other';

    public const TYPES = [
        self::TYPE_PHARMACIST          => 'Pharmacist Licence',
        self::TYPE_PHARMACY_TECHNICIAN => 'Pharmacy Technician Licence',
        self::TYPE_OTHER               => 'Other Professional Licence',
    ];

    // Verification status constants
    public const STATUS_PENDING  = 'pending';
    public const STATUS_VERIFIED = 'verified';
    public const STATUS_REJECTED = 'rejected';

    protected $hidden = ['file_path'];

    protected function casts(): array
    {
        return [
            'issued_at'   => 'date',
            'expires_at'  => 'date',
            'verified_at' => 'datetime',
            'file_size'   => 'integer',
            'is_current'  => 'boolean',
        ];
    }

    // -------------------------------------------------------------------------
    // Relationships
    // -------------------------------------------------------------------------

    public function staff(): BelongsTo
    {
        return $this->belongsTo(Staff::class);
    }

    public function verifiedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    // -------------------------------------------------------------------------
    // Helpers
    // -------------------------------------------------------------------------

    public function typeLabel(): string
    {
        return self::TYPES[$this->licence_type] ?? ucfirst(str_replace('_', ' ', (string) $this->licence_type));
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }

    public function isExpiringSoon(int $days = 30): bool
    {
        if (! $this->expires_at) {
            return false;
        }
        return ! $this->isExpired() && $this->expires_at->diffInDays(now()) <= $days;
    }

    public function isPending(): bool
    {
        return ($this->verification_status ?? self::STATUS_PENDING) === self::STATUS_PENDING;
    }

    public function isVerified(): bool
    {
        return ($this->verification_status ?? '') === self::STATUS_VERIFIED;
    }

    public function hasDocument(): bool
    {
        return ! empty($this->file_path);
    }

    public function existsOnDisk(): bool
    {
        return ! empty($this->file_path) && Storage::disk('private')->exists($this->file_path);
    }

    public function formattedSize(): string
    {
        $bytes = $this->file_size;
        if (! $bytes) {
            return '—';
        }
        if ($bytes >= 1_048_576) {
            return number_format($bytes / 1_048_576, 1) . ' MB';
        }
        return number_format($bytes / 1_024, 0) . ' KB';
    }

    public function auditModule(): string
    {
        return 'staff';
    }
}
