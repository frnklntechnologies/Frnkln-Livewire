<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\ViewErrorBag;
use Symfony\Component\HttpFoundation\Response;

/**
 * Lets classic "post, then redirect back with a flash message" forms be submitted in the background.
 *
 * When a form is sent by the dashboard's ajax-form script (header `X-Ajax-Form`), the controller's
 * redirect is turned into JSON: the flash message (shown by the script as a toast), the redirect target
 * and any errors put in the session with `withErrors()`. The flash data is removed from the session so
 * the message does not show up again on the next page load. The script sends the same headers as a normal
 * browser form, so controllers keep their redirect branch and validation errors arrive here through the
 * session (turned into a 422 with the field errors).
 */
class AjaxFormResponse
{
    public const HEADER = 'X-Ajax-Form';

    /**
     * Flash keys turned into toasts, mapped to the toast type.
     *
     * @var array<string, string>
     */
    private const MESSAGE_TYPES = [
        'success' => 'success',
        'error' => 'danger',
        'warning' => 'warning',
        'info' => 'info',
        'status' => 'info',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (! $request->hasHeader(self::HEADER) || ! $response instanceof RedirectResponse || ! $request->hasSession()) {
            return $response;
        }

        $session = $request->session();
        $errors = $session->get('errors');

        if ($errors instanceof ViewErrorBag && $errors->any()) {
            $session->forget(['errors', '_old_input']);

            return new JsonResponse([
                'message' => $errors->first(),
                'errors' => $errors->getBag('default')->toArray(),
            ], 422);
        }

        // Extra flash data (a generated key to display, a forced reload...) is only rendered by a real page
        // load: keep the session as it is and let the script navigate to the redirect target.
        $extraFlash = array_diff((array) $session->get('_flash.new', []), array_keys(self::MESSAGE_TYPES), ['errors', '_old_input']);
        if ($extraFlash !== []) {
            return new JsonResponse(['redirect' => $response->getTargetUrl(), 'reload' => true]);
        }

        $message = null;
        $type = 'success';
        foreach (self::MESSAGE_TYPES as $key => $toastType) {
            if (! $session->has($key)) {
                continue;
            }

            if ($message === null) {
                $message = (string) $session->get($key);
                $type = $toastType;
            }
            $session->forget($key);
        }

        return new JsonResponse([
            'message' => $message,
            'type' => $type,
            'redirect' => $response->getTargetUrl(),
        ]);
    }
}
