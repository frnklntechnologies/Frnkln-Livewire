---
name: frnkln-theme-development
description: 'Comprehensive guide for developing, configuring, and publishing frontend themes in the Frnkln platform (under resources/themes/{theme-id}). Covers theme manifests, Blade views, Livewire components, Alpine.js, static asset publishing, shortcodes, CLI commands, and active theme switching.'
license: MIT
metadata:
  author: frnkln
---

# Frnkln Theme Development

This skill guides the creation, styling, and integration of frontend themes in Frnkln. Themes reside in `resources/themes/{theme-id}` and are managed by `Frnkln\Themes\ThemeManager`.

---

## 1. Theme Directory Structure

A standard Frnkln theme is structured as follows:

```
resources/themes/{theme-id}/
├── theme.json                  # Theme metadata manifest ("supports": ["builder-blocks"] to ship builder blocks)
├── screenshot.png              # Theme preview thumbnail (PNG)
├── blocks/                     # Visual Builder blocks, one folder each: {name}/block.json + {name}/view.blade.php
│                               # (discovered by the core; see frnkln-builder-element-development §1.1)
├── routes/
│   └── web.php                 # Theme-specific web routes (e.g. custom landing pages)
├── resources/
│   ├── css/                    # Theme stylesheets (Tailwind CSS v4)
│   └── views/                  # Blade views registered under 'website::' namespace
│       ├── components/         # Theme Blade & Livewire components
│       ├── layouts/            # Master layouts (theme.blade.php)
│       ├── index.blade.php     # Homepage view
│       └── page.blade.php      # Generic CMS page view with Builder support
└── public/                     # Static assets published to public/vendor/themes/{theme-id}
    ├── css/
    ├── js/
    └── images/
```

---

## 2. The `theme.json` Manifest

Every theme requires a valid `theme.json` file in its root directory:

```json
{
  "id": "modern-theme",
  "name": "Modern Clean",
  "version": "1.0.0",
  "author": "Frnkln Team",
  "description": "Tema moderno com estética limpa, tipografia Outfit e modo escuro.",
  "provider": "Themes\\ModernTheme\\Providers\\ModernThemeServiceProvider"
}
```

### Key Fields:
- `id`: Unique kebab-cased theme identifier (`^[a-z0-9][a-z0-9\-]*$`).
- `name`: Display name shown in the platform themes manager.
- `version`: Semantic version string.
- `mode`: `'dark' | 'light'` — declares the native color scheme for the theme and informs the Visual Builder Canvas.
- `canvas`: Optional object declaring canvas styling in the Visual Builder:
  - `background`: CSS hex color (e.g. `"#0a0b0d"` for dark themes or `"#ffffff"` for light).
  - `textColor`: CSS text color (e.g. `"#f8fafc"`).
  - `primaryColor`: Theme brand primary color (e.g. `"#f06418"`).
  - `fontFamily`: Font family stack used for canvas typography.
- `provider`: Optional Service Provider registered automatically by `ThemeManager::registerActiveProvider()` when the theme is active.

---

## 3. View Resolution, Blade & Livewire Frontend Routing

### 3.1 Website Namespace
In `AppServiceProvider`, the active theme's views are mapped to the `website` namespace:
```php
$activeTheme = app(ThemeManager::class)->active() ?: 'default';
$themeViewPath = resource_path("themes/{$activeTheme}/resources/views");

if (! is_dir($themeViewPath)) {
    $themeViewPath = resource_path('themes/default/resources/views');
}

View::addNamespace('website', $themeViewPath);
```
Views are rendered directly with `view('website::index')` or `view('website::page')`.

### 3.2 Frontend Rendering
Theme pages are served directly through Laravel Blade controllers:
```php
return view('website::index', [
    'page' => $page,
    'menuItems' => $menuItems,
    'footerMenuItems' => $footerMenuItems,
    'theme' => $themeSettings,
]);
```

### 3.3 Visual Page Builder Support
All themes support pages built with the Visual Builder out-of-the-box by embedding the `<x-builder.renderer>` Blade component in `resources/themes/{theme-id}/resources/views/page.blade.php`:

```blade
@php
    $useBuilder = !empty($page['use_builder']) && !empty($page['builder_content']['sections']);
    $withoutLayout = ($page['template'] ?? '') === 'without_layout';
@endphp

@extends('website::layouts.theme', [
    'title' => $page['title'] ?? null,
    'description' => $page['description'] ?? null,
    'menuItems' => $menuItems ?? [],
    'footerMenuItems' => $footerMenuItems ?? [],
    'theme' => $theme ?? [],
    'withoutLayout' => $withoutLayout,
])

@section('content')
    @if($useBuilder)
        <x-builder.renderer :content="$page['builder_content']" :sliders="$sliders ?? []" />
    @else
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-16">
            <h1 class="text-4xl sm:text-5xl font-extrabold tracking-tight text-slate-900 mb-8">
                {{ $page['title'] ?? 'Página' }}
            </h1>
            <div class="prose prose-lg max-w-none text-slate-600 space-y-4">
                {!! $page['content'] ?? '' !!}
            </div>
        </div>
    @endif
@endsection
```

