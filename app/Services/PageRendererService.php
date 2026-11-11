<?php

namespace App\Services;

class PageRendererService
{
    /**
     * Compile builder JSON block tree into semantic HTML markup.
     *
     * @param  array<string, mixed>|null  $builderContent
     */
    public function compileToHtml(?array $builderContent): string
    {
        if (empty($builderContent) || empty($builderContent['sections'])) {
            return '';
        }

        $html = [];

        foreach ($builderContent['sections'] as $section) {
            $html[] = $this->renderSection($section);
        }

        return implode("\n", array_filter($html));
    }

    /**
     * Extract plain text from builder block tree for search/SEO indexing.
     *
     * @param  array<string, mixed>|null  $builderContent
     */
    public function compileToText(?array $builderContent): string
    {
        $html = $this->compileToHtml($builderContent);

        return trim(preg_replace('/\s+/', ' ', strip_tags($html)) ?? '');
    }

    /**
     * Render a section node.
     *
     * @param  array<string, mixed>  $section
     */
    protected function renderSection(array $section): string
    {
        $types = ThemeSwitchImpactService::blockTypes(['sections' => [$section]]);
        $registry = app(UiBlocksRegistry::class);
        if ($types !== [] && array_all($types, fn (string $type): bool => $registry->isUnavailable($type))) {
            return '';
        }

        $settings = $section['settings'] ?? [];
        $styles = [];

        if (! empty($settings['padding']['top'])) {
            $paddingTop = preg_replace('/[^a-zA-Z0-9%.\s-]/', '', (string) $settings['padding']['top']);
            if ($paddingTop !== '') {
                $styles[] = "padding-top: {$paddingTop}";
            }
        }
        if (! empty($settings['padding']['bottom'])) {
            $paddingBottom = preg_replace('/[^a-zA-Z0-9%.\s-]/', '', (string) $settings['padding']['bottom']);
            if ($paddingBottom !== '') {
                $styles[] = "padding-bottom: {$paddingBottom}";
            }
        }
        if (! empty($settings['padding']['left']) && $settings['padding']['left'] !== '0px') {
            $paddingLeft = preg_replace('/[^a-zA-Z0-9%.\s-]/', '', (string) $settings['padding']['left']);
            if ($paddingLeft !== '') {
                $styles[] = "padding-left: {$paddingLeft}";
            }
        }
        if (! empty($settings['padding']['right']) && $settings['padding']['right'] !== '0px') {
            $paddingRight = preg_replace('/[^a-zA-Z0-9%.\s-]/', '', (string) $settings['padding']['right']);
            if ($paddingRight !== '') {
                $styles[] = "padding-right: {$paddingRight}";
            }
        }
        if (! empty($settings['backgroundColor']) && $settings['backgroundColor'] !== 'transparent') {
            $bgColor = preg_replace('/[^a-zA-Z0-9#%(),.\s-]/', '', (string) $settings['backgroundColor']);
            if ($bgColor !== '' && ! preg_match('/(expression|url|javascript|vbscript)/i', $bgColor)) {
                $styles[] = "background-color: {$bgColor}";
            }
        }
        $bgImage = $settings['backgroundImage'] ?? ($settings['bgImage'] ?? null);
        if (! empty($bgImage)) {
            $sanitizedBg = str_replace(["'", '"', ';', '(', ')'], '', (string) $bgImage);
            $styles[] = "background-image: url('{$sanitizedBg}')";
            $bgSize = ! empty($settings['backgroundSize']) ? preg_replace('/[^a-zA-Z0-9\-\s%]/', '', (string) $settings['backgroundSize']) : 'cover';
            $bgPos = ! empty($settings['backgroundPosition']) ? preg_replace('/[^a-zA-Z0-9\-\s%]/', '', (string) $settings['backgroundPosition']) : 'center';
            $bgRep = ! empty($settings['backgroundRepeat']) ? preg_replace('/[^a-zA-Z0-9\-]/', '', (string) $settings['backgroundRepeat']) : 'no-repeat';
            $styles[] = "background-size: {$bgSize}";
            $styles[] = "background-position: {$bgPos}";
            $styles[] = "background-repeat: {$bgRep}";
        }

        $styleAttr = ! empty($styles) ? ' style="'.implode('; ', $styles).'"' : '';
        $idAttr = ! empty($section['id']) ? ' id="'.htmlspecialchars((string) $section['id'], ENT_QUOTES, 'UTF-8').'"' : '';

        $isFullWidth = ! empty($settings['fullWidth']) || (($settings['containerType'] ?? '') === 'fluid');
        $containerClass = $isFullWidth ? 'builder-container w-full' : 'builder-container max-w-[1440px] mx-auto px-4 lg:px-8';

        $rowsHtml = [];
        foreach ($section['rows'] ?? [] as $row) {
            $rowsHtml[] = $this->renderRow($row);
        }

        return sprintf(
            '<section class="builder-section"%s%s><div class="%s">%s</div></section>',
            $idAttr,
            $styleAttr,
            $containerClass,
            implode("\n", $rowsHtml)
        );
    }

