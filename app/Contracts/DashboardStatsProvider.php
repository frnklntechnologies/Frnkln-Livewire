<?php

namespace App\Contracts;

interface DashboardStatsProvider
{
    /**
     * Return stat counters to be merged into the dashboard stats array.
     * Keys should be unique per provider (e.g. 'posts', 'categories').
     *
     * @return array<string, mixed>
     */
    public function stats(): array;

    /**
     * Return chart datasets to be merged into the dashboard charts array.
     *
     * @param  int  $year  The selected year filter.
     * @return array<string, mixed>
     */
    public function charts(int $year): array;

    /**
     * Return recent items to be merged into the dashboard recent array.
     *
     * @return array<string, mixed>
     */
    public function recent(): array;

    /**
     * Return available years for the year filter (used in activity charts)
     *
     * @return int[]
     */
    public function availableYears(): array;

    /**
     * Return the permission name required to access this provider's data.
     * Return null if no permission is required.
     */
    public function getRequiredPermission(): ?string;

    /**
     * Return card definitions to be displayed in the dashboard.
     *
     * Each definition is an array with the following keys:
     *   - id          (string)       Unique card identifier, e.g. 'blog-stats'
     *   - type        (string)       'custom' (only supported type for now)
     *   - permission  (string|null)  Permission gate required to display
     *   - data_key    (string)       Key used to retrieve data from pluginData
     *   - title       (string)       Card group title (supports trans keys)
     *   - description (string)       Short description (supports trans keys)
     *   - component   (string)       Name of the Blade component that renders the card
     *   - order       (int)          Display order (lower = first)
     *
     * @return array<int, array<string, mixed>>
     */
    public function cards(): array;

    /**
     * Return the data payload consumed by this plugin's dashboard cards.
     * Keyed by the same `data_key` used in cards().
     *
     * @return array<string, mixed>
     */
    public function pluginData(): array;
}
