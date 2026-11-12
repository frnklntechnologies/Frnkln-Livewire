{{--
    Public-site admin bar (Frnkln\Themes\View\AdminBar), printed by @themeFooter for signed-in staff only.
    Fixed to the top of the window like the WordPress admin bar, styled with the dashboard tokens (card, border,
    muted-foreground, ghost buttons) in the user's light/dark appearance. Self-contained: own stylesheet, no JavaScript.
    The page is pushed down by its height; themes read `--frnkln-admin-bar-height` to move their fixed headers below it.
--}}
@php
    $icons = [
        'edit' => 'pencil-edit-02',
        'paint' => 'paint-board',
        'widgets' => 'layout-right',
        'menu' => 'menu-01',
        'code' => 'code',
    ];
@endphp
<link rel="stylesheet" href="{{ $stylesheet }}">
<div id="frnkln-admin-bar" class="frnkln-admin-bar" data-appearance="{{ $appearance }}" role="navigation" aria-label="{{ __('themes.admin_bar.label', ['theme' => $themeName]) }}" data-frnkln-admin-bar>
    <div class="fab-start">
        <a href="{{ $brand['url'] }}" class="fab-brand" data-admin-bar-link="dashboard" title="{{ $brand['label'] }}">
            <x-app-logo-icon class="fab-logo" aria-hidden="true" />
            <span class="fab-brand-name">Frnkln</span>
            <span class="fab-sr">{{ $brand['label'] }}</span>
        </a>

        <span class="fab-separator" aria-hidden="true"></span>

        <ul class="fab-nav">
            @foreach($links as $link)
                <li>
                    <a href="{{ $link['url'] }}" class="fab-button fab-button--ghost" data-admin-bar-link="{{ $link['key'] }}" title="{{ $link['label'] }}">
                        <x-dynamic-component :component="'hugeicons-'.($icons[$link['icon']] ?? 'code')" class="fab-icon" aria-hidden="true" />
                        <span class="fab-label">{{ $link['label'] }}</span>
                    </a>
                </li>
            @endforeach
        </ul>
    </div>

    <div class="fab-end">
        <span class="fab-badge" title="{{ $themeName }}">
            <x-hugeicons-paint-board class="fab-icon" aria-hidden="true" />
            <span class="fab-label">{{ $themeName }}</span>
        </span>

        @if($edit)
            <a href="{{ $edit['url'] }}" class="fab-button fab-button--primary" data-admin-bar-link="edit" title="{{ $edit['label'] }}">
                <x-hugeicons-pencil-edit-02 class="fab-icon" aria-hidden="true" />
                <span class="fab-label">{{ $edit['label'] }}</span>
            </a>
        @endif

        @if($userName !== '')
            <span class="fab-avatar" title="{{ $userName }}" aria-label="{{ $userName }}">{{ $userInitials }}</span>
        @endif
    </div>
</div>