### 3.4 Livewire Reactive Forms in Themes
For dynamic interactive elements (contact forms, newsletter subscriptions, search bars), use Livewire components:
```blade
{{-- Em qualquer view do tema (ex: footer.blade.php) --}}
<livewire:newsletter-form />
```

---

## 4. Static Assets & Publishing

Themes place public assets (fonts, images, compiled CSS/JS) inside `resources/themes/{theme-id}/public/`.

Assets are published to `public/vendor/themes/{theme-id}`:
```bash
# Publish assets for a specific theme:
php artisan frnkln:theme:publish modern-theme

# Publish assets for all installed themes:
php artisan frnkln:theme:publish
```

In templates, reference published assets using the standard asset helper:
```blade
<link rel="stylesheet" href="{{ asset('vendor/themes/modern-theme/css/style.css') }}">
```

---

## 5. Shortcodes & Dynamic Content

Frnkln includes a shortcode system for embedding dynamic components (galleries, sliders, quotes, forms) into page content:

### Parsing Shortcodes:
```php
use Frnkln\Facades\Shortcode;

$renderedContent = Shortcode::compile($page->content);
```

### Parsing Shortcode Attributes:
```php
// Matches [slider key="home-banner" limit=5]
$attrs = $this->parseShortcodeAttributes($content, 'slider');
$sliderKey = $attrs['key'] ?? 'default';
```

---

## 6. CLI Commands Reference

Manage themes via Artisan:

| Command | Description |
| :--- | :--- |
| `php artisan frnkln:theme:list` | Lists all installed themes and shows the currently active theme. |
| `php artisan frnkln:theme:activate {name}` | Activates the specified theme and updates `theme.active` in database settings. |
| `php artisan frnkln:theme:publish [name]` | Publishes static assets to the public vendor directory. |

---

## 7. Theme Security Constraints

- **Protected Themes:** The default theme (`'default'`) and the currently active theme **cannot** be deleted.
- **Strict Confinement:** The `ThemeManager::delete()` method strictly enforces that the theme path must reside within `resource_path('themes')`.
- **Destructive Throttling:** Switching or deleting themes via the web dashboard is protected by `throttle:frnkln.destructive`.

---

## 8. Theme Settings & UI Component Standards

When themes provide customizable settings (e.g. typography, brand palettes, hero styles, social media links) or administrative dashboards:

### 8.1 Standardized Settings Page
Every theme configuration page MUST follow the canonical platform settings pattern:
1. **Layout**: Wrapped in `<AppLayout breadcrumbs={...}>` and `<SystemSettingsLayout>`.
2. **Form Structure**: Form wrapper `<form onSubmit={submit} className="space-y-6">`.
3. **Card Architecture**:
   - Always group sections using `<Card>` from `@/components/ui/card`.
   - Always use `<CardHead icon={IconComponent} title={...} description={...} action={...} />` from `@/components/card-head`.
   - Wrap internal content in `<CardContent className="space-y-4">`.
4. **Option Rows**:
   - Simple options and switches: `className="flex items-center justify-between gap-4 p-3.5 rounded-xl border bg-card/60 transition-colors"`.
   - Detailed form sections: `className="rounded-xl border border-border/80 p-4 space-y-4 bg-card/60"`.
5. **Form Controls & Selects**:
   - All dropdowns and Radix `<SelectTrigger>` MUST be full width (`w-full`).
   - Inputs with leading icon must follow the absolute overlay pattern (`relative`, `absolute left-3 top-1/2 -translate-y-1/2 size-4 text-muted-foreground pointer-events-none`, `pl-9 h-9.5 text-sm`).
6. **Save Button**:
   - `<Button type="submit" disabled={processing} className="flex items-center gap-2">` with `<Icon icon={FloppyDiskIcon} className="h-4 w-4 mr-2" />`.
7. **Feedback Notifications**:
   - Always use `toast.success()` and `toast.error()` from `sonner`.

### 8.2 Component Semantic Standards
- **Alerts**: Always use `<Alert variant="...">` with direct child `<Icon>`, `<AlertTitle>`, and `<AlertDescription>` from `@/components/ui/alert`. Never use ad-hoc colored divs.
- **Dialogs**: Always use `AlertDialog` or `Dialog` from shadcn/ui. Never invoke browser native `alert()`, `confirm()`, or `prompt()`.
- **Button Icon Margins**: Include `mr-2` on leading icons when text is present; never include `mr-2` on icon-only buttons (`size="icon"`).
- **Main Page Containers**: Always use `className="container py-6 px-4 mx-auto"`. Never apply restrictive arbitrary `max-w-*` on root page wrappers.

