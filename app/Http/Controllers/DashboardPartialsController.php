<?php

namespace App\Http\Controllers;

use App\Services\DashboardNavigationService;
use Frnkln\Support\Helpers;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Blade;

/**
 * Serves heavy, rarely used dashboard fragments (modals, pickers) on demand so they
 * are not embedded in the HTML of every page.
 */
class DashboardPartialsController extends Controller
{
    /** @var array<string, string> Partial name => Blade component markup. */
    public const PARTIALS = [
        'media-picker' => '<x-ui.media-picker-modal />',
    ];

    /**
     * Navigation items for the command palette, loaded the first time it is opened.
     */
    public function navigation(Request $request, DashboardNavigationService $navigation): JsonResponse
    {
        $items = $navigation->buildNavigation($request->user(), [], Helpers::adminPrefix())['allItems'];

        return response()->json($items)->header('Cache-Control', 'private, max-age=60');
    }

    public function show(string $partial): Response
    {
        abort_unless(array_key_exists($partial, self::PARTIALS), 404);

        return response(Blade::render(self::PARTIALS[$partial]))
            ->header('Content-Type', 'text/html; charset=UTF-8')
            ->header('Cache-Control', 'private, max-age=60');
    }
}
