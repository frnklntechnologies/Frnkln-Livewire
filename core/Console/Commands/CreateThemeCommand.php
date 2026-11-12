<?php

namespace Frnkln\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

/**
 * Scaffold of a theme in the core-owned model: theme.json, the {Studly}Theme declarations class, options,
 * layouts per template, partials, the page/post/index/404 views and translations. No routes or controllers:
 * the core serves the public site and the theme only renders it.
 */
class CreateThemeCommand extends Command
{
    protected $signature = 'frnkln:theme:create {name} {--inherit= : Parent theme id (child theme)}';

    protected $aliases = ['theme:create', 'cms:theme:create'];

    protected $description = 'Create a new CMS theme';

    public function handle(): int
    {
        $name = (string) $this->argument('name');
        $id = Str::kebab($name);

        if (! preg_match('/^[a-z0-9][a-z0-9\-]*$/', $id)) {
            $this->error("Invalid theme name [{$name}]. Only alphanumeric characters and hyphens are allowed.");

            return self::FAILURE;
        }

        $parent = $this->option('inherit');
        if ($parent !== null && (! preg_match('/^[a-z0-9][a-z0-9\-]*$/', (string) $parent) || ! File::isDirectory(resource_path("themes/{$parent}")))) {
            $this->error("Parent theme [{$parent}] not found.");

            return self::FAILURE;
        }

        $themePath = resource_path('themes/'.$id);

        if (File::exists($themePath)) {
            $this->error("Theme [{$name}] already exists.");

            return self::FAILURE;
        }

        $studly = Str::studly($id);
        $title = Str::title(str_replace('-', ' ', $id));

        foreach ($this->files($id, $studly, $title, $parent) as $relative => $content) {
            File::ensureDirectoryExists(dirname($themePath.'/'.$relative));
            File::put($themePath.'/'.$relative, $content);
        }

        $this->info("Theme [{$title}] created at resources/themes/{$id}.");
        $this->line("Activate it with: php artisan frnkln:theme:activate {$id}");

        return self::SUCCESS;
    }

    /**
     * @return array<string, string> relative path => content
     */
    protected function files(string $id, string $studly, string $title, ?string $parent): array
    {
        $manifest = array_filter([
            'id' => $id,
            'name' => $title,
            'version' => '1.0.0',
            'author' => 'Frnkln Technologies',
            'description' => "Tema {$title} desenvolvido para a plataforma.",
            'namespace' => "Themes\\{$studly}\\",
            'inherit' => $parent,
            'required_plugins' => [],
            'tokens' => ['--color-brand-primary' => '#111827', '--color-brand-accent' => '#2563EB'],
        ], fn ($value) => $value !== null);

        $files = [
            'theme.json' => json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE).PHP_EOL,
            "src/{$studly}Theme.php" => $this->themeClass($id, $studly, $parent !== null),
            'public/css/theme.css' => "/* {$title}: estilos do tema, publicados em public/vendor/themes/{$id}. */\n:root {\n    --theme-font: system-ui, sans-serif;\n}\n\nbody {\n    font-family: var(--theme-font);\n    color: #1f2937;\n}\n",
            'resources/lang/pt_BR/theme.php' => "<?php\n\nreturn [\n    'home' => 'Início',\n    'not_found' => 'Página não encontrada',\n    'back_home' => 'Voltar ao início',\n];\n",
            'resources/lang/en/theme.php' => "<?php\n\nreturn [\n    'home' => 'Home',\n    'not_found' => 'Page not found',\n    'back_home' => 'Back to home',\n];\n",
        ];

        // A child theme inherits its parent's views and options; it only overrides what it needs.
        if ($parent !== null) {
            return $files;
        }

