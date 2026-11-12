<?php

namespace Plugins\Blog\Providers;

use App\Services\DashboardService;
use App\Services\UiBlocksRegistry;
use Frnkln\Plugins\Facades\Hook;
use Frnkln\Shortcode\ShortcodeManager;
use Frnkln\Themes\Routing\SlugResolverRegistry;
use Frnkln\Themes\Widgets\WidgetRegistry;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Plugins\Blog\BlogPlugin;
use Plugins\Blog\Console\Commands\PublishScheduledPosts;
use Plugins\Blog\Dashboard\BlogDashboardStats;
use Plugins\Blog\Models\Category;
use Plugins\Blog\Models\Post;
use Plugins\Blog\Routing\PostSlugResolver;
use Plugins\Blog\Widgets\CategoriesWidget;
use Plugins\Blog\Widgets\RecentPostsWidget;

class BlogServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(BlogPlugin::class);
        $this->app->singleton(BlogDashboardStats::class);
    }

    public function boot(): void
    {
        // Register dashboard stats provider
        $this->app->make(DashboardService::class)
            ->register($this->app->make(BlogDashboardStats::class));

        $pluginPath = __DIR__.'/../..';

        // Load routes
        $this->loadRoutesFrom($pluginPath.'/routes/web.php');
        if (file_exists($pluginPath.'/routes/api.php')) {
            Route::prefix('api')->middleware('api')->group(function () use ($pluginPath) {
                $this->loadRoutesFrom($pluginPath.'/routes/api.php');
            });
        }

        // Public site: posts on the core slug route, rendered by the active theme, and its widgets.
        $this->app->make(SlugResolverRegistry::class)->register('blog.posts', PostSlugResolver::class, 20);
        $widgets = $this->app->make(WidgetRegistry::class);
        $widgets->register(RecentPostsWidget::class);
        $widgets->register(CategoriesWidget::class);

        // Hook: inject blog categories into platform menus
        Hook::addFilter('menus.available_items', function (array $items) {
            $items['categories'] = Category::select('id', 'name as title', 'slug')->get()->map(function ($c) {
                return [
                    'id' => $c->id,
                    'title' => $c->title,
                    'type' => 'Category',
                    'reference_type' => Category::class,
                    'reference_id' => $c->id,
                    'url' => null,
                ];
            });

            return $items;
        });

        // Hook: inject post revisions into RevisionController
        Hook::addFilter('revisions.resources', function (array $resources) {
            $resources['post'] = ['class' => Post::class, 'ability' => 'blog.posts.edit'];

            return $resources;
        });

        // Hook: resolve blog category URLs in frontend menus
        Hook::addFilter('menu.resolve_item_url', function ($url, $item) {
            if ($item->reference_type === Category::class && $item->reference_id) {
                $category = Category::find($item->reference_id);
                if ($category) {
                    return '/category/'.$category->slug;
                }
            }

            return $url;
        }, 10, 2);

        // Hook: clear blog caches when blog settings change
        Hook::addAction('setting.saved', function ($setting): void {
            if (is_object($setting) && isset($setting->key) && str_starts_with($setting->key, 'blog.')) {
                Cache::forget('setting_blog_page');
                Cache::forget('setting_blog_posts_per_page');
                Cache::forget('setting_blog_schema');
            }
        });

        // Hook: supply breaking news posts to the Visual Page Builder preview toolbar
        Hook::addFilter('page_builder.breaking_news', function (array $items): array {
            return Post::published()
                ->latest('published_at')
                ->take(8)
                ->get(['id', 'title', 'slug', 'image', 'published_at'])
                ->toArray();
        });

        // Load migrations
        $this->loadMigrationsFrom($pluginPath.'/database/migrations');

        // Load translations
        $this->loadTranslationsFrom($pluginPath.'/resources/lang', 'blog');

        // Load views
        $this->loadViewsFrom($pluginPath.'/resources/views', 'blog');

        // Register [blog-posts ...] shortcode
        if ($this->app->bound(ShortcodeManager::class)) {
            $this->app->make(ShortcodeManager::class)->register('blog-posts', function (array $attrs): string {
                $style = (string) ($attrs['style'] ?? '2');
                $limit = max(1, (int) ($attrs['limit'] ?? '3'));
                $categories = array_filter(explode(',', (string) ($attrs['categories'] ?? '')));
                $title = (string) ($attrs['title'] ?? '');
                $subtitle = (string) ($attrs['subtitle'] ?? '');
                $type = (string) ($attrs['type'] ?? 'latest');

                $query = Post::published()->latest('published_at');

                if (! empty($categories)) {
                    $query->whereHas('categories', fn ($q) => $q->whereIn('blog_categories.id', $categories));
                }

                if ($type === 'featured') {
                    $query->where('is_featured', true);
                }

                $posts = $query->take($limit)->get(['id', 'title', 'slug', 'image', 'description', 'published_at', 'created_at']);

                return view('blog::components.blog-posts', compact('posts', 'style', 'title', 'subtitle'))->render();
            });
        }

        // Register page props for the UI Blocks modal (blog-posts block) and Visual Builder
        if ($this->app->bound(UiBlocksRegistry::class)) {
            $registry = $this->app->make(UiBlocksRegistry::class);
            $registry->register(function () {
                $categories = Category::withCount(['posts' => fn ($q) => $q->published()])
                    ->orderBy('name')
                    ->get(['id', 'name', 'slug', 'description'])
                    ->toArray();

                $posts = Post::published()
                    ->with(['categories:id,name,slug', 'author:id,name,avatar'])
                    ->latest('published_at')
                    ->take(50)
                    ->get(['id', 'title', 'slug', 'image', 'description', 'author_id', 'published_at', 'created_at'])
                    ->map(function ($p) {
                        $firstCategory = $p->categories->first();

                        return [
                            'id' => $p->id,
                            'title' => $p->title,
                            'slug' => $p->slug,
                            'image' => $p->image,
                            'description' => $p->description,
                            'date' => $p->published_at ? $p->published_at->translatedFormat('d \d\e F, Y') : $p->created_at->translatedFormat('d \d\e F, Y'),
                            'author' => $p->author?->name ?? 'Redação',
                            'author_avatar' => $p->author?->avatar,
                            'category' => $firstCategory?->name ?? 'Geral',
                            'category_id' => $firstCategory?->id,
                            'categories' => $p->categories->map(fn ($c) => [
                                'id' => $c->id,
                                'name' => $c->name,
                                'slug' => $c->slug,
                            ])->toArray(),
                            'url' => '/'.$p->slug,
                        ];
                    })
                    ->toArray();

                return [
                    'hasBlog' => true,
                    'categories' => $categories,
                    'blogCategories' => $categories,
                    'blogPosts' => $posts,
                ];
            });

            // 1. Blog Posts Grid / List
            $registry->registerBlock([
                'type' => 'plugin/blog-posts',
                'name' => 'Artigos do Blog',
                'category' => 'plugins',
                'icon' => 'NewsIcon',
                'description' => 'Exibe grade, lista ou artigos recentes com filtros de categoria e opções de layout.',
                'defaultProps' => [
                    'title' => 'Últimas Notícias',
                    'subtitle' => 'Fique por dentro das novidades e insights',
                    'limit' => 3,
                    'category' => '',
                    'type' => 'latest',
                    'layout' => 'grid',
                    'columns' => 3,
                    'showImage' => true,
                    'showExcerpt' => true,
                    'showDate' => true,
                    'showCategory' => true,
                    'showAuthor' => true,
                    'showReadTime' => true,
                    'showViewAll' => true,
                    'viewAllText' => 'Ver Tudo',
                    'viewAllUrl' => '/blog',
                ],
            ]);

            // 2. Featured Article / Hero
            $registry->registerBlock([
                'type' => 'plugin/blog-featured',
                'name' => 'Artigo em Destaque',
                'category' => 'plugins',
                'icon' => 'StarIcon',
                'description' => 'Destaque visual para o principal artigo com badge, imagem de capa e chamada.',
                'defaultProps' => [
                    'badgeText' => 'Destaque Editorial',
                    'title' => '',
                    'excerpt' => '',
                    'category' => '',
                    'image' => '',
                    'layout' => 'split',
                    'showBadge' => true,
                    'showDate' => true,
                    'showAuthor' => true,
                    'showReadTime' => true,
                    'showButton' => true,
                    'buttonText' => 'Ler Artigo Completo',
                    'buttonUrl' => '',
                ],
            ]);

            // 3. Blog Categories
            $registry->registerBlock([
                'type' => 'plugin/blog-categories',
                'name' => 'Categorias do Blog',
                'category' => 'plugins',
                'icon' => 'TagsIcon',
                'description' => 'Navegação por categorias e tópicos de artigos com contadores.',
                'defaultProps' => [
                    'title' => 'Explore por Categorias',
                    'subtitle' => 'Encontre artigos organizados pelos seus temas de interesse',
                    'layout' => 'cards',
                    'columns' => 4,
                    'limit' => 6,
                    'showCount' => true,
                    'showDescription' => true,
                ],
            ]);
        }

        // Register commands
        if ($this->app->runningInConsole()) {
            $this->commands([
                PublishScheduledPosts::class,
            ]);
        }

        // Schedule the command
        $this->app->booted(function () {
            $schedule = $this->app->make(Schedule::class);
            $schedule->command('blog:publish-scheduled-posts')->everyMinute();
        });
    }
}
