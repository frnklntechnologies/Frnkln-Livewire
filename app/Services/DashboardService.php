<?php

namespace App\Services;

use App\Contracts\DashboardStatsProvider;
use App\Models\User;

class DashboardService
{
    /** Widths a card or internal card may take on the 12-column dashboard grid. */
    public const SIZES = ['12', '8', '6', '4'];

    /** @var DashboardStatsProvider[] */
    private array $providers = [];

    /**
     * Grid classes for an internal card of the given width inside a plugin's 12-column card grid.
     */
    public static function internalCardClass(string|int|null $size): string
    {
        return match ((string) $size) {
            '8' => 'col-span-12 lg:col-span-8',
            '6' => 'col-span-12 sm:col-span-6',
            '4' => 'col-span-12 sm:col-span-6 lg:col-span-4',
            default => 'col-span-12',
        };
    }

    public function register(DashboardStatsProvider $provider): void
    {
        $this->providers[] = $provider;
    }

    public function stats(?User $user = null): array
    {
        $result = [];
        foreach ($this->allowedProviders($user) as $provider) {
            $result = array_merge($result, $provider->stats());
        }

        return $result;
    }

    public function charts(int $year, ?User $user = null): array
    {
        $result = [];
        foreach ($this->allowedProviders($user) as $provider) {
            $result = array_merge($result, $provider->charts($year));
        }

        return $result;
    }

    public function recent(?User $user = null): array
    {
        $result = [];
        foreach ($this->allowedProviders($user) as $provider) {
            $result = array_merge($result, $provider->recent());
        }

        return $result;
    }

    public function availableYears(?User $user = null): array
    {
        $years = [];
        foreach ($this->allowedProviders($user) as $provider) {
            $years = array_unique(array_merge($years, $provider->availableYears()));
        }
        rsort($years);

        return $years ?: [(int) date('Y')];
    }

    /**
     * Return aggregated card definitions from all allowed providers,
     * sorted by the 'order' field.
     *
     * @return array<int, array<string, mixed>>
     */
    public function cards(?User $user = null): array
    {
        $all = [];
        foreach ($this->allowedProviders($user) as $provider) {
            foreach ($provider->cards() as $card) {
                $all[] = $card;
            }
        }

        usort($all, fn ($a, $b) => ($a['order'] ?? 10) <=> ($b['order'] ?? 10));

        return $all;
    }

    /**
     * Return merged plugin data payloads from all allowed providers.
     *
     * @return array<string, mixed>
     */
    public function pluginData(?User $user = null): array
    {
        $result = [];
        foreach ($this->allowedProviders($user) as $provider) {
            $result = array_merge($result, $provider->pluginData());
        }

        return $result;
    }

