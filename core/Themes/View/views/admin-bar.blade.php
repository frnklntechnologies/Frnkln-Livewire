{{--
    Public-site admin bar (Frnkln\Themes\View\AdminBar) for signed-in staff only, injected by the core
    (App\Http\Middleware\InjectAdminBar) before </body> of every public page, whatever the theme.
    Fixed to the top of the window like the WordPress admin bar, styled with the dashboard tokens (card, border,
    muted-foreground, ghost buttons) in the user's light/dark appearance. Own stylesheet and a tiny script that only
    closes the <details> dropdowns (New, user menu) on outside click / Escape; the bar works without it.
    The page is pushed down by its height; themes read `--frnkln-admin-bar-height` to move their fixed headers below it.
--}}
<link rel="stylesheet" href="{{ $stylesheet }}">
<div id="frnkln-admin-bar" class="frnkln-admin-bar" data-appearance="{{ $appearance }}" role="navigation" aria-label="{{ __('themes.admin_bar.label', ['theme' => $themeName]) }}" data-frnkln-admin-bar>
    <div class="fab-start">
        <a href="{{ $brand['url'] }}" class="fab-brand" data-admin-bar-link="dashboard" title="{{ $brand['label'] }}">
            <x-app-logo-icon class="fab-logo" aria-hidden="true" />
            <span class="fab-brand-name">{{ $brandName }}</span>
            <span class="fab-sr">{{ $brand['label'] }}</span>
        </a>

        <span class="fab-separator" aria-hidden="true"></span>

        <ul class="fab-nav">
            @foreach($links as $link)
                <li>
                    <a href="{{ $link['url'] }}" class="fab-button fab-button--ghost" data-admin-bar-link="{{ $link['key'] }}" title="{{ $link['label'] }}">
                        <x-dynamic-component :component="'hugeicons-'.$link['icon']" class="fab-icon" aria-hidden="true" />
                        <span class="fab-label">{{ $link['label'] }}</span>
                    </a>
                </li>
            @endforeach
        </ul>

        @if($newItems !== [])
            <details class="fab-dropdown" data-admin-bar-dropdown="new">
                <summary class="fab-button fab-button--ghost" title="{{ __('themes.admin_bar.new') }}">
                    <x-hugeicons-plus-sign class="fab-icon" aria-hidden="true" />
                    <span class="fab-label">{{ __('themes.admin_bar.new') }}</span>
                    <x-hugeicons-arrow-down-01 class="fab-icon fab-caret" aria-hidden="true" />
                </summary>
                <div class="fab-menu" role="menu">
                    @foreach($newItems as $item)
                        <a href="{{ $item['url'] }}" class="fab-menu-item" role="menuitem" data-admin-bar-new="{{ $item['key'] }}">
                            <x-dynamic-component :component="'hugeicons-'.$item['icon']" class="fab-icon" aria-hidden="true" />
                            <span>{{ $item['label'] }}</span>
                        </a>
                    @endforeach
                </div>
            </details>
        @endif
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

        {{-- User: photo (or initials) opening the account menu, like the dashboard user menu. --}}
        <details class="fab-dropdown fab-dropdown--end" data-admin-bar-dropdown="user">
            <summary class="fab-user" title="{{ $user['name'] }}" aria-label="{{ __('themes.admin_bar.user_menu', ['name' => $user['name']]) }}">
                <span class="fab-avatar">
                    @if($user['avatar'])
                        <img src="{{ $user['avatar'] }}" alt="" loading="lazy">
                    @else
                        {{ $user['initials'] }}
                    @endif
                </span>
                @if($user['unread'] > 0)
                    <span class="fab-dot" aria-hidden="true"></span>
                @endif
            </summary>
            <div class="fab-menu fab-menu--user" role="menu">
                <div class="fab-menu-header">
                    <span class="fab-avatar fab-avatar--lg">
                        @if($user['avatar'])
                            <img src="{{ $user['avatar'] }}" alt="" loading="lazy">
                        @else
                            {{ $user['initials'] }}
                        @endif
                    </span>
                    <span class="fab-menu-identity">
                        <span class="fab-menu-name">{{ $user['name'] }}</span>
                        @if($user['email'] !== '')
                            <span class="fab-menu-email">{{ $user['email'] }}</span>
                        @endif
                    </span>
                </div>

                <span class="fab-menu-separator" aria-hidden="true"></span>

                @foreach($user['menu'] as $item)
                    <a href="{{ $item['url'] }}" class="fab-menu-item" role="menuitem" data-admin-bar-user="{{ $item['key'] }}">
                        <x-dynamic-component :component="'hugeicons-'.$item['icon']" class="fab-icon" aria-hidden="true" />
                        <span>{{ $item['label'] }}</span>
                        @if($item['key'] === 'notifications' && $user['unread'] > 0)
                            <span class="fab-count">{{ $user['unread'] > 99 ? '99+' : $user['unread'] }}</span>
                        @endif
                    </a>
                @endforeach

                @if($user['logout'])
                    <span class="fab-menu-separator" aria-hidden="true"></span>
                    <form method="POST" action="{{ $user['logout'] }}" class="fab-menu-form">
                        @csrf
                        <button type="submit" class="fab-menu-item" role="menuitem" data-admin-bar-user="logout">
                            <x-hugeicons-logout-01 class="fab-icon" aria-hidden="true" />
                            <span>{{ __('themes.admin_bar.logout') }}</span>
                        </button>
                    </form>
                @endif
            </div>
        </details>
    </div>
</div>
<script src="{{ $script }}" defer></script>
