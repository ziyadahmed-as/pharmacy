@php
    $format = in_array($format ?? request()->query('format', 'pos'), ['pos', '58mm', 'a4'], true)
        ? ($format ?? (string) request()->query('format', 'pos'))
        : 'pos';

    $currency = trim((string) setting('profile.currency', 'ETB')) ?: 'ETB';
    $pharmacyName = pharmacy_name();
    $pharmacyAddress = trim((string) setting('profile.address', ''));
    $pharmacyPhone = trim((string) setting('profile.phone', ''));
    $pharmacyLicence = trim((string) setting('profile.licence_number', ''));
    $receiptLogo = pharmacy_logo_data_uri() ?: pharmacy_logo_url();
    $receiptFooter = trim((string) setting('profile.receipt_footer', '')) ?: __('sales.receipt_footer_default');

    $subtotalSantim = (int) $sale->lines->sum('subtotal');
    $totalPaidSantim = (int) $sale->payments->sum('amount');
    $balanceSantim = (int) $sale->total - $totalPaidSantim;
    $completedLabel = $sale->completed_at ? local_time($sale->completed_at, 'Y-m-d H:i') : local_time(now(), 'Y-m-d H:i');
    $tillName = $sale->shift?->till?->name ?? '—';
    $cashierName = $sale->user?->name ?? '—';
    $hasPrescription = $sale->prescription !== null;
    $receiptTypeLabel = $hasPrescription ? __('sales.receipt_type_rx') : __('sales.receipt_type_otc');
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ __('sales.receipt') }} - {{ $sale->receipt_no }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500;600;700&family=Noto+Sans+Ethiopic:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --pms-teal: #0d9488;
            --pms-teal-dark: #0f766e;
            --pms-teal-soft: #f0fdfa;
            --pms-teal-border: #99f6e4;
            --ui-bg: #eef2f6;
            --ui-surface: #ffffff;
            --ui-border: #e2e8f0;
            --ui-text: #0f172a;
            --ui-muted: #64748b;
        }

        @page {
            @if ($format === 'a4')
                size: A4 portrait;
                margin: 12mm;
            @elseif ($format === '58mm')
                size: 58mm auto;
                margin: 0;
            @else
                size: 80mm auto;
                margin: 0;
            @endif
        }

        * {
            box-sizing: border-box;
        }

        html, body {
            margin: 0;
            padding: 0;
        }

        body {
            background: var(--ui-bg);
            color: var(--ui-text);
            font-family: 'Inter', 'Noto Sans Ethiopic', 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            -webkit-font-smoothing: antialiased;
        }

        .tabular-nums {
            font-family: 'JetBrains Mono', 'Inter', 'Noto Sans Ethiopic', monospace;
            font-variant-numeric: tabular-nums;
        }

        /* ── Section A: Receipt Action Toolbar (Screen Only) ─────────────── */
        .toolbar-shell {
            position: sticky;
            top: 0;
            z-index: 40;
            background: rgba(255, 255, 255, 0.96);
            backdrop-filter: blur(8px);
            border-bottom: 1px solid var(--ui-border);
            box-shadow: 0 1px 3px rgba(15, 23, 42, 0.05);
        }

        .toolbar-inner {
            max-width: 1120px;
            margin: 0 auto;
            padding: 12px 16px;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
        }

        .toolbar-identity {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 8px;
            min-width: 0;
        }

        .toolbar-title {
            font-size: 14px;
            font-weight: 700;
            color: var(--ui-text);
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .toolbar-pill {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            border-radius: 9999px;
            padding: 3px 10px;
            font-size: 11px;
            font-weight: 600;
            border: 1px solid var(--ui-border);
            background: #f8fafc;
            color: #334155;
        }

        .toolbar-pill-teal {
            background: var(--pms-teal-soft);
            border-color: var(--pms-teal-border);
            color: var(--pms-teal-dark);
        }

        .toolbar-pill-amber {
            background: #fffbeb;
            border-color: #fde68a;
            color: #b45309;
        }

        .toolbar-pill-rose {
            background: #fff1f2;
            border-color: #fecdd3;
            color: #be123c;
        }

        .toolbar-controls {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 8px;
        }

        .format-switcher {
            display: inline-flex;
            align-items: center;
            background: #f1f5f9;
            padding: 3px;
            border-radius: 10px;
            border: 1px solid var(--ui-border);
            gap: 2px;
        }

        .format-tab {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 5px;
            padding: 7px 11px;
            font-size: 12px;
            font-weight: 600;
            border-radius: 8px;
            color: #475569;
            text-decoration: none;
            transition: all 150ms ease;
            white-space: nowrap;
        }

        .format-tab:hover {
            color: #0f172a;
            background: rgba(255, 255, 255, 0.65);
        }

        .format-tab.active {
            background: var(--pms-teal);
            color: #ffffff;
            box-shadow: 0 1px 2px rgba(13, 148, 136, 0.25);
        }

        .action-group {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 8px;
        }

        .btn-action {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            min-height: 38px;
            padding: 8px 13px;
            font-size: 12px;
            font-weight: 600;
            border-radius: 10px;
            text-decoration: none;
            cursor: pointer;
            border: 1px solid #cbd5e1;
            background: #ffffff;
            color: #334155;
            transition: all 150ms ease;
            white-space: nowrap;
        }

        .btn-action:hover {
            background: #f8fafc;
            border-color: #94a3b8;
            color: #0f172a;
        }

        .btn-action:active {
            transform: translateY(0.5px);
        }

        .btn-action-primary {
            background: var(--pms-teal);
            border-color: var(--pms-teal);
            color: #ffffff;
            box-shadow: 0 1px 3px rgba(13, 148, 136, 0.28);
        }

        .btn-action-primary:hover {
            background: var(--pms-teal-dark);
            border-color: var(--pms-teal-dark);
            color: #ffffff;
        }

        .btn-action-teal-outline {
            background: var(--pms-teal-soft);
            border-color: var(--pms-teal-border);
            color: var(--pms-teal-dark);
        }

        .btn-action-teal-outline:hover {
            background: #ccfbf1;
            border-color: #5eead4;
            color: #115e59;
        }

        .btn-icon {
            width: 15px;
            height: 15px;
            flex-shrink: 0;
        }

        @media (max-width: 768px) {
            .toolbar-inner {
                padding: 10px 12px;
                gap: 10px;
            }
            .toolbar-controls {
                width: 100%;
                flex-direction: column;
                align-items: stretch;
            }
            .format-switcher {
                display: grid;
                grid-template-columns: repeat(3, minmax(0, 1fr));
                width: 100%;
            }
            .format-tab {
                min-height: 38px;
                padding: 7px 6px;
                font-size: 11px;
            }
            .action-group {
                display: grid;
                grid-template-columns: repeat(2, minmax(0, 1fr));
                width: 100%;
            }
            .btn-action-primary {
                grid-column: span 2 / span 2;
                min-height: 42px;
                font-size: 13px;
            }
            .btn-action {
                min-height: 40px;
                padding: 8px 10px;
            }
        }

        /* ── Section B: Centered Receipt Preview Stage ───────────────────── */
        .receipt-stage {
            padding: 24px 12px 44px;
            display: flex;
            justify-content: center;
            align-items: flex-start;
            width: 100%;
            overflow-x: auto;
        }

        .receipt-paper {
            background: #ffffff;
            color: #0f172a;
            border: 1px solid #dbe2ea;
            border-radius: 12px;
            box-shadow: 0 12px 32px -8px rgba(15, 23, 42, 0.14), 0 2px 6px rgba(15, 23, 42, 0.05);
            overflow: hidden;
        }

        /* Format-specific geometry */
        .format-pos .receipt-paper {
            width: 80mm;
            max-width: 100%;
            padding: 12px 10px;
            font-size: 11px;
            line-height: 1.38;
        }

        .format-58mm .receipt-paper {
            width: 58mm;
            max-width: 100%;
            padding: 9px 6px;
            font-size: 9.5px;
            line-height: 1.32;
        }

        .format-a4 .receipt-paper {
            width: 100%;
            max-width: 210mm;
            padding: 28px 34px;
            font-size: 13px;
            line-height: 1.5;
        }

        @media (max-width: 640px) {
            .receipt-stage {
                padding: 14px 8px 28px;
            }
            .format-a4 .receipt-paper {
                padding: 16px 14px;
                font-size: 12px;
            }
        }

        /* ── Receipt Typography & Elements ───────────────────────────────── */
        .rx-header {
            text-align: center;
            padding-bottom: 10px;
            margin-bottom: 10px;
            border-bottom: 1.5px dashed #334155;
        }

        .format-a4 .rx-header {
            border-bottom: 2px solid var(--pms-teal);
            padding-bottom: 16px;
            margin-bottom: 16px;
        }

        .rx-logo {
            display: block;
            margin: 0 auto 6px;
            max-height: 46px;
            max-width: 140px;
            object-fit: contain;
        }

        .format-58mm .rx-logo {
            max-height: 34px;
            max-width: 96px;
        }

        .format-a4 .rx-logo {
            max-height: 58px;
            max-width: 180px;
        }

        .rx-monogram {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 34px;
            height: 34px;
            border-radius: 9px;
            border: 1.5px solid var(--pms-teal);
            background: var(--pms-teal-soft);
            color: var(--pms-teal-dark);
            font-weight: 800;
            font-size: 13px;
            margin: 0 auto 6px;
        }

        .pharmacy-name {
            font-size: 1.25em;
            font-weight: 800;
            letter-spacing: 0.02em;
            text-transform: uppercase;
            color: #0f172a;
            word-break: break-word;
        }

        .format-a4 .pharmacy-name {
            font-size: 20px;
            color: #0f172a;
        }

        .pharmacy-meta {
            font-size: 0.85em;
            color: #475569;
            margin-top: 2px;
            word-break: break-word;
        }

        .receipt-doc-title {
            margin-top: 8px;
            display: inline-block;
            padding: 3px 10px;
            border-radius: 9999px;
            background: var(--pms-teal-soft);
            border: 1px solid var(--pms-teal-border);
            color: var(--pms-teal-dark);
            font-weight: 700;
            font-size: 0.9em;
            letter-spacing: 0.02em;
        }

        .format-58mm .receipt-doc-title {
            padding: 2px 6px;
            font-size: 0.88em;
        }

        .receipt-doc-sub {
            margin-top: 3px;
            font-size: 0.8em;
            font-style: italic;
            color: #64748b;
        }

        .status-stamp {
            margin: 8px auto 0;
            padding: 4px 8px;
            border: 2px solid #0f172a;
            font-weight: 800;
            font-size: 1.05em;
            letter-spacing: 0.08em;
            text-align: center;
        }

        .status-stamp-void {
            border-color: #be123c;
            color: #be123c;
            background: #fff1f2;
        }

        /* Metadata & Prescription Blocks */
        .meta-grid {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
            font-size: 0.92em;
        }

        .meta-grid td {
            padding: 2.5px 0;
            vertical-align: top;
        }

        .meta-label {
            color: #475569;
            font-weight: 600;
            padding-right: 8px !important;
            white-space: nowrap;
        }

        .meta-val {
            text-align: right;
            font-weight: 600;
            color: #0f172a;
            word-break: break-word;
        }

        .format-a4 .meta-a4-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 12px;
            margin-bottom: 16px;
        }

        @media (max-width: 600px) {
            .format-a4 .meta-a4-grid {
                grid-template-columns: minmax(0, 1fr);
            }
        }

        .info-box {
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            padding: 8px 10px;
            margin-bottom: 10px;
            background: #f8fafc;
        }

        .info-box-rx {
            border-color: var(--pms-teal-border);
            background: var(--pms-teal-soft);
        }

        .info-box-title {
            font-size: 0.85em;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: var(--pms-teal-dark);
            margin-bottom: 4px;
            padding-bottom: 3px;
            border-bottom: 1px dashed rgba(13, 148, 136, 0.35);
        }

        /* Medicine & Product Table */
        .items-table {
            width: 100%;
            table-layout: fixed;
            border-collapse: collapse;
            border-top: 1.5px dashed #334155;
            border-bottom: 1.5px dashed #334155;
            margin: 10px 0;
        }

        .format-a4 .items-table {
            border-top: 2px solid #0f172a;
            border-bottom: 2px solid #0f172a;
            margin: 14px 0;
        }

        .items-table th {
            text-align: left;
            font-size: 0.84em;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.02em;
            color: #334155;
            padding: 6px 2px;
            border-bottom: 1px solid #475569;
            background: #f8fafc;
        }

        .items-table td {
            padding: 6px 2px;
            vertical-align: top;
            font-size: 0.9em;
            border-bottom: 1px dotted #cbd5e1;
            overflow-wrap: anywhere;
            word-break: break-word;
        }

        .items-table tbody tr:last-child td {
            border-bottom: none;
        }

        .format-58mm .items-table th,
        .format-58mm .items-table td {
            padding: 4px 1.5px;
            font-size: 8.5px;
        }

        .format-a4 .items-table th,
        .format-a4 .items-table td {
            padding: 8px 6px;
        }

        .item-name {
            font-weight: 700;
            color: #0f172a;
        }

        .item-sub {
            font-size: 0.82em;
            color: #475569;
            margin-top: 1px;
        }

        .class-badge {
            display: inline-block;
            font-size: 0.72em;
            font-weight: 700;
            padding: 0 4px;
            border: 1px solid var(--pms-teal-dark);
            color: var(--pms-teal-dark);
            background: var(--pms-teal-soft);
            border-radius: 3px;
            margin-left: 3px;
            vertical-align: middle;
        }

        .class-badge-ctrl {
            border-color: #be123c;
            color: #be123c;
            background: #fff1f2;
        }

        .text-right {
            text-align: right !important;
        }

        .text-center {
            text-align: center !important;
        }

        /* Section C: Financial & Payment Summary */
        .summary-block {
            margin-top: 8px;
        }

        .format-a4 .summary-layout {
            display: grid;
            grid-template-columns: minmax(0, 1.1fr) minmax(0, 1fr);
            gap: 16px;
            align-items: start;
        }

        @media (max-width: 600px) {
            .format-a4 .summary-layout {
                grid-template-columns: minmax(0, 1fr);
            }
        }

        .totals-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.94em;
        }

        .totals-table td {
            padding: 3px 0;
        }

        .grand-total-row td {
            padding: 6px 0;
            font-size: 1.16em;
            font-weight: 800;
            color: #0f172a;
            border-top: 1.5px dashed #334155;
            border-bottom: 1.5px dashed #334155;
        }

        .format-a4 .grand-total-row td {
            border-top: 1.5px solid var(--pms-teal);
            border-bottom: 1.5px solid var(--pms-teal);
            color: var(--pms-teal-dark);
            padding: 8px 4px;
            background: var(--pms-teal-soft);
        }

        .payments-box {
            margin-top: 8px;
            padding-top: 6px;
            border-top: 1px dashed #94a3b8;
            font-size: 0.9em;
        }

        .format-a4 .payments-box {
            margin-top: 0;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            padding: 10px 12px;
            background: #f8fafc;
        }

        .payment-row {
            display: flex;
            justify-content: space-between;
            align-items: baseline;
            gap: 8px;
            padding: 2.5px 0;
        }

        .rx-footer {
            margin-top: 12px;
            padding-top: 8px;
            border-top: 1.5px dashed #334155;
            text-align: center;
            font-size: 0.85em;
            color: #334155;
        }

        .rx-footer-status {
            display: inline-block;
            margin-bottom: 5px;
            padding: 2px 8px;
            border-radius: 6px;
            border: 1px solid #cbd5e1;
            background: #f8fafc;
            font-weight: 700;
            font-size: 0.9em;
        }

        /* ── Print Rules: Clean Paper Output Only ────────────────────────── */
        @media print {
            .no-print {
                display: none !important;
            }
            body {
                background: #ffffff !important;
                color: #000000 !important;
            }
            .receipt-stage {
                padding: 0 !important;
                margin: 0 !important;
                display: block !important;
                overflow: visible !important;
            }
            .receipt-paper {
                border: none !important;
                border-radius: 0 !important;
                box-shadow: none !important;
                margin: 0 auto !important;
                max-width: none !important;
            }
            .format-pos .receipt-paper {
                width: 80mm !important;
                padding: 4px 4px !important;
            }
            .format-58mm .receipt-paper {
                width: 58mm !important;
                padding: 3px 2px !important;
            }
            .format-a4 .receipt-paper {
                width: 100% !important;
                padding: 0 !important;
            }
            .receipt-doc-title,
            .info-box,
            .info-box-rx,
            .grand-total-row td,
            .items-table th,
            .class-badge {
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            tr, .info-box, .payments-box, .rx-footer {
                break-inside: avoid;
                page-break-inside: avoid;
            }
        }
    </style>
</head>
<body class="format-{{ $format }}">

    {{-- ══════════════════════════════════════════════════════════════════════
         SECTION A: RECEIPT ACTION TOOLBAR
         ══════════════════════════════════════════════════════════════════════ --}}
    <header class="toolbar-shell no-print" role="region" aria-label="{{ __('sales.print_preview_title') }}">
        <div class="toolbar-inner">
            <div class="toolbar-identity">
                <div class="toolbar-title">
                    <span class="tabular-nums">{{ $sale->receipt_no }}</span>
                </div>
                @if ($sale->isVoided())
                    <span class="toolbar-pill toolbar-pill-rose">{{ __('sales.status_voided') }}</span>
                @else
                    <span class="toolbar-pill toolbar-pill-teal">{{ __('sales.status_completed') }}</span>
                @endif
                @if ($isReprint)
                    <span class="toolbar-pill toolbar-pill-amber">{{ __('sales.copy') }}</span>
                @endif
                <span class="toolbar-pill">
                    {{ $format === '58mm' ? __('sales.format_58mm') : ($format === 'a4' ? __('sales.format_a4') : __('sales.format_80mm')) }}
                </span>
            </div>

            <div class="toolbar-controls">
                {{-- Format Switcher --}}
                <nav class="format-switcher" aria-label="Receipt Format">
                    <a href="{{ route('sales.receipt', ['sale' => $sale, 'format' => 'pos', 'noprint' => 1]) }}"
                       class="format-tab {{ $format === 'pos' ? 'active' : '' }}">
                        {{ __('sales.format_80mm') }}
                    </a>
                    <a href="{{ route('sales.receipt', ['sale' => $sale, 'format' => '58mm', 'noprint' => 1]) }}"
                       class="format-tab {{ $format === '58mm' ? 'active' : '' }}">
                        {{ __('sales.format_58mm') }}
                    </a>
                    <a href="{{ route('sales.receipt', ['sale' => $sale, 'format' => 'a4', 'noprint' => 1]) }}"
                       class="format-tab {{ $format === 'a4' ? 'active' : '' }}">
                        {{ __('sales.format_a4') }}
                    </a>
                </nav>

                {{-- Primary & Secondary Actions --}}
                <div class="action-group">
                    <button type="button" class="btn-action btn-action-primary" onclick="window.print()">
                        <svg class="btn-icon" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
                        </svg>
                        {{ __('sales.print_receipt') }}
                    </button>

                    <a href="{{ route('sales.receipt.pdf', ['sale' => $sale, 'format' => $format]) }}" class="btn-action">
                        <svg class="btn-icon" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                        </svg>
                        {{ __('sales.download_pdf') }}
                    </a>

                    <a href="{{ route('pos.sale') }}" class="btn-action">
                        <svg class="btn-icon" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                        </svg>
                        {{ __('sales.return_to_pos') }}
                    </a>

                    <a href="{{ route('pos.sale') }}" class="btn-action btn-action-teal-outline">
                        <svg class="btn-icon" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                        </svg>
                        + {{ __('sales.new_sale') }}
                    </a>
                </div>
            </div>
        </div>
    </header>

    {{-- ══════════════════════════════════════════════════════════════════════
         SECTION B: CENTERED RECEIPT PREVIEW
         ══════════════════════════════════════════════════════════════════════ --}}
    <main class="receipt-stage">
        <article class="receipt-paper" aria-label="{{ __('sales.receipt') }} {{ $sale->receipt_no }}">

            {{-- Pharmacy Header --}}
            <div class="rx-header">
                @if ($receiptLogo)
                    <img src="{{ $receiptLogo }}" alt="{{ $pharmacyName }}" class="rx-logo">
                @else
                    <div class="rx-monogram">Rx</div>
                @endif

                <div class="pharmacy-name">{{ $pharmacyName }}</div>

                @if ($pharmacyAddress !== '')
                    <div class="pharmacy-meta">{{ $pharmacyAddress }}</div>
                @endif
                @if ($pharmacyPhone !== '')
                    <div class="pharmacy-meta">Tel: {{ $pharmacyPhone }}</div>
                @endif
                @if ($pharmacyLicence !== '')
                    <div class="pharmacy-meta">{{ __('sales.licence_no') }}: {{ $pharmacyLicence }}</div>
                @endif

                <div class="receipt-doc-title">
                    {{ __('sales.operational_receipt', [], 'en') }} / {{ __('sales.operational_receipt', [], 'am') }}
                </div>
                <div class="receipt-doc-sub">
                    {{ __('sales.not_a_tax_invoice', [], 'en') }} / {{ __('sales.not_a_tax_invoice', [], 'am') }}
                </div>

                @if ($sale->isVoided())
                    <div class="status-stamp status-stamp-void">
                        *** {{ __('sales.voided_badge', [], 'en') }} / {{ __('sales.voided_badge', [], 'am') }} ***
                    </div>
                @elseif ($isReprint)
                    <div class="status-stamp">
                        *** {{ __('sales.copy', [], 'en') }} / {{ __('sales.copy', [], 'am') }} ***
                    </div>
                @endif
            </div>

            {{-- Receipt Identification & Prescription Information --}}
            <div class="{{ $format === 'a4' && $hasPrescription ? 'meta-a4-grid' : '' }}">
                <div class="{{ $format === 'a4' ? 'info-box' : '' }}">
                    @if ($format === 'a4')
                        <div class="info-box-title">{{ __('sales.sale_info_heading') }}</div>
                    @endif
                    <table class="meta-grid">
                        <tr>
                            <td class="meta-label">{{ __('sales.receipt_no') }}:</td>
                            <td class="meta-val tabular-nums">{{ $sale->receipt_no }}</td>
                        </tr>
                        <tr>
                            <td class="meta-label">{{ __('sales.date_time') }}:</td>
                            <td class="meta-val tabular-nums">{{ $completedLabel }}</td>
                        </tr>
                        <tr>
                            <td class="meta-label">{{ __('sales.served_by') }}:</td>
                            <td class="meta-val">{{ $cashierName }}</td>
                        </tr>
                        <tr>
                            <td class="meta-label">{{ __('sales.till') }}:</td>
                            <td class="meta-val">{{ $tillName }}</td>
                        </tr>
                        <tr>
                            <td class="meta-label">{{ __('sales.receipt_type') }}:</td>
                            <td class="meta-val">{{ $receiptTypeLabel }}</td>
                        </tr>
                        @if ($sale->customer)
                            <tr>
                                <td class="meta-label">{{ __('sales.customer_label') }}:</td>
                                <td class="meta-val">{{ $sale->customer->name }}</td>
                            </tr>
                        @endif
                    </table>
                </div>

                @if ($hasPrescription)
                    @php
                        $rx = $sale->prescription;
                        $prescriberName = $rx->doctor_name ?: $rx->prescriber_name;
                    @endphp
                    <div class="info-box info-box-rx">
                        <div class="info-box-title">{{ __('sales.rx_info_heading') }}</div>
                        <table class="meta-grid" style="margin-bottom: 0;">
                            <tr>
                                <td class="meta-label">{{ __('sales.rx_number') }}:</td>
                                <td class="meta-val tabular-nums">{{ $rx->prescription_number }}</td>
                            </tr>
                            @if ($prescriberName)
                                <tr>
                                    <td class="meta-label">{{ __('sales.prescriber') }}:</td>
                                    <td class="meta-val">{{ $prescriberName }}</td>
                                </tr>
                            @endif
                            @if ($rx->hospital_name)
                                <tr>
                                    <td class="meta-label">{{ __('sales.hospital_facility') }}:</td>
                                    <td class="meta-val">{{ $rx->hospital_name }}</td>
                                </tr>
                            @endif
                            @if ($rx->prescription_date)
                                <tr>
                                    <td class="meta-label">{{ __('sales.rx_date') }}:</td>
                                    <td class="meta-val tabular-nums">{{ $rx->prescription_date->format('Y-m-d') }}</td>
                                </tr>
                            @endif
                            <tr>
                                <td class="meta-label">{{ __('sales.rx_status') }}:</td>
                                <td class="meta-val">{{ strtoupper(str_replace('_', ' ', (string) $rx->status)) }}</td>
                            </tr>
                        </table>
                    </div>
                @endif
            </div>

            {{-- Medicine & Product Table --}}
            <table class="items-table">
                <thead>
                    <tr>
                        <th style="width: {{ $format === '58mm' ? '40%' : ($format === 'a4' ? '44%' : '42%') }};">{{ __('sales.item') }}</th>
                        <th class="text-center" style="width: {{ $format === '58mm' ? '13%' : '12%' }};">{{ __('sales.unit') }}</th>
                        <th class="text-right" style="width: {{ $format === '58mm' ? '10%' : '10%' }};">{{ __('sales.qty') }}</th>
                        <th class="text-right" style="width: {{ $format === '58mm' ? '17%' : '16%' }};">{{ __('sales.price') }}</th>
                        <th class="text-right" style="width: {{ $format === '58mm' ? '20%' : '18%' }};">{{ __('sales.subtotal') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($sale->lines as $line)
                        @php
                            $product = $line->product;
                            $batchNo = $line->batch_no ?: $line->batch?->batch_no;
                            $batchExpiry = $line->batch_expiry_date ?: $line->batch?->expiry_date;
                            $unitLabel = $line->unit?->name ?: ($product?->unit ?: '—');
                            $cls = $product?->classification;
                        @endphp
                        <tr>
                            <td>
                                <div class="item-name">
                                    {{ $product?->brand ?? '—' }}
                                    @if ($line->prescription_line_id || in_array($cls, ['rx', 'controlled'], true))
                                        <span class="class-badge {{ $cls === 'controlled' ? 'class-badge-ctrl' : '' }}">
                                            {{ $cls === 'controlled' ? 'CTRL' : 'RX' }}
                                        </span>
                                    @elseif ($cls === 'otc')
                                        <span class="class-badge">OTC</span>
                                    @endif
                                </div>
                                @if ($product?->generic_name || $batchNo || $batchExpiry)
                                    <div class="item-sub">
                                        @if ($product?->generic_name)
                                            <span>{{ $product->generic_name }}</span>
                                        @endif
                                        @if ($batchNo)
                                            <span> · {{ $batchNo }}</span>
                                        @endif
                                        @if ($batchExpiry)
                                            <span> · Exp: {{ $batchExpiry->format('M Y') }}</span>
                                        @endif
                                    </div>
                                @endif
                            </td>
                            <td class="text-center">{{ $unitLabel }}</td>
                            <td class="text-right tabular-nums">{{ $line->quantity }}</td>
                            <td class="text-right tabular-nums">{{ $line->unitPriceEtb() }}</td>
                            <td class="text-right tabular-nums"><strong>{{ $line->subtotalEtb() }}</strong></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            {{-- ══════════════════════════════════════════════════════════════
                 SECTION C: PAYMENT & TOTAL SUMMARY
                 ══════════════════════════════════════════════════════════════ --}}
            <div class="summary-block {{ $format === 'a4' ? 'summary-layout' : '' }}">
                @if ($format === 'a4')
                    {{-- Payment Methods left column on A4 --}}
                    <div class="payments-box">
                        <div class="info-box-title" style="border-bottom-color: #cbd5e1; color: #334155;">
                            {{ __('sales.payments', [], 'en') }} / {{ __('sales.payments', [], 'am') }}
                        </div>
                        @foreach ($sale->payments as $payment)
                            <div class="payment-row">
                                <span>
                                    {{ $payment->methodLabel() }}
                                    @if ($payment->reference)
                                        <span style="color: #64748b; font-size: 0.9em;">({{ $payment->reference }})</span>
                                    @endif
                                </span>
                                <span class="tabular-nums" style="font-weight: 600;">{{ $payment->amountEtb() }} {{ $currency }}</span>
                            </div>
                        @endforeach
                    </div>
                @endif

                <table class="totals-table">
                    <tr>
                        <td style="color: #475569;">{{ __('sales.subtotal') }} ({{ $currency }}):</td>
                        <td class="text-right tabular-nums" style="font-weight: 600;">{{ number_format($subtotalSantim / 100, 2) }}</td>
                    </tr>
                    <tr class="grand-total-row">
                        <td><strong>{{ __('sales.total', [], 'en') }} / {{ __('sales.total', [], 'am') }} ({{ $currency }}):</strong></td>
                        <td class="text-right tabular-nums"><strong>{{ $sale->totalEtb() }}</strong></td>
                    </tr>
                    <tr>
                        <td style="padding-top: 5px; color: #475569;">{{ __('sales.amount_paid') }} ({{ $currency }}):</td>
                        <td class="text-right tabular-nums" style="padding-top: 5px; font-weight: 700;">{{ number_format($totalPaidSantim / 100, 2) }}</td>
                    </tr>
                    <tr>
                        <td style="color: #475569;">
                            {{ $balanceSantim < 0 ? __('sales.change_label') : __('sales.balance_due') }} ({{ $currency }}):
                        </td>
                        <td class="text-right tabular-nums" style="font-weight: 600;">
                            @if ($balanceSantim === 0)
                                0.00 ({{ __('sales.balance_settled') }})
                            @else
                                {{ number_format(abs($balanceSantim) / 100, 2) }}
                            @endif
                        </td>
                    </tr>
                </table>

                @if ($format !== 'a4')
                    <div class="payments-box">
                        <div style="font-weight: 700; margin-bottom: 2px;">{{ __('sales.payments', [], 'en') }} / {{ __('sales.payments', [], 'am') }}:</div>
                        @foreach ($sale->payments as $payment)
                            <div class="payment-row">
                                <span>
                                    {{ $payment->methodLabel() }}
                                    @if ($payment->reference)
                                        <span style="color: #64748b; font-size: 0.9em;">({{ $payment->reference }})</span>
                                    @endif
                                </span>
                                <span class="tabular-nums" style="font-weight: 600;">{{ $payment->amountEtb() }} {{ $currency }}</span>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            {{-- Footer --}}
            <footer class="rx-footer">
                @if ($hasPrescription)
                    <div class="rx-footer-status">
                        Prescription: {{ $sale->prescription->prescription_number }}
                        —
                        {{ strtoupper(str_replace('_', ' ', (string) $sale->prescription->status)) }}
                    </div>
                @endif
                <div>{{ $receiptFooter }}</div>
                <div style="margin-top: 4px; font-size: 0.85em; color: #64748b;">
                    {{ __('sales.fast_accurate_safe') }} • PMS
                </div>
            </footer>
        </article>
    </main>

    {{-- Auto-print on initial sale checkout only (disabled on reprint or noprint=1 format preview switch) --}}
    @if (! $isReprint && ! request()->boolean('noprint'))
        <script>
            window.addEventListener('load', function () {
                setTimeout(function () { window.print(); }, 400);
            });
        </script>
    @endif
</body>
</html>
