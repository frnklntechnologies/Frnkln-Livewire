<?php

namespace App\Support;

use App\Models\Setting;

/**
 * Public self-registration to the admin panel. Closed by default: anyone who registers becomes an
 * authenticated panel user (and receives the default role), so it must be opened explicitly in
 * Settings > General.
 */
class Registration
{
    public const SETTING_KEY = 'general.allow_registration';

    public static function isOpen(): bool
    {
        return filter_var(Setting::getValue(self::SETTING_KEY, false), FILTER_VALIDATE_BOOLEAN);
    }
}
