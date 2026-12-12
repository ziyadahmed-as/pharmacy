<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Identity verification record (UC-36).
 *
 * Created when an administrator confirms the identity of a user during
 * an account unlock or password-reset workflow.
 * Records are append-only audit evidence and must never be deleted.
 */
class IdentityVerification extends Model
{
    protected $table = 'identity_verifications';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'verified_at' => 'datetime',
        ];
    }

    // -------------------------------------------------------------------------
    // Relationships
    // -------------------------------------------------------------------------

    /** The user whose identity was verified. */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** The administrator who performed the verification. */
    public function admin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'admin_id');
    }

    // -------------------------------------------------------------------------
    // Helpers
    // -------------------------------------------------------------------------

    public function isVerified(): bool
    {
        return $this->outcome === 'verified';
    }

    public function methodLabel(): string
    {
        return match ($this->verification_method) {
            'in_person'                => 'In Person',
            'registered_phone'         => 'Registered Phone',
            'approved_contact_channel' => 'Approved Contact Channel',
            default                    => ucfirst(str_replace('_', ' ', (string) $this->verification_method)),
        };
    }
}
