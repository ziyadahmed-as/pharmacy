<?php

use App\Services\SettingsRepository;
use Carbon\CarbonInterface;

if (! function_exists('setting')) {
    /** Typed, cached setting lookup: setting('security.max_failed_logins'). */
    function setting(string $key, mixed $default = null): mixed
    {
        return app(SettingsRepository::class)->get($key, $default);
    }
}

if (! function_exists('local_time')) {
    /** Times are stored in UTC and displayed in Africa/Addis_Ababa (AGENTS.md section 4). */
    function local_time(?CarbonInterface $time, string $format = 'Y-m-d H:i'): string
    {
        return $time ? $time->copy()->timezone(config('pms.timezone', 'Africa/Addis_Ababa'))->format($format) : '—';
    }
}

if (! function_exists('business_date')) {
    /**
     * Business date in config('pms.timezone') = Africa/Addis_Ababa (Y-m-d).
     */
    function business_date(?CarbonInterface $at = null): string
    {
        $timezone = config('pms.timezone', 'Africa/Addis_Ababa');
        $time = $at ? $at->copy()->timezone($timezone) : now()->timezone($timezone);

        return $time->format('Y-m-d');
    }
}


if (! function_exists('pharmacy_name')) {
    /**
     * Configured official pharmacy display name, falling back to app default.
     */
    function pharmacy_name(): string
    {
        $name = trim((string) setting('profile.name', ''));

        return $name !== '' ? $name : (string) __('common.app_name');
    }
}

if (! function_exists('pharmacy_short_name')) {
    /**
     * Compact pharmacy label for narrow UI chrome (sidebar/mobile header).
     */
    function pharmacy_short_name(): string
    {
        $name = trim((string) setting('profile.name', ''));

        return $name !== '' ? $name : (string) __('common.app_short');
    }
}

if (! function_exists('pharmacy_logo_disk_and_path')) {
    /**
     * Resolve `[disk, relativePath]` for the currently configured pharmacy logo, or null if unavailable.
     *
     * @return array{0: string, 1: string}|null
     */
    function pharmacy_logo_disk_and_path(): ?array
    {
        $path = ltrim(trim((string) setting('profile.logo', '')), '/');

        if ($path === '' || str_contains($path, '..')) {
            return null;
        }

        foreach (['local', 'public'] as $diskName) {
            try {
                $disk = \Illuminate\Support\Facades\Storage::disk($diskName);
                if ($disk->exists($path)) {
                    return [$diskName, $path];
                }
            } catch (\Throwable) {
                // Ignore unconfigured disk errors.
            }
        }

        return null;
    }
}

if (! function_exists('pharmacy_logo_url')) {
    /**
     * Cache-busted URL for the configured pharmacy logo, or null if none exists.
     */
    function pharmacy_logo_url(): ?string
    {
        $resolved = pharmacy_logo_disk_and_path();
        if ($resolved === null) {
            return null;
        }

        return route('branding.logo', ['v' => substr(md5($resolved[0].':'.$resolved[1]), 0, 10)]);
    }
}

if (! function_exists('pharmacy_logo_data_uri')) {
    /**
     * Base64 data URI for standalone/print receipts so printing never fails on offline/auth subrequests.
     */
    function pharmacy_logo_data_uri(): ?string
    {
        $resolved = pharmacy_logo_disk_and_path();
        if ($resolved === null) {
            return null;
        }

        [$diskName, $path] = $resolved;
        $disk = \Illuminate\Support\Facades\Storage::disk($diskName);
        $mime = $disk->mimeType($path) ?: 'image/png';

        if (! in_array($mime, ['image/png', 'image/jpeg', 'image/webp', 'image/gif'], true)) {
            return null;
        }

        $bytes = $disk->get($path);
        if (! is_string($bytes) || $bytes === '') {
            return null;
        }

        return 'data:'.$mime.';base64,'.base64_encode($bytes);
    }
}

if (! function_exists('pharmacy_logo_absolute_path')) {
    /**
     * Local filesystem path for embedding the pharmacy logo into generated PDFs.
     */
    function pharmacy_logo_absolute_path(): ?string
    {
        $resolved = pharmacy_logo_disk_and_path();
        if ($resolved === null) {
            return null;
        }

        [$diskName, $path] = $resolved;
        $fullPath = \Illuminate\Support\Facades\Storage::disk($diskName)->path($path);

        return is_file($fullPath) ? $fullPath : null;
    }
}
