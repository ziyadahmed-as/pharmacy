<?php

namespace App\Actions\Shifts;

use App\Enums\Role;
use App\Models\StaffShiftVariance;
use App\Models\StaffShiftVarianceSettlement;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;

/**
 * Record an authorized partial or full settlement / adjustment against a staff
 * member's outstanding shift cash variance. Enforces role authorization,
 * row-level locking, balance bounds, idempotency, and forensic audit trail.
 */
class SettleShiftVariance
{
    /**
     * @throws AuthorizationException
     * @throws InvalidArgumentException
     * @throws RuntimeException
     */
    public function execute(
        User $authorizer,
        StaffShiftVariance $variance,
        int $amountSantim,
        string $settlementMethod,
        string $notes,
        ?string $referenceNo = null,
        ?string $idempotencyKey = null,
    ): StaffShiftVarianceSettlement {
        if (! $authorizer->hasRole(Role::Owner) && ! $authorizer->hasRole(Role::PharmacyManager)) {
            throw new AuthorizationException(__('shifts.variance_unauthorized_manage'));
        }

        // Dual control: a Pharmacy Manager cannot settle their own shift variance (Owner required).
        if ($variance->user_id === $authorizer->id && ! $authorizer->hasRole(Role::Owner)) {
            throw new AuthorizationException(__('shifts.variance_self_settlement_forbidden'));
        }

        if ($amountSantim <= 0) {
            throw new InvalidArgumentException(__('shifts.amount_must_be_positive'));
        }

        $allowedMethods = StaffShiftVarianceSettlement::methodsForType($variance->variance_type);
        if (! in_array($settlementMethod, $allowedMethods, true)) {
            throw new InvalidArgumentException(__('shifts.variance_invalid_method'));
        }

        $trimmedNotes = trim($notes);
        if (mb_strlen($trimmedNotes) < 3) {
            throw new InvalidArgumentException(__('shifts.variance_settlement_notes_required'));
        }

        $trimmedRef = $referenceNo !== null && trim($referenceNo) !== '' ? trim($referenceNo) : null;
        $key = $idempotencyKey !== null && trim($idempotencyKey) !== ''
            ? trim($idempotencyKey)
            : (string) Str::uuid();

        return DB::transaction(function () use (
            $authorizer,
            $variance,
            $amountSantim,
            $settlementMethod,
            $trimmedNotes,
            $trimmedRef,
            $key
        ): StaffShiftVarianceSettlement {
            // 1. Idempotency check prevents duplicate settlement entries
            if ($existing = StaffShiftVarianceSettlement::where('idempotency_key', $key)->first()) {
                return $existing;
            }

            // 2. Lock variance row
            /** @var StaffShiftVariance $locked */
            $locked = StaffShiftVariance::where('id', $variance->id)->lockForUpdate()->firstOrFail();

            if (! $locked->isOutstanding()) {
                throw new RuntimeException(__('shifts.variance_already_settled'));
            }

            if ($amountSantim > $locked->remaining_amount) {
                throw new InvalidArgumentException(__('shifts.variance_exceeds_remaining', [
                    'remaining' => number_format($locked->remaining_amount / 100, 2),
                ]));
            }

            $balanceBefore = (int) $locked->remaining_amount;
            $balanceAfter = $balanceBefore - $amountSantim;
            $newSettledTotal = (int) $locked->settled_amount + $amountSantim;
            $oldStatus = $locked->status;
            $newStatus = $balanceAfter === 0
                ? ($settlementMethod === StaffShiftVarianceSettlement::METHOD_MANAGEMENT_ADJUSTMENT
                    ? StaffShiftVariance::STATUS_ADJUSTED
                    : StaffShiftVariance::STATUS_SETTLED)
                : StaffShiftVariance::STATUS_PARTIAL;

            $now = now();
            $auditRef = 'VAR-SET-'.$now->format('Ymd').'-'.strtoupper(Str::random(6));

            $locked->forceFill([
                'settled_amount' => $newSettledTotal,
                'remaining_amount' => $balanceAfter,
                'status' => $newStatus,
                'settled_at' => $balanceAfter === 0 ? $now : null,
                'settled_by' => $balanceAfter === 0 ? $authorizer->id : null,
            ])->save();

            $settlementData = [
                'staff_shift_variance_id' => $locked->id,
                'user_id' => $locked->user_id,
                'settled_by' => $authorizer->id,
                'amount' => $amountSantim,
                'balance_before' => $balanceBefore,
                'balance_after' => $balanceAfter,
                'settlement_method' => $settlementMethod,
                'reference_no' => $trimmedRef,
                'notes' => $trimmedNotes,
                'idempotency_key' => $key,
                'settled_at' => $now,
            ];
            if (\Illuminate\Support\Facades\Schema::hasColumn('staff_shift_variance_settlements', 'audit_reference')) {
                $settlementData['audit_reference'] = $auditRef;
            }

            $settlement = StaffShiftVarianceSettlement::create($settlementData);

            AuditLogger::record(
                action: match ($newStatus) {
                    StaffShiftVariance::STATUS_ADJUSTED => 'shift.variance.adjusted',
                    StaffShiftVariance::STATUS_SETTLED => 'shift.variance.settled',
                    default => 'shift.variance.partially_settled',
                },
                subject: $locked,
                old: [
                    'status' => $oldStatus,
                    'remaining_amount' => $balanceBefore,
                ],
                new: [
                    'status' => $newStatus,
                    'remaining_amount' => $balanceAfter,
                    'settled_amount' => $newSettledTotal,
                    'settlement_id' => $settlement->id,
                    'audit_reference' => $auditRef,
                    'settlement_amount' => $amountSantim,
                    'settlement_method' => $settlementMethod,
                    'reference_no' => $trimmedRef,
                    'notes' => $trimmedNotes,
                    'responsible_user_id' => $locked->user_id,
                    'authorized_by' => $authorizer->id,
                ],
                user: $authorizer,
                description: sprintf(
                    'Shift #%d variance %s by %s: %s ETB (%s); remaining %s ETB',
                    $locked->shift_id,
                    $balanceAfter === 0 ? 'settled' : 'partially settled',
                    $authorizer->username,
                    number_format($amountSantim / 100, 2),
                    $settlementMethod,
                    number_format($balanceAfter / 100, 2)
                )
            );

            return $settlement;
        });
    }
}
