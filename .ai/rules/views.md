---
paths:
  - 'resources/{themes,plugins}/**/resources/views/**'
---

# Views

## Public pages use the active theme's own markup
Any page rendered on the public site (including plugin pages such as the Members login/portal) must use the active theme's own layout, sections and CSS classes (for Consora: tp-* classes, tp-btn, tp-contact-input, page-title block), never plugin- or dashboard-specific styling (x-ui.*, ad-hoc Tailwind cards). Themes provide plugin page overrides under resources/views/plugins/{plugin}/…; the plugin's own views are only a fallback for themes without one.
