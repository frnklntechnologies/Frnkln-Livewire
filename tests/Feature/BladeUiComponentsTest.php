<?php

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\File;

test('blade button component renders with default and custom variants', function () {
    $html = Blade::render('<x-ui.button variant="destructive" size="sm">Excluir</x-ui.button>');

    expect($html)
        ->toContain('data-slot="button"')
        ->toContain('bg-destructive')
        ->toContain('Excluir');
});

test('blade badge component renders with variants', function () {
    $html = Blade::render('<x-ui.badge variant="success">Ativo</x-ui.badge>');

    expect($html)
        ->toContain('data-slot="badge"')
        ->toContain('data-variant="success"')
        ->toContain('Ativo');
});

test('badge tones resolve aliases and the legacy color strings used by tables', function (string $markup, string $tone) {
    expect(Blade::render($markup))->toContain('data-variant="'.$tone.'"');
})->with([
    'default is primary' => ['<x-ui.badge variant="default">x</x-ui.badge>', 'primary'],
    'outline is neutral' => ['<x-ui.badge variant="outline">x</x-ui.badge>', 'neutral'],
    'secondary is neutral' => ['<x-ui.badge variant="secondary">x</x-ui.badge>', 'neutral'],
    'destructive is danger' => ['<x-ui.badge variant="destructive">x</x-ui.badge>', 'danger'],
    'unknown is neutral' => ['<x-ui.badge variant="banana">x</x-ui.badge>', 'neutral'],
    'text-green-600' => ['<x-ui.badge color="text-green-600">x</x-ui.badge>', 'success'],
    'text-yellow-600' => ['<x-ui.badge color="text-yellow-600">x</x-ui.badge>', 'warning'],
    'text-red-600' => ['<x-ui.badge color="text-red-600">x</x-ui.badge>', 'danger'],
    'text-blue-600' => ['<x-ui.badge color="text-blue-600">x</x-ui.badge>', 'info'],
    'text-purple-600' => ['<x-ui.badge color="text-purple-600">x</x-ui.badge>', 'purple'],
    'text-gray-400' => ['<x-ui.badge color="text-gray-400">x</x-ui.badge>', 'neutral'],
    'soft amber classes' => ['<x-ui.badge color="bg-amber-500/10 text-amber-600 border-amber-500/20">x</x-ui.badge>', 'warning'],
]);

test('badges ignore size, shape and color overrides so every badge looks the same', function () {
    $html = Blade::render('<x-ui.badge variant="info" class="text-[10px] px-1.5 py-0 h-4 rounded-full font-bold bg-red-500 text-white uppercase shrink-0 font-mono ml-2">x</x-ui.badge>');

    expect($html)->toContain('data-variant="info"')
        ->toContain('class="shrink-0 font-mono ml-2"')
        ->not->toContain('text-[10px]')
        ->not->toContain('rounded-full')
        ->not->toContain('bg-red-500');
});

test('the badge look lives in one stylesheet loaded by the dashboard css', function () {
    $css = file_get_contents(resource_path('dashboard/css/components/badge.css'));

    expect(file_get_contents(resource_path('dashboard/css/app.css')))->toContain("@import './components/badge.css';")
        ->and($css)->toContain("[data-slot='badge']")
        ->and($css)->toContain("[data-variant='success']")
        ->and($css)->toContain("[data-variant='danger']");
});

test('dashboard views do not hand-write badges outside the badge component', function () {
    // Visual Builder canvas blocks and the public members portal reproduce the site's own look on purpose.
    $allowed = ['builder/partials/block-renderer', 'components/builder/renderer', 'members/resources/views/portal', 'members/resources/views/layouts', 'components/ui/tags-input', 'settings/smart-tables', 'slider/resources/views/settings.blade.php'];
    $offenders = [];

    $views = collect(File::allFiles(resource_path('dashboard/views')))
        ->merge(collect(glob(resource_path('plugins/*/resources/views'), GLOB_ONLYDIR))->flatMap(fn (string $dir) => File::allFiles($dir)));

    foreach ($views as $file) {
        $path = str_replace('\\', '/', $file->getPathname());
        if (! str_ends_with($path, '.blade.php') || collect($allowed)->contains(fn (string $part): bool => str_contains($path, $part))) {
            continue;
        }

        preg_match_all('/<span[^>]*class="([^"]*)"/', $file->getContents(), $matches);
        foreach ($matches[1] as $classes) {
            $looksLikeBadge = preg_match('/\brounded(-full|-md|-sm)?\b/', $classes)
                && preg_match('/\bpx-(1|1\.5|2|2\.5)\b/', $classes)
                && preg_match('/\btext-(\[(9|10|11)px\]|xs)\b/', $classes)
                && preg_match('/\b(bg-(?!transparent)\S+|border)\b/', $classes);
            if ($looksLikeBadge) {
                $offenders[] = $path.': '.$classes;
            }
        }
    }

    expect($offenders)->toBe([]);
});

