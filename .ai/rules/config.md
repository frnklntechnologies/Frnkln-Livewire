---
paths:
  - 'resources/themes/**/config/options.json'
---

# Config

## Theme options are stored per theme and read with theme_option()
Theme option fields live in `config/options.json` and are stored as `theme_options.{theme}.{field}`, never as global `theme.{field}` keys, which are reserved for the site-wide settings of the core tabs. Read them with `theme_option('field')` or `$theme['field']`; use `css_var` instead of hard-coding colors/fonts in layouts. Theme options have no translations (one value per field).
