<?php

namespace App\Actions\Settings;

use App\Services\AuditLogger;
use App\Models\User;
use App\Services\SettingsRepository;
use App\Support\SettingsCatalogue;
use App\Support\SettingValidator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/**
 * Owner saves a setting directly (no approval workflow).
 *
 * @uc UC-38 @fr FR-9.4,FR-9.7 @ac AC-31
 */
class SaveSettingDirectly
{
    public function __construct(private SettingsRepository $settings) {}

    /** @throws ValidationException */
    public function execute(User $owner, string $key, mixed $raw): void
    {
        Gate::forUser($owner)->authorize('settings.edit');

        $def = SettingsCatalogue::find($key) ?? throw ValidationException::withMessages(['key' => __('settings.error.unknown')]);
        $new = SettingValidator::normalise($key, $raw);
        $old = $this->settings->get($key);

        $this->settings->put($key, $new, $owner->id);

        if ($key === 'profile.logo' && is_string($old) && $old !== '' && $old !== $new && str_starts_with($old, 'settings/')) {
            Storage::disk('local')->delete($old);
        }

        AuditLogger::record(
            'settings.value.updated',
            null,
            [$key => $old],
            [$key => $new],
            ['key' => $key, 'group' => $def['group']],
            $owner,
        );
    }
}