    /**
     * Render a row node.
     *
     * @param  array<string, mixed>  $row
     */
    protected function renderRow(array $row): string
    {
        $columnsHtml = [];
        foreach ($row['columns'] ?? [] as $column) {
            $columnsHtml[] = $this->renderColumn($column);
        }

        return sprintf(
            '<div class="builder-row flex flex-wrap -mx-4">%s</div>',
            implode("\n", $columnsHtml)
        );
    }

    /**
     * Render a column node.
     *
     * @param  array<string, mixed>  $column
     */
    protected function renderColumn(array $column): string
    {
        $width = (int) ($column['width'] ?? 12);
        $blocksHtml = [];

        foreach ($column['blocks'] ?? [] as $block) {
            $blocksHtml[] = $this->renderBlock($block);
        }

        return sprintf(
            '<div class="builder-column col-span-%d w-full lg:w-%d/12 px-4">%s</div>',
            $width,
            $width,
            implode("\n", $blocksHtml)
        );
    }

    /**
     * Render a single block node into HTML.
     *
     * @param  array<string, mixed>  $block
     */
    public function renderBlock(array $block): string
    {
        $type = $block['type'] ?? '';
        $props = $block['props'] ?? [];

        return match ($type) {
            'core/heading' => $this->renderHeading($props),
            'core/text' => $this->renderText($props),
            'core/button' => $this->renderButton($props),
            'core/image' => $this->renderImage($props),
            'core/columns' => $this->renderColumns($props),
            'core/spacer' => $this->renderSpacer($props),
            'core/divider' => $this->renderDivider($props),
            'core/accordion' => $this->renderAccordion($props),
            'core/blockquote' => $this->renderBlockquote($props),
            'core/video' => $this->renderVideo($props),
            'core/feature' => $this->renderFeature($props),
            'core/cta' => $this->renderCta($props),
            'core/stats' => $this->renderStats($props),
            'core/testimonial' => $this->renderTestimonial($props),
            'core/pricing' => $this->renderPricing($props),
            'core/gallery' => $this->renderGallery($props),
            'core/alert' => $this->renderAlert($props),
            'core/html' => $this->renderHtml($props),
            'plugin/slider' => $this->renderSliderPlaceholder($props),
            'plugin/blog' => $this->renderBlogPlaceholder($props),
            'plugin/blog-posts' => $this->renderBlogPosts($props),
            'plugin/blog-featured' => $this->renderBlogFeatured($props),
            'plugin/blog-categories' => $this->renderBlogCategories($props),
            'plugin/blog-newsletter' => $this->renderBlogNewsletter($props),
            'plugin/contacts' => $this->renderContactsPlaceholder($props),
            'plugin/faq' => $this->renderFaqPlaceholder($props),
            default => $this->renderRegisteredBlock($type, $props),
        };
    }

    /**
     * Theme/plugin blocks backed by a Blade view (see UiBlocksRegistry::registerBlock()).
     *
     * @param  array<string, mixed>  $props
     */
    protected function renderRegisteredBlock(string $type, array $props): string
    {
        if ($type === '') {
            return '';
        }

        try {
            return app(UiBlocksRegistry::class)->renderViewBlock($type, $props) ?? '';
        } catch (\Throwable $e) {
            report($e);

            return '';
        }
    }

