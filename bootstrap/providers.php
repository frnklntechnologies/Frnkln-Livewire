<?php

use App\Providers\AppServiceProvider;
use App\Providers\FortifyServiceProvider;
use Frnkln\Plugins\PluginServiceProvider;
use Frnkln\Providers\FrnklnServiceProvider;
use Frnkln\Shortcode\ShortcodeServiceProvider;
use Frnkln\Themes\ThemeServiceProvider;

return [
    ThemeServiceProvider::class,
    PluginServiceProvider::class,
    AppServiceProvider::class,
    FortifyServiceProvider::class,
    FrnklnServiceProvider::class,
    ShortcodeServiceProvider::class,
];
