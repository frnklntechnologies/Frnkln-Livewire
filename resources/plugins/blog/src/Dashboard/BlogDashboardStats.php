<?php

namespace Plugins\Blog\Dashboard;

use App\Contracts\DashboardStatsProvider;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Plugins\Blog\Models\Category;
use Plugins\Blog\Models\Post;

class BlogDashboardStats implements DashboardStatsProvider
{
    public function stats(): array
    {
        $currentMonth = Carbon::now();
        $lastMonth = Carbon::now()->subMonth();

        $currentMonthPosts = Post::whereYear('created_at', $currentMonth->year)
            ->whereMonth('created_at', $currentMonth->month)
            ->count();
        $lastMonthPosts = Post::whereYear('created_at', $lastMonth->year)
            ->whereMonth('created_at', $lastMonth->month)
            ->count();

        $postsGrowth = $lastMonthPosts > 0
            ? (int) round((($currentMonthPosts - $lastMonthPosts) / $lastMonthPosts) * 100)
            : ($currentMonthPosts > 0 ? 100 : 0);

        // 8 data points for posts sparkline (last 8 months)
        $postsSparkline = collect(range(7, 0))->map(function ($sub) {
            $d = Carbon::now()->subMonths($sub);

            return [
                'label' => ucfirst($d->translatedFormat('M')),
                'count' => Post::whereYear('created_at', $d->year)
                    ->whereMonth('created_at', $d->month)
                    ->count(),
            ];
        })->values()->toArray();

        // 8 data points for categories sparkline (distribution of posts across top categories)
        $categoriesSparkline = Category::withCount('posts')
            ->orderByDesc('posts_count')
            ->take(8)
            ->get()
            ->map(fn ($cat) => [
                'label' => $cat->name,
                'count' => (int) $cat->posts_count,
            ])->values()->toArray();

        return [
            'posts' => [
                'total' => Post::count(),
                'published' => Post::where('status', 'published')->count(),
                'draft' => Post::where('status', 'draft')->count(),
                'growth' => $postsGrowth,
                'sparkline' => $postsSparkline,
            ],
            'categories' => [
                'total' => Category::count(),
                'published' => Category::where('status', 'published')->count(),
                'with_posts' => Category::has('posts')->count(),
                'sparkline' => $categoriesSparkline,
            ],
        ];
    }

    public function charts(int $year): array
    {
        $driver = DB::connection()->getDriverName();
        $monthSql = match ($driver) {
            'sqlite' => "CAST(strftime('%m', created_at) AS INTEGER) as month, COUNT(*) as count",
            'mysql', 'mariadb' => 'MONTH(created_at) as month, COUNT(*) as count',
            default => 'EXTRACT(MONTH FROM created_at) as month, COUNT(*) as count',
        };

        $postsActivity = Post::selectRaw($monthSql)
            ->whereYear('created_at', $year)
            ->groupBy('month')
            ->orderBy('month')
            ->get()
            ->keyBy(fn ($item) => (int) $item->month);

        $prevYear = $year - 1;
        $prevPostsActivity = Post::selectRaw($monthSql)
            ->whereYear('created_at', $prevYear)
            ->groupBy('month')
            ->orderBy('month')
            ->get()
            ->keyBy(fn ($item) => (int) $item->month);

        $allMonths = collect(range(1, 12))->map(function ($month) use ($postsActivity, $prevPostsActivity) {
            $monthName = Carbon::create(null, $month, 1)->translatedFormat('M');

            return [
                'name' => ucfirst($monthName),
                'posts' => $postsActivity->has($month) ? (int) $postsActivity[$month]->count : 0,
                'previous' => $prevPostsActivity->has($month) ? (int) $prevPostsActivity[$month]->count : 0,
            ];
        });

        $categoriesDistribution = Category::withCount('posts')
            ->get()
            ->map(fn ($cat) => ['name' => $cat->name, 'value' => $cat->posts_count])
            ->filter(fn ($item) => $item['value'] > 0)
            ->values();

        return [
            'activity' => $allMonths,
            'distribution' => $categoriesDistribution,
        ];
    }

    public function recent(): array
    {
        $recentPosts = Post::with(['categories' => fn ($q) => $q->limit(1)])
            ->orderByDesc('id')
            ->take(5)
            ->get()
            ->map(fn ($post) => [
                'id' => $post->uuid ?: $post->id,
                'uuid' => $post->uuid,
                'title' => $post->title,
                'slug' => $post->slug,
                'status' => $post->status,
                'date' => $post->created_at->diffForHumans(),
                'image' => $post->image,
                'description' => $post->description,
                'category' => $post->categories->first()?->name ?? 'Uncategorized',
            ]);

        return ['posts' => $recentPosts];
    }

