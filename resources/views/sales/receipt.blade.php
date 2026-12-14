<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ __('sales.receipt') }} - {{ $sale->receipt_no }}</title>
    @php
        $format = in_array(request()->query('format', 'pos'), ['pos', '58mm', 'a4'], true)
            ? request()->query('format', 'pos')
            : 'pos';
    @endphp
    <style>
        @page {
            @if ($format === 'a4')
                size: A4 portrait;
                margin: 14mm;
            @elseif ($format === '58mm')
                size: 58mm auto;
                margin: 0;
            @else
                size: 80mm auto;
                margin: 0;
            @endif
        }
        @media print {
            .no-print { display: none !important; }
            body { margin: 0 !important; box-shadow: none !important; }
        }
        body {
            font-family: 'Noto Sans Ethiopic', 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            @if ($format === 'a4')
                font-size: 13px;
                line-height: 1.5;
                width: 100%;
                max-width: 210mm;
                margin: 16px auto;
                padding: 24px 28px;
                border: 1px solid #e2e8f0;
                box-shadow: 0 2px 8px rgba(15, 23, 42, 0.08);
            @elseif ($format === '58mm')
                font-size: 10px;
                line-height: 1.3;
                width: 58mm;
                max-width: 58mm;
                margin: 0 auto;
                padding: 6px 4px;
            @else
                font-size: 11px;
                line-height: 1.35;
                width: 80mm;
                max-width: 80mm;
                margin: 0 auto;
                padding: 8px 6px;
            @endif
            color: #000;
            background: #fff;
            box-sizing: border-box;
        }
        .no-print {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
            justify-content: center;
            align-items: center;
            margin-bottom: 12px;
            padding: 8px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            font-family: system-ui, sans-serif;
        }
        .no-print a, .no-print button {
            padding: 5px 10px;
            font-size: 11px;
            font-weight: 600;
            border-radius: 6px;
            text-decoration: none;
            cursor: pointer;
            border: 1px solid #cbd5e1;
            background: #fff;
            color: #334155;
        }
        .no-print a.active {
            background: #0d9488;
            color: #fff;
            border-color: #0d9488;
        }
        .no-print button.print-btn {
            background: #0f172a;
            color: #fff;
            border-color: #0f172a;
        }
        .header {
            text-align: center;
            border-bottom: 1px dashed #000;
            padding-bottom: 6px;
            margin-bottom: 6px;
        }
        .pharmacy-name {
            font-size: 14px;
            font-weight: bold;
            text-transform: uppercase;
        }
        .subtitle {
            font-size: 9px;
            color: #333;
        }
        .reprint-badge {
            display: block;
            margin: 4px auto;
            padding: 2px 4px;
            border: 2px solid #000;
            font-weight: bold;
            font-size: 12px;
            text-align: center;
            letter-spacing: 1px;
        }
        .meta-table {
            width: 100%;
            margin-bottom: 6px;
            font-size: 10px;
        }
        .meta-table td {
            padding: 1px 0;
        }
        .items-table {
            width: 100%;
            border-collapse: collapse;
            border-top: 1px dashed #000;
            border-bottom: 1px dashed #000;
            margin: 6px 0;
        }
        .items-table th {
            text-align: left;
            font-size: 10px;
            padding: 4px 1px;
            border-bottom: 1px solid #000;
        }
        .items-table td {
            padding: 3px 1px;
            vertical-align: top;
            font-size: 10px;
        }
        .text-right {
            text-align: right;
        }
        .text-center {
            text-align: center;
        }
        .totals-table {
            width: 100%;
            margin-top: 4px;
            font-size: 11px;
        }
        .totals-table td {
            padding: 2px 0;
        }
        .grand-total {
            font-size: 13px;
            font-weight: bold;
            border-top: 1px dashed #000;
            border-bottom: 1px dashed #000;
        }
        .payments-section {
            margin-top: 6px;
            border-top: 1px dashed #000;
            padding-top: 4px;
            font-size: 10px;
        }
        .footer {
            margin-top: 8px;
            text-align: center;
            font-size: 9px;
            border-top: 1px dashed #000;
            padding-top: 6px;
        }
        .no-print {
            margin-bottom: 10px;
            text-align: center;
        }
        .print-btn {
            background: #0f766e;
            color: #fff;
            padding: 6px 16px;
            border-radius: 4px;
            border: none;
            cursor: pointer;
            font-weight: bold;
        }
        @media print {
            .no-print {
                display: none;
            }
            body {
                padding: 4px 2px;
            }
        }
    </style>
