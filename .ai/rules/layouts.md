---
paths:
  - 'resources/themes/**/resources/views/layouts/**'
---

# Layouts

## Layouts print assets with @themeHead and @themeFooter
Theme stylesheets and scripts are declared in `{Studly}Theme::assets()` (head/footer containers with dependencies) and printed by `@themeHead` / `@themeFooter`, which also output the option CSS variables, the site and per-theme custom CSS and the custom HTML. The staff admin bar is not printed by themes: the core injects it in every public page (InjectAdminBar middleware). Never hand-write `<link>`/`<script>` loops for theme assets, and keep `@themeFooter` before `</body>`.
