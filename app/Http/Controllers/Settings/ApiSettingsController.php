<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Models\ApiKey;
use App\Models\Setting;
use App\Services\SettingsService;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ApiSettingsController extends Controller
{
    public function __construct(
        protected SettingsService $settings
    ) {}

    public function edit(): View
    {
        Gate::authorize('settings.api_key');

        $apiKeys = ApiKey::with('creator:id,name,email')
            ->orderBy('created_at', 'desc')
            ->get()
            ->map(function (ApiKey $key) {
                return [
                    'id' => $key->id,
                    'name' => $key->name,
                    'key_prefix' => $key->key_prefix,
                    'scopes' => $key->scopes ?? ['*'],
                    'allowed_ips' => $key->allowed_ips ?? [],
                    'rate_limit' => $key->rate_limit,
                    'is_active' => (bool) $key->is_active,
                    'is_expired' => $key->isExpired(),
                    'last_used_at' => $key->last_used_at?->toIso8601String(),
                    'last_used_ip' => $key->last_used_ip,
                    'expires_at' => $key->expires_at?->toIso8601String(),
                    'created_at' => $key->created_at?->toIso8601String(),
                    'created_by' => $key->creator?->name,
                ];
            });

        $availableScopes = [
            [
                'id' => '*',
                'name' => __('settings.all_scopes'),
                'description' => __('settings.scope_all_desc'),
            ],
            [
                'id' => 'pages:read',
                'name' => __('settings.scope_pages_read'),
                'description' => __('settings.scope_pages_read_desc'),
            ],
            [
                'id' => 'pages:write',
                'name' => __('settings.scope_pages_write'),
                'description' => __('settings.scope_pages_write_desc'),
            ],
            [
                'id' => 'posts:read',
                'name' => __('settings.scope_posts_read'),
                'description' => __('settings.scope_posts_read_desc'),
            ],
            [
                'id' => 'media:read',
                'name' => __('settings.scope_media_read'),
                'description' => __('settings.scope_media_read_desc'),
            ],
        ];

        return view('dashboard::pages.settings.api', [
            'enabled' => filter_var($this->settings->get('api_enabled', false), FILTER_VALIDATE_BOOLEAN),
            'defaultRateLimit' => (int) $this->settings->get('api_default_rate_limit', 60),
            'apiKeys' => $apiKeys,
            'availableScopes' => $availableScopes,
            'appUrl' => config('app.url'),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        Gate::authorize('settings.api_key');

        $validated = $request->validate([
            'enabled' => 'required|boolean',
            'default_rate_limit' => 'required|integer|in:30,60,120,300,1000',
        ]);

        Setting::setValue('api_enabled', $validated['enabled'] ? 1 : 0);
        Setting::setValue('api_default_rate_limit', $validated['default_rate_limit']);

        return back()->with('success', __('settings.flash_api_updated'));
    }

    public function storeKey(Request $request): RedirectResponse
    {
        Gate::authorize('settings.api_key');

        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'expiration' => 'required|string|in:never,30_days,60_days,90_days,1_year',
            'scopes' => 'nullable|array',
            'scopes.*' => 'string|in:*,pages:read,pages:write,posts:read,media:read',
            'allowed_ips' => 'nullable',
            'rate_limit' => 'nullable|integer|min:1|max:5000',
        ]);

        $expiresAt = match ($validated['expiration']) {
            '30_days' => Carbon::now()->addDays(30),
            '60_days' => Carbon::now()->addDays(60),
            '90_days' => Carbon::now()->addDays(90),
            '1_year' => Carbon::now()->addYear(),
            default => null,
        };

        // Parse optional IP whitelist (supports array of tags or comma-separated string)
        $allowedIps = null;
        if (! empty($validated['allowed_ips'])) {
            $rawIps = is_array($validated['allowed_ips'])
                ? $validated['allowed_ips']
                : explode(',', (string) $validated['allowed_ips']);

            $allowedIps = array_values(array_filter(array_map('trim', $rawIps)));
        }

        $tokenData = ApiKey::generateToken();
        $scopes = ! empty($validated['scopes']) ? $validated['scopes'] : ['*'];

        $key = ApiKey::create([
            'created_by' => $request->user()?->id,
            'name' => $validated['name'],
            'key_prefix' => $tokenData['prefix'],
            'key_hash' => $tokenData['hash'],
            'key_token' => $tokenData['plainTextToken'],
            'scopes' => $scopes,
            'allowed_ips' => $allowedIps,
            'rate_limit' => $validated['rate_limit'] ?? null,
            'is_active' => true,
            'expires_at' => $expiresAt,
        ]);

        return back()
            ->with('success', __('settings.flash_api_key_created'))
            ->with('new_api_key', [
                'id' => $key->id,
                'name' => $key->name,
                'token' => $tokenData['plainTextToken'],
            ]);
    }

    public function toggleKey(ApiKey $key): RedirectResponse
    {
        Gate::authorize('settings.api_key');

        $key->update(['is_active' => ! $key->is_active]);

        return back()->with('success', __('settings.flash_api_key_toggled'));
    }

    public function deleteKey(ApiKey $key): RedirectResponse
    {
        Gate::authorize('settings.api_key');

        $key->delete();

        return back()->with('success', __('settings.flash_api_key_deleted'));
    }

    public function generateKey(Request $request): RedirectResponse
    {
        $subRequest = new Request([
            'name' => 'Server API Key',
            'expiration' => 'never',
            'scopes' => ['*'],
        ]);
        $subRequest->setUserResolver(fn () => $request->user());

        return $this->storeKey($subRequest);
    }

    public function deleteLegacyKey(Request $request): RedirectResponse
    {
        Gate::authorize('settings.api_key');

        Setting::setValue('api_key', null);

        return back()->with('success', __('settings.flash_api_key_removed'));
    }
}