    public function availableYears(): array
    {
        return Cache::remember('blog.dashboard.available_years', 3600, function () {
            $driver = DB::connection()->getDriverName();
            $yearSql = match ($driver) {
                'sqlite' => "CAST(strftime('%Y', created_at) AS INTEGER) as year",
                'mysql', 'mariadb' => 'YEAR(created_at) as year',
                default => 'EXTRACT(YEAR FROM created_at) as year',
            };

            return Post::selectRaw($yearSql)
                ->distinct()
                ->orderByDesc('year')
                ->pluck('year')
                ->map(fn ($y) => (int) $y)
                ->toArray();
        });
    }

    public function getRequiredPermission(): ?string
    {
        return 'blog.view';
    }

    public function cards(): array
    {
        return [
            [
                'id' => 'blog-dashboard',
                'type' => 'custom',
                'permission' => 'blog.view',
                'data_key' => 'blog',
                'title' => 'Blog',
                'description' => 'Estatísticas de postagens, categorias e engajamento do blog',
                'component' => 'BlogDashboardCards',
                'view' => 'blog::dashboard.cards',
                'icon' => 'NewsIcon',
                'color' => 'purple',
                'order' => 20,
                'internal_cards' => [
                    [
                        'id' => 'posts_stats',
                        'size' => '6',
                        'title' => 'dashboard.stats.total_posts',
                        'icon' => 'File01Icon',
                        'color' => 'purple',
                        'order' => 10,
                        'visible' => true,
                    ],
                    [
                        'id' => 'categories_stats',
                        'size' => '6',
                        'title' => 'dashboard.stats.total_categories',
                        'icon' => 'Folder01Icon',
                        'color' => 'blue',
                        'order' => 20,
                        'visible' => true,
                    ],
                    [
                        'id' => 'activity_chart',
                        'size' => '8',
                        'title' => 'dashboard.charts.activity',
                        'icon' => 'Analytics01Icon',
                        'color' => 'indigo',
                        'order' => 30,
                        'visible' => true,
                    ],
                    [
                        'id' => 'category_distribution_chart',
                        'size' => '4',
                        'title' => 'dashboard.charts.category_distribution',
                        'icon' => 'Analytics01Icon',
                        'color' => 'amber',
                        'order' => 40,
                        'visible' => true,
                    ],
                ],
            ],
        ];
    }

    public function pluginData(): array
    {
        $year = (int) (request()->input('year') ?: date('Y'));
        $driver = DB::connection()->getDriverName();
        $monthSql = match ($driver) {
            'sqlite' => "CAST(strftime('%m', created_at) AS INTEGER) as month, COUNT(*) as count",
            'mysql', 'mariadb' => 'MONTH(created_at) as month, COUNT(*) as count',
            default => 'EXTRACT(MONTH FROM created_at) as month, COUNT(*) as count',
        };

        $postsActivity = Post::selectRaw($monthSql)
            ->whereYear('created_at', $year)
            ->groupBy('month')
            ->orderBy('month')
            ->get()
            ->keyBy(fn ($item) => (int) $item->month);

        $prevYear = $year - 1;
        $prevPostsActivity = Post::selectRaw($monthSql)
            ->whereYear('created_at', $prevYear)
            ->groupBy('month')
            ->orderBy('month')
            ->get()
            ->keyBy(fn ($item) => (int) $item->month);

        $allMonths = collect(range(1, 12))->map(function ($month) use ($postsActivity, $prevPostsActivity) {
            $monthName = Carbon::create(null, $month, 1)->translatedFormat('M');

            return [
                'name' => ucfirst($monthName),
                'posts' => $postsActivity->has($month) ? (int) $postsActivity[$month]->count : 0,
                'previous' => $prevPostsActivity->has($month) ? (int) $prevPostsActivity[$month]->count : 0,
            ];
        });

        $categoriesDistribution = Category::withCount('posts')
            ->get()
            ->map(fn ($cat) => ['name' => $cat->name, 'value' => $cat->posts_count])
            ->filter(fn ($item) => $item['value'] > 0)
            ->values();

        $availableYears = Cache::remember('blog.dashboard.available_years', 3600, function () {
            $driver = DB::connection()->getDriverName();
            $yearSql = match ($driver) {
                'sqlite' => "CAST(strftime('%Y', created_at) AS INTEGER) as year",
                'mysql', 'mariadb' => 'YEAR(created_at) as year',
                default => 'EXTRACT(YEAR FROM created_at) as year',
            };

            return Post::selectRaw($yearSql)
                ->distinct()
                ->orderByDesc('year')
                ->pluck('year')
                ->map(fn ($y) => (int) $y)
                ->toArray() ?: [(int) date('Y')];
        });

        return [
            'blog' => [
                'stats' => $this->stats(),
                'charts' => [
                    'activity' => $allMonths,
                    'distribution' => $categoriesDistribution,
                ],
                'filters' => [
                    'year' => $year,
                    'available_years' => $availableYears,
                ],
            ],
        ];
    }
}
