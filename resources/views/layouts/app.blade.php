<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-slate-50">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? __('common.app_name') }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800&family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500;600;700&family=Noto+Sans+Ethiopic:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        if (localStorage.getItem('darkMode') === 'true') {
            document.documentElement.classList.add('dark');
        }
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Outfit', 'Inter', 'Noto Sans Ethiopic', 'ui-sans-serif', 'system-ui', 'sans-serif'],
                        mono: ['JetBrains Mono', 'ui-monospace', 'SFMono-Regular', 'monospace'],
                    },
                    colors: {
                        brand:   { 50:'#f0fdfa', 100:'#ccfbf1', 200:'#99f6e4', 500:'#14b8a6', 600:'#0d9488', 700:'#0f766e', 800:'#115e59', 900:'#134e4a' },
                        primary: { 50:'#f0fdfa', 100:'#ccfbf1', 200:'#99f6e4', 500:'#14b8a6', 600:'#0d9488', 700:'#0f766e', 800:'#115e59', 900:'#134e4a' },
                        success: { 50:'#ecfdf3', 100:'#d1fae5', 500:'#10b981', 600:'#059669', 700:'#047857' },
                        warning: { 50:'#fffbeb', 100:'#fef3c7', 500:'#f59e0b', 600:'#d97706', 700:'#b45309' },
                        danger:  { 50:'#fff1f2', 100:'#ffe4e6', 500:'#f43f5e', 600:'#e11d48', 700:'#be123c' },
                    }
                }
            }
        }
    </script>
    <style>
        [x-cloak] { display: none !important; }

        /* ── PMS Enterprise Design Tokens (Light Mode) ─────────────────── */
        :root {
            --pms-brand: #0d9488;
            --pms-brand-hover: #0f766e;
            --pms-brand-soft: rgba(13, 148, 136, 0.10);
            --pms-bg: #f8fafc;
            --pms-surface: #ffffff;
            --pms-surface-2: #f8fafc;
            --pms-surface-3: #f1f5f9;
            --pms-border: #e2e8f0;
            --pms-border-subtle: #f1f5f9;
            --pms-text: #0f172a;
            --pms-text-secondary: #475569;
            --pms-text-muted: #64748b;
            --pms-chart-grid: #e2e8f0;
            --pms-chart-axis: #64748b;
            --pms-chart-track: #f1f5f9;
            --pms-chart-hover-bg: #f1f5f9;
            --pms-chart-dot-fill: #ffffff;
            --pms-chart-tooltip-bg: rgba(255, 255, 255, 0.96);
            --pms-chart-tooltip-border: #e2e8f0;
        }

        /* ── Balanced Layered Dark Mode Tokens (No Harsh Pure Black) ─────── */
        html.dark {
            color-scheme: dark;
            --pms-brand: #14b8a6;
            --pms-brand-hover: #0d9488;
            --pms-brand-soft: rgba(20, 184, 166, 0.14);
            --pms-bg: #0b1120;
            --pms-surface: #131c2e;
            --pms-surface-2: #182338;
            --pms-surface-3: #202d46;
            --pms-border: #23314d;
            --pms-border-subtle: #1c2840;
            --pms-text: #f1f5f9;
            --pms-text-secondary: #cbd5e1;
            --pms-text-muted: #94a3b8;
            --pms-chart-grid: #24334f;
            --pms-chart-axis: #94a3b8;
            --pms-chart-track: #1d2940;
            --pms-chart-hover-bg: rgba(148, 163, 184, 0.10);
            --pms-chart-dot-fill: #131c2e;
            --pms-chart-tooltip-bg: rgba(19, 28, 46, 0.96);
            --pms-chart-tooltip-border: #2e3f61;
        }

        body {
            background-color: var(--pms-bg);
            color: var(--pms-text);
            font-feature-settings: "cv02", "cv03", "cv04", "cv11";
        }
        .tabular-nums, .font-mono { font-variant-numeric: tabular-nums; }

        /* ── Unified Buttons, Cards, Badges, Forms & Tables ─────────────── */
        .btn { display: inline-flex; align-items: center; justify-content: center; gap: 0.375rem; border-radius: 0.625rem; font-weight: 600; font-size: 0.8125rem; line-height: 1.25rem; padding: 0.5rem 0.95rem; transition: all 150ms cubic-bezier(0.4, 0, 0.2, 1); cursor: pointer; user-select: none; }
        .btn:focus-visible { outline: 2px solid var(--pms-brand); outline-offset: 2px; }
        .btn:disabled { opacity: 0.55; cursor: not-allowed; }
        .btn-sm { padding: 0.375rem 0.75rem; font-size: 0.75rem; border-radius: 0.5rem; }
        .btn-lg { padding: 0.625rem 1.25rem; font-size: 0.875rem; }
        .btn-primary { background-color: #0d9488; color: #ffffff; border: 1px solid #0d9488; box-shadow: 0 1px 2px rgba(13,148,136,0.22); }
        .btn-primary:hover:not(:disabled) { background-color: #0f766e; border-color: #0f766e; }
        .btn-secondary { background-color: var(--pms-surface); color: var(--pms-text-secondary); border: 1px solid var(--pms-border); }
        .btn-secondary:hover:not(:disabled) { background-color: var(--pms-surface-2); border-color: #94a3b8; }
        .btn-edit { background-color: #f0f9ff; color: #0369a1; border: 1px solid #bae6fd; }
        .btn-edit:hover:not(:disabled) { background-color: #e0f2fe; }
        .btn-danger { background-color: #e11d48; color: #ffffff; border: 1px solid #e11d48; }
        .btn-danger:hover:not(:disabled) { background-color: #be123c; }
        .btn-view { background-color: var(--pms-surface-2); color: var(--pms-text-secondary); border: 1px solid var(--pms-border); }
        .btn-view:hover:not(:disabled) { background-color: var(--pms-surface-3); color: var(--pms-text); }
        .btn-utility { background-color: var(--pms-surface); color: var(--pms-text-secondary); border: 1px solid var(--pms-border); }
        .btn-utility:hover:not(:disabled) { background-color: var(--pms-surface-2); color: var(--pms-text); }
        .btn-success { background-color: #059669; color: #ffffff; border: 1px solid #059669; }
        .btn-success:hover:not(:disabled) { background-color: #047857; }
        .btn-warning { background-color: #d97706; color: #ffffff; border: 1px solid #d97706; }
        .btn-warning:hover:not(:disabled) { background-color: #b45309; }

        .card {
            background-color: var(--pms-surface);
            border: 1px solid var(--pms-border);
            border-radius: 1rem;
            box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04), 0 1px 2px rgba(15, 23, 42, 0.02);
        }
        .badge { display: inline-flex; align-items: center; gap: 0.25rem; border-radius: 9999px; padding: 0.15rem 0.625rem; font-size: 0.72rem; font-weight: 600; line-height: 1.25rem; }
        .badge-success { background-color: #ecfdf5; color: #047857; border: 1px solid #a7f3d0; }
        .badge-warning { background-color: #fffbeb; color: #b45309; border: 1px solid #fde68a; }
        .badge-danger { background-color: #fff1f2; color: #be123c; border: 1px solid #fecdd3; }
        .badge-info { background-color: #f0fdfa; color: #0f766e; border: 1px solid #99f6e4; }
        .badge-neutral { background-color: #f1f5f9; color: #475569; border: 1px solid #e2e8f0; }

        /* Standardized Form Inputs */
        input[type="text"]:focus, input[type="number"]:focus, input[type="email"]:focus, input[type="password"]:focus, input[type="date"]:focus, input[type="datetime-local"]:focus, input[type="search"]:focus, select:focus, textarea:focus {
            border-color: #0d9488 !important;
            box-shadow: 0 0 0 3px rgba(13, 148, 136, 0.16) !important;
            outline: none !important;
        }
        .form-label { display: block; font-size: 0.75rem; font-weight: 600; letter-spacing: 0.01em; color: var(--pms-text-secondary); margin-bottom: 0.375rem; }
        .form-input, .form-select, .form-textarea { width: 100%; border-radius: 0.625rem; border: 1px solid #cbd5e1; background-color: #ffffff; padding: 0.5rem 0.75rem; font-size: 0.875rem; color: #0f172a; transition: border-color 150ms, box-shadow 150ms; }
        .form-input:disabled, .form-select:disabled { background-color: #f8fafc; color: #64748b; cursor: not-allowed; }
        .form-error { margin-top: 0.25rem; font-size: 0.75rem; font-weight: 500; color: #e11d48; }

        /* Standardized Data Tables */
        table thead th { background-color: #f8fafc; color: #475569; font-size: 0.715rem; font-weight: 600; letter-spacing: 0.03em; border-bottom: 1px solid #e2e8f0; }
        table tbody tr { transition: background-color 140ms ease; }
        table tbody tr:hover { background-color: #f8fafc; }
        table tbody td { border-bottom: 1px solid #f1f5f9; vertical-align: middle; }

        /* Sidebar Subtle Micro-Interaction */
        aside nav a, aside nav button { transition: background-color 150ms ease, color 150ms ease, border-color 150ms ease; }

        /* ── Comprehensive Dark Mode Surface & Contrast Overrides ──────── */
        html.dark, html.dark body { background-color: var(--pms-bg) !important; color: var(--pms-text) !important; }
        html.dark aside, html.dark header { background-color: var(--pms-surface) !important; border-color: var(--pms-border) !important; }
        html.dark .card { background-color: var(--pms-surface) !important; border-color: var(--pms-border) !important; box-shadow: 0 4px 18px -4px rgba(2, 6, 23, 0.55), 0 1px 3px rgba(2, 6, 23, 0.4) !important; }
        html.dark .bg-white, html.dark .bg-white\/95, html.dark .bg-white\/90, html.dark .bg-white\/80 { background-color: var(--pms-surface) !important; }
        html.dark .bg-slate-50, html.dark .bg-slate-50\/80, html.dark .bg-slate-50\/75, html.dark .bg-slate-50\/70, html.dark .bg-slate-50\/60, html.dark .bg-slate-50\/50, html.dark .bg-slate-50\/40,
        html.dark .bg-gray-50, html.dark .bg-gray-50\/80, html.dark .bg-gray-50\/60, html.dark .bg-gray-50\/50 { background-color: var(--pms-surface-2) !important; }
        html.dark .bg-slate-100, html.dark .bg-gray-100 { background-color: var(--pms-surface-3) !important; }
        html.dark .bg-slate-200, html.dark .bg-gray-200 { background-color: #283652 !important; }

        /* Translucent Semantic Card & Badge Tints in Dark Mode */
        html.dark .bg-teal-50, html.dark .bg-teal-50\/80, html.dark .bg-teal-50\/60, html.dark .bg-teal-50\/50, html.dark .bg-teal-50\/40 { background-color: rgba(13, 148, 136, 0.13) !important; }
        html.dark .bg-emerald-50, html.dark .bg-emerald-50\/70, html.dark .bg-emerald-50\/60, html.dark .bg-emerald-50\/50, html.dark .bg-emerald-50\/40 { background-color: rgba(16, 185, 129, 0.12) !important; }
        html.dark .bg-amber-50, html.dark .bg-amber-50\/70, html.dark .bg-amber-50\/50, html.dark .bg-amber-50\/40 { background-color: rgba(245, 158, 11, 0.12) !important; }
        html.dark .bg-rose-50, html.dark .bg-rose-50\/70, html.dark .bg-rose-50\/50, html.dark .bg-rose-50\/40, html.dark .bg-red-50, html.dark .bg-red-50\/30 { background-color: rgba(244, 63, 94, 0.12) !important; }
        html.dark .bg-indigo-50, html.dark .bg-indigo-50\/70 { background-color: rgba(99, 102, 241, 0.13) !important; }
        html.dark .bg-sky-50, html.dark .bg-blue-50, html.dark .bg-cyan-50 { background-color: rgba(14, 165, 233, 0.13) !important; }
        html.dark .bg-violet-50, html.dark .bg-purple-50 { background-color: rgba(139, 92, 246, 0.13) !important; }

        html.dark .bg-teal-100 { background-color: rgba(20, 184, 166, 0.20) !important; }
        html.dark .bg-emerald-100 { background-color: rgba(16, 185, 129, 0.20) !important; }
        html.dark .bg-amber-100 { background-color: rgba(245, 158, 11, 0.20) !important; }
        html.dark .bg-rose-100, html.dark .bg-red-100 { background-color: rgba(244, 63, 94, 0.20) !important; }
        html.dark .bg-indigo-100 { background-color: rgba(99, 102, 241, 0.20) !important; }
        html.dark .bg-sky-100, html.dark .bg-blue-100 { background-color: rgba(56, 189, 248, 0.20) !important; }

        /* Dark Mode Text Colors */
        html.dark .text-slate-950, html.dark .text-slate-900, html.dark .text-slate-800,
        html.dark .text-gray-900, html.dark .text-gray-800 { color: #f1f5f9 !important; }
        html.dark .text-slate-700, html.dark .text-slate-600,
        html.dark .text-gray-700, html.dark .text-gray-600 { color: #cbd5e1 !important; }
        html.dark .text-slate-500, html.dark .text-slate-400,
        html.dark .text-gray-500, html.dark .text-gray-400 { color: #94a3b8 !important; }

        html.dark .text-teal-900, html.dark .text-teal-800, html.dark .text-teal-700 { color: #2dd4bf !important; }
        html.dark .text-emerald-950, html.dark .text-emerald-900, html.dark .text-emerald-800, html.dark .text-emerald-700 { color: #34d399 !important; }
        html.dark .text-amber-900, html.dark .text-amber-800, html.dark .text-amber-700 { color: #fbbf24 !important; }
        html.dark .text-rose-900, html.dark .text-rose-800, html.dark .text-rose-700, html.dark .text-red-800, html.dark .text-red-700 { color: #fb7185 !important; }
        html.dark .text-indigo-900, html.dark .text-indigo-800, html.dark .text-indigo-700 { color: #a5b4fc !important; }
        html.dark .text-sky-700, html.dark .text-blue-700, html.dark .text-cyan-700 { color: #38bdf8 !important; }
        html.dark .text-violet-700, html.dark .text-purple-700 { color: #c4b5fd !important; }

        /* Dark Mode Borders & Dividers */
        html.dark .border-slate-200, html.dark .border-slate-100, html.dark .border-slate-300,
        html.dark .border-gray-200, html.dark .border-gray-100, html.dark .border-gray-300,
        html.dark .ring-slate-200, html.dark .ring-slate-100, html.dark .ring-slate-900\/5, html.dark .ring-slate-300\/60 { border-color: var(--pms-border) !important; --tw-ring-color: var(--pms-border) !important; }
        html.dark .divide-slate-200 > :not([hidden]) ~ :not([hidden]),
        html.dark .divide-slate-100 > :not([hidden]) ~ :not([hidden]),
        html.dark .divide-slate-50 > :not([hidden]) ~ :not([hidden]),
        html.dark .divide-gray-200 > :not([hidden]) ~ :not([hidden]),
        html.dark .divide-gray-100 > :not([hidden]) ~ :not([hidden]),
        html.dark .divide-gray-50 > :not([hidden]) ~ :not([hidden]) { border-color: var(--pms-border-subtle) !important; }
        html.dark .bg-violet-100, html.dark .bg-purple-100 { background-color: rgba(139, 92, 246, 0.20) !important; }
        html.dark .bg-cyan-100 { background-color: rgba(6, 182, 212, 0.20) !important; }
        html.dark .bg-orange-100 { background-color: rgba(249, 115, 22, 0.20) !important; }
        html.dark .text-orange-800 { color: #fdba74 !important; }
        html.dark .text-slate-900.hover\:text-teal-700:hover, html.dark a:hover.text-teal-700 { color: #5eead4 !important; }
        html.dark .border-teal-200, html.dark .border-teal-100 { border-color: rgba(20, 184, 166, 0.30) !important; }
        html.dark .border-emerald-200, html.dark .border-emerald-100 { border-color: rgba(16, 185, 129, 0.30) !important; }
        html.dark .border-amber-200, html.dark .border-amber-300, html.dark .border-amber-100 { border-color: rgba(245, 158, 11, 0.32) !important; }
        html.dark .border-rose-200, html.dark .border-rose-300, html.dark .border-rose-100, html.dark .border-red-200 { border-color: rgba(244, 63, 94, 0.32) !important; }
        html.dark .border-indigo-200, html.dark .border-indigo-100 { border-color: rgba(99, 102, 241, 0.30) !important; }

        /* Dark Mode Hover States */
        html.dark .hover\:bg-slate-50:hover, html.dark .hover\:bg-slate-50\/80:hover, html.dark .hover\:bg-slate-50\/70:hover,
        html.dark .hover\:bg-gray-50:hover, html.dark .hover\:bg-slate-100:hover, html.dark .hover\:bg-gray-100:hover { background-color: var(--pms-surface-3) !important; }
        html.dark .hover\:bg-teal-50:hover, html.dark .hover\:bg-teal-100:hover { background-color: rgba(20, 184, 166, 0.22) !important; }

        /* Dark Mode Badges */
        html.dark .badge-success { background-color: rgba(16, 185, 129, 0.16) !important; color: #34d399 !important; border-color: rgba(16, 185, 129, 0.32) !important; }
        html.dark .badge-warning { background-color: rgba(245, 158, 11, 0.16) !important; color: #fbbf24 !important; border-color: rgba(245, 158, 11, 0.32) !important; }
        html.dark .badge-danger { background-color: rgba(244, 63, 94, 0.16) !important; color: #fb7185 !important; border-color: rgba(244, 63, 94, 0.32) !important; }
        html.dark .badge-info { background-color: rgba(20, 184, 166, 0.16) !important; color: #2dd4bf !important; border-color: rgba(20, 184, 166, 0.32) !important; }
        html.dark .badge-neutral { background-color: var(--pms-surface-3) !important; color: #cbd5e1 !important; border-color: var(--pms-border) !important; }
        html.dark .btn-edit { background-color: rgba(14, 165, 233, 0.14) !important; color: #38bdf8 !important; border-color: rgba(14, 165, 233, 0.3) !important; }

        /* Dark Mode Tables & Inputs */
        html.dark table thead th { background-color: #0e1627 !important; color: #94a3b8 !important; border-color: var(--pms-border) !important; }
        html.dark table tbody tr:hover { background-color: rgba(32, 45, 70, 0.55) !important; }
        html.dark table tbody td { border-color: var(--pms-border-subtle) !important; }
        html.dark input, html.dark select, html.dark textarea { background-color: #0e1627 !important; color: #f1f5f9 !important; border-color: #2a3a59 !important; }
        html.dark input::placeholder, html.dark textarea::placeholder { color: #64748b !important; }

        /* Subtle Scrollbars */
        ::-webkit-scrollbar { width: 7px; height: 7px; }
        ::-webkit-scrollbar-track { background: transparent; }
        ::-webkit-scrollbar-thumb { background: rgba(148, 163, 184, 0.35); border-radius: 9999px; }
        html.dark ::-webkit-scrollbar-thumb { background: rgba(100, 116, 139, 0.45); }
    </style>
    @livewireStyles
</head>
@php
    $authUser = auth()->user();
    $nav = $authUser ? \App\Support\Navigation::forUser($authUser) : [];
    $actingRole = $authUser ? \App\Services\ActingRole::for($authUser) : null;
    $idleMinutes = max(1, (int) setting('security.idle_timeout_minutes', 15));
    $unread = $authUser ? \Illuminate\Support\Facades\DB::table('notifications')->where('notifiable_type', $authUser->getMorphClass())->where('notifiable_id', $authUser->getKey())->whereNull('read_at')->count() : 0;
    $pendingApprovals = ($authUser && $authUser->hasPermission('approvals.request'))
        ? ($authUser->hasPermission('approvals.process')
            ? \App\Models\ApprovalRequest::decidableBy($authUser)->count()
            : \App\Models\ApprovalRequest::pending()->where('initiator_id', $authUser->id)->count())
        : 0;
    $initials = $authUser ? collect(explode(' ', $authUser->name))->map(fn($w) => strtoupper(substr($w,0,1)))->take(2)->implode('') : '?';
    $currentShift = $authUser ? \App\Services\CurrentShift::forUser($authUser) : null;
    $activeTillsCount = 0;
    $availableTillsCount = 0;
    if ($authUser && ($authUser->hasPermission('shifts.open') || $authUser->hasPermission('tills.manage')) && \Illuminate\Support\Facades\Schema::hasTable('tills')) {
        $activeTillsCount = \App\Models\Till::where('is_active', true)->count();
        $occupiedTillsCount = \Illuminate\Support\Facades\Schema::hasTable('shifts')
            ? \App\Models\Till::where('is_active', true)->whereHas('activeShift')->count()
            : 0;
        $availableTillsCount = max(0, $activeTillsCount - $occupiedTillsCount);
    }
@endphp
<body class="h-full font-sans antialiased text-slate-800"
      x-data="{ sidebarOpen: false, sidebarCollapsed: localStorage.getItem('sidebarCollapsed') === 'true', toggleSidebar() { this.sidebarCollapsed = !this.sidebarCollapsed; localStorage.setItem('sidebarCollapsed', this.sidebarCollapsed); }, userMenuOpen: false, ...idleGuard({{ $idleMinutes * 60 }}, 60) }"
      x-init="start()"
      @click.window="touch(); userMenuOpen = false"
      @keydown.window="touch()"
      @keydown.escape.window="sidebarOpen = false; userMenuOpen = false">

<div class="flex h-[100dvh] w-full overflow-hidden">
    {{-- ========== SIDEBAR ========== --}}
    {{-- Mobile overlay --}}
    <div x-show="sidebarOpen"
         x-transition:enter="transition-opacity ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition-opacity ease-in duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         x-cloak
         class="fixed inset-0 z-40 bg-slate-900/55 backdrop-blur-[1px] md:hidden"
         @click="sidebarOpen = false"></div>

    <aside
        :class="[
            sidebarOpen ? 'translate-x-0' : '-translate-x-full md:translate-x-0',
            sidebarCollapsed ? 'md:w-14' : 'md:w-64'
        ]"
        class="fixed inset-y-0 left-0 z-50 flex h-[100dvh] w-72 max-w-[85vw] flex-col border-r border-slate-200 bg-white shadow-2xl transition-transform duration-200 ease-in-out md:static md:z-auto md:h-auto md:max-w-none md:shadow-none md:transition-all"
        aria-label="{{ __('nav.main') }}">

        {{-- Brand --}}
        @php
            $brandName = pharmacy_name();
            $brandShort = pharmacy_short_name();
            $brandLogoUrl = pharmacy_logo_url();
        @endphp
        <div class="flex h-16 shrink-0 items-center justify-between border-b border-slate-100 px-3.5">
            <a href="{{ auth()->user()?->isSystemAdmin() ? route('users.index') : route('dashboard') }}" class="flex items-center gap-3 min-w-0" :class="sidebarCollapsed && !sidebarOpen ? 'mx-auto' : ''">
                @if ($brandLogoUrl)
                    <img src="{{ $brandLogoUrl }}" alt="{{ $brandName }}" class="h-9 w-9 shrink-0 rounded-lg border border-slate-200 bg-white object-contain p-0.5 shadow-sm">
                @else
                    <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-gradient-to-br from-teal-500 to-teal-700 text-white font-bold text-sm shadow-sm">Rx</div>
                @endif
                <div x-show="!sidebarCollapsed || sidebarOpen" x-transition.opacity.duration.150ms class="truncate">
                    <div class="text-sm font-bold tracking-tight text-slate-900 leading-snug truncate">{{ $brandShort }}</div>
                    <div class="text-xs text-slate-400 leading-tight truncate">{{ __('common.app_name') }}</div>
                </div>
            </a>
            {{-- Collapse icon-only button (desktop/tablet) --}}
            <button type="button"
                    @click="toggleSidebar()"
                    x-show="!sidebarCollapsed && !sidebarOpen"
                    class="hidden md:inline-flex rounded-md p-1 text-slate-400 hover:bg-slate-100 hover:text-slate-700 transition"
                    title="Collapse sidebar">
                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11 19l-7-7 7-7m8 14l-7-7 7-7"/></svg>
            </button>
            {{-- Close btn (mobile) --}}
            <button type="button" @click="sidebarOpen = false" class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-700 md:hidden" aria-label="Close menu">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        {{-- Navigation --}}
        <nav class="flex-1 min-h-0 space-y-1 overflow-y-auto overscroll-contain px-2.5 py-3 text-sm">
            {{-- Dashboard link (business roles; System Admin lands on User Management) --}}
            @if (! auth()->user()?->isSystemAdmin())
                <a href="{{ route('dashboard') }}"
                   @click="if (window.innerWidth < 768) sidebarOpen = false"
                   title="{{ __('nav.dashboard') }}"
                   :class="sidebarCollapsed && !sidebarOpen ? 'justify-center px-0 py-2.5' : 'gap-3 px-3 py-2.5 md:py-2'"
                   @class([
                       'flex items-center rounded-lg text-sm font-medium transition',
                       'bg-teal-50 text-teal-700 border-l-2 border-teal-600 font-semibold' => request()->routeIs('dashboard'),
                       'text-slate-600 hover:bg-slate-50 hover:text-slate-900 border-l-2 border-transparent' => ! request()->routeIs('dashboard'),
                   ])>
                    <svg class="h-[18px] w-[18px] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>
                    </svg>
                    <span x-show="!sidebarCollapsed || sidebarOpen" class="flex-1 truncate">{{ __('nav.dashboard') }}</span>
                </a>
            @endif

            @foreach ($nav as $group)
                @php
                    $isGroupActive = $group['key'] === 'reports'
                        ? request()->routeIs('reports.*')
                        : collect($group['items'])->contains(fn($item) => request()->routeIs($item['route'].'*'));
                    $groupBadgeCount = 0;
                    foreach ($group['items'] as $item) {
                        if (!empty($item['badge']) && $item['badge'] === 'approvals' && $pendingApprovals > 0) {
                            $groupBadgeCount += $pendingApprovals;
                        }
                    }
                    $groupTitle = __($group['label'] ?? 'nav.group.'.$group['key']);
                @endphp
                <div class="pt-1" x-data="{ open: {{ $isGroupActive ? 'true' : 'false' }} }">
                    <button type="button"
                            title="{{ $groupTitle }}"
                            @click="if (sidebarCollapsed && !sidebarOpen) { sidebarCollapsed = false; localStorage.setItem('sidebarCollapsed', 'false'); open = true; } else { open = !open; }"
                            :class="sidebarCollapsed && !sidebarOpen ? 'justify-center px-0 py-2.5' : 'justify-between px-3 py-2.5 md:py-2'"
                            class="relative w-full flex items-center gap-2.5 rounded-lg text-sm font-semibold tracking-tight transition cursor-pointer select-none {{ $isGroupActive ? 'text-teal-900 bg-teal-50/80' : 'text-slate-700 hover:text-slate-900 hover:bg-slate-50' }}">
                        <div class="flex items-center gap-2.5 min-w-0">
                            @switch($group['key'])
                                @case('sell')
                                    <svg class="h-4 w-4 text-teal-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                                    @break
                                @case('products')
                                    <svg class="h-4 w-4 text-indigo-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>
                                    @break
                                @case('stock')
                                    <svg class="h-4 w-4 text-amber-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                                    @break
                                @case('customers_prescriptions')
                                    <svg class="h-4 w-4 text-sky-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                    @break
                                @case('money')
                                    <svg class="h-4 w-4 text-emerald-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                    @break
                                @case('staff')
                                @case('user_management')
                                    <svg class="h-4 w-4 text-purple-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                                    @break
                                @case('reports')
                                    <svg class="h-4 w-4 text-rose-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                                    @break
                                @case('settings')
                                    <svg class="h-4 w-4 text-slate-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                    @break
                            @endswitch
                            <span x-show="!sidebarCollapsed || sidebarOpen" class="truncate">{{ $groupTitle }}</span>
                        </div>
                        <div x-show="!sidebarCollapsed || sidebarOpen" class="flex items-center gap-1.5 shrink-0">
                            @if ($group['key'] === 'sell' && $authUser && $authUser->hasPermission('shifts.open'))
                                @if ($currentShift)
                                    <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 border border-emerald-200 px-2 py-0.5 text-[11px] font-semibold text-emerald-700 leading-none">
                                        <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                                        {{ __('shifts.status_open') }}
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 rounded-full bg-amber-50 border border-amber-200 px-2 py-0.5 text-[11px] font-semibold text-amber-700 leading-none">
                                        <span class="h-1.5 w-1.5 rounded-full bg-amber-500"></span>
                                        {{ __('shifts.no_open_shift') }}
                                    </span>
                                @endif
                            @endif
                            @if ($groupBadgeCount > 0)
                                <span class="inline-flex items-center justify-center rounded-full bg-amber-500 px-1.5 py-0.5 text-[11px] font-bold text-white leading-none">
                                    {{ $groupBadgeCount > 99 ? '99+' : $groupBadgeCount }}
                                </span>
                            @endif
                            <svg class="h-3.5 w-3.5 text-slate-400 transition-transform duration-150" :class="open ? 'rotate-180 text-teal-600' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                            </svg>
                        </div>
                        @if ($groupBadgeCount > 0)
                            <span x-show="sidebarCollapsed && !sidebarOpen" class="absolute right-1.5 top-1.5 h-2 w-2 rounded-full bg-amber-500"></span>
                        @endif
                    </button>
                    <div x-show="open && (!sidebarCollapsed || sidebarOpen)"
                         x-transition:enter="transition ease-out duration-150"
                         x-transition:enter-start="opacity-0 -translate-y-1"
                         x-transition:enter-end="opacity-100 translate-y-0"
                         x-transition:leave="transition ease-in duration-100"
                         x-transition:leave-start="opacity-100 translate-y-0"
                         x-transition:leave-end="opacity-0 -translate-y-1"
                         class="mt-1 ml-3 space-y-0.5 border-l border-slate-200/70 pl-2.5">
                        @if ($group['key'] === 'reports')
                            @php
                                $reportCategories = app(\App\Reports\ReportRegistry::class)->byCategoryFor($authUser);
                                $activeReportType = request()->routeIs('reports.run', 'reports.export', 'reports.print') ? (string) request()->route('type') : '';
                                $activeReportCat = '';
                                if ($activeReportType !== '') {
                                    foreach ($reportCategories as $ck => $cdata) {
                                        foreach (($cdata['reports'] ?? []) as $cr) {
                                            if ($cr->key() === $activeReportType) {
                                                $activeReportCat = $ck;
                                                break 2;
                                            }
                                        }
                                    }
                                } elseif (request()->routeIs('reports.index')) {
                                    $qCat = (string) request()->query('category', 'all');
                                    $activeReportCat = ($qCat !== 'all' && $qCat !== '') ? $qCat : '';
                                }
                                $isOverviewActive = request()->routeIs('reports.index') && $activeReportCat === '';
                                $catLabels = [
                                    'sales' => __('reports.category_sales'),
                                    'inventory' => __('reports.category_inventory'),
                                    'finance' => __('reports.category_finance'),
                                    'compliance' => __('reports.category_compliance'),
                                    'audit' => __('reports.category_audit'),
                                    'staff' => __('reports.category_staff'),
                                ];
                            @endphp

                            <div x-data="{ activeCat: '{{ $activeReportCat }}' }" class="space-y-0.5">
                                {{-- All Reports --}}
                                <a href="{{ route('reports.index') }}"
                                   @click="if (window.innerWidth < 768) sidebarOpen = false"
                                   @class([
                                       'flex items-center gap-2 rounded-md px-2.5 py-2 md:py-1.5 text-[13px] leading-5 font-medium transition',
                                       'bg-teal-50 font-semibold text-teal-800' => $isOverviewActive,
                                       'text-slate-600 hover:bg-slate-50 hover:text-slate-900' => ! $isOverviewActive,
                                   ])>
                                    <svg class="h-4 w-4 shrink-0 {{ $isOverviewActive ? 'text-teal-600' : 'text-slate-400' }}" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"/>
                                    </svg>
                                    <span class="truncate">{{ __('reports.cat_all') }}</span>
                                </a>

                                {{-- Single-open Collapsible Report Categories --}}
                                @foreach ($reportCategories as $catKey => $catData)
                                    @php
                                        $catReports = $catData['reports'] ?? [];
                                        $isCatSelected = $activeReportCat === $catKey;
                                    @endphp
                                    <div>
                                        <div @class([
                                            'flex items-center justify-between gap-1.5 rounded-md px-2.5 py-1.5 text-[13px] leading-5 transition',
                                            'bg-teal-50/80 text-teal-900 font-semibold' => $isCatSelected,
                                            'text-slate-600 hover:bg-slate-50 hover:text-slate-900 font-medium' => ! $isCatSelected,
                                        ])>
                                            <a href="{{ route('reports.index', ['category' => $catKey]) }}"
                                               @click="if (window.innerWidth < 768) sidebarOpen = false"
                                               class="flex min-w-0 flex-1 items-center gap-2 py-1 truncate">
                                                @switch($catKey)
                                                    @case('sales')
                                                        <svg class="h-3.5 w-3.5 shrink-0 text-indigo-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/></svg>
                                                        @break
                                                    @case('inventory')
                                                        <svg class="h-3.5 w-3.5 shrink-0 text-teal-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                                                        @break
                                                    @case('finance')
                                                        <svg class="h-3.5 w-3.5 shrink-0 text-emerald-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8V7m0 9v1m9-5a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                                        @break
                                                    @case('compliance')
                                                        <svg class="h-3.5 w-3.5 shrink-0 text-amber-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                                                        @break
                                                    @case('audit')
                                                        <svg class="h-3.5 w-3.5 shrink-0 text-rose-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/></svg>
                                                        @break
                                                    @case('staff')
                                                        <svg class="h-3.5 w-3.5 shrink-0 text-purple-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
                                                        @break
                                                @endswitch
                                                <span class="truncate">{{ $catLabels[$catKey] ?? ucfirst($catKey) }}</span>
                                            </a>
                                            @if ($catKey === 'audit')
                                                <span class="shrink-0 rounded bg-slate-100 px-1.5 py-0.5 text-[11px] font-semibold text-slate-600">{{ count($catReports) }}</span>
                                            @else
                                                <button type="button"
                                                        @click.stop="activeCat = (activeCat === '{{ $catKey }}' ? '' : '{{ $catKey }}')"
                                                        class="flex shrink-0 min-h-[32px] min-w-[36px] items-center justify-center gap-0.5 rounded-md px-1.5 py-1 text-[11px] text-slate-500 hover:bg-slate-200/60"
                                                        title="{{ $catLabels[$catKey] ?? ucfirst($catKey) }}"
                                                        :aria-expanded="activeCat === '{{ $catKey }}'">
                                                    <span class="rounded bg-slate-100 px-1.5 font-semibold text-slate-600">{{ count($catReports) }}</span>
                                                    <svg class="h-3 w-3 transition-transform duration-150" :class="activeCat === '{{ $catKey }}' ? 'rotate-180' : ''" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                                                    </svg>
                                                </button>
                                            @endif
                                        </div>

                                        @if ($catKey !== 'audit')
                                            <div x-show="activeCat === '{{ $catKey }}'"
                                                 x-transition:enter="transition ease-out duration-150"
                                                 x-transition:enter-start="opacity-0 -translate-y-1"
                                                 x-transition:enter-end="opacity-100 translate-y-0"
                                                 x-transition:leave="transition ease-in duration-100"
                                                 x-transition:leave-start="opacity-100 translate-y-0"
                                                 x-transition:leave-end="opacity-0 -translate-y-1"
                                                 x-cloak
                                                 class="ml-2.5 mt-0.5 space-y-0.5 border-l border-slate-100 pl-2">
                                                @foreach ($catReports as $rep)
                                                    @php $isRepActive = $activeReportType === $rep->key(); @endphp
                                                    <a href="{{ route('reports.run', ['type' => $rep->key()]) }}"
                                                       @click="if (window.innerWidth < 768) sidebarOpen = false"
                                                       @class([
                                                           'block truncate rounded px-2.5 py-1.5 md:py-1 text-xs leading-5 transition',
                                                           'bg-teal-50 font-semibold text-teal-800' => $isRepActive,
                                                           'text-slate-500 hover:bg-slate-50 hover:text-slate-900' => ! $isRepActive,
                                                       ])>
                                                        {{ $rep->name() }}
                                                    </a>
                                                @endforeach
                                            </div>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        @else
                            @foreach ($group['items'] as $item)
                                @if ($item['route'] === 'shifts.close' && ! $currentShift)
                                    @continue
                                @endif
                                <a href="{{ route($item['route']) }}"
                                   @click="if (window.innerWidth < 768) sidebarOpen = false"
                                   @class([
                                       'group flex items-center justify-between rounded-md px-2.5 py-2 md:py-1.5 transition text-[13px] leading-5',
                                       'bg-teal-50 font-semibold text-teal-800 border-l-2 border-teal-600' => request()->routeIs($item['route'].'*'),
                                       'text-slate-600 hover:bg-slate-50 hover:text-slate-900 font-medium border-l-2 border-transparent' => ! request()->routeIs($item['route'].'*'),
                                   ])>
                                    <span class="flex items-center gap-2 truncate">
                                        <span @class([
                                            'h-1.5 w-1.5 rounded-full shrink-0 transition-colors',
                                            'bg-teal-600' => request()->routeIs($item['route'].'*'),
                                            'bg-slate-300 group-hover:bg-slate-400' => ! request()->routeIs($item['route'].'*'),
                                        ])></span>
                                        <span class="truncate">{{ __($item['label']) }}</span>
                                    </span>

                                    @if (!empty($item['badge']) && $item['badge'] === 'approvals' && $pendingApprovals > 0)
                                        <span class="ml-1.5 inline-flex items-center justify-center rounded-full bg-amber-500 px-1.5 py-0.5 text-[11px] font-bold text-white leading-none">
                                            {{ $pendingApprovals > 99 ? '99+' : $pendingApprovals }}
                                        </span>
                                    @elseif ($item['route'] === 'pos.sale')
                                        @if ($currentShift)
                                            <span class="ml-1.5 shrink-0 rounded-full bg-emerald-50 px-2 py-0.5 text-[11px] font-semibold text-emerald-700">Live</span>
                                        @else
                                            <span class="ml-1.5 shrink-0 rounded-full bg-amber-50 px-2 py-0.5 text-[11px] font-semibold text-amber-700" title="{{ __('shifts.no_open_shift_error') }}">Shift</span>
                                        @endif
                                    @elseif ($item['route'] === 'shifts.open' && $currentShift)
                                        <span class="ml-1.5 max-w-[5.5rem] truncate rounded-full bg-emerald-50 px-2 py-0.5 text-[11px] font-semibold text-emerald-700" title="{{ $currentShift->till?->name }}">{{ $currentShift->till?->name ?? __('shifts.status_open') }}</span>
                                    @elseif ($item['route'] === 'tills.index' && $activeTillsCount > 0)
                                        <span class="ml-1.5 shrink-0 rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $availableTillsCount > 0 ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700' }}">
                                            {{ $availableTillsCount }}/{{ $activeTillsCount }}
                                        </span>
                                    @elseif ($item['route'] === 'shifts.variances' && \Illuminate\Support\Facades\Schema::hasTable('staff_shift_variances'))
                                        @php
                                            $openVarBadge = \App\Models\StaffShiftVariance::outstanding()
                                                ->when(! $authUser->hasAnyRole(['owner', 'pharmacy_manager']), fn ($q) => $q->where('user_id', $authUser->id))
                                                ->count();
                                        @endphp
                                        @if ($openVarBadge > 0)
                                            <span class="ml-1.5 shrink-0 rounded-full bg-rose-100 px-2 py-0.5 text-[11px] font-bold text-rose-800">
                                                {{ $openVarBadge }}
                                            </span>
                                        @endif
                                    @endif
                                </a>
                            @endforeach
                        @endif
                    </div>
                </div>
            @endforeach
        </nav>

        {{-- Sidebar footer: User info + Mobile quick account/logout actions --}}
        @if ($authUser)
        <div class="shrink-0 border-t border-slate-100 p-2.5 space-y-2">
            <div class="flex items-center gap-2.5 rounded-md px-2 py-1" :class="sidebarCollapsed && !sidebarOpen ? 'justify-center' : ''">
                <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-teal-600 text-xs font-semibold text-white shadow-xs" title="{{ $authUser->name }}">{{ $initials }}</div>
                <div x-show="!sidebarCollapsed || sidebarOpen" class="min-w-0 flex-1">
                    <div class="truncate text-sm font-semibold text-slate-900">{{ $authUser->name }}</div>
                    <div class="truncate text-xs text-slate-500">{{ $actingRole?->label() ?? __('roles.none') }}</div>
                </div>
            </div>
            <div x-show="!sidebarCollapsed || sidebarOpen" class="space-y-1.5 md:hidden">
                @if (count($authUser->roleEnums()) > 1)
                    <a href="{{ route('acting-role') }}"
                       @click="sidebarOpen = false"
                       class="flex w-full items-center justify-center gap-1.5 rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-100 transition">
                        <svg class="h-3.5 w-3.5 text-slate-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/></svg>
                        <span class="truncate">{{ __('auth.switch_role') }}</span>
                    </a>
                @endif
                <div class="grid grid-cols-2 gap-1.5">
                    <a href="{{ route('security') }}"
                       @click="sidebarOpen = false"
                       class="inline-flex items-center justify-center gap-1.5 rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-100 transition">
                        <svg class="h-3.5 w-3.5 text-slate-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                        <span class="truncate">{{ __('nav.security') }}</span>
                    </a>
                    <form method="POST" action="{{ route('logout') }}" class="w-full">
                        @csrf
                        <button type="submit"
                                class="inline-flex w-full items-center justify-center gap-1.5 rounded-lg border border-rose-200 bg-rose-50 px-2.5 py-2 text-xs font-semibold text-rose-700 hover:bg-rose-100 transition">
                            <svg class="h-3.5 w-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                            <span class="truncate">{{ __('auth.logout') }}</span>
                        </button>
                    </form>
                </div>
            </div>
        </div>
        @endif
    </aside>

    {{-- ========== MAIN COLUMN ========== --}}
    <div class="flex min-w-0 flex-1 flex-col overflow-hidden">

        {{-- ---- HEADER ---- --}}
        <header class="sticky top-0 z-30 flex h-16 shrink-0 items-center justify-between gap-2 border-b border-slate-200/90 bg-white/95 backdrop-blur-sm px-2.5 sm:px-6">

            {{-- Left: hamburger + desktop sidebar toggle + brand + global search --}}
            <div class="flex min-w-0 flex-1 items-center gap-1.5 sm:gap-3">
                <button type="button"
                        @click.stop="sidebarOpen = !sidebarOpen"
                        class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-lg text-slate-600 hover:bg-slate-100 md:hidden"
                        aria-label="Menu"
                        :aria-expanded="sidebarOpen">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                    </svg>
                </button>
                <button type="button"
                        @click="toggleSidebar()"
                        class="hidden md:inline-flex rounded-lg p-2 text-slate-500 hover:bg-slate-100 hover:text-slate-800 transition"
                        aria-label="Toggle Sidebar">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                    </svg>
                </button>
                <a href="{{ auth()->user()?->isSystemAdmin() ? route('users.index') : route('dashboard') }}" class="flex items-center gap-2 min-w-0">
                    @if ($brandLogoUrl)
                        <img src="{{ $brandLogoUrl }}" alt="{{ $brandName }}" class="h-8 w-8 shrink-0 rounded-lg border border-slate-200 bg-white object-contain p-0.5 shadow-xs">
                    @else
                        <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-gradient-to-br from-teal-500 to-teal-700 text-white font-bold text-xs shadow-xs lg:hidden">Rx</div>
                    @endif
                    <span class="hidden min-[360px]:inline truncate text-xs sm:text-sm font-semibold text-slate-900 max-w-[95px] sm:max-w-[220px] lg:max-w-none">
                        {{ $brandName }}
                    </span>
                </a>
                {{-- Global Search Bar trigger --}}
                @if ($authUser)
                    <div class="shrink-0">
                        <livewire:global-search />
                    </div>
                @endif
            </div>

            {{-- Right: actions --}}
            @if ($authUser)
            <div class="flex shrink-0 items-center gap-1 sm:gap-2">
                @if ($currentShift)
                    <a href="{{ route('shifts.close') }}"
                       class="hidden md:inline-flex items-center gap-1.5 rounded-full bg-emerald-50 border border-emerald-200 px-3 py-1 text-xs font-medium text-emerald-800 hover:bg-emerald-100 transition shadow-sm"
                       title="{{ __('shifts.shift_open') }}: {{ $currentShift->till->name }} - {{ __('shifts.close_shift_button') }}">
                        <span class="h-2 w-2 rounded-full bg-emerald-500 animate-pulse"></span>
                        <span class="font-semibold">{{ $currentShift->till->name }}</span>
                        <span class="text-emerald-600 font-mono">({{ number_format($currentShift->opening_float / 100, 2) }} ETB)</span>
                        <span class="underline text-emerald-900 font-semibold ml-0.5">{{ __('shifts.close_shift_button') }}</span>
                    </a>
                @elseif ($authUser->hasPermission('shifts.open'))
                    <a href="{{ route('shifts.open') }}"
                       class="hidden md:inline-flex items-center gap-1.5 rounded-full bg-amber-50 border border-amber-200 px-3 py-1 text-xs font-medium text-amber-800 hover:bg-amber-100 transition shadow-sm"
                       title="{{ __('shifts.no_open_shift') }}">
                        <span class="h-2 w-2 rounded-full bg-amber-400"></span>
                        <span>{{ __('shifts.no_open_shift') }}</span>
                        <span class="underline text-amber-900 font-semibold ml-0.5">{{ __('shifts.open_shift') }}</span>
                    </a>
                @endif

                <x-language-switcher />

                {{-- Night Mode Toggle --}}
                <button type="button"
                        x-data="{ dark: document.documentElement.classList.contains('dark') }"
                        @click="dark = !dark; document.documentElement.classList.toggle('dark', dark); localStorage.setItem('darkMode', dark)"
                        class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-900 dark:text-slate-300 dark:hover:bg-slate-800 transition"
                        aria-label="Toggle Night Mode">
                    <svg x-show="!dark" class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"/></svg>
                    <svg x-show="dark" x-cloak class="h-5 w-5 text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
                </button>

                {{-- Notification Bell --}}
                <a href="{{ route('notifications') }}"
                   class="relative inline-flex h-9 w-9 items-center justify-center rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-900 transition"
                   aria-label="{{ __('nav.notifications') }}">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                    </svg>
                    @if ($unread > 0)
                        <span class="absolute top-1 right-1 flex h-4 w-4 items-center justify-center rounded-full bg-rose-500 text-[10px] font-bold text-white leading-none">{{ $unread > 9 ? '9+' : $unread }}</span>
                    @endif
                </a>

                {{-- User Profile & Logout Menu --}}
                <div class="relative" @click.stop>
                    <button type="button"
                            @click="userMenuOpen = !userMenuOpen"
                            :aria-expanded="userMenuOpen"
                            aria-haspopup="true"
                            aria-label="{{ $authUser->name }}"
                            class="flex items-center gap-1.5 sm:gap-2 rounded-lg px-1.5 sm:px-2 py-1.5 hover:bg-slate-100 transition text-left">
                        <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-teal-600 text-xs sm:text-sm font-semibold text-white shadow-sm ring-2 ring-teal-500/20">{{ $initials }}</div>
                        <div class="hidden sm:block max-w-[130px]">
                            <div class="truncate text-sm font-semibold text-slate-900 leading-tight">{{ $authUser->name }}</div>
                            <div class="truncate text-xs text-slate-500 leading-tight">{{ $actingRole?->label() ?? __('roles.none') }}</div>
                        </div>
                        <svg class="h-3.5 w-3.5 sm:h-4 sm:w-4 text-slate-400 shrink-0 transition-transform duration-150" :class="userMenuOpen ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </button>

                    {{-- Responsive Dropdown (never clipped on narrow mobile viewports) --}}
                    <div x-show="userMenuOpen" x-cloak
                         x-transition:enter="transition ease-out duration-100"
                         x-transition:enter-start="opacity-0 scale-95"
                         x-transition:enter-end="opacity-100 scale-100"
                         x-transition:leave="transition ease-in duration-75"
                         x-transition:leave-start="opacity-100 scale-100"
                         x-transition:leave-end="opacity-0 scale-95"
                         class="fixed inset-x-3 top-16 z-50 sm:absolute sm:inset-x-auto sm:right-0 sm:top-full sm:mt-1.5 sm:w-64 origin-top-right rounded-2xl border border-slate-200 bg-white py-2 shadow-2xl ring-1 ring-slate-900/5 dark:border-slate-700 dark:bg-slate-800">

                        {{-- Profile Summary --}}
                        <div class="flex items-center gap-3 border-b border-slate-100 px-4 py-2.5 dark:border-slate-700">
                            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-teal-600 text-sm font-bold text-white shadow-xs">{{ $initials }}</div>
                            <div class="min-w-0 flex-1">
                                <div class="truncate text-sm font-semibold text-slate-900 dark:text-slate-100">{{ $authUser->name }}</div>
                                <div class="truncate text-xs text-slate-500 dark:text-slate-400">{{ $authUser->username }}</div>
                                <span class="mt-1 inline-flex items-center rounded-full bg-teal-50 px-2 py-0.5 text-[11px] font-semibold text-teal-700 dark:bg-teal-900/40 dark:text-teal-300">
                                    {{ $actingRole?->label() ?? __('roles.none') }}
                                </span>
                            </div>
                        </div>

                        {{-- Mobile Shift Quick Status --}}
                        @if ($currentShift)
                            <a href="{{ route('shifts.close') }}" @click="userMenuOpen = false" class="flex md:hidden items-center justify-between gap-2 border-b border-slate-100 px-4 py-2.5 text-xs font-medium text-emerald-800 bg-emerald-50/70 hover:bg-emerald-100/80 transition dark:border-slate-700 dark:bg-emerald-950/30 dark:text-emerald-300">
                                <span class="flex items-center gap-2 min-w-0">
                                    <span class="h-2 w-2 rounded-full bg-emerald-500 animate-pulse shrink-0"></span>
                                    <span class="truncate font-semibold">{{ $currentShift->till->name }}</span>
                                </span>
                                <span class="shrink-0 underline font-semibold">{{ __('shifts.close_shift_button') }}</span>
                            </a>
                        @elseif ($authUser->hasPermission('shifts.open'))
                            <a href="{{ route('shifts.open') }}" @click="userMenuOpen = false" class="flex md:hidden items-center justify-between gap-2 border-b border-slate-100 px-4 py-2.5 text-xs font-medium text-amber-800 bg-amber-50/70 hover:bg-amber-100/80 transition dark:border-slate-700 dark:bg-amber-950/30 dark:text-amber-300">
                                <span class="flex items-center gap-2 min-w-0">
                                    <span class="h-2 w-2 rounded-full bg-amber-500 shrink-0"></span>
                                    <span class="truncate">{{ __('shifts.no_open_shift') }}</span>
                                </span>
                                <span class="shrink-0 underline font-semibold">{{ __('shifts.open_shift') }}</span>
                            </a>
                        @endif

                        <div class="py-1">
                            @if (count($authUser->roleEnums()) > 1)
                            <a href="{{ route('acting-role') }}" @click="userMenuOpen = false" class="flex items-center gap-2.5 px-4 py-2.5 text-sm text-slate-700 hover:bg-slate-50 transition dark:text-slate-200 dark:hover:bg-slate-700/60">
                                <svg class="h-4 w-4 text-slate-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/></svg>
                                {{ __('auth.switch_role') }}
                            </a>
                            @endif

                            <a href="{{ route('security') }}" @click="userMenuOpen = false" class="flex items-center gap-2.5 px-4 py-2.5 text-sm text-slate-700 hover:bg-slate-50 transition dark:text-slate-200 dark:hover:bg-slate-700/60">
                                <svg class="h-4 w-4 text-slate-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                                {{ __('nav.security') }}
                            </a>

                            <a href="{{ route('notifications') }}" @click="userMenuOpen = false" class="flex items-center justify-between gap-2.5 px-4 py-2.5 text-sm text-slate-700 hover:bg-slate-50 transition dark:text-slate-200 dark:hover:bg-slate-700/60">
                                <span class="flex items-center gap-2.5">
                                    <svg class="h-4 w-4 text-slate-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
                                    {{ __('nav.notifications') }}
                                </span>
                                @if ($unread > 0)
                                    <span class="rounded-full bg-rose-500 px-2 py-0.5 text-[11px] font-bold text-white leading-none">{{ $unread > 99 ? '99+' : $unread }}</span>
                                @endif
                            </a>

                            @if ($authUser->hasPermission('settings.view'))
                            <a href="{{ route('settings.index') }}" @click="userMenuOpen = false" class="flex items-center gap-2.5 px-4 py-2.5 text-sm text-slate-700 hover:bg-slate-50 transition dark:text-slate-200 dark:hover:bg-slate-700/60">
                                <svg class="h-4 w-4 text-slate-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                {{ __('nav.settings') }}
                            </a>
                            @endif
                        </div>

                        <div class="border-t border-slate-100 mt-1 pt-1 dark:border-slate-700">
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="flex w-full items-center gap-2.5 px-4 py-2.5 text-sm font-semibold text-rose-600 hover:bg-rose-50 transition dark:text-rose-400 dark:hover:bg-rose-950/40">
                                    <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                                    {{ __('auth.logout') }}
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
            @endif
        </header>

        {{-- ---- PAGE CONTENT ---- --}}
        <main class="flex-1 overflow-x-hidden overflow-y-auto">
            <div class="mx-auto w-full max-w-7xl px-3.5 py-4 sm:px-6 sm:py-6 lg:px-8">
                @if (session('status'))
                    <div class="mb-5 flex items-start gap-3 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-800" role="status">
                        <svg class="mt-0.5 h-4 w-4 shrink-0 text-emerald-500" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.857-9.809a.75.75 0 00-1.214-.882l-3.483 4.79-1.88-1.88a.75.75 0 10-1.06 1.061l2.5 2.5a.75.75 0 001.137-.089l4-5.5z" clip-rule="evenodd"/></svg>
                        {{ session('status') }}
                    </div>
                @endif
                @if (session('error'))
                    <div class="mb-5 flex items-start gap-3 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800" role="alert">
                        <svg class="mt-0.5 h-4 w-4 shrink-0 text-red-500" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.28 7.22a.75.75 0 00-1.06 1.06L8.94 10l-1.72 1.72a.75.75 0 101.06 1.06L10 11.06l1.72 1.72a.75.75 0 101.06-1.06L11.06 10l1.72-1.72a.75.75 0 00-1.06-1.06L10 8.94 8.28 7.22z" clip-rule="evenodd"/></svg>
                        {{ session('error') }}
                    </div>
                @endif
                {{ $slot ?? '' }}
                @yield('content')
            </div>
        </main>
    </div>
</div>

<livewire:shared.confirm-with-password />

{{-- Idle warning --}}
<div x-show="warning" x-cloak
     class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4 backdrop-blur-sm"
     role="alertdialog" aria-modal="true">
    <div class="w-full max-w-sm rounded-2xl bg-white p-6 shadow-2xl ring-1 ring-slate-200">
        <div class="flex items-center gap-3">
            <div class="flex h-10 w-10 items-center justify-center rounded-full bg-amber-100">
                <svg class="h-5 w-5 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
            </div>
            <h2 class="text-base font-semibold text-slate-900">{{ __('auth.idle_warning_title') }}</h2>
        </div>
        <p class="mt-3 text-sm text-slate-600">{{ __('auth.idle_warning_body') }} <span class="font-semibold text-slate-900" x-text="remaining"></span>s</p>
        <div class="mt-5 flex justify-end">
            <button type="button" @click="stay()" class="rounded-lg bg-teal-600 px-5 py-2 text-sm font-semibold text-white hover:bg-teal-700 transition shadow-sm">
                {{ __('auth.stay_signed_in') }}
            </button>
        </div>
    </div>
</div>
<style>[x-cloak]{display:none!important}</style>
<script>
    function idleGuard(limit, warnBefore) {
        return {
            warning: false, remaining: 0, last: Date.now(), timer: null,
            start() { this.timer = setInterval(() => this.tick(), 1000); },
            touch() { if (!this.warning) this.last = Date.now(); },
            tick() {
                const idle = Math.floor((Date.now() - this.last) / 1000);
                this.remaining = Math.max(0, limit - idle);
                this.warning = this.remaining <= warnBefore;
                if (this.remaining <= 0) { clearInterval(this.timer); window.location.href = '{{ route('login') }}'; }
            },
            stay() {
                fetch('{{ route('keep-alive') }}', { method: 'POST', headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content } })
                    .then(() => { this.last = Date.now(); this.warning = false; });
            },
        };
    }
</script>
@livewireScripts
</body>
</html>
