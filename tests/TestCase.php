<?php

namespace Tests;

use App\Models\Setting;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Setting memoizes values in static properties; drop them so no test sees another test's settings.
        Setting::clearRuntimeCache();
    }
}