    /**
     * Sanitize an HTML fragment by stripping script tags, inline event handlers, and javascript: URIs.
     */
    protected function sanitizeHtmlFragment(string $html): string
    {
        return app(HtmlSanitizerService::class)->sanitize($html);
    }

    protected function renderColumns(array $props): string
    {
        $columns = $props['columns'] ?? [];
        if (! is_array($columns) || empty($columns)) {
            return '';
        }

        $colsHtml = [];
        foreach ($columns as $col) {
            $width = (int) ($col['width'] ?? 6);
            $subBlocksHtml = [];
            foreach ($col['blocks'] ?? [] as $subBlock) {
                if (is_array($subBlock)) {
                    $subBlocksHtml[] = $this->renderBlock($subBlock);
                }
            }
            $colsHtml[] = sprintf(
                '<div class="builder-subcolumn col-span-%d w-full lg:w-%d/12 px-2">%s</div>',
                $width,
                $width,
                implode("\n", array_filter($subBlocksHtml))
            );
        }

        return sprintf(
            '<div class="builder-columns grid grid-cols-12 gap-4 my-4">%s</div>',
            implode("\n", $colsHtml)
        );
    }

    protected function sanitizeUrl(mixed $url, string $default = '#'): string
    {
        $raw = trim((string) ($url ?? ''));
        if ($raw === '' || preg_match('/^\s*(javascript|vbscript|data):/i', $raw) === 1) {
            return htmlspecialchars($default, ENT_QUOTES, 'UTF-8');
        }

        return htmlspecialchars($raw, ENT_QUOTES, 'UTF-8');
    }

    protected function renderHeading(array $props): string
    {
        $rawTag = $props['tag'] ?? 'h2';
        $tag = in_array($rawTag, ['h1', 'h2', 'h3', 'h4', 'h5', 'h6'], true) ? $rawTag : 'h2';
        $text = htmlspecialchars((string) ($props['text'] ?? ''), ENT_QUOTES, 'UTF-8');
        $rawAlign = $props['align'] ?? 'left';
        $align = in_array($rawAlign, ['left', 'center', 'right', 'justify'], true) ? $rawAlign : 'left';

        return sprintf('<%s class="builder-heading text-%s font-bold mb-4">%s</%s>', $tag, $align, $text, $tag);
    }

    protected function renderText(array $props): string
    {
        $rawAlign = $props['align'] ?? 'left';
        $align = in_array($rawAlign, ['left', 'center', 'right', 'justify'], true) ? $rawAlign : 'left';
        $content = $this->sanitizeHtmlFragment((string) ($props['content'] ?? ''));

        return sprintf('<div class="builder-text prose max-w-none mb-4 text-%s">%s</div>', $align, $content);
    }

    protected function renderButton(array $props): string
    {
        $text = htmlspecialchars((string) ($props['text'] ?? 'Click here'), ENT_QUOTES, 'UTF-8');
        $url = $this->sanitizeUrl($props['url'] ?? '#');
        $isBlank = ($props['target'] ?? '_self') === '_blank' || ($props['target'] ?? false) === true;
        $target = $isBlank ? ' target="_blank" rel="noopener noreferrer"' : '';
        $align = $props['align'] ?? 'left';
        $isFull = $align === 'full';
        $alignClass = match ($align) {
            'center' => 'justify-center',
            'right' => 'justify-end',
            'full' => 'w-full',
            default => 'justify-start',
        };
        $btnClass = $isFull ? 'w-full text-center' : '';

        return sprintf('<div class="builder-button-wrapper flex %s mb-4"><a href="%s"%s class="builder-button inline-flex items-center justify-center px-6 py-3 font-semibold rounded-lg bg-primary text-primary-foreground %s">%s</a></div>', $alignClass, $url, $target, $btnClass, $text);
    }

    protected function renderImage(array $props): string
    {
        $src = htmlspecialchars((string) ($props['src'] ?? ''), ENT_QUOTES, 'UTF-8');
        $alt = htmlspecialchars((string) ($props['alt'] ?? ''), ENT_QUOTES, 'UTF-8');
        if ($src === '') {
            return '';
        }

        return sprintf('<div class="builder-image-wrapper mb-4"><img src="%s" alt="%s" class="builder-image rounded-lg max-w-full h-auto" /></div>', $src, $alt);
    }

