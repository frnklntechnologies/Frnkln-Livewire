<?php

namespace App\Http\Controllers\Website;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Services\PublicContentService;
use Frnkln\Themes\Options\ThemeOptions;
use Frnkln\Themes\Routing\SlugResolverRegistry;
use Frnkln\Themes\Theme;
use Frnkln\Themes\View\AdminBar;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

/**
 * Public site routes owned by the core (Amerce/Botble model): themes only provide views, so every theme
 * renders the same homepage, pages and plugin content (blog posts…) without a controller of its own.
 */
class PublicController extends Controller
{
    public function __construct(
        protected Theme $theme,
        protected PublicContentService $content,
    ) {}

    /**
     * Titles of the initial homepage created on install: it renders with the theme's own home (`index`).
     *
     * @var array<int, string>
     */
    public const SEEDED_HOME_TITLES = ['Página Inicial', 'Home', 'Homepage', 'Início'];

    /**
     * Homepage: the theme `index` view when no page was chosen (or for the initial seeded home page);
     * any other page chosen as homepage renders like a regular page, with its template.
     */
    public function home(): Response
    {
        $page = $this->content->homepage();
        $payload = $page ? $this->content->pagePayload($page) : null;
        $rendersAsPage = $payload !== null && ! in_array($payload['title'], self::SEEDED_HOME_TITLES, true);

        $views = $rendersAsPage ? ["templates.{$payload['template']}", 'page', 'index'] : ['index', 'page'];

        if ($page) {
            $this->theme->set(AdminBar::EDIT_REGION, $this->content->pageEditLink($page));
        }

        return $this->theme->scope($views, [
            'page' => $payload,
            'pageModel' => $page,
            'sliders' => $this->content->sliders(),
            'isHomepage' => true,
        ]);
    }

    /**
     * A page, or the content a plugin resolves for the slug (404 when nothing matches).
     */
    public function show(string $slug, SlugResolverRegistry $resolvers): Response
    {
        $content = $resolvers->resolve($slug);

        abort_if($content === null, 404);

        if ($content->edit !== null) {
            $this->theme->set(AdminBar::EDIT_REGION, $content->edit);
        }

        return $this->theme->scope($content->views, $content->data, $content->fallback);
    }

    /**
     * Switch the public site locale.
     */
    public function locale(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'locale' => ['required', 'string', Rule::in(array_keys(ThemeOptions::locales()))],
        ]);

        $request->session()->put('locale', $validated['locale']);

        return redirect()->back();
    }

    public function robots(): Response
    {
        return response((string) Setting::getValue('robots_txt', "User-agent: *\nDisallow:"))
            ->header('Content-Type', 'text/plain');
    }
}
