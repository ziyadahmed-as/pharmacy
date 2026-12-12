<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/**
 * Educational qualification record attached to a user account.
 *
 * Multiple qualifications per user are supported (one-to-many).
 * Documents are stored on the private disk and never exposed through
 * a public URL. Sensitive certificate reference numbers should be
 * treated as PII and displayed only to authorized roles.
 */
class UserEducation extends Model
{
    use Auditable, HasFactory;

    protected $table = 'user_educations';

    protected $guarded = ['id'];

    // Education level constants
    public const LEVEL_BACHELOR  = 'bachelor';
    public const LEVEL_MASTER    = 'master';
    public const LEVEL_PHD       = 'phd';
    public const LEVEL_DIPLOMA   = 'diploma';
    public const LEVEL_CERTIFICATE = 'certificate';
    public const LEVEL_OTHER     = 'other';

    public const LEVELS = [
        self::LEVEL_BACHELOR,
        self::LEVEL_MASTER,
        self::LEVEL_PHD,
        self::LEVEL_DIPLOMA,
        self::LEVEL_CERTIFICATE,
        self::LEVEL_OTHER,
    ];

    public const LEVEL_LABELS = [
        self::LEVEL_BACHELOR    => "Bachelor's Degree (BSc / BA)",
        self::LEVEL_MASTER      => "Master's Degree (MSc / MA)",
        self::LEVEL_PHD         => 'Doctorate (PhD)',
        self::LEVEL_DIPLOMA     => 'Diploma',
        self::LEVEL_CERTIFICATE => 'Certificate',
        self::LEVEL_OTHER       => 'Other Qualification',
    ];

    // Verification status constants (same as UserDocument)
    public const STATUS_PENDING  = 'pending';
    public const STATUS_VERIFIED = 'verified';
    public const STATUS_REJECTED = 'rejected';

    protected $hidden = ['file_path'];

    protected function casts(): array
    {
        return [
            'graduation_year' => 'integer',
            'file_size'       => 'integer',
            'verified_at'     => 'datetime',
        ];
    }

    // -------------------------------------------------------------------------
    // Relationships
    // -------------------------------------------------------------------------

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

    // -------------------------------------------------------------------------
    // Helpers
    // -------------------------------------------------------------------------

    public function levelLabel(): string
    {
        return self::LEVEL_LABELS[$this->education_level] ?? ucfirst($this->education_level);
    }

    public function isPending(): bool
    {
        return $this->verification_status === self::STATUS_PENDING;
    }

    public function isVerified(): bool
    {
        return $this->verification_status === self::STATUS_VERIFIED;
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
        return 'users';
    }
}
