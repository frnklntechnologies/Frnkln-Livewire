---
name: frnkln-theme-development
description: 'Guide for developing frontend themes in Frnkln (resources/themes/{theme-id}), modeled on Amerce/Botble: core-owned public routing, the {Studly}Theme declarations class (assets, page templates, menu locations, widget areas), theme:: views with parent-theme fallback, per-theme options (config/options.json, no translations) with CSS variables, widgets, builder blocks with variants, demo presets, child themes and required plugins.'
license: MIT
metadata:
  author: frnkln
---

# Frnkln Theme Development

Themes only **render** the public site. The core owns routing, data, 404 pages, options storage, widgets and demo
imports (`core/Themes`). A theme never ships controllers, public routes or a service provider for these concerns.

Reference theme: `resources/themes/landor`.

---

## 1. Structure

```
resources/themes/{id}/
├── theme.json                 manifest (see §2)
├── src/{Studly}Theme.php      declarations class (extends Frnkln\Themes\AbstractTheme)
├── config/options.json        theme options (Settings → Theme tabs)
├── blocks/{block}/            Visual Builder blocks: block.json + view.blade.php (see frnkln-builder-element-development)
├── resources/views/
│   ├── layouts/base.blade.php        document skeleton (@themeHead / @themeFooter)
│   ├── layouts/default.blade.php     templates default + full_width
│   ├── layouts/without-layout.blade.php
│   ├── partials/header|footer|page-title.blade.php
│   ├── index.blade.php  page.blade.php  post.blade.php  errors/404.blade.php
│   ├── templates/{template}.blade.php   optional view per page template
│   ├── widgets/{widget-key}.blade.php   optional theme styling of a widget
│   └── plugins/{plugin}/…               overrides of plugin public views
├── resources/{css,js,lang}
├── routes/web.php             OPTIONAL extra routes only (loaded before the core catch-all)
├── public/                    published to public/vendor/themes/{id}
└── src/Database/Seeders/…     demo preset seeders
```

Scaffold: `php artisan frnkln:theme:create {name} [--inherit=parent]`.

## 2. theme.json

```json
{
  "id": "landor", "name": "Landor Real Estate", "version": "1.1.0",
  "namespace": "Themes\\Landor\\",
  "inherit": null,
  "required_plugins": [],
  "supports": ["builder-blocks"],
  "tokens": { "--color-brand-primary": "#000000" },
  "presets": [{ "id": "real-estate", "name": "…", "description": "…", "seeder": "Themes\\Landor\\Database\\Seeders\\LandorDemoSeeder" }]
}
```

- `inherit`: child theme. Views, theme class, options schema and translations fall back to the parent.
- `required_plugins`: installed-but-disabled plugins are enabled on activation; missing ones block it (shown in the activation impact dialog).
- `tokens`: printed as `:root` variables by `@themeHead`.
- `presets`: demo content; the seeder must live in the theme namespace (`frnkln:theme:demo`, or Themes → Demo content, Super Admin only).

## 3. The theme class

```php
class LandorTheme extends AbstractTheme
{
    public function boot(): void { /* option sets, view composers… (once per request) */ }

    public function assets(ThemeAssets $assets): void
    {
        $assets->container(ThemeAssets::HEAD)->add('main', 'css/main.css');
        $assets->container(ThemeAssets::FOOTER)->add('app', 'js/app.js', ['jquery'], ['defer' => true]);
    }

    public function pageTemplates(): array { return ['landing' => ['label' => 'landor::theme.landing', 'layout' => 'without-layout']]; }
    public function menuLocations(): array { return ['mobile_menu' => 'landor::theme.mobile_menu']; }
    public function sidebars(): array { return ['blog_sidebar' => ['name' => '…', 'description' => '…']]; }
}
```

Relative asset paths resolve to `public/vendor/themes/{id}` with `?v={version}`; dependencies are ordered automatically.

## 4. Rendering (the `Theme` facade, `Frnkln\Facades\Theme`)

