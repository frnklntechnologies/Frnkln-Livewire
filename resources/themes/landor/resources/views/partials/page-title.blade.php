{{--
    Page title section of the template (the landor/page-title block), also used by plugin pages rendered
    inside the theme (the Members area includes theme::partials.page-title with $title and $subtitle).
--}}
@include('landor-blocks::page-title.view', ['props' => array_filter([
    'title' => $title ?? '',
    'subtitle' => $subtitle ?? null,
    'trail' => $trail ?? null,
], fn ($value) => $value !== null)])
