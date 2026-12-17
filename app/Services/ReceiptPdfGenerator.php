<?php

namespace App\Services;

use App\Models\Sale;

/**
 * Pure-PHP PDF receipt generator embedding the configured pharmacy logo,
 * pharmacy business profile, prescription metadata, itemized lines, payment tenders,
 * financial totals, and reprint status across A4, 80mm, and 58mm layouts.
 */
final class ReceiptPdfGenerator
{
    public static function render(Sale $sale, bool $isReprint = false, string $format = 'a4'): string
    {
        $format = in_array($format, ['pos', '58mm', 'a4'], true) ? $format : 'a4';

        $pharmacyName = pharmacy_name();
        $address = trim((string) setting('profile.address', ''));
        $phone = trim((string) setting('profile.phone', ''));
        $licence = trim((string) setting('profile.licence_number', ''));
        $currency = trim((string) setting('profile.currency', 'ETB')) ?: 'ETB';
        $footer = trim((string) setting('profile.receipt_footer', '')) ?: (string) __('sales.receipt_footer_default');

        $logoImage = self::loadLogoRgb(pharmacy_logo_absolute_path());

        $isThermal = $format !== 'a4';
        $pageWidth = match ($format) {
            '58mm' => 164,
            'pos' => 227,
            default => 595,
        };
        $marginX = match ($format) {
            '58mm' => 10,
            'pos' => 14,
            default => 46,
        };
        $rightX = $pageWidth - $marginX;

        // Calculate dynamic height for thermal formats so all lines fit cleanly on one roll page
        $lineCount = $sale->lines->count();
        $payCount = $sale->payments->count();
        $rxExtra = $sale->prescription ? 58 : 0;
        $pageHeight = $isThermal
            ? max(360, 290 + ($logoImage ? 54 : 0) + $rxExtra + ($lineCount * 22) + ($payCount * 14))
            : 842;

        $y = $pageHeight - ($isThermal ? 18 : 42);

        $objects = [];
        $objects[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $objects[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>';
        $objects[4] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold >>';

        $xObjects = '';
        $nextId = 5;
        $stream = '';

        if ($logoImage !== null) {
            $imgObjId = $nextId++;
            $compressed = gzcompress($logoImage['rgb'], 6);
            $imgDict = sprintf(
                '<< /Type /XObject /Subtype /Image /Width %d /Height %d /ColorSpace /DeviceRGB /BitsPerComponent 8 /Filter /FlateDecode /Length %d >>',
                $logoImage['width'],
                $logoImage['height'],
                strlen($compressed)
            );
            $objects[$imgObjId] = $imgDict."\nstream\n".$compressed."\nendstream";
            $xObjects = " /XObject << /Im1 {$imgObjId} 0 R >>";

            $maxH = $isThermal ? 32.0 : 48.0;
            $maxW = $isThermal ? 90.0 : 140.0;
            $scale = min($maxW / $logoImage['width'], $maxH / $logoImage['height'], 1.0);
            $drawW = round($logoImage['width'] * $scale, 2);
            $drawH = round($logoImage['height'] * $scale, 2);
            $drawX = round(($pageWidth - $drawW) / 2, 2);
            $drawY = round($y - $drawH, 2);

            $stream .= sprintf("q %.2F 0 0 %.2F %.2F %.2F cm /Im1 Do Q\n", $drawW, $drawH, $drawX, $drawY);
            $y -= ($drawH + ($isThermal ? 10 : 14));
        }

        $centerText = static function (string $text, string $font, float $size, float $yPos) use ($pageWidth, $marginX): string {
            $safe = self::esc($text);
            $approxWidth = strlen($safe) * ($size * 0.50);
            $x = max((float) $marginX, ($pageWidth - $approxWidth) / 2);

            return sprintf("BT /%s %.1F Tf %.2F %.2F Td (%s) Tj ET\n", $font, $size, $x, $yPos, $safe);
        };

        $lineText = static function (string $text, string $font, float $size, float $xPos, float $yPos): string {
            return sprintf("BT /%s %.1F Tf %.2F %.2F Td (%s) Tj ET\n", $font, $size, $xPos, $yPos, self::esc($text));
        };

        $rule = static function (float $x1, float $x2, float $yPos): string {
            return sprintf("0.7 w %.2F %.2F m %.2F %.2F l S\n", $x1, $yPos, $x2, $yPos);
        };

        $headerTitleSize = match ($format) {
            '58mm' => 9.5,
            'pos' => 11.0,
            default => 15.0,
        };
        $metaSize = match ($format) {
            '58mm' => 6.8,
            'pos' => 7.8,
            default => 9.5,
        };
        $lineGap = $isThermal ? 10 : 14;

        $stream .= $centerText($pharmacyName, 'F2', $headerTitleSize, $y);
        $y -= ($isThermal ? 11 : 16);

        if ($address !== '') {
            $stream .= $centerText(self::clip($address, $isThermal ? 36 : 75), 'F1', $metaSize, $y);
            $y -= $lineGap;
        }
        if ($phone !== '') {
            $stream .= $centerText('Tel: '.$phone, 'F1', $metaSize, $y);
            $y -= $lineGap;
        }
        if ($licence !== '') {
            $stream .= $centerText('Licence: '.$licence, 'F1', $metaSize, $y);
            $y -= $lineGap;
        }

        $stream .= $centerText('OPERATIONAL RECEIPT - NOT A TAX INVOICE', 'F2', max(6.2, $metaSize - 0.5), $y);
        $y -= $lineGap;

        if ($sale->isVoided()) {
            $stream .= $centerText('*** VOIDED TRANSACTION ***', 'F2', $metaSize + 1, $y);
            $y -= ($lineGap + 2);
        } elseif ($isReprint || (int) $sale->reprint_count > 0) {
            $copyNum = max(1, (int) $sale->reprint_count);
            $stream .= $centerText("*** REPRINT COPY #{$copyNum} ***", 'F2', $metaSize + 0.5, $y);
            $y -= ($lineGap + 2);
        }

        $y -= 2;
        $stream .= $rule($marginX, $rightX, $y);
        $y -= ($lineGap + 2);

        $completedAt = $sale->completed_at ? local_time($sale->completed_at, 'Y-m-d H:i') : local_time(now(), 'Y-m-d H:i');
        $cashier = $sale->user?->name ?? 'System';
        $tillName = $sale->shift?->till?->name ?? '-';
        $customerName = $sale->customer?->name ?? 'Walk-in Customer';
        $receiptType = $sale->prescription ? 'Prescription Sale' : 'OTC / Retail Sale';

        if ($isThermal) {
            $stream .= $lineText('Receipt: '.$sale->receipt_no, 'F2', $metaSize, $marginX, $y);
            $y -= $lineGap;
            $stream .= $lineText('Date: '.$completedAt.' | '.$receiptType, 'F1', $metaSize, $marginX, $y);
            $y -= $lineGap;
            $stream .= $lineText('Cashier: '.self::clip($cashier, 22).' | Shift: '.self::clip($tillName, 14), 'F1', $metaSize, $marginX, $y);
            $y -= $lineGap;
            if ($sale->customer) {
                $stream .= $lineText('Customer: '.self::clip($customerName, 30), 'F1', $metaSize, $marginX, $y);
                $y -= $lineGap;
            }
        } else {
            $stream .= $lineText('Receipt No: '.$sale->receipt_no, 'F2', 10, $marginX, $y);
            $stream .= $lineText('Date: '.$completedAt, 'F1', 10, $rightX - 155, $y);
            $y -= 14;
            $stream .= $lineText('Cashier: '.$cashier, 'F1', 9.5, $marginX, $y);
            $stream .= $lineText('Shift: '.$tillName, 'F1', 9.5, $rightX - 155, $y);
            $y -= 14;
            $stream .= $lineText('Customer: '.$customerName, 'F1', 9.5, $marginX, $y);
            $stream .= $lineText('Type: '.$receiptType, 'F1', 9.5, $rightX - 155, $y);
            $y -= 14;
        }

        if ($sale->prescription) {
            $rx = $sale->prescription;
            $prescriber = $rx->doctor_name ?: $rx->prescriber_name;
            $rxLine = 'Rx: '.$rx->prescription_number.' | Dr: '.self::clip((string) $prescriber, $isThermal ? 18 : 30);
            $stream .= $lineText($rxLine, 'F2', $metaSize, $marginX, $y);
            $y -= $lineGap;
            $rxExtraParts = [];
            if ($rx->hospital_name) {
                $rxExtraParts[] = self::clip((string) $rx->hospital_name, $isThermal ? 20 : 32);
            }
            if ($rx->prescription_date) {
                $rxExtraParts[] = $rx->prescription_date->format('Y-m-d');
            }
            $rxExtraParts[] = strtoupper(str_replace('_', ' ', (string) $rx->status));
            $stream .= $lineText(implode(' | ', $rxExtraParts), 'F1', max(6.0, $metaSize - 0.5), $marginX, $y);
            $y -= $lineGap;
        }

        $stream .= $rule($marginX, $rightX, $y);
        $y -= ($lineGap + 2);

        // Column offsets per layout
        $colQtyX = match ($format) {
            '58mm' => $marginX + 78,
            'pos' => $marginX + 108,
            default => $marginX + 260,
        };
        $colPriceX = match ($format) {
            '58mm' => $marginX + 98,
            'pos' => $marginX + 136,
            default => $marginX + 330,
        };
        $colSubX = match ($format) {
            '58mm' => $marginX + 122,
            'pos' => $marginX + 168,
            default => $marginX + 418,
        };

        $stream .= $lineText('Item', 'F2', $metaSize, $marginX, $y);
        $stream .= $lineText('Qty', 'F2', $metaSize, $colQtyX, $y);
        $stream .= $lineText('Price', 'F2', $metaSize, $colPriceX, $y);
        $stream .= $lineText('Total', 'F2', $metaSize, $colSubX, $y);
        $y -= ($isThermal ? 5 : 8);
        $stream .= $rule($marginX, $rightX, $y);
        $y -= ($lineGap + 1);

        $brandMax = match ($format) {
            '58mm' => 17,
            'pos' => 23,
            default => 40,
        };

        foreach ($sale->lines as $line) {
            if (! $isThermal && $y < 140) {
                break;
            }
            $brand = self::clip((string) ($line->product?->brand ?? 'Product'), $brandMax);
            $cls = ($line->prescription_line_id || in_array($line->product?->classification, ['rx', 'controlled'], true))
                ? ($line->product?->classification === 'controlled' ? ' [CTRL]' : ' [RX]')
                : '';
            $unitName = $line->unit?->name ?? $line->product?->unit ?? '';
            $qtyStr = $line->quantity.($unitName !== '' && ! $isThermal ? ' '.self::clip($unitName, 6) : '');

            $stream .= $lineText($brand.$cls, 'F2', $metaSize, $marginX, $y);
            $stream .= $lineText($qtyStr, 'F1', $metaSize, $colQtyX, $y);
            $stream .= $lineText(number_format($line->unit_price / 100, 2), 'F1', $metaSize, $colPriceX, $y);
            $stream .= $lineText(number_format($line->subtotal / 100, 2), 'F1', $metaSize, $colSubX, $y);
            $y -= ($isThermal ? 8 : 11);

            $subDetails = [];
            if ($line->product?->generic_name) {
                $subDetails[] = self::clip((string) $line->product->generic_name, 16);
            }
            $bNo = $line->batch_no ?: $line->batch?->batch_no;
            if ($bNo) {
                $subDetails[] = 'B:'.self::clip((string) $bNo, 12);
            }
            $exp = $line->batch_expiry_date ?: $line->batch?->expiry_date;
            if ($exp) {
                $subDetails[] = 'Exp:'.$exp->format('m/y');
            }
            if (! empty($subDetails)) {
                $stream .= $lineText(implode(' | ', $subDetails), 'F1', max(5.8, $metaSize - 1.2), $marginX, $y);
                $y -= ($isThermal ? 9 : 12);
            } else {
                $y -= ($isThermal ? 3 : 4);
            }
        }

        $y -= 2;
        $stream .= $rule($marginX, $rightX, $y);
        $y -= ($lineGap + 3);

        $subtotalSantim = (int) $sale->lines->sum('subtotal');
        $totalPaidSantim = (int) $sale->payments->sum('amount');
        $balanceSantim = (int) $sale->total - $totalPaidSantim;

        $summaryLabelX = $isThermal ? $marginX : ($marginX + 300);
        $summaryValX = $isThermal ? ($rightX - ($format === '58mm' ? 54 : 68)) : ($marginX + 412);

        $stream .= $lineText('Subtotal:', 'F1', $metaSize, $summaryLabelX, $y);
        $stream .= $lineText(number_format($subtotalSantim / 100, 2).' '.$currency, 'F1', $metaSize, $summaryValX, $y);
        $y -= ($lineGap + 1);

        $stream .= $lineText('GRAND TOTAL:', 'F2', $metaSize + ($isThermal ? 1.0 : 2.0), $summaryLabelX, $y);
        $stream .= $lineText(number_format($sale->total / 100, 2).' '.$currency, 'F2', $metaSize + ($isThermal ? 1.0 : 2.0), $summaryValX, $y);
        $y -= ($lineGap + 4);

        if ($sale->payments->isNotEmpty()) {
            $stream .= $lineText('Payment Methods:', 'F2', $metaSize, $marginX, $y);
            $y -= $lineGap;
            foreach ($sale->payments as $payment) {
                $method = ucwords(str_replace('_', ' ', (string) $payment->method));
                $ref = $payment->reference ? ' ('.$payment->reference.')' : '';
                $stream .= $lineText(' - '.self::clip($method.$ref, $isThermal ? 22 : 42), 'F1', $metaSize, $marginX, $y);
                $stream .= $lineText(number_format($payment->amount / 100, 2).' '.$currency, 'F1', $metaSize, $summaryValX, $y);
                $y -= $lineGap;
            }
            $stream .= $lineText('Amount Paid:', 'F1', $metaSize, $summaryLabelX, $y);
            $stream .= $lineText(number_format($totalPaidSantim / 100, 2).' '.$currency, 'F2', $metaSize, $summaryValX, $y);
            $y -= $lineGap;
            $balLabel = $balanceSantim < 0 ? 'Change:' : 'Balance Due:';
            $balFormatted = number_format(abs($balanceSantim) / 100, 2).' '.$currency;
            $stream .= $lineText($balLabel, 'F1', $metaSize, $summaryLabelX, $y);
            $stream .= $lineText($balFormatted, 'F1', $metaSize, $summaryValX, $y);
            $y -= ($lineGap + 2);
        }

        $y -= 4;
        $stream .= $rule($marginX, $rightX, $y);
        $y -= ($lineGap + 2);
        $stream .= $centerText(self::clip($footer, $isThermal ? 42 : 85), 'F1', max(6.2, $metaSize - 0.5), $y);
        $y -= $lineGap;
        $stream .= $centerText('Generated: '.local_time(now(), 'Y-m-d H:i'), 'F1', max(5.8, $metaSize - 1.0), $y);

        $contentId = $nextId++;
        $pageId = $nextId++;
        $objects[$contentId] = '<< /Length '.strlen($stream)." >>\nstream\n{$stream}endstream";
        $objects[$pageId] = "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 {$pageWidth} {$pageHeight}] /Resources << /Font << /F1 3 0 R /F2 4 0 R >>{$xObjects} >> /Contents {$contentId} 0 R >>";
        $objects[2] = "<< /Type /Pages /Kids [{$pageId} 0 R] /Count 1 >>";
        ksort($objects);

        $pdf = "%PDF-1.4\n";
        $offsets = [];
        foreach ($objects as $id => $body) {
            $offsets[$id] = strlen($pdf);
            $pdf .= "{$id} 0 obj\n{$body}\nendobj\n";
        }
        $xref = strlen($pdf);
        $pdf .= "xref\n0 ".(count($objects) + 1)."\n0000000000 65535 f \n";
        foreach ($offsets as $off) {
            $pdf .= sprintf("%010d 00000 n \n", $off);
        }
        $pdf .= 'trailer'."\n".'<< /Size '.(count($objects) + 1).' /Root 1 0 R >>'."\nstartxref\n{$xref}\n%%EOF";

        return $pdf;
    }

    /**
     * Decode an uploaded PNG/JPEG/WEBP/GIF logo onto a white RGB canvas for PDF embedding.
     *
     * @return array{width: int, height: int, rgb: string}|null
     */
    private static function loadLogoRgb(?string $path): ?array
    {
        if ($path === null || ! extension_loaded('gd')) {
            return null;
        }

        $bytes = @file_get_contents($path);
        if (! is_string($bytes) || $bytes === '') {
            return null;
        }

        $src = @imagecreatefromstring($bytes);
        if (! $src) {
            return null;
        }

        $w = imagesx($src);
        $h = imagesy($src);
        if ($w <= 0 || $h <= 0) {
            imagedestroy($src);

            return null;
        }

        // Downscale oversized logos to keep PDF size lean while remaining crisp
        $maxDim = 240;
        if ($w > $maxDim || $h > $maxDim) {
            $scale = min($maxDim / $w, $maxDim / $h);
            $tw = max(1, (int) round($w * $scale));
            $th = max(1, (int) round($h * $scale));
        } else {
            $tw = $w;
            $th = $h;
        }

        $canvas = imagecreatetruecolor($tw, $th);
        $white = imagecolorallocate($canvas, 255, 255, 255);
        imagefill($canvas, 0, 0, $white);
        imagealphablending($canvas, true);
        imagecopyresampled($canvas, $src, 0, 0, 0, 0, $tw, $th, $w, $h);
        imagedestroy($src);

        $rgb = '';
        for ($py = 0; $py < $th; $py++) {
            for ($px = 0; $px < $tw; $px++) {
                $color = imagecolorat($canvas, $px, $py);
                $rgb .= chr(($color >> 16) & 0xFF).chr(($color >> 8) & 0xFF).chr($color & 0xFF);
            }
        }
        imagedestroy($canvas);

        return ['width' => $tw, 'height' => $th, 'rgb' => $rgb];
    }

    private static function clip(string $s, int $max): string
    {
        $s = preg_replace('/[^\x20-\x7E]/', '?', $s) ?? $s;

        return strlen($s) > $max ? substr($s, 0, $max - 1).'~' : $s;
    }

    private static function esc(string $s): string
    {
        $ascii = preg_replace('/[^\x20-\x7E]/', '?', $s) ?? $s;

        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $ascii);
    }
}
