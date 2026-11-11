<?php

namespace Plugins\Blog\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Plugins\Blog\Models\Category;
use Plugins\Blog\Models\Post;
use Plugins\Blog\Tables\TopPostsTable;

class ReportController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('blog.reports.view');

        // General Stats
        $totalPosts = Post::count();
        $publishedPosts = Post::where('status', 'published')->count();
        $draftPosts = Post::where('status', 'draft')->count();
        $archivedPosts = Post::where('status', 'archived')->count();

        $totalViews = Post::sum('views');

        // Calculate average views per post
        $avgViewsPerPost = $totalPosts > 0 ? round($totalViews / $totalPosts) : 0;

        // Calculate views change: current 30 days vs previous 30 days
        $currentPeriodStart = now()->subDays(30);
        $currentPeriodViews = Post::where('created_at', '>=', $currentPeriodStart)->sum('views');

        $previousPeriodStart = now()->subDays(60);
        $previousPeriodEnd = now()->subDays(30);
        $previousPeriodViews = Post::whereBetween('created_at', [$previousPeriodStart, $previousPeriodEnd])->sum('views');

        $viewsChange = $previousPeriodViews > 0
            ? round((($currentPeriodViews - $previousPeriodViews) / $previousPeriodViews) * 100, 1)
            : ($currentPeriodViews > 0 ? 100 : 0);

        // Top Category by post count
        $topCategory = Category::withCount('posts')
            ->orderBy('posts_count', 'desc')
            ->first();

        // Views by Category (for bar chart)
        $viewsByCategory = DB::table('blog_categories')
            ->join('blog_post_categories', 'blog_categories.id', '=', 'blog_post_categories.category_id')
            ->join('blog_posts', 'blog_posts.id', '=', 'blog_post_categories.post_id')
            ->select('blog_categories.name', DB::raw('SUM(blog_posts.views) as total_views'))
            ->groupBy('blog_categories.id', 'blog_categories.name')
            ->orderBy('total_views', 'desc')
            ->get()
            ->map(function ($item) {
                return [
                    'name' => $item->name,
                    'views' => (int) $item->total_views,
                ];
            })
            ->all();

        // Posts by Category Distribution (for pie chart)
        $postsByCategory = DB::table('blog_categories')
            ->join('blog_post_categories', 'blog_categories.id', '=', 'blog_post_categories.category_id')
            ->select('blog_categories.name', DB::raw('COUNT(DISTINCT blog_post_categories.post_id) as post_count'))
            ->groupBy('blog_categories.id', 'blog_categories.name')
            ->orderBy('post_count', 'desc')
            ->get()
            ->map(function ($item) {
                return [
                    'name' => $item->name,
                    'value' => (int) $item->post_count,
                ];
            })
            ->all();

        // Top Posts Table instance
        $topPostsTable = (new TopPostsTable($request))->toArray();

        return view('blog::reports.index', [
            'stats' => [
                'totalPosts' => $totalPosts,
                'publishedPosts' => $publishedPosts,
                'draftPosts' => $draftPosts,
                'archivedPosts' => $archivedPosts,
                'totalViews' => $totalViews,
                'avgViewsPerPost' => $avgViewsPerPost,
                'viewsChange' => $viewsChange,
                'topCategory' => $topCategory,
            ],
            'viewsByCategory' => $viewsByCategory,
            'postsByCategory' => $postsByCategory,
            'topPostsTable' => $topPostsTable,
        ]);
    }
}