        return [
            ...$files,
            'config/options.json' => json_encode(['sections' => [[
                'name' => 'general',
                'title' => 'Opções do tema',
                'description' => 'Configurações exclusivas deste tema.',
                'icon' => 'paint-board',
                'fields' => [
                    ['name' => 'header_cta_text', 'label' => 'Texto do botão do cabeçalho', 'type' => 'text', 'default' => 'Fale conosco', 'span' => 6],
                    ['name' => 'header_cta_url', 'label' => 'Link do botão do cabeçalho', 'type' => 'url', 'default' => '/contato', 'span' => 6],
                    ['name' => 'primary_color', 'label' => 'Cor principal', 'type' => 'color', 'default' => '#111827', 'css_var' => '--color-brand-primary', 'span' => 6],
                    ['name' => 'body_font', 'label' => 'Fonte', 'type' => 'font', 'default' => 'Inter', 'css_var' => '--theme-font', 'span' => 6],
                ],
            ]]], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE).PHP_EOL,
            'resources/views/layouts/base.blade.php' => $this->baseLayout(),
            'resources/views/layouts/default.blade.php' => "@extends('theme::layouts.base')\n",
            'resources/views/layouts/without-layout.blade.php' => "@php(\$withoutLayout = true)\n\n@extends('theme::layouts.base')\n",
            'resources/views/partials/header.blade.php' => $this->header(),
            'resources/views/partials/footer.blade.php' => "<footer class=\"site-footer\">\n    {!! \\Frnkln\\Facades\\Theme::sidebar('footer') !!}\n    <p>&copy; {{ date('Y') }} {{ \$siteTitle }}</p>\n</footer>\n",
            'resources/views/partials/page-title.blade.php' => "<header class=\"page-title\">\n    <h1>{{ \$title ?? '' }}</h1>\n    @if(! empty(\$subtitle))<p>{{ \$subtitle }}</p>@endif\n</header>\n",
            'resources/views/index.blade.php' => "@extends(\\Frnkln\\Facades\\Theme::layout(\$page['template'] ?? null), ['title' => \$page['title'] ?? null])\n\n@section('content')\n    @if(! empty(\$page['use_builder']) && ! empty(\$page['builder_content']['sections']))\n        <x-builder.renderer :content=\"\$page['builder_content']\" :sliders=\"\$sliders ?? []\" />\n    @else\n        @include('theme::partials.page-title', ['title' => \$siteTitle])\n    @endif\n@endsection\n",
            'resources/views/page.blade.php' => "@extends(\\Frnkln\\Facades\\Theme::layout(\$page['template'] ?? null), ['title' => \$page['title'] ?? null, 'description' => \$page['description'] ?? null])\n\n@section('content')\n    @if(! empty(\$page['use_builder']) && ! empty(\$page['builder_content']['sections']))\n        <x-builder.renderer :content=\"\$page['builder_content']\" :sliders=\"\$sliders ?? []\" />\n    @else\n        @include('theme::partials.page-title', ['title' => \$page['title'] ?? '', 'subtitle' => \$page['description'] ?? null])\n        <article class=\"page-content\">{!! \$page['content'] ?? '' !!}</article>\n    @endif\n@endsection\n",
            'resources/views/errors/404.blade.php' => "@extends(\\Frnkln\\Facades\\Theme::layout(), ['title' => __('{$id}::theme.not_found')])\n\n@push('theme-head')\n    <meta name=\"robots\" content=\"noindex\">\n@endpush\n\n@section('content')\n    @include('theme::partials.page-title', ['title' => __('{$id}::theme.not_found')])\n    <p><a href=\"{{ url('/') }}\">{{ __('{$id}::theme.back_home') }}</a></p>\n@endsection\n",
        ];
    }

    protected function themeClass(string $id, string $studly, bool $isChild): string
    {
        $sidebars = $isChild ? '' : <<<'PHP'

    public function sidebars(): array
    {
        return [
            'footer' => ['name' => 'Rodapé', 'description' => 'Widgets exibidos no rodapé do site.'],
        ];
    }
PHP;

        return <<<PHP
<?php

namespace Themes\\{$studly};

use Frnkln\\Themes\\AbstractTheme;
use Frnkln\\Themes\\Assets\\ThemeAssets;

/**
 * Declarations of the {$id} theme for the core (assets, page templates, menu locations and widget areas).
 */
class {$studly}Theme extends AbstractTheme
{
    public function assets(ThemeAssets \$assets): void
    {
        \$assets->container(ThemeAssets::HEAD)->add('{$id}-theme', 'css/theme.css');
    }
{$sidebars}
}

PHP;
    }

    protected function baseLayout(): string
    {
        return <<<'BLADE'
@php
    $title ??= null;
    $description ??= null;
    $withoutLayout = (bool) ($withoutLayout ?? false);
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @frnklnHead
    <title>{{ $title ? "{$title} — {$siteTitle}" : $siteTitle }}</title>
    @if($description ?: ($theme['site_description'] ?? null))
        <meta name="description" content="{{ $description ?: $theme['site_description'] }}">
    @endif
    @stack('theme-head')
    @themeHead
    <x-critical-css />
</head>
<body class="{{ \Frnkln\Facades\Theme::bodyClass() }}">
    @unless($withoutLayout)
        @include('theme::partials.header')
    @endunless

    <main>
        @yield('content')
    </main>

    @unless($withoutLayout)
        @include('theme::partials.footer')
    @endunless

    @themeFooter
</body>
</html>

BLADE;
    }

    protected function header(): string
    {
        return <<<'BLADE'
<header class="site-header">
    <a href="{{ url('/') }}">{{ $siteTitle }}</a>
    <nav>
        @foreach($menuItems as $item)
            <a href="{{ $item['url'] ?? '#' }}">{{ $item['title'] ?? '' }}</a>
        @endforeach
    </nav>
    <a href="{{ theme_option('header_cta_url', '/contato') }}">{{ theme_option('header_cta_text', 'Fale conosco') }}</a>
</header>

BLADE;
    }
}