    /**
     * Return merged and ordered card layout for the user, applying saved preferences.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getLayout(?User $user = null): array
    {
        $availableCards = $this->cards($user);
        $keyed = collect($availableCards)->keyBy('id');

        if (! $user) {
            return $availableCards;
        }

        $saved = $user->dashboard_layout;

        if (! is_array($saved) || empty($saved)) {
            return collect($availableCards)->map(function ($card, $index) {
                $card['visible'] = $card['visible'] ?? true;
                $card['size'] = (string) ($card['size'] ?? '12');
                $card['order'] = $card['order'] ?? (($index + 1) * 10);
                if (isset($card['internal_cards']) && is_array($card['internal_cards'])) {
                    usort($card['internal_cards'], fn ($a, $b) => ($a['order'] ?? 10) <=> ($b['order'] ?? 10));
                }

                return $card;
            })->values()->all();
        }

        $result = [];
        $savedIds = [];

        foreach ($saved as $item) {
            $id = $item['id'] ?? null;
            if (! $id || ! $keyed->has($id)) {
                continue;
            }

            $card = $keyed->get($id);
            $card['visible'] = (bool) ($item['visible'] ?? true);
            $card['size'] = (string) ($item['size'] ?? '12');
            $card['order'] = (int) ($item['order'] ?? $card['order'] ?? 10);

            // Merge internal_cards if defined on provider
            if (isset($card['internal_cards']) && is_array($card['internal_cards'])) {
                $defaultInternals = collect($card['internal_cards'])->keyBy('id');
                $savedInternals = $item['internal_cards'] ?? [];

                if (is_array($savedInternals) && ! empty($savedInternals)) {
                    $mergedInternals = [];
                    $savedInternalIds = [];

                    foreach ($savedInternals as $sInternal) {
                        $sId = $sInternal['id'] ?? null;
                        if (! $sId || ! $defaultInternals->has($sId)) {
                            continue;
                        }
                        $baseInternal = $defaultInternals->get($sId);
                        $baseInternal['visible'] = isset($sInternal['visible']) ? (bool) $sInternal['visible'] : true;
                        $baseInternal['order'] = isset($sInternal['order']) ? (int) $sInternal['order'] : ($baseInternal['order'] ?? 10);
                        $baseInternal['size'] = $this->validSize($sInternal['size'] ?? null, $baseInternal['size'] ?? '12');
                        $mergedInternals[] = $baseInternal;
                        $savedInternalIds[] = $sId;
                    }

                    // Append any new internal cards that were not in saved layout
                    $missingInternals = $defaultInternals->except($savedInternalIds);
                    foreach ($missingInternals as $mInternal) {
                        $mInternal['visible'] = true;
                        $mInternal['order'] = $mInternal['order'] ?? 999;
                        $mergedInternals[] = $mInternal;
                    }

                    usort($mergedInternals, fn ($a, $b) => ($a['order'] ?? 10) <=> ($b['order'] ?? 10));
                    $card['internal_cards'] = $mergedInternals;
                } else {
                    usort($card['internal_cards'], fn ($a, $b) => ($a['order'] ?? 10) <=> ($b['order'] ?? 10));
                }
            }

            $result[] = $card;
            $savedIds[] = $id;
        }

        // Add any newly available cards that weren't present when layout was saved
        $missing = $keyed->except($savedIds);
        foreach ($missing as $card) {
            $card['visible'] = true;
            $card['size'] = (string) ($card['size'] ?? '12');
            $card['order'] = (int) ($card['order'] ?? 999);
            if (isset($card['internal_cards']) && is_array($card['internal_cards'])) {
                usort($card['internal_cards'], fn ($a, $b) => ($a['order'] ?? 10) <=> ($b['order'] ?? 10));
            }
            $result[] = $card;
        }

        usort($result, fn ($a, $b) => ($a['order'] ?? 10) <=> ($b['order'] ?? 10));

        return $result;
    }

    /**
     * Persist customized dashboard layout for a user.
     *
     * @param  array<int, array{id: string, visible?: bool, size?: string|int, order?: int, internal_cards?: array}>  $layout
     */
    public function saveLayout(User $user, array $layout): void
    {
        $clean = [];

        foreach ($layout as $index => $item) {
            if (empty($item['id']) || ! is_string($item['id'])) {
                continue;
            }

            $size = $this->validSize($item['size'] ?? null, '12');

            $cardData = [
                'id' => $item['id'],
                'visible' => isset($item['visible']) ? (bool) $item['visible'] : true,
                'size' => $size,
                'order' => isset($item['order']) ? (int) $item['order'] : ($index + 1) * 10,
            ];

            if (isset($item['internal_cards']) && is_array($item['internal_cards'])) {
                $cleanInternals = [];
                foreach ($item['internal_cards'] as $subIdx => $subItem) {
                    if (empty($subItem['id']) || ! is_string($subItem['id'])) {
                        continue;
                    }
                    $cleanInternals[] = [
                        'id' => $subItem['id'],
                        'visible' => isset($subItem['visible']) ? (bool) $subItem['visible'] : true,
                        'size' => $this->validSize($subItem['size'] ?? null, '12'),
                        'order' => isset($subItem['order']) ? (int) $subItem['order'] : ($subIdx + 1) * 10,
                    ];
                }
                $cardData['internal_cards'] = $cleanInternals;
            }

            $clean[] = $cardData;
        }

        // A UI preference: saved quietly so it does not flood the audit log.
        $user->forceFill(['dashboard_layout' => $clean])->saveQuietly();
    }

    /**
     * Reset a user's dashboard layout back to system default.
     */
    public function resetLayout(User $user): void
    {
        $user->forceFill(['dashboard_layout' => null])->saveQuietly();
    }

    /**
     * Filter providers to those the given user is allowed to see.
     * A provider with no required permission is always included.
     *
     * @return DashboardStatsProvider[]
     */
    private function allowedProviders(?User $user): array
    {
        return array_filter($this->providers, function (DashboardStatsProvider $provider) use ($user) {
            $permission = $provider->getRequiredPermission();
            if ($permission === null) {
                return true;
            }

            return $user !== null && $user->can($permission);
        });
    }

    /**
     * Return the size as a string when it is one of SIZES, otherwise the fallback.
     */
    private function validSize(mixed $size, string $fallback): string
    {
        $size = (string) $size;

        return in_array($size, self::SIZES, true) ? $size : $fallback;
    }
}