test('blade card and card-head render properly', function () {
    $html = Blade::render(
        '<x-ui.card>'.
            '<x-card-head title="Configurações de Segurança" description="Gerencie senhas e 2FA" />'.
            '<x-ui.card-content>Conteúdo do Card</x-ui.card-content>'.
        '</x-ui.card>'
    );

    expect($html)
        ->toContain('data-slot="card"')
        ->toContain('Configurações de Segurança')
        ->toContain('Gerencie senhas e 2FA')
        ->toContain('Conteúdo do Card');
});

test('blade alert component renders with variant and title', function () {
    $html = Blade::render(
        '<x-ui.alert variant="warning">'.
            '<x-ui.alert-title>Alerta Importante</x-ui.alert-title>'.
            '<x-ui.alert-description>Verifique seus dados.</x-ui.alert-description>'.
        '</x-ui.alert>'
    );

    expect($html)
        ->toContain('role="alert"')
        ->toContain('border-amber-500/30')
        ->toContain('Alerta Importante')
        ->toContain('Verifique seus dados.');
});

test('blade input and switch components render correctly', function () {
    $inputHtml = Blade::render('<x-ui.input name="email" type="email" value="test@frnkln.test" />');
    $switchHtml = Blade::render('<x-ui.switch name="is_active" :checked="true" />');

    expect($inputHtml)
        ->toContain('data-slot="input"')
        ->toContain('name="email"')
        ->toContain('value="test@frnkln.test"');

    expect($switchHtml)
        ->toContain('data-slot="switch"')
        ->toContain('name="is_active"');
});

test('native hugeicons components render properly', function () {
    $search = Blade::render('<x-hugeicons-search-01 class="size-5" />');
    $user = Blade::render('<x-hugeicons-user class="size-5 text-neutral-600" />');
    $settings = Blade::render('<x-hugeicons-settings-01 class="size-5" />');
    $add = Blade::render('<x-hugeicons-add-01 class="size-5 text-green-600" />');

    expect($search)->toContain('<svg')->toContain('viewBox="0 0 24 24"')->toContain('class="size-5"');
    expect($user)->toContain('<svg')->toContain('viewBox="0 0 24 24"')->toContain('text-neutral-600');
    expect($settings)->toContain('<svg')->toContain('viewBox="0 0 24 24"')->toContain('class="size-5"');
    expect($add)->toContain('<svg')->toContain('viewBox="0 0 24 24"')->toContain('text-green-600');
});

test('blade interactive primitives render with alpine attributes', function () {
    $dialogHtml = Blade::render('<x-ui.dialog title="Título Modal" description="Descrição Modal">Conteúdo</x-ui.dialog>');
    $dropdownHtml = Blade::render(
        '<x-ui.dropdown>'.
            '<x-slot:trigger><button>Menu</button></x-slot:trigger>'.
            '<x-ui.dropdown-item href="/dashboard">Início</x-ui.dropdown-item>'.
        '</x-ui.dropdown>'
    );
    $tabsHtml = Blade::render(
        '<x-ui.tabs default="general">'.
            '<x-ui.tabs-list>'.
                '<x-ui.tabs-trigger value="general">Geral</x-ui.tabs-trigger>'.
            '</x-ui.tabs-list>'.
            '<x-ui.tabs-content value="general">Painel Geral</x-ui.tabs-content>'.
        '</x-ui.tabs>'
    );

    expect($dialogHtml)
        ->toContain('data-slot="dialog-content"')
        ->toContain('Título Modal')
        ->toContain('x-teleport="body"');

    expect($dropdownHtml)
        ->toContain('data-slot="dropdown-menu-item"')
        ->toContain('Início');

    expect($tabsHtml)
        ->toContain('data-slot="tabs"')
        ->toContain('data-slot="tabs-trigger"')
        ->toContain('data-slot="tabs-content"');
});

