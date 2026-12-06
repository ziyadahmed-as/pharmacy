<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Pharmacy Management System</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&family=Noto+Sans+Ethiopic:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: { sans: ['Inter', 'Noto Sans Ethiopic', 'ui-sans-serif', 'system-ui', 'sans-serif'] },
                    colors: {
                        green: {
                            50:  '#f0fdf4',
                            100: '#dcfce7',
                            200: '#bbf7d0',
                            300: '#86efac',
                            400: '#4ade80',
                            500: '#22c55e',
                            600: '#16a34a',
                            700: '#15803d',
                            800: '#166534',
                            900: '#14532d',
                            950: '#052e16',
                        }
                    }
                }
            }
        }
    </script>
    <style>
        * { box-sizing: border-box; }
        body { font-family: 'Inter', 'Noto Sans Ethiopic', sans-serif; }

        /* Animated gradient hero background */
        .hero-bg {
            background: linear-gradient(135deg, #ffffff 0%, #f0fdf4 40%, #dcfce7 100%);
        }

        /* Green pill badge */
        .pill {
            display: inline-flex;
            align-items: center;
            gap: 0.375rem;
            background: #dcfce7;
            color: #15803d;
            border: 1px solid #bbf7d0;
            border-radius: 9999px;
            padding: 0.25rem 0.875rem;
            font-size: 0.75rem;
            font-weight: 600;
            letter-spacing: 0.03em;
        }

        /* Feature card hover lift */
        .feature-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 1rem;
            padding: 1.5rem;
            transition: all 220ms ease;
            box-shadow: 0 1px 3px rgba(0,0,0,.04);
        }
        .feature-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 24px -4px rgba(22, 163, 74, .14), 0 2px 8px -2px rgba(0,0,0,.06);
            border-color: #86efac;
        }

        /* Stat card */
        .stat-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 1rem;
            padding: 1.5rem;
            text-align: center;
        }

        /* CTA button — green filled */
        .btn-green {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            background: #16a34a;
            color: #ffffff;
            border: none;
            border-radius: 0.75rem;
            padding: 0.75rem 1.75rem;
            font-size: 0.9375rem;
            font-weight: 600;
            text-decoration: none;
            transition: all 200ms ease;
            box-shadow: 0 2px 8px rgba(22, 163, 74, .30);
        }
        .btn-green:hover {
            background: #15803d;
            box-shadow: 0 4px 16px rgba(22, 163, 74, .40);
            transform: translateY(-1px);
        }

        /* CTA button — white outlined */
        .btn-outline {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            background: #ffffff;
            color: #15803d;
            border: 2px solid #16a34a;
            border-radius: 0.75rem;
            padding: 0.75rem 1.75rem;
            font-size: 0.9375rem;
            font-weight: 600;
            text-decoration: none;
            transition: all 200ms ease;
        }
        .btn-outline:hover {
            background: #f0fdf4;
            transform: translateY(-1px);
        }

        /* Decorative circle blobs */
        .blob {
            position: absolute;
            border-radius: 9999px;
            filter: blur(80px);
            pointer-events: none;
            opacity: 0.35;
        }
    </style>
</head>

