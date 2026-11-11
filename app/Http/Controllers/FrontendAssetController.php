<?php

namespace App\Http\Controllers;

use App\Services\FrontendAssetService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * Serves the dashboard, plugin and theme ES modules straight from resources/ (no build step).
 * Versioned URLs (?v=content-hash, from the import map) are cached immutably; others revalidate via ETag.
 */
class FrontendAssetController extends Controller
{
    public function __invoke(Request $request, string $path, FrontendAssetService $assets): Response
    {
        $file = $assets->resolveModule($path);
        abort_if($file === null, 404);

        $response = new BinaryFileResponse($file, 200, ['Content-Type' => 'text/javascript; charset=utf-8'], true, null, true, true);
        $response->headers->set('X-Content-Type-Options', 'nosniff');

        if ($request->query->has('v')) {
            $response->setPublic()->setMaxAge(31536000)->setImmutable();
        } else {
            $response->setPublic()->headers->addCacheControlDirective('no-cache');
        }

        $response->isNotModified($request);

        return $response;
    }
}