test('media picker modal renders folders and files with the media page compact cards', function () {
    $html = Blade::render('<x-ui.media-picker-modal />');

    expect($html)
        ->toContain('<h2 class="mb-4 text-sm font-semibold tracking-tight">'.__('views.ui_media_picker_modal.folders').'</h2>')
        ->toContain('<h2 class="mb-4 text-sm font-semibold tracking-tight">'.__('views.ui_media_picker_modal.files').'</h2>')
        ->toContain('grid grid-cols-2 gap-3 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6 xl:grid-cols-8')
        ->toContain('group relative flex cursor-pointer items-center gap-2.5 rounded-xl border bg-card p-2.5 text-xs')
        ->toContain('group relative cursor-pointer rounded-xl border bg-card p-2.5')
        ->toContain('aspect-square w-full overflow-hidden rounded-md bg-muted/50')
        ->toContain('truncate text-xs font-semibold leading-tight')
        ->toContain('x-if="file.is_favorite"')
        ->not->toContain('uppercase tracking-wider text-muted-foreground/80');

    $pickerScript = file_get_contents(resource_path('dashboard/js/components/media-picker.js'));
    $mediaScript = file_get_contents(resource_path('plugins/media-manager/resources/views/components/scripts.blade.php'));
    $sizeFormula = "Math.round((bytes / Math.pow(k, i)) * 100) / 100 + ' ' + sizes[i]";

    expect($pickerScript)->toContain($sizeFormula)
        ->and($mediaScript)->toContain($sizeFormula);
});

test('blog category selector renders compact removable badges', function () {
    $html = view('blog::components.category-selector', [
        'categories' => [['id' => 1, 'name' => 'Default'], ['id' => 2, 'name' => 'Secondary']],
        'selected' => [1, 2],
    ])->render();

    expect($html)
        ->toContain('flex flex-wrap gap-1 pt-2')
        ->toContain('py-0.5 pr-0.5 pl-2 text-xs')
        ->toContain('inline-flex h-4 w-4 cursor-pointer')
        ->toContain('aria-label="'.__('common.remove').'"')
        ->not->toContain('size="icon-sm"');
});

test('rich text editor modals never block the host form validation', function () {
    $html = Blade::render('<form><x-ui.rich-text-editor name="content" /></form>');

    // Its modals live inside the host form: a hidden, invalid native field (e.g. type="url" prefilled with
    // "https://") would make the browser silently refuse to submit the post/page form.
    expect($html)
        ->not->toMatch('/<input\b[^>]*\btype="(url|email)"/')
        ->not->toMatch('/<(input|textarea|select)\b[^>]*\srequired\b/')
        ->toContain('inputmode="url"')
        ->toContain('@keydown.enter.prevent="setLink()"')
        // Toolbar uses the standard 32px icon buttons with 16px icons.
        ->toContain('h-8 w-8 rounded-md flex items-center justify-center')
        ->not->toMatch('/<svg[^>]*class="h-5 w-5/');
});

test('combobox binds Alpine value, change listener and dynamic options for reactive forms', function () {
    $html = Blade::render(<<<'BLADE'
<x-ui.combobox
    size="sm"
    :options="[['value' => '', 'label' => 'Nenhum slider']]"
    options-from="(sliders || []).map(s => ({ value: s.key, label: s.name + ' ' + {{ \Illuminate\Support\Js::from('Slides: :count') }}.replace(':count', 1) }))"
    ::value="selectedElement.props?.alias || ''"
    @change="updateBlockProps(selectedElement.id, { alias: $event.target.value })" />
BLADE);

    expect($html)
        ->toContain('x-effect="selectedValue = String((selectedElement.props?.alias || \'\') ?? \'\')"')
        ->toContain('@change="updateBlockProps(selectedElement.id, { alias: $event.target.value })"')
        ->toContain("this.normalizeOptions((sliders || []).map(s => ({ value: s.key, label: s.name + ' ' + 'Slides: :count'.replace(':count', 1) })))")
        ->toContain('Nenhum slider')
        ->toContain('h-8 px-2.5 text-xs')
        ->not->toContain('<select');
});

test('native-select without the native flag renders static slot options through the combobox', function () {
    $html = Blade::render(<<<'BLADE'
<x-ui.native-select size="sm" :searchable="false" ::value="selectedElement.props?.style || 'solid'" @change="updateBlockProps(selectedElement.id, { style: $event.target.value })">
    <option value="solid">Sólido</option>
    <option value="dashed">Tracejado</option>
</x-ui.native-select>
BLADE);

    expect($html)
        ->toContain('Sólido')
        ->toContain('Tracejado')
        ->toContain("x-effect=\"selectedValue = String((selectedElement.props?.style || 'solid') ?? '')\"")
        ->toContain('@change="updateBlockProps(selectedElement.id, { style: $event.target.value })"')
        ->not->toContain('<select')
        ->not->toContain('x-ref="searchInput"');
});

test('teleported dropdown positions itself with the rendered menu height', function () {
    $html = Blade::render('<x-ui.dropdown :teleport="true"><x-slot:trigger><button>Open</button></x-slot:trigger><a href="#">Item</a></x-ui.dropdown>');

    expect($html)
        ->toContain('x-init="panel = $el"')
        ->toContain('this.panel.offsetHeight')
        ->not->toContain('rect.top - 180');
});