    protected function renderSpacer(array $props): string
    {
        $height = (int) ($props['height'] ?? 40);

        return sprintf('<div class="builder-spacer" style="height: %dpx;" aria-hidden="true"></div>', $height);
    }

    protected function renderDivider(array $props): string
    {
        $rawStyle = $props['style'] ?? 'solid';
        $style = in_array($rawStyle, ['solid', 'dashed', 'dotted'], true) ? $rawStyle : 'solid';
        $borderClass = match ($style) {
            'dashed' => 'border-dashed',
            'dotted' => 'border-dotted',
            default => 'border-solid',
        };

        return sprintf('<hr class="builder-divider my-6 border-slate-200 %s" />', $borderClass);
    }

    protected function renderAccordion(array $props): string
    {
        $items = $props['items'] ?? [];
        if (empty($items) || ! is_array($items)) {
            return '';
        }

        $html = ['<div class="builder-accordion space-y-4 mb-6">'];
        $title = isset($props['title']) ? trim((string) $props['title']) : '';
        if ($title !== '') {
            $escapedTitle = htmlspecialchars($title, ENT_QUOTES, 'UTF-8');
            $html[] = sprintf('<h3 class="text-xl font-bold text-slate-900 mb-2">%s</h3>', $escapedTitle);
        }
        $html[] = '<div class="space-y-3">';
        foreach ($items as $item) {
            if (! is_array($item)) {
                continue;
            }
            $question = htmlspecialchars((string) ($item['question'] ?? ''), ENT_QUOTES, 'UTF-8');
            $answer = htmlspecialchars((string) ($item['answer'] ?? ''), ENT_QUOTES, 'UTF-8');
            $html[] = sprintf(
                '<details class="border border-slate-200 rounded-lg p-4"><summary class="font-semibold cursor-pointer">%s</summary><p class="mt-2 text-slate-600">%s</p></details>',
                $question,
                $answer
            );
        }
        $html[] = '</div></div>';

        return implode("\n", $html);
    }

    protected function renderBlockquote(array $props): string
    {
        $quote = htmlspecialchars((string) ($props['quote'] ?? 'Uma frase impactante que destaca uma mensagem especial.'), ENT_QUOTES, 'UTF-8');
        $author = htmlspecialchars((string) ($props['author'] ?? ''), ENT_QUOTES, 'UTF-8');
        $rawAlign = $props['align'] ?? 'left';
        $align = in_array($rawAlign, ['left', 'center', 'right'], true) ? $rawAlign : 'left';
        $variant = $props['variant'] ?? 'default';

        $classes = match ($variant) {
            'card' => 'p-6 rounded-2xl bg-slate-50 border border-slate-200 shadow-xs my-4',
            'clean' => 'py-3 px-4 border-l-2 border-primary my-4',
            default => 'border-l-4 border-primary pl-4 py-2 my-4 bg-primary/5 rounded-r-lg',
        };

        return sprintf(
            '<blockquote class="builder-blockquote %s text-%s"><p class="text-base sm:text-lg font-medium italic text-slate-800 leading-relaxed">%s</p>%s</blockquote>',
            $classes,
            $align,
            $quote,
            $author ? ' <cite class="block mt-2 font-bold not-italic text-xs text-primary">— '.$author.'</cite>' : ''
        );
    }

