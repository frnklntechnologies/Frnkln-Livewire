@props([
    'pageBackground' => false,
])

{{--
    Critical CSS: the only plain inline CSS the layouts keep. It has to apply BEFORE the Tailwind runtime has
    compiled the page, so it cannot live in the compiled stylesheet (css/app.css):
    - [x-cloak] hides Alpine-controlled elements (modals, menus, tabs) until Alpine initializes them. Use the
      x-cloak attribute instead of style="display: none;" (which would also be inline CSS in the views).
    - page-background paints <html> in the theme color so there is no white/black flash while styles load.
--}}
<style>
    [x-cloak] { display: none !important; }
@if($pageBackground)
    html { background-color: oklch(1 0 0); }
    html.dark { background-color: oklch(0.145 0 0); }
@endif
</style>
