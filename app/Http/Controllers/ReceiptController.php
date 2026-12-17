<?php

namespace App\Http\Controllers;

use App\Models\ReceiptPrintLog;
use App\Models\Sale;
use App\Services\AuditLogger;
use App\Services\ReceiptPdfGenerator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class ReceiptController extends Controller
{
    /**
     * Show the thermal / A4 receipt preview dashboard for a sale.
     * Reprints are marked COPY, logged in receipt_print_logs, and audited (E4).
     */
    public function show(Request $request, Sale $sale): View
    {
        $isReprint = $this->prepareReceipt($request, $sale);
        $format = in_array($request->query('format', 'pos'), ['pos', '58mm', 'a4'], true)
            ? (string) $request->query('format', 'pos')
            : 'pos';

        return view('sales.receipt', [
            'sale' => $sale,
            'isReprint' => $isReprint,
            'format' => $format,
        ]);
    }

    /**
     * Download the PDF version of the receipt with embedded pharmacy branding and logo.
     */
    public function pdf(Request $request, Sale $sale): Response
    {
        $isReprint = $this->prepareReceipt($request, $sale);
        $format = in_array($request->query('format', 'a4'), ['pos', '58mm', 'a4'], true)
            ? (string) $request->query('format', 'a4')
            : 'a4';
        $pdf = ReceiptPdfGenerator::render($sale, $isReprint, $format);
        $safeFilename = preg_replace('/[^A-Za-z0-9._\-]/', '-', (string) $sale->receipt_no) ?: (string) $sale->id;

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="receipt-'.$safeFilename.'-'.$format.'.pdf"',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'no-store, private',
        ]);
    }

    private function prepareReceipt(Request $request, Sale $sale): bool
    {
        $user = $request->user();
        abort_unless($user && ! $user->isSystemAdmin() && ($user->hasPermission('shifts.open') || $user->hasPermission('shifts.view')), 403);

        $sale->load(['lines.product', 'lines.batch', 'lines.unit', 'payments', 'shift.till', 'user', 'prescription', 'customer']);

        $hasPrintLogTable = Schema::hasTable('receipt_print_logs');

        // Check if there are existing print logs or reprint_count > 0
        $existingPrintsCount = $hasPrintLogTable ? $sale->receiptPrintLogs()->count() : 0;
        $isReprintRequested = $request->boolean('reprint') || $request->filled('reprint_reason');
        $isReprint = $sale->reprintCount() > 0 || $existingPrintsCount > 0 || $isReprintRequested;

        if ($isReprintRequested) {
            $reason = mb_substr(trim((string) $request->input('reason', $request->input('reprint_reason', 'Customer requested duplicate copy'))), 0, 255);
            if ($reason === '') {
                $reason = 'Customer requested duplicate copy';
            }

            // 1. Create ReceiptPrintLog
            if ($hasPrintLogTable) {
                ReceiptPrintLog::create([
                    'sale_id' => $sale->id,
                    'user_id' => $user?->id ?? $sale->user_id,
                    'printed_at' => now(),
                    'is_reprint' => true,
                    'reason' => $reason,
                ]);
            }

            // 2. Increment reprint_count on sale
            $sale->increment('reprint_count');

            // 3. Audit log
            AuditLogger::record(
                action: 'sale.reprinted',
                subject: $sale,
                old: ['reprint_count' => $sale->reprint_count - 1],
                new: ['reprint_count' => $sale->reprint_count],
                metadata: [
                    'receipt_no' => $sale->receipt_no,
                    'reason' => $reason,
                ],
                user: $user,
                description: "Receipt {$sale->receipt_no} reprinted (copy #{$sale->reprint_count}): {$reason}"
            );
        } else {
            // First print log if none exists yet
            if ($hasPrintLogTable && $existingPrintsCount === 0 && $sale->reprint_count === 0) {
                ReceiptPrintLog::create([
                    'sale_id' => $sale->id,
                    'user_id' => $user?->id ?? $sale->user_id,
                    'printed_at' => now(),
                    'is_reprint' => false,
                    'reason' => null,
                ]);
            }
        }

        return $isReprint;
    }
}
