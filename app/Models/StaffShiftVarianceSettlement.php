<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use RuntimeException;

/**
 * Append-only settlement/adjustment entry against a StaffShiftVariance record.
 */
class StaffShiftVarianceSettlement extends Model
{
    public const METHOD_CASH_REPAYMENT = 'cash_repayment';

    public const METHOD_PAYROLL_DEDUCTION = 'payroll_deduction';

    public const METHOD_SURPLUS_DEPOSIT = 'surplus_deposit';

    public const METHOD_RECEIPT_CORRECTION = 'receipt_correction';

    public const METHOD_MANAGEMENT_ADJUSTMENT = 'management_adjustment';

    protected $fillable = [
        'staff_shift_variance_id',
        'user_id',
        'settled_by',
        'amount',
        'balance_before',
        'balance_after',
        'settlement_method',
        'reference_no',
        'audit_reference',
        'notes',
        'idempotency_key',
        'settled_at',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'balance_before' => 'integer',
            'balance_after' => 'integer',
            'settled_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (): void {
            throw new RuntimeException('Shift variance settlement records are immutable.');
        });

        static::deleting(function (): void {
            throw new RuntimeException('Shift variance settlement records cannot be deleted.');
        });
    }

    public function variance(): BelongsTo
    {
        return $this->belongsTo(StaffShiftVariance::class, 'staff_shift_variance_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function settledBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'settled_by');
    }

    /** @return list<string> */
    public static function methodsForType(string $varianceType): array
    {
        return $varianceType === StaffShiftVariance::TYPE_SURPLUS
            ? [self::METHOD_SURPLUS_DEPOSIT, self::METHOD_RECEIPT_CORRECTION, self::METHOD_MANAGEMENT_ADJUSTMENT]
            : [self::METHOD_CASH_REPAYMENT, self::METHOD_PAYROLL_DEDUCTION, self::METHOD_MANAGEMENT_ADJUSTMENT];
    }
}