    protected function renderVideo(array $props): string
    {
        $rawUrl = trim((string) ($props['url'] ?? ''));
        if ($rawUrl === '' || preg_match('/^\s*(javascript|vbscript|data):/i', $rawUrl) === 1) {
            return '';
        }

        if (preg_match('/(?:youtube\.com\/(?:watch\?v=|embed\/|shorts\/)|youtu\.be\/)([a-zA-Z0-9_-]{6,})/i', $rawUrl, $ytMatch)) {
            $embedUrl = 'https://www.youtube.com/embed/'.htmlspecialchars($ytMatch[1], ENT_QUOTES, 'UTF-8');

            return sprintf(
                '<div class="builder-video my-4 aspect-video rounded-2xl overflow-hidden shadow-sm bg-black"><iframe src="%s" class="w-full h-full border-0" allowfullscreen></iframe></div>',
                $embedUrl
            );
        }

        if (preg_match('/vimeo\.com\/(?:video\/)?(\d+)/i', $rawUrl, $vimeoMatch)) {
            $embedUrl = 'https://player.vimeo.com/video/'.htmlspecialchars($vimeoMatch[1], ENT_QUOTES, 'UTF-8');

            return sprintf(
                '<div class="builder-video my-4 aspect-video rounded-2xl overflow-hidden shadow-sm bg-black"><iframe src="%s" class="w-full h-full border-0" allowfullscreen></iframe></div>',
                $embedUrl
            );
        }

        if (preg_match('#^(https?://|/|storage/)#i', $rawUrl) !== 1) {
            return '';
        }

        $normalizedUrl = str_starts_with($rawUrl, 'storage/') ? '/'.$rawUrl : $rawUrl;
        $url = htmlspecialchars($normalizedUrl, ENT_QUOTES, 'UTF-8');

        return sprintf(
            '<div class="builder-video my-4 aspect-video rounded-2xl overflow-hidden shadow-sm bg-black"><video src="%s" controls playsinline class="w-full h-full object-cover"></video></div>',
            $url
        );
    }

    protected function renderFeature(array $props): string
    {
        $title = htmlspecialchars((string) ($props['title'] ?? ''), ENT_QUOTES, 'UTF-8');
        $desc = htmlspecialchars((string) ($props['description'] ?? ''), ENT_QUOTES, 'UTF-8');
        $badge = htmlspecialchars((string) ($props['badge'] ?? ''), ENT_QUOTES, 'UTF-8');
        $linkText = htmlspecialchars((string) ($props['linkText'] ?? ''), ENT_QUOTES, 'UTF-8');
        $linkUrl = $this->sanitizeUrl($props['linkUrl'] ?? '#');

        return sprintf(
            '<div class="builder-feature p-6 rounded-2xl border border-slate-200 bg-white shadow-xs my-4">%s<h3 class="text-xl font-bold mb-2">%s</h3><p class="text-slate-600 mb-4">%s</p>%s</div>',
            $badge ? '<span class="inline-block px-2.5 py-0.5 rounded-full text-xs font-semibold bg-primary/10 text-primary mb-3">'.$badge.'</span>' : '',
            $title,
            $desc,
            $linkText ? '<a href="'.$linkUrl.'" class="text-primary font-semibold hover:underline">'.$linkText.'</a>' : ''
        );
    }

    protected function renderCta(array $props): string
    {
        $title = htmlspecialchars((string) ($props['title'] ?? ''), ENT_QUOTES, 'UTF-8');
        $subtitle = htmlspecialchars((string) ($props['subtitle'] ?? ''), ENT_QUOTES, 'UTF-8');
        $btnText = htmlspecialchars((string) ($props['buttonText'] ?? 'Get Started'), ENT_QUOTES, 'UTF-8');
        $btnUrl = $this->sanitizeUrl($props['buttonUrl'] ?? '#');
        $isBlank = ($props['target'] ?? '_self') === '_blank' || ($props['target'] ?? false) === true;
        $targetAttr = $isBlank ? ' target="_blank" rel="noopener noreferrer"' : '';

        return sprintf(
            '<div class="builder-cta p-8 sm:p-12 rounded-3xl bg-slate-900 text-white text-center my-6 shadow-xl"><h2 class="text-3xl font-black mb-3">%s</h2><p class="text-slate-300 max-w-xl mx-auto mb-6 text-lg">%s</p><a href="%s"%s class="inline-flex px-8 py-3.5 rounded-xl font-bold bg-primary text-primary-foreground">%s</a></div>',
            $title,
            $subtitle,
            $btnUrl,
            $targetAttr,
            $btnText
        );
    }

