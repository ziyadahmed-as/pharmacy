<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use RuntimeException;

/**
 * Immutable-origin account receivable/payable variance record created when a shift
 * closes with a non-zero cash or tender variance (shortage or surplus).
 *
 * Remains open or partially_settled against the responsible staff member's account
 * until settled and authorized by Owner or Pharmacy Manager.
 */
class StaffShiftVariance extends Model
{
    public const TYPE_SHORTAGE = 'shortage';

    public const TYPE_SURPLUS = 'surplus';

    public const STATUS_OPEN = 'open';

    public const STATUS_PARTIAL = 'partially_settled';

    public const STATUS_SETTLED = 'settled';

    public const STATUS_ADJUSTED = 'adjusted';

    protected $fillable = [
        'shift_id',
        'user_id',
        'staff_id',
        'recorded_by',
        'variance_type',
        'expected_total',
        'expected_cash',
        'counted_total',
        'counted_cash',
        'signed_variance',
        'cash_variance',
        'original_amount',
        'settled_amount',
        'remaining_amount',
        'status',
        'reason',
        'closed_at',
        'settled_at',
        'settled_by',
    ];

    protected function casts(): array
    {
        return [
            'expected_total' => 'integer',
            'expected_cash' => 'integer',
            'counted_total' => 'integer',
            'counted_cash' => 'integer',
            'signed_variance' => 'integer',
            'cash_variance' => 'integer',
            'original_amount' => 'integer',
            'settled_amount' => 'integer',
            'remaining_amount' => 'integer',
            'closed_at' => 'datetime',
            'settled_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (self $record): void {
            $immutable = [
                'shift_id',
                'user_id',
                'recorded_by',
                'variance_type',
                'expected_total',
                'expected_cash',
                'counted_total',
                'counted_cash',
                'signed_variance',
                'cash_variance',
                'original_amount',
                'reason',
                'closed_at',
            ];

            foreach ($immutable as $col) {
                if ($record->isDirty($col)) {
                    throw new RuntimeException("Shift variance origin field [{$col}] is immutable and cannot be modified.");
                }
            }
        });

        static::deleting(function (): void {
            throw new RuntimeException('Shift variance records cannot be deleted.');
        });
    }

    public function shift(): BelongsTo
    {
        return $this->belongsTo(Shift::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function staff(): BelongsTo
    {
        return $this->belongsTo(Staff::class);
    }

    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function settledBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'settled_by');
    }

    public function settlements(): HasMany
    {
        return $this->hasMany(StaffShiftVarianceSettlement::class)->orderByDesc('settled_at')->orderByDesc('id');
    }

    public function scopeOutstanding(Builder $query): Builder
    {
        return $query->whereIn('status', [self::STATUS_OPEN, self::STATUS_PARTIAL])
            ->where('remaining_amount', '>', 0);
    }

    public function isOutstanding(): bool
    {
        return $this->remaining_amount > 0
            && ! in_array($this->status, [self::STATUS_SETTLED, self::STATUS_ADJUSTED], true);
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_PARTIAL => 'Partially Settled',
            self::STATUS_SETTLED => 'Fully Settled',
            self::STATUS_ADJUSTED => 'Adjusted (Authorized)',
            default => 'Outstanding',
        };
    }

    public function expectedCashEtb(): string
    {
        return number_format(($this->expected_cash ?: $this->expected_total) / 100, 2);
    }

    public function countedCashEtb(): string
    {
        return number_format(($this->counted_cash ?: $this->counted_total) / 100, 2);
    }

    public function isShortage(): bool
    {
        return $this->variance_type === self::TYPE_SHORTAGE;
    }

    public function isSurplus(): bool
    {
        return $this->variance_type === self::TYPE_SURPLUS;
    }

    public function originalEtb(): string
    {
        return number_format($this->original_amount / 100, 2);
    }

    public function settledEtb(): string
    {
        return number_format($this->settled_amount / 100, 2);
    }

    public function remainingEtb(): string
    {
        return number_format($this->remaining_amount / 100, 2);
    }
}
