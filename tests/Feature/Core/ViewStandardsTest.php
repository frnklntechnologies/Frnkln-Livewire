<?php

use Illuminate\Support\Facades\File;

/**
 * @return array<string, string> Absolute path => contents of every dashboard/plugin Blade view.
 */
function adminBladeViews(): array
{
    $views = [];

    foreach (['resources/dashboard', 'resources/plugins'] as $root) {
        foreach (File::allFiles(base_path($root)) as $file) {
            $path = str_replace('\\', '/', $file->getPathname());

            if (str_ends_with($path, '.blade.php') && ! str_contains($path, '/resources/lang/')) {
                $views[$path] = $file->getContents();
            }
        }
    }

    return $views;
}

it('uses the standard form components instead of raw checkbox, radio, select and textarea controls', function () {
    // The UI components themselves, public previews and public (themed) pages legitimately use raw controls.
    $allowed = [
        'components/ui/checkbox.blade.php',
        'components/ui/radio.blade.php',
        'components/ui/switch.blade.php',
        'components/ui/native-select.blade.php',
        'components/ui/textarea.blade.php',
        'components/ui/rich-text-editor.blade.php',
        'components/builder/renderer.blade.php',
        'builder/partials/block-renderer.blade.php',
        'shortcodes/contact-form.blade.php',
        'members/resources/views/auth/',
        'members/resources/views/portal/',
    ];

    $offenders = [];

    foreach (adminBladeViews() as $path => $contents) {
        if (collect($allowed)->contains(fn (string $suffix) => str_contains($path, $suffix))) {
            continue;
        }

        $raw = preg_match('/<input\b(?:[^>"]|"[^"]*")*type="(checkbox|radio)"/s', $contents)
            || preg_match('/<select\b/', $contents)
            || preg_match('/<textarea\b/', $contents);

        if ($raw) {
            $offenders[] = str_replace(str_replace('\\', '/', base_path()).'/', '', $path);
        }
    }

    expect($offenders)->toBe([]);
});

it('keeps english and portuguese language files in sync', function () {
    $bases = array_merge(
        [base_path('resources/lang')],
        glob(base_path('resources/plugins/*/resources/lang')) ?: [],
    );

    $flatten = function (array $items, string $prefix = '') use (&$flatten): array {
        $flat = [];

        foreach ($items as $key => $value) {
            $path = $prefix === '' ? (string) $key : $prefix.'.'.$key;
            $flat += is_array($value) ? $flatten($value, $path) : [$path => $value];
        }

        return $flat;
    };

    $mismatches = [];

    foreach ($bases as $base) {
        $names = collect(glob("$base/{en,pt_BR}/*.php", GLOB_BRACE))->map(fn ($file) => basename($file))->unique();

        foreach ($names as $name) {
            $english = file_exists("$base/en/$name") ? $flatten(require "$base/en/$name") : null;
            $portuguese = file_exists("$base/pt_BR/$name") ? $flatten(require "$base/pt_BR/$name") : null;

            if ($english === null || $portuguese === null) {
                $mismatches[] = "$base: $name exists in only one locale";

                continue;
            }

            foreach (array_keys(array_diff_key($english, $portuguese)) as $key) {
                $mismatches[] = "$name: '$key' missing in pt_BR";
            }
            foreach (array_keys(array_diff_key($portuguese, $english)) as $key) {
                $mismatches[] = "$name: '$key' missing in en";
            }
        }
    }

    expect($mismatches)->toBe([]);
});

it('only references translation keys that exist in both locales', function () {
    $missing = [];

    foreach (adminBladeViews() as $path => $contents) {
        preg_match_all('/(?:__|trans|trans_fb)\(\s*[\'"]([a-zA-Z0-9_\-]+(?:::[a-zA-Z0-9_\-]+)?\.[a-zA-Z0-9_.\-]*[a-zA-Z0-9_\-])[\'"]/', $contents, $matches);

        foreach (array_unique($matches[1]) as $key) {
            foreach (['en', 'pt_BR'] as $locale) {
                if (! app('translator')->has($key, $locale, false)) {
                    $missing[] = "$locale: $key";
                }
            }
        }
    }

    expect(array_values(array_unique($missing)))->toBe([]);
});

