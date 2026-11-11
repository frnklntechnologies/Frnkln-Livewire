<?php

it('keeps heavy libraries out of the main dashboard bundle', function (string $package) {
    $entry = file_get_contents(resource_path('dashboard/js/app.js'));

    expect($entry)->not->toMatch('/^import\s.*[\'"]'.preg_quote($package, '/').'[\'"]/m');
})->with([
    'tiptap' => '@tiptap/core',
    'codemirror' => 'codemirror',
    'apexcharts' => 'apexcharts',
    'flatpickr' => 'flatpickr',
    'qrcode' => 'qrcode',
    'dompurify' => 'dompurify',
]);

it('does not import tiptap or codemirror statically from lazily loaded entry points', function () {
    $tiptap = file_get_contents(resource_path('dashboard/js/lib/tiptap.js'));

    expect($tiptap)->not->toContain("from '@tiptap");
});

it('uses the shared http client for background polling instead of raw fetch', function (string $view) {
    expect(file_get_contents(base_path($view)))->not->toContain('fetch(');
})->with([
    'notification bell' => 'resources/dashboard/views/components/notifications/notification-bell.blade.php',
    'revisions panel' => 'resources/dashboard/views/components/revisions-panel.blade.php',
    'contacts popover' => 'resources/plugins/contacts/resources/views/components/contacts-popover.blade.php',
]);

it('pauses polling when the tab is hidden', function (string $view) {
    expect(file_get_contents(base_path($view)))->toContain('document.hidden');
})->with([
    'notification bell' => 'resources/dashboard/views/components/notifications/notification-bell.blade.php',
    'contacts popover' => 'resources/plugins/contacts/resources/views/components/contacts-popover.blade.php',
]);

it('starts livewire manually only when the script config is present', function () {
    $entry = file_get_contents(resource_path('dashboard/js/app.js'));

    expect($entry)->toContain('if (window.livewireScriptConfig !== undefined)')
        ->and($entry)->not->toMatch('/^Livewire\.start\(\);/m');
});

it('registers the x-tooltip directive and uses it instead of native titles in the media manager', function () {
    expect(file_get_contents(resource_path('dashboard/js/app.js')))->toContain('registerTooltipDirective(Alpine)');

    foreach (glob(base_path('resources/plugins/media-manager/resources/views/components/*.blade.php')) as $view) {
        expect(file_get_contents($view))->not->toContain(':title="');
    }
});