    protected function renderStats(array $props): string
    {
        $prefix = htmlspecialchars((string) ($props['prefix'] ?? ''), ENT_QUOTES, 'UTF-8');
        $value = htmlspecialchars((string) ($props['value'] ?? '0'), ENT_QUOTES, 'UTF-8');
        $suffix = htmlspecialchars((string) ($props['suffix'] ?? ''), ENT_QUOTES, 'UTF-8');
        $label = htmlspecialchars((string) ($props['label'] ?? ''), ENT_QUOTES, 'UTF-8');
        $desc = htmlspecialchars((string) ($props['description'] ?? ''), ENT_QUOTES, 'UTF-8');

        return sprintf(
            '<div class="builder-stats p-6 text-center my-4"><div class="text-4xl sm:text-5xl font-black text-primary mb-2">%s%s%s</div><div class="text-lg font-bold text-slate-800 mb-1">%s</div>%s</div>',
            $prefix,
            $value,
            $suffix,
            $label,
            $desc ? '<p class="text-sm text-slate-500">'.$desc.'</p>' : ''
        );
    }

    protected function renderTestimonial(array $props): string
    {
        $items = (isset($props['items']) && is_array($props['items']) && count($props['items']) > 0)
            ? $props['items']
            : [
                [
                    'quote' => $props['quote'] ?? '',
                    'author' => $props['author'] ?? '',
                    'role' => $props['role'] ?? '',
                ],
            ];

        $cols = (int) ($props['columns'] ?? 1);
        $gridClass = match ($cols) {
            3 => 'grid-cols-1 md:grid-cols-3',
            2 => 'grid-cols-1 md:grid-cols-2',
            default => 'grid-cols-1',
        };

        $cardsHtml = [];
        foreach ($items as $item) {
            if (! is_array($item)) {
                continue;
            }
            $quote = htmlspecialchars((string) ($item['quote'] ?? ''), ENT_QUOTES, 'UTF-8');
            $author = htmlspecialchars((string) ($item['author'] ?? ''), ENT_QUOTES, 'UTF-8');
            $role = htmlspecialchars((string) ($item['role'] ?? ''), ENT_QUOTES, 'UTF-8');

            $cardsHtml[] = sprintf(
                '<div class="builder-testimonial-card p-6 rounded-2xl border border-slate-200 bg-slate-50"><p class="italic text-slate-700 text-base mb-4">“%s”</p><div class="font-bold text-slate-900">%s</div><div class="text-xs text-slate-500">%s</div></div>',
                $quote,
                $author,
                $role
            );
        }

        return sprintf(
            '<div class="builder-testimonial grid %s gap-4 my-4">%s</div>',
            $gridClass,
            implode("\n", $cardsHtml)
        );
    }

    protected function renderPricing(array $props): string
    {
        $name = htmlspecialchars((string) ($props['name'] ?? ($props['title'] ?? 'Plan')), ENT_QUOTES, 'UTF-8');
        $price = htmlspecialchars((string) ($props['price'] ?? '0'), ENT_QUOTES, 'UTF-8');
        $period = htmlspecialchars((string) ($props['period'] ?? ''), ENT_QUOTES, 'UTF-8');
        $btnText = htmlspecialchars((string) ($props['buttonText'] ?? 'Choose Plan'), ENT_QUOTES, 'UTF-8');
        $btnUrl = $this->sanitizeUrl($props['buttonUrl'] ?? '#');
        $isBlank = ($props['target'] ?? '_self') === '_blank' || ($props['target'] ?? false) === true;
        $targetAttr = $isBlank ? ' target="_blank" rel="noopener noreferrer"' : '';
        $features = is_array($props['features'] ?? null) ? $props['features'] : [];

        $featuresHtml = '';
        foreach ($features as $feature) {
            $featuresHtml .= '<li class="flex items-center gap-2 text-sm text-slate-600 mb-2">✓ '.htmlspecialchars((string) $feature, ENT_QUOTES, 'UTF-8').'</li>';
        }

        return sprintf(
            '<div class="builder-pricing p-8 rounded-3xl border border-slate-200 bg-white shadow-lg my-4"><h3 class="text-xl font-bold mb-2">%s</h3><div class="text-4xl font-black text-primary mb-4">%s<span class="text-sm font-normal text-slate-500">%s</span></div><ul class="mb-6">%s</ul><a href="%s"%s class="block w-full py-3 text-center font-bold rounded-xl bg-primary text-primary-foreground">%s</a></div>',
            $name,
            $price,
            $period,
            $featuresHtml,
            $btnUrl,
            $targetAttr,
            $btnText
        );
    }