</head>
<body>
    <div class="no-print">
        <a href="{{ request()->fullUrlWithQuery(['format' => 'pos']) }}" class="{{ $format === 'pos' ? 'active' : '' }}">80mm POS</a>
        <a href="{{ request()->fullUrlWithQuery(['format' => '58mm']) }}" class="{{ $format === '58mm' ? 'active' : '' }}">58mm POS</a>
        <a href="{{ request()->fullUrlWithQuery(['format' => 'a4']) }}" class="{{ $format === 'a4' ? 'active' : '' }}">A4</a>
        <button type="button" class="print-btn" onclick="window.print()">{{ __('sales.print_receipt') }}</button>
        <a href="{{ route('sales.receipt.pdf', $sale) }}">{{ __('sales.download_pdf') }}</a>
        <a href="{{ route('pos.sale') }}">{{ __('sales.return_to_pos') }}</a>
        <a href="{{ route('pos.sale') }}" style="background:#0d9488;color:#fff;border-color:#0d9488;font-weight:bold;">
            + New Sale
        </a>
    </div>

    <div class="header">
        @if ($receiptLogo = (pharmacy_logo_data_uri() ?: pharmacy_logo_url()))
            <img src="{{ $receiptLogo }}" alt="{{ pharmacy_name() }}" style="max-height: 44px; margin: 0 auto 4px; display: block; object-fit: contain;">
        @else
            <div style="display: inline-flex; align-items: center; justify-content: center; width: 32px; height: 32px; border-radius: 8px; border: 1.5px solid #000; font-weight: 800; font-size: 13px; margin: 0 auto 4px;">Rx</div>
        @endif
        <div class="pharmacy-name">{{ pharmacy_name() }}</div>
        @if (setting('profile.address'))
            <div class="subtitle">{{ setting('profile.address') }}</div>
        @endif
        @if (setting('profile.phone'))
            <div class="subtitle">Tel: {{ setting('profile.phone') }}</div>
        @endif

        <div style="margin-top: 4px; font-weight: bold;">
            {{ __('sales.operational_receipt') }} / የክወና ደረሰኝ
        </div>
        <div class="subtitle" style="font-style: italic;">
            {{ __('sales.not_a_tax_invoice') }} / የታክስ ደረሰኝ አይደለም
        </div>

        @if ($isReprint)
            <div class="reprint-badge">
                *** {{ __('sales.copy') }} / ቅጂ ***
            </div>
        @endif
    </div>

    <table class="meta-table">
        <tr>
            <td><strong>{{ __('sales.receipt_no') }}:</strong></td>
            <td class="text-right">{{ $sale->receipt_no }}</td>
        </tr>
        <tr>
            <td><strong>{{ __('sales.date_time') }}:</strong></td>
            <td class="text-right">{{ $sale->completed_at->format('Y-m-d H:i') }}</td>
        </tr>
        <tr>
            <td><strong>{{ __('sales.served_by') }}:</strong></td>
            <td class="text-right">{{ $sale->user->name }}</td>
        </tr>
        <tr>
            <td><strong>{{ __('sales.till') }}:</strong></td>
            <td class="text-right">{{ $sale->shift->till->name }}</td>
        </tr>
        @if ($sale->customer)
            <tr>
                <td><strong>Patient / Customer:</strong></td>
                <td class="text-right">{{ $sale->customer->name }}</td>
            </tr>
        @endif
        @if ($sale->prescription)
            <tr>
                <td><strong>Rx No.:</strong></td>
                <td class="text-right" style="font-weight:bold;">{{ $sale->prescription->prescription_number }}</td>
            </tr>
            <tr>
                <td><strong>Prescriber:</strong></td>
                <td class="text-right">{{ $sale->prescription->doctor_name ?: $sale->prescription->prescriber_name }}</td>
            </tr>
            @if ($sale->prescription->hospital_name)
                <tr>
                    <td><strong>Hospital:</strong></td>
                    <td class="text-right">{{ $sale->prescription->hospital_name }}</td>
                </tr>
            @endif
            <tr>
                <td><strong>Rx Date:</strong></td>
                <td class="text-right">{{ $sale->prescription->prescription_date?->format('Y-m-d') }}</td>
            </tr>
        @endif
    </table>

    <table class="items-table">
        <thead>
            <tr>
                <th style="width: 48%;">{{ __('sales.item') }}</th>
                <th class="text-right" style="width: 14%;">{{ __('sales.qty') }}</th>
                <th class="text-right" style="width: 18%;">{{ __('sales.price') }}</th>
                <th class="text-right" style="width: 20%;">{{ __('sales.subtotal') }}</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($sale->lines as $line)
                <tr>
                    <td>
                        <div>
                            <strong>{{ $line->product->brand }}</strong>
                            @if ($line->prescription_line_id || in_array($line->product?->classification, ['rx', 'controlled'], true))
                                <span style="display:inline-block;font-size:8px;font-weight:bold;padding:1px 3px;border:1px solid #000;border-radius:2px;margin-left:2px;">{{ $line->product?->classification === 'controlled' ? 'CTRL' : 'RX' }}</span>
                            @endif
                        </div>
                        <div class="subtitle">{{ $line->product->generic_name }} ({{ $line->batch->batch_no ?? '—' }})</div>
                        @if ($line->batch && $line->batch->expiry_date)
                            <div class="subtitle">Exp: {{ $line->batch->expiry_date->format('M Y') }}</div>
                        @endif
                    </td>
                    <td class="text-right">
                        {{ $line->quantity }}
                        @if ($line->unit)
                            <div class="subtitle">{{ $line->unit->name }}</div>
                        @endif
                    </td>
                    <td class="text-right">{{ $line->unitPriceEtb() }}</td>
                    <td class="text-right"><strong>{{ $line->subtotalEtb() }}</strong></td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="totals-table">
        <tr class="grand-total">
            <td style="padding: 4px 0;"><strong>{{ __('sales.total') }} / ድምር (ETB):</strong></td>
            <td class="text-right" style="padding: 4px 0;"><strong>{{ $sale->totalEtb() }}</strong></td>
        </tr>
    </table>

    <div class="payments-section">
        <div><strong>{{ __('sales.payments') }} / ክፍያዎች:</strong></div>
        @foreach ($sale->payments as $payment)
            <div style="display: flex; justify-content: space-between; margin-top: 1px;">
                <span>
                    {{ $payment->methodLabel() }}
                    @if ($payment->reference)
                        <span class="subtitle">({{ $payment->reference }})</span>
                    @endif
                </span>
                <span>{{ $payment->amountEtb() }} ETB</span>
            </div>
        @endforeach
    </div>

    <div class="footer">
        @if ($sale->prescription)
            <div style="margin-bottom:4px;font-weight:bold;font-size:9px;">
                Prescription: {{ $sale->prescription->prescription_number }}
                —
                @if ($sale->prescription->status === 'fully_dispensed')
                    FULLY DISPENSED
                @elseif ($sale->prescription->status === 'partially_dispensed')
                    PARTIALLY DISPENSED
                @else
                    {{ strtoupper(str_replace('_', ' ', $sale->prescription->status)) }}
                @endif
            </div>
        @endif
        <div>{{ setting('profile.receipt_footer') ?: __('sales.receipt_footer_default') }}</div>
        <div style="margin-top: 4px; font-size: 8px; color: #555;">
            {{ __('sales.fast_accurate_safe') }} • PMS v1.0
        </div>
    </div>

    {{-- Auto-print on first load (not reprint) --}}
    @if (! $isReprint && ! request()->boolean('noprint'))
        <script>
            window.addEventListener('load', function () {
                setTimeout(function () { window.print(); }, 400);
            });
        </script>
    @endif
</body>
</html>