it('routes admin ajax calls through window.http so csrf and 419/429 handling apply', function () {
    $offenders = [];

    foreach (adminBladeViews() as $path => $contents) {
        if (str_contains($path, 'shortcodes/contact-form.blade.php')) {
            continue;
        }

        if (preg_match('/(?<![\w.])fetch\(/', $contents)) {
            $offenders[] = basename($path);
        }
    }

    expect($offenders)->toBe([]);
});

it('keeps every button on the standard x-ui.button sizes and shapes', function () {
    $override = '/\s(?:h-\d|px-|py-|p-\d|rounded-|text-xs|size-\d)/';
    $offenders = [];

    foreach (adminBladeViews() as $path => $contents) {
        if (str_contains($path, 'components/ui/') || str_contains($path, 'pages/builder/') || str_contains($path, '/auth/') || str_contains($path, '/portal/')) {
            continue;
        }

        preg_match_all('/<x-ui\.button\b(?:[^>"\']|"[^"]*"|\'[^\']*\')*>/s', $contents, $tags);
        foreach ($tags[0] as $tag) {
            if (! str_contains($tag, 'as-child') && preg_match('/\sclass="([^"{]*)"/', $tag, $class) && preg_match($override, ' '.$class[1])) {
                $offenders[] = basename($path).': '.trim($class[1]);
            }
        }

        // Raw buttons/links styled as solid or outline buttons must use the component instead.
        preg_match_all('/<(?:button|a)\b(?:[^>"\']|"[^"]*"|\'[^\']*\')*>/s', $contents, $raw);
        foreach ($raw[0] as $tag) {
            if (preg_match('/\s(:class|x-bind:class)=/', $tag) || ! preg_match('/\sclass="([^"]*)"/', $tag, $class)) {
                continue;
            }
            $classes = ' '.$class[1].' ';
            if (str_contains($classes, ' inline-flex ') && preg_match('/ (h-8|h-9) /', $classes)
                && preg_match('/ (border-input|bg-primary) /', $classes) && ! preg_match('/ (w-full|absolute) /', $classes)) {
                $offenders[] = basename($path).': raw '.trim($class[1]);
            }
        }
    }

    expect($offenders)->toBe([]);
});

it('does not use @js inside blade component attributes, where it is not compiled', function () {
    $offenders = [];

    foreach (adminBladeViews() as $path => $contents) {
        preg_match_all('/<x-[a-zA-Z0-9\-\.:]+\b(?:[^>"\']|"[^"]*"|\'[^\']*\')*>/s', $contents, $tags);
        foreach ($tags[0] as $tag) {
            if (str_contains($tag, '@js(')) {
                $offenders[] = basename($path);
            }
        }
    }

    expect(array_values(array_unique($offenders)))->toBe([]);
});

it('uses the shared tooltip instead of native titles on buttons and links', function () {
    $offenders = [];

    foreach (adminBladeViews() as $path => $contents) {
        if (preg_match('/<(?:button|a|x-ui\.button)\b(?:[^>"\']|"[^"]*"|\'[^\']*\')*\s:?title="/s', $contents)) {
            $offenders[] = basename($path);
        }
    }

    expect($offenders)->toBe([]);
});

it('uses real translation keys instead of sentences or dead fallbacks', function () {
    $offenders = [];

    foreach (adminBladeViews() as $path => $contents) {
        if (preg_match('/__\(\'[A-ZÀ-Ú][^\':]*\s[^\':]*\'\)/u', $contents, $match)
            || preg_match('/__\(\'[a-z0-9_\-]+(?:::[a-z0-9_\-]+)?\.[a-z0-9_.\-]+\'\)\s*\?:\s*\'/', $contents, $match)) {
            $offenders[] = basename($path).': '.$match[0];
        }
    }

    expect($offenders)->toBe([]);
});

it('does not leave hardcoded portuguese ui text in the converted views', function () {
    $patterns = [
        '/placeholder="(?![^"]*(?:__|trans))[^"{}]*[áàâãéêíóôõúç][^"{}]*"/u',
        '/>\s*(Salvar|Cancelar|Excluir|Fechar|Buscar|Restaurar|Remover|Duplicar)\s*</u',
    ];

    $offenders = [];

    foreach (adminBladeViews() as $path => $contents) {
        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $contents, $match)) {
                $offenders[] = basename($path).': '.trim($match[0]);
            }
        }
    }

    expect($offenders)->toBe([]);
});