    protected function renderGallery(array $props): string
    {
        $images = $props['images'] ?? [];
        if (empty($images) || ! is_array($images)) {
            return '';
        }

        $cols = (int) ($props['columns'] ?? 3);
        $gridClass = match ($cols) {
            4 => 'grid-cols-2 md:grid-cols-4',
            2 => 'grid-cols-1 md:grid-cols-2',
            default => 'grid-cols-1 md:grid-cols-3',
        };

        $imagesHtml = '';
        foreach ($images as $img) {
            $rawSrc = is_array($img) ? (string) ($img['src'] ?? '') : (string) $img;
            $rawAlt = is_array($img) ? (string) ($img['alt'] ?? '') : '';
            if ($rawSrc === '') {
                continue;
            }
            $src = htmlspecialchars($rawSrc, ENT_QUOTES, 'UTF-8');
            $alt = htmlspecialchars($rawAlt, ENT_QUOTES, 'UTF-8');
            $imagesHtml .= sprintf(
                '<div class="aspect-square rounded-2xl overflow-hidden border border-slate-200 bg-slate-100 shadow-xs"><img src="%s" alt="%s" class="w-full h-full object-cover" /></div>',
                $src,
                $alt
            );
        }

        if ($imagesHtml === '') {
            return '';
        }

        return sprintf(
            '<div class="builder-gallery grid %s gap-4 my-4">%s</div>',
            $gridClass,
            $imagesHtml
        );
    }

    protected function renderAlert(array $props): string
    {
        $title = htmlspecialchars((string) ($props['title'] ?? ''), ENT_QUOTES, 'UTF-8');
        $message = htmlspecialchars((string) ($props['message'] ?? ''), ENT_QUOTES, 'UTF-8');

        return sprintf(
            '<div class="builder-alert p-4 rounded-xl border border-blue-200 bg-blue-50 text-blue-900 my-4"><strong class="block font-bold mb-1">%s</strong><p class="text-sm">%s</p></div>',
            $title,
            $message
        );
    }

    protected function renderHtml(array $props): string
    {
        $raw = (string) ($props['code'] ?? ($props['html'] ?? ''));

        return $this->sanitizeHtmlFragment($raw);
    }

    protected function renderSliderPlaceholder(array $props): string
    {
        $alias = (string) ($props['alias'] ?? '');

        return $alias !== '' ? sprintf('[slider alias="%s"]', htmlspecialchars($alias, ENT_QUOTES, 'UTF-8')) : '[slider]';
    }

    protected function renderBlogPlaceholder(array $props): string
    {
        $category = (string) ($props['category'] ?? '');

        return $category !== '' ? sprintf('[blog-posts category="%s"]', htmlspecialchars($category, ENT_QUOTES, 'UTF-8')) : '[blog-posts]';
    }

    protected function renderBlogPosts(array $props): string
    {
        $category = ! empty($props['category']) ? sprintf(' categories="%s"', htmlspecialchars((string) $props['category'], ENT_QUOTES, 'UTF-8')) : '';
        $limit = ! empty($props['limit']) ? sprintf(' limit="%s"', (int) $props['limit']) : '';
        $title = ! empty($props['title']) ? sprintf(' title="%s"', htmlspecialchars((string) $props['title'], ENT_QUOTES, 'UTF-8')) : '';
        $subtitle = ! empty($props['subtitle']) ? sprintf(' subtitle="%s"', htmlspecialchars((string) $props['subtitle'], ENT_QUOTES, 'UTF-8')) : '';
        $type = ! empty($props['type']) ? sprintf(' type="%s"', htmlspecialchars((string) $props['type'], ENT_QUOTES, 'UTF-8')) : '';

        return sprintf('[blog-posts%s%s%s%s%s][/blog-posts]', $category, $limit, $title, $subtitle, $type);
    }