<body class="bg-white text-slate-800 antialiased">

    {{-- ═══════════════════════════════════════
         NAVIGATION
    ═══════════════════════════════════════ --}}
    <nav class="sticky top-0 z-50 bg-white/95 backdrop-blur border-b border-slate-100 shadow-sm">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between h-16">

                {{-- Logo --}}
                <div class="flex items-center gap-3">
                    <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-gradient-to-br from-green-500 to-green-700 text-white font-bold text-lg shadow-md shadow-green-200">
                        Rx
                    </div>
                    <div>
                        <div class="text-base font-bold text-slate-900 leading-tight">PharmaMS</div>
                        <div class="text-xs text-slate-400 leading-tight">Pharmacy Management</div>
                    </div>
                </div>

                {{-- Desktop nav links --}}
                <div class="hidden md:flex items-center gap-6 text-sm font-medium text-slate-600">
                    <a href="#features"  class="hover:text-green-700 transition">Features</a>
                    <a href="#modules"   class="hover:text-green-700 transition">Modules</a>
                    <a href="#stats"     class="hover:text-green-700 transition">Why Us</a>
                </div>

                {{-- Auth buttons --}}
                <div class="flex items-center gap-3">
                    @if (Route::has('login'))
                        @auth
                            <a href="{{ url('/dashboard') }}" class="btn-green text-sm py-2 px-5">
                                Dashboard
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6"/>
                                </svg>
                            </a>
                        @else
                            <a href="{{ route('login') }}"
                               class="text-sm font-semibold text-slate-600 hover:text-green-700 transition px-3 py-2 rounded-lg hover:bg-green-50">
                                Sign in
                            </a>
                            @if (Route::has('register'))
                                <a href="{{ route('register') }}" class="btn-green text-sm py-2 px-5">
                                    Get Started
                                </a>
                            @endif
                        @endauth
                    @endif
                </div>

            </div>
        </div>
    </nav>

    {{-- ═══════════════════════════════════════
         HERO SECTION
    ═══════════════════════════════════════ --}}
    <section class="hero-bg relative overflow-hidden py-20 sm:py-28 lg:py-36">

        {{-- Decorative blobs --}}
        <div class="blob w-96 h-96 bg-green-300 top-[-8rem] left-[-6rem]"></div>
        <div class="blob w-80 h-80 bg-green-400 bottom-[-6rem] right-[-4rem]"></div>

        <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="max-w-3xl mx-auto text-center">

                {{-- Badge --}}
                <div class="mb-6 flex justify-center">
                    <span class="pill">
                        <svg class="h-3.5 w-3.5" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.857-9.809a.75.75 0 00-1.214-.882l-3.483 4.79-1.88-1.88a.75.75 0 10-1.06 1.061l2.5 2.5a.75.75 0 001.137-.089l4-5.5z" clip-rule="evenodd"/>
                        </svg>
                        Trusted by Ethiopian Pharmacies
                    </span>
                </div>

                {{-- Heading --}}
                <h1 class="text-4xl sm:text-5xl lg:text-6xl font-extrabold tracking-tight text-slate-900 mb-6 leading-[1.1]">
                    Modern Pharmacy
                    <span class="text-green-600"> Management</span>
                    System
                </h1>

                <p class="text-lg sm:text-xl text-slate-500 mb-10 max-w-2xl mx-auto leading-relaxed">
                    Streamline dispensing, batch tracking, inventory, prescriptions, and financial reporting — all in one secure, cloud-ready platform built for Ethiopian pharmacies.
                </p>

                {{-- CTA Buttons --}}
                <div class="flex flex-wrap items-center justify-center gap-4">
                    @auth
                        <a href="{{ url('/dashboard') }}" class="btn-green">
                            Go to Dashboard
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6"/>
                            </svg>
                        </a>
                    @else
                        @if (Route::has('login'))
                            <a href="{{ route('login') }}" class="btn-green">
                                Sign In to PMS
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1"/>
                                </svg>
                            </a>
                        @endif
                        <a href="#features" class="btn-outline">
                            Explore Features
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                            </svg>
                        </a>
                    @endauth
                </div>

                {{-- Trust strip --}}
                <div class="mt-14 flex flex-wrap items-center justify-center gap-6 text-sm text-slate-400">
                    <span class="flex items-center gap-1.5">
                        <svg class="h-4 w-4 text-green-500" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.857-9.809a.75.75 0 00-1.214-.882l-3.483 4.79-1.88-1.88a.75.75 0 10-1.06 1.061l2.5 2.5a.75.75 0 001.137-.089l4-5.5z" clip-rule="evenodd"/></svg>
                        FEFO Stock Allocation
                    </span>
                    <span class="flex items-center gap-1.5">
                        <svg class="h-4 w-4 text-green-500" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.857-9.809a.75.75 0 00-1.214-.882l-3.483 4.79-1.88-1.88a.75.75 0 10-1.06 1.061l2.5 2.5a.75.75 0 001.137-.089l4-5.5z" clip-rule="evenodd"/></svg>
                        Batch-Level Traceability
                    </span>
                    <span class="flex items-center gap-1.5">
                        <svg class="h-4 w-4 text-green-500" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.857-9.809a.75.75 0 00-1.214-.882l-3.483 4.79-1.88-1.88a.75.75 0 10-1.06 1.061l2.5 2.5a.75.75 0 001.137-.089l4-5.5z" clip-rule="evenodd"/></svg>
                        Role-Based Access Control
                    </span>
                    <span class="flex items-center gap-1.5">
                        <svg class="h-4 w-4 text-green-500" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.857-9.809a.75.75 0 00-1.214-.882l-3.483 4.79-1.88-1.88a.75.75 0 10-1.06 1.061l2.5 2.5a.75.75 0 001.137-.089l4-5.5z" clip-rule="evenodd"/></svg>
                        Amharic + English
                    </span>
                </div>

            </div>
        </div>
    </section>

    {{-- ═══════════════════════════════════════
         STATS BAR
    ═══════════════════════════════════════ --}}
    <section id="stats" class="bg-green-700 py-12">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-2 md:grid-cols-4 gap-8 text-center text-white">

                <div>
                    <div class="text-4xl font-extrabold">37+</div>
                    <div class="mt-1 text-green-200 text-sm font-medium">Built-in Reports</div>
                </div>
                <div>
                    <div class="text-4xl font-extrabold">100%</div>
                    <div class="mt-1 text-green-200 text-sm font-medium">FEFO-Compliant POS</div>
                </div>
                <div>
                    <div class="text-4xl font-extrabold">∞</div>
                    <div class="mt-1 text-green-200 text-sm font-medium">Batches per Product</div>
                </div>
                <div>
                    <div class="text-4xl font-extrabold">2</div>
                    <div class="mt-1 text-green-200 text-sm font-medium">Languages (EN / AM)</div>
                </div>

            </div>
        </div>
    </section>

    {{-- ═══════════════════════════════════════
         FEATURES GRID
    ═══════════════════════════════════════ --}}
    <section id="features" class="py-20 bg-white">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

            <div class="text-center mb-14">
                <span class="pill mb-4 inline-flex">Core Features</span>
                <h2 class="text-3xl sm:text-4xl font-extrabold text-slate-900">
                    Everything your pharmacy needs
                </h2>
                <p class="mt-4 text-slate-500 max-w-2xl mx-auto text-lg">
                    From dispensing to reporting, every workflow is covered — secured by role-based permissions and an immutable audit trail.
                </p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">

                {{-- Feature 1 --}}
                <div class="feature-card">
                    <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-green-100 text-green-700 mb-4">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
                        </svg>
                    </div>
                    <h3 class="text-base font-bold text-slate-900 mb-2">Batch-Level Inventory</h3>
                    <p class="text-sm text-slate-500 leading-relaxed">
                        Track unlimited batches per product with individual expiry dates, buying costs, and quantities. Automatic FEFO selling order enforced at the POS.
                    </p>
                </div>

                {{-- Feature 2 --}}
                <div class="feature-card">
                    <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-green-100 text-green-700 mb-4">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"/>
                        </svg>
                    </div>
                    <h3 class="text-base font-bold text-slate-900 mb-2">Point of Sale (POS)</h3>
                    <p class="text-sm text-slate-500 leading-relaxed">
                        Fast barcode / search-driven checkout with FEFO batch allocation, multi-payment support, credit accounts, and instant receipt printing.
                    </p>
                </div>

                {{-- Feature 3 --}}
                <div class="feature-card">
                    <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-green-100 text-green-700 mb-4">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                        </svg>
                    </div>
                    <h3 class="text-base font-bold text-slate-900 mb-2">Prescription Dispensing</h3>
                    <p class="text-sm text-slate-500 leading-relaxed">
                        Full prescription lifecycle — register, verify, dispense, and track refills. Controlled drug register with dual-witness enforcement.
                    </p>
                </div>

                {{-- Feature 4 --}}
                <div class="feature-card">
                    <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-green-100 text-green-700 mb-4">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </div>
                    <h3 class="text-base font-bold text-slate-900 mb-2">Pricing & Price History</h3>
                    <p class="text-sm text-slate-500 leading-relaxed">
                        Append-only price history per product. Effective-from dates, change reasons, and OW/PM-only price controls. Per-batch selling price overrides.
                    </p>
                </div>

                {{-- Feature 5 --}}
                <div class="feature-card">
                    <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-green-100 text-green-700 mb-4">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                        </svg>
                    </div>
                    <h3 class="text-base font-bold text-slate-900 mb-2">37+ Reports & Analytics</h3>
                    <p class="text-sm text-slate-500 leading-relaxed">
                        Sales by product, batch, FEFO allocation, expiry, staff, finance, and audit — with CSV / Excel / PDF export, filters, and scheduled delivery.
                    </p>
                </div>

                {{-- Feature 6 --}}
                <div class="feature-card">
                    <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-green-100 text-green-700 mb-4">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                        </svg>
                    </div>
                    <h3 class="text-base font-bold text-slate-900 mb-2">Security & Audit Trail</h3>
                    <p class="text-sm text-slate-500 leading-relaxed">
                        Immutable stock ledger, dual-control approvals, idle-session lock, 2FA, and a complete audit log of every business action — by role and user.
                    </p>
                </div>

            </div>
        </div>
    </section>

    {{-- ═══════════════════════════════════════
         MODULES OVERVIEW
    ═══════════════════════════════════════ --}}
    <section id="modules" class="py-20 bg-green-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

            <div class="text-center mb-14">
                <span class="pill mb-4 inline-flex">Complete Ecosystem</span>
                <h2 class="text-3xl sm:text-4xl font-extrabold text-slate-900">All modules, fully integrated</h2>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-4">
                @php
                $modules = [
                    ['icon' => 'M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10', 'label' => 'Product Catalogue'],
                    ['icon' => 'M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4', 'label' => 'Stock Receiving'],
                    ['icon' => 'M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z', 'label' => 'Point of Sale'],
                    ['icon' => 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z', 'label' => 'Prescriptions'],
                    ['icon' => 'M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z', 'label' => 'Staff & HR'],
                    ['icon' => 'M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z', 'label' => 'Finance'],
                    ['icon' => 'M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z', 'label' => 'Reports'],
                    ['icon' => 'M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z', 'label' => 'Expiry Alerts'],
                    ['icon' => 'M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z', 'label' => 'Customer Records'],
                    ['icon' => 'M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z', 'label' => 'Approvals'],
                    ['icon' => 'M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4', 'label' => 'Returns & Refunds'],
                    ['icon' => 'M5 12h14M5 12a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v4a2 2 0 01-2 2M5 12a2 2 0 00-2 2v4a2 2 0 002 2h14a2 2 0 002-2v-4a2 2 0 00-2-2m-2-4h.01M17 16h.01', 'label' => 'Backup & Restore'],
                ];
                @endphp

                @foreach($modules as $m)
                <div class="stat-card flex flex-col items-center gap-3">
                    <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-green-100 text-green-700">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $m['icon'] }}"/>
                        </svg>
                    </div>
                    <span class="text-xs font-semibold text-slate-700 text-center">{{ $m['label'] }}</span>
                </div>
                @endforeach

            </div>

        </div>
    </section>

    {{-- ═══════════════════════════════════════
         CTA BANNER
    ═══════════════════════════════════════ --}}
    <section class="bg-green-700 py-16">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
            <h2 class="text-3xl sm:text-4xl font-extrabold text-white mb-4">
                Ready to modernise your pharmacy?
            </h2>
            <p class="text-green-200 text-lg mb-8 max-w-xl mx-auto">
                Sign in and start managing medicines, batches, prescriptions, and reports from a single secure dashboard.
            </p>
            @auth
                <a href="{{ url('/dashboard') }}" class="inline-flex items-center gap-2 bg-white text-green-700 font-bold px-8 py-3.5 rounded-xl text-base hover:bg-green-50 transition shadow-lg">
                    Open Dashboard
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6"/>
                    </svg>
                </a>
            @else
                @if(Route::has('login'))
                <a href="{{ route('login') }}" class="inline-flex items-center gap-2 bg-white text-green-700 font-bold px-8 py-3.5 rounded-xl text-base hover:bg-green-50 transition shadow-lg">
                    Sign In Now
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1"/>
                    </svg>
                </a>
                @endif
            @endauth
        </div>
    </section>

    {{-- ═══════════════════════════════════════
         FOOTER
    ═══════════════════════════════════════ --}}
    <footer class="bg-white border-t border-slate-100 py-10">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col sm:flex-row items-center justify-between gap-4">

                {{-- Logo --}}
                <div class="flex items-center gap-2.5">
                    <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-gradient-to-br from-green-500 to-green-700 text-white font-bold text-sm">
                        Rx
                    </div>
                    <span class="text-sm font-semibold text-slate-700">PharmaMS — Pharmacy Management System</span>
                </div>

                {{-- Links --}}
                <div class="flex items-center gap-6 text-xs text-slate-400">
                    <span>Built with Laravel 12 &amp; Livewire 3</span>
                    <span>&bull;</span>
                    <span>Ethiopia &nbsp;🇪🇹</span>
                </div>

            </div>
        </div>
    </footer>

</body>
</html>
