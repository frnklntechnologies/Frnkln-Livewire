---
paths:
  - 'resources/{themes,plugins}/**/resources/views/**'
---

# Views

## Public pages use the active theme's own markup
Any page rendered on the public site (including plugin pages such as the Members login/portal) must use the active theme's own layout, sections and CSS classes (for Landor: tp-* classes, tp-btn, tp-contect-box, the page-title partial), never plugin- or dashboard-specific styling (x-ui.*, ad-hoc Tailwind cards). Themes provide plugin page overrides under resources/views/plugins/{plugin}/…, resolved with `Theme::pluginView('{plugin}', '{view}')`; the plugin's own views are only a fallback for themes without one.

## Theme views use the `theme::` namespace and the core layout helpers
Theme views live under the `theme::` namespace (the active theme, then its parent theme); `website::` is only a legacy alias. Pages extend `Theme::layout($page['template'])` (layouts/default, layouts/without-layout…), never a hard-coded layout. Shared data (`$theme`, `$menuItems`, `$footerMenuItems`, `$siteTitle`) comes from the core view composer, so views must not query settings or menus themselves; theme options are read with `theme_option('key')` or `$theme['key']`. Stylesheets and scripts are declared in `{Studly}Theme::assets()` and printed by `@themeHead` / `@themeFooter`, never with hand-written `<link>`/`<script>` loops.