    protected function renderBlogFeatured(array $props): string
    {
        $title = htmlspecialchars((string) ($props['title'] ?? 'Destaque'), ENT_QUOTES, 'UTF-8');
        $excerpt = htmlspecialchars((string) ($props['excerpt'] ?? ''), ENT_QUOTES, 'UTF-8');
        $badge = htmlspecialchars((string) ($props['badgeText'] ?? 'Destaque Editorial'), ENT_QUOTES, 'UTF-8');
        $btnText = htmlspecialchars((string) ($props['buttonText'] ?? 'Ler Artigo'), ENT_QUOTES, 'UTF-8');
        $btnUrl = $this->sanitizeUrl($props['buttonUrl'] ?? '/blog', '/blog');

        return sprintf(
            '<div class="builder-blog-featured my-8 p-8 rounded-3xl border border-slate-200 bg-white shadow-lg"><span class="inline-block px-3 py-1 rounded-full text-xs font-bold uppercase bg-rose-100 text-rose-700 mb-3">%s</span><h2 class="text-3xl font-black text-slate-900 mb-3">%s</h2><p class="text-slate-600 mb-6">%s</p><a href="%s" class="inline-block px-6 py-3 rounded-xl font-bold bg-primary text-primary-foreground">%s</a></div>',
            $badge,
            $title,
            $excerpt,
            $btnUrl,
            $btnText
        );
    }

    protected function renderBlogCategories(array $props): string
    {
        $title = htmlspecialchars((string) ($props['title'] ?? 'Categorias'), ENT_QUOTES, 'UTF-8');
        $subtitle = htmlspecialchars((string) ($props['subtitle'] ?? ''), ENT_QUOTES, 'UTF-8');

        return sprintf(
            '<div class="builder-blog-categories my-8"><h3 class="text-2xl font-black text-slate-900 mb-1">%s</h3><p class="text-slate-500 text-sm mb-6">%s</p></div>',
            $title,
            $subtitle
        );
    }

    protected function renderBlogNewsletter(array $props): string
    {
        $title = htmlspecialchars((string) ($props['title'] ?? 'Inscreva-se na nossa Newsletter'), ENT_QUOTES, 'UTF-8');
        $subtitle = htmlspecialchars((string) ($props['subtitle'] ?? ''), ENT_QUOTES, 'UTF-8');
        $btnText = htmlspecialchars((string) ($props['buttonText'] ?? 'Inscrever-se'), ENT_QUOTES, 'UTF-8');
        $placeholder = htmlspecialchars((string) ($props['placeholder'] ?? 'Seu e-mail...'), ENT_QUOTES, 'UTF-8');

        return sprintf(
            '<div class="builder-blog-newsletter my-8 p-10 rounded-3xl bg-slate-900 text-white text-center"><h3 class="text-3xl font-black mb-2">%s</h3><p class="text-slate-300 text-sm mb-6 max-w-lg mx-auto">%s</p><form class="flex flex-col sm:flex-row gap-2 max-w-md mx-auto"><input type="email" placeholder="%s" class="flex-1 px-4 py-3 rounded-xl bg-white/10 text-white placeholder:text-white/50 border border-white/20" required /><button type="submit" class="px-6 py-3 font-bold rounded-xl bg-white text-slate-900">%s</button></form></div>',
            $title,
            $subtitle,
            $placeholder,
            $btnText
        );
    }

    protected function renderContactsPlaceholder(array $props): string
    {
        $title = htmlspecialchars((string) ($props['title'] ?? 'Fale Conosco'), ENT_QUOTES, 'UTF-8');
        $subtitle = htmlspecialchars((string) ($props['subtitle'] ?? ''), ENT_QUOTES, 'UTF-8');

        return sprintf(
            '<div class="builder-contacts my-8"><h2 class="text-2xl font-bold mb-2">%s</h2><p class="text-slate-600 mb-4">%s</p>[contact-form]</div>',
            $title,
            $subtitle
        );
    }

    protected function renderFaqPlaceholder(array $props): string
    {
        $title = htmlspecialchars((string) ($props['title'] ?? 'Perguntas Frequentes'), ENT_QUOTES, 'UTF-8');

        return sprintf('<div class="builder-faq my-6"><h3 class="text-xl font-bold mb-3">%s</h3>[faq]</div>', $title);
    }
}
