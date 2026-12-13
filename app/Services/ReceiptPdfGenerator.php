<?php

namespace App\Services;

use App\Models\Sale;

/**
 * Pure-PHP PDF receipt generator embedding the configured pharmacy logo,
 * pharmacy business profile, itemized lines, payment tenders, and reprint status.
 */
final class ReceiptPdfGenerator
{
    public static function render(Sale $sale, bool $isReprint = false): string
    {
        $pharmacyName = pharmacy_name();
        $address = trim((string) setting('profile.address', ''));
        $phone = trim((string) setting('profile.phone', ''));
        $licence = trim((string) setting('profile.licence_number', ''));
        $currency = trim((string) setting('profile.currency', 'ETB')) ?: 'ETB';
        $footer = trim((string) setting('profile.receipt_footer', '')) ?: (string) __('sales.receipt_footer_default');

        $logoImage = self::loadLogoRgb(pharmacy_logo_absolute_path());

        $pageWidth = 595;  // A4 portrait points
        $pageHeight = 842;
        $marginX = 48;
        $rightX = $pageWidth - $marginX;
        $y = $pageHeight - 44;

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

            $maxH = 48.0;
            $maxW = 140.0;
            $scale = min($maxW / $logoImage['width'], $maxH / $logoImage['height'], 1.0);
            $drawW = round($logoImage['width'] * $scale, 2);
            $drawH = round($logoImage['height'] * $scale, 2);
            $drawX = round(($pageWidth - $drawW) / 2, 2);
            $drawY = round($y - $drawH, 2);

            $stream .= sprintf("q %.2F 0 0 %.2F %.2F %.2F cm /Im1 Do Q\n", $drawW, $drawH, $drawX, $drawY);
            $y -= ($drawH + 14);
        }

        $centerText = static function (string $text, string $font, float $size, float $yPos) use ($pageWidth): string {
            $safe = self::esc($text);
            $approxWidth = strlen($safe) * ($size * 0.52);
            $x = max(36.0, ($pageWidth - $approxWidth) / 2);

            return sprintf("BT /%s %.1F Tf %.2F %.2F Td (%s) Tj ET\n", $font, $size, $x, $yPos, $safe);
        };

        $lineText = static function (string $text, string $font, float $size, float $xPos, float $yPos): string {
            return sprintf("BT /%s %.1F Tf %.2F %.2F Td (%s) Tj ET\n", $font, $size, $xPos, $yPos, self::esc($text));
        };

        $rule = static function (float $x1, float $x2, float $yPos): string {
            return sprintf("0.8 w %.2F %.2F m %.2F %.2F l S\n", $x1, $yPos, $x2, $yPos);
        };

        $stream .= $centerText($pharmacyName, 'F2', 15, $y);
        $y -= 16;

        if ($address !== '') {
            $stream .= $centerText($address, 'F1', 9, $y);
            $y -= 12;
        }
        if ($phone !== '') {
            $stream .= $centerText('Tel: '.$phone, 'F1', 9, $y);
            $y -= 12;
        }
        if ($licence !== '') {
            $stream .= $centerText('Licence: '.$licence, 'F1', 9, $y);
            $y -= 12;
        }

        if ($sale->isVoided()) {
            $y -= 4;
            $stream .= $centerText('*** VOIDED TRANSACTION ***', 'F2', 11, $y);
            $y -= 14;
        } elseif ($isReprint || (int) $sale->reprint_count > 0) {
            $y -= 4;
            $copyNum = max(1, (int) $sale->reprint_count);
            $stream .= $centerText("REPRINT COPY #{$copyNum}", 'F2', 10, $y);
            $y -= 14;
        }

        $y -= 4;
        $stream .= $rule($marginX, $rightX, $y);
        $y -= 16;

        $completedAt = $sale->completed_at ? local_time($sale->completed_at, 'Y-m-d H:i') : local_time(now(), 'Y-m-d H:i');
        $cashier = $sale->user?->name ?? 'System';
        $tillName = $sale->shift?->till?->name ?? '-';
        $customerName = $sale->customer?->name ?? 'Walk-in Customer';

        $stream .= $lineText('Receipt No: '.$sale->receipt_no, 'F2', 10, $marginX, $y);
        $stream .= $lineText('Date: '.$completedAt, 'F1', 10, $rightX - 150, $y);
        $y -= 14;
        $stream .= $lineText('Served By: '.$cashier, 'F1', 9.5, $marginX, $y);
        $stream .= $lineText('Till: '.$tillName, 'F1', 9.5, $rightX - 150, $y);
        $y -= 14;
        $stream .= $lineText('Customer: '.$customerName, 'F1', 9.5, $marginX, $y);
        $y -= 12;
        $stream .= $rule($marginX, $rightX, $y);
        $y -= 16;

        // Column headers
        $stream .= $lineText('Item', 'F2', 9.5, $marginX, $y);
        $stream .= $lineText('Qty', 'F2', 9.5, $marginX + 270, $y);
        $stream .= $lineText('Unit Price', 'F2', 9.5, $marginX + 330, $y);
        $stream .= $lineText('Subtotal', 'F2', 9.5, $marginX + 420, $y);
        $y -= 8;
        $stream .= $rule($marginX, $rightX, $y);
        $y -= 15;

        foreach ($sale->lines as $line) {
            if ($y < 110) {
                break;
            }
            $brand = self::clip((string) ($line->product?->brand ?? 'Product'), 42);
            $batchNo = $line->batch?->batch_no ? ' ['.$line->batch->batch_no.']' : '';
            $stream .= $lineText($brand.$batchNo, 'F1', 9.5, $marginX, $y);
            $stream .= $lineText((string) $line->quantity, 'F1', 9.5, $marginX + 270, $y);
            $stream .= $lineText(number_format($line->unit_price / 100, 2), 'F1', 9.5, $marginX + 330, $y);
            $stream .= $lineText(number_format($line->subtotal / 100, 2).' '.$currency, 'F1', 9.5, $marginX + 420, $y);
            $y -= 15;
        }

        $y -= 4;
        $stream .= $rule($marginX, $rightX, $y);
        $y -= 18;
        $stream .= $lineText('TOTAL', 'F2', 12, $marginX + 320, $y);
        $stream .= $lineText(number_format($sale->total / 100, 2).' '.$currency, 'F2', 12, $marginX + 410, $y);
        $y -= 18;

        if ($sale->payments->isNotEmpty()) {
            $stream .= $lineText('Payments:', 'F2', 9.5, $marginX, $y);
            $y -= 14;
            foreach ($sale->payments as $payment) {
                $method = ucwords(str_replace('_', ' ', (string) $payment->method));
                $ref = $payment->reference ? ' (Ref: '.$payment->reference.')' : '';
                $stream .= $lineText('  - '.$method.$ref, 'F1', 9, $marginX, $y);
                $stream .= $lineText(number_format($payment->amount / 100, 2).' '.$currency, 'F1', 9, $marginX + 420, $y);
                $y -= 13;
            }
        }

        $y -= 12;
        $stream .= $rule($marginX, $rightX, $y);
        $y -= 18;
        $stream .= $centerText($footer, 'F1', 9, $y);
        $y -= 12;
        $stream .= $centerText('Generated: '.local_time(now(), 'Y-m-d H:i'), 'F1', 8, $y);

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
