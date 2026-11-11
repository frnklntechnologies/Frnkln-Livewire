<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;

class CronjobController extends Controller
{
    /**
     * Display the cronjob settings page.
     */
    public function index(): View
    {
        Gate::authorize('cronjob.manage');

        return view('dashboard::pages.platform.cronjob', [
            'cronCommand' => '* * * * * '.PHP_BINARY.' '.base_path('artisan').' schedule:run >> /dev/null 2>&1',
            'isCronRunning' => Cache::has('cronjob_heartbeat'),
        ]);
    }
}
