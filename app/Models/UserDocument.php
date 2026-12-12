<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class UserDocument extends Model
{
    use Auditable, HasFactory;

    protected $table = 'user_documents';

    protected $guarded = ['id'];

    // ---------------------------------------------------------------------------
    // Document type constants
    // ---------------------------------------------------------------------------

    public const TYPE_NATIONAL_ID           = 'national_id';
    public const TYPE_EMPLOYEE_ID           = 'employee_id';
    public const TYPE_PHARMACIST_LICENCE    = 'pharmacist_licence';
    public const TYPE_PROFESSIONAL_CERT     = 'professional_cert';
    public const TYPE_EMPLOYMENT_AGREEMENT  = 'employment_agreement';
    public const TYPE_PHOTO                 = 'photo';
    public const TYPE_OTHER                 = 'other';

    public const TYPES = [
        self::TYPE_NATIONAL_ID,
        self::TYPE_EMPLOYEE_ID,
        self::TYPE_PHARMACIST_LICENCE,
        self::TYPE_PROFESSIONAL_CERT,
        self::TYPE_EMPLOYMENT_AGREEMENT,
        self::TYPE_PHOTO,
        self::TYPE_OTHER,
    ];

    // ---------------------------------------------------------------------------
    // Verification status constants
    // ---------------------------------------------------------------------------

    public const STATUS_PENDING  = 'pending';
    public const STATUS_VERIFIED = 'verified';
    public const STATUS_REJECTED = 'rejected';

    // ---------------------------------------------------------------------------
    // Casts & hidden
    // ---------------------------------------------------------------------------

    protected $hidden = ['file_path'];

    protected function casts(): array
    {
        return [
            'issued_at'   => 'date',
            'expires_at'  => 'date',
            'verified_at' => 'datetime',
            'file_size'   => 'integer',
        ];
    }

    // ---------------------------------------------------------------------------
    // Relationships
    // ---------------------------------------------------------------------------

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function uploadedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function verifiedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    // ---------------------------------------------------------------------------
    // Helper methods
    // ---------------------------------------------------------------------------

    /** True when expires_at is set and the date is strictly in the past (not today). */
    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }

    /** True when the document will expire within $days days (and has not already expired). */
    public function isExpiringSoon(int $days = 30): bool
    {
        if ($this->expires_at === null) {
            return false;
        }

        return ! $this->isExpired()
            && $this->expires_at->diffInDays(now()) <= $days;
    }

    /** Human-readable file size, e.g. "1.2 MB", "450 KB", or "—" when unknown. */
    public function formattedSize(): string
    {
        $bytes = $this->file_size;

        if ($bytes === null || $bytes <= 0) {
            return '—';
        }

        if ($bytes >= 1_048_576) {
            return number_format($bytes / 1_048_576, 1) . ' MB';
        }

        return number_format($bytes / 1_024, 0) . ' KB';
    }

    /** True when the backing file exists on the private storage disk. */
    public function existsOnDisk(): bool
    {
        return Storage::disk('private')->exists($this->file_path);
    }

    public function isPending(): bool
    {
        return $this->verification_status === self::STATUS_PENDING;
    }

    public function isVerified(): bool
    {
        return $this->verification_status === self::STATUS_VERIFIED;
    }

    /** Human-readable label for the document_type value. */
    public function typeLabel(): string
    {
        return match ($this->document_type) {
            self::TYPE_NATIONAL_ID          => 'National ID',
            self::TYPE_EMPLOYEE_ID          => 'Employee ID',
            self::TYPE_PHARMACIST_LICENCE   => 'Pharmacist Licence',
            self::TYPE_PROFESSIONAL_CERT    => 'Professional Certificate',
            self::TYPE_EMPLOYMENT_AGREEMENT => 'Employment Agreement',
            self::TYPE_PHOTO                => 'Photo',
            default                         => 'Other',
        };
    }

    // ---------------------------------------------------------------------------
    // Audit
    // ---------------------------------------------------------------------------

    public function auditModule(): string
    {
        return 'users';
    }
}