- Core routes: `/` → `theme::index` (or `page` for a plain non-builder homepage), `/{slug}` → resolvers in
  `SlugResolverRegistry` (pages: `templates.{template}` then `page`; blog plugin: `post` then `page`), `/robots.txt` (no language route: the language switcher is panel-only, `POST /{admin}/locale`).
- Plugins add public content with `app(SlugResolverRegistry::class)->register('name', MyResolver::class, $priority)`.
- Pages extend `Theme::layout($page['template'])`. The core composer gives every `theme::` view `$theme`, `$menuItems`, `$footerMenuItems`, `$siteTitle`.
- Head/footer: `@themeHead` (assets, Google Fonts of changed font options, `:root` tokens + option variables, Appearance custom CSS: site-wide then the active theme's own, `theme_options.{theme}.custom_css`) and `@themeFooter` (footer scripts, Appearance custom HTML).
- Admin bar (core, injected before </body> of every public page by `InjectAdminBar` (app/Http/Middleware), whatever the theme; brand = Admin Title): signed-in staff get a bar fixed to the top (`FrnklnThemesViewAdminBar`, dashboard tokens, light/dark) with the animated logo, shortcuts (theme options, widgets, menus, pages, posts, media), a "New" menu, the "edit this" button and the user menu (photo, account, notifications, sign out), filtered by permission and toggled in Settings → General (`general.show_admin_bar`). Resolvers set the "edit this" link through `PublicContent::$edit` (`{url, label, permission}`); views can hide the bar with `Theme::set(AdminBar::HIDE_REGION, true)`; fixed theme headers use `--frnkln-admin-bar-height`. Themes have no language switcher or translations.
- Regions: `Theme::set('key', $v)` / `Theme::get('key')`; body classes: `Theme::bodyClass('extra')`.
- Plugin views: `Theme::pluginView('members', 'auth.login')`.
- Errors: `theme::errors.{404,403,500,503}` are rendered by the core for public, non-JSON requests.

## 5. Options (config/options.json)

Sections become tabs in Settings → Theme; values are stored per theme as `theme_options.{theme}.{field}`
with a single value: **theme options have no translations**. Read with `theme_option('field')` or `$theme['field']`.

Field keys: `name, label, type, default, placeholder, help, span, options, required, css_var, fallback`.
Types include `text, textarea, url, email, select, image, color, toggle, font, image_select …`.

- Only the site texts of the core tab (site title, description, copyright) are translatable — they belong to the
  site, not to the theme (`SiteTranslations`, `site_i18n.{locale}.{field}`; Settings → Theme `?locale=`).
- `css_var` (string or list) → printed in `:root` when the value differs from the default (colors validated as hex, fonts sanitized and loaded from Google Fonts).
- Activation copies shared option values (and widgets of same-id sidebars) from the previous theme without overwriting.

## 6. Widgets

Widget types extend `Frnkln\Themes\Widgets\AbstractWidget` (`key, name, fields, data, defaultView`) and are registered with
`app(WidgetRegistry::class)->register(MyWidget::class)` (core: text, html, menu, social_links; blog: blog_recent_posts, blog_categories).
Render an area with `{{ Theme::sidebar('id') }}` / `Theme::hasWidgets('id')`; style a widget in `theme::widgets.{key-with-dashes}`.
Admin: Appearance → Widgets (`themes.widgets.*` routes).

## 7. Builder blocks: variants and thumbnail

`block.json` may declare `"variants": [{"value", "label", "image"}]` (adds a `variant` select, default = first, view reads
`$props['variant']`, label key `{theme}::blocks.fields.variant`) and `"thumbnail"` (preview image). Do not use the key `preview`.

## 8. Rules

- Public markup uses the theme's own classes (see `.ai/rules/views.md`); never `x-ui.*` on the public site.
- Escape editor content; sanitize URLs (`Landor::url`) and rich HTML (`HtmlSanitizerService`).
- Destructive theme endpoints use `throttle:frnkln.destructive`; demo import is Super Admin only and audited.
- Tests: `useTheme('{id}')` (tests/Pest.php) switches the active theme for a test.
