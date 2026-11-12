---
paths:
  - 'resources/themes/**'
---

# Themes

## Themes only render; the core owns the public site
Themes never ship controllers, public routes or service providers for routing, data, 404s or demo imports: the core serves `/`, `/{slug}`, `/locale` and `robots.txt` (Website\PublicController) and plugins add public content through `SlugResolverRegistry`. A theme declares assets, page templates, menu locations and widget areas in `src/{Studly}Theme.php` (extends `Frnkln\Themes\AbstractTheme`); `routes/web.php` is only for extra routes. Views use `theme::` and extend `Theme::layout($template)`.
