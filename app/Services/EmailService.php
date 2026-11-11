<?php

namespace App\Services;

use App\Http\Controllers\Settings\MailSettingsController;
use App\Models\EmailTemplate;
use App\Models\Setting;

class EmailService
{
    /** Template variables whose values are trusted, server-built HTML and must not be escaped. */
    public const RAW_HTML_VARIABLES = ['social_links', 'audit_logs_table', 'reply_content'];

    /**
     * Render the email content using the specified template name/slug.
     *
     * @param  array<string, mixed>  $data
     */
    public function render(string $templateName, array $data = []): string
    {
        $headerContent = $this->getHeaderContent();
        $footerContent = $this->getFooterContent();
        $bodyContent = $this->getBodyContent($templateName);

        $fullContent = $this->assembleLayout($templateName, $headerContent, $bodyContent, $footerContent);

        return $this->interpolateVariables($fullContent, $data);
    }

    /**
     * Render a live preview for a template, optionally using unsaved custom content.
     */
    public function renderPreview(string $templateSlug, ?string $customContent = null): string
    {
        $registryDef = EmailTemplateRegistry::find($templateSlug);
        $sampleData = $registryDef['sample_data'] ?? [];

        $headerContent = ($templateSlug === 'global-header' && $customContent !== null)
            ? $customContent
            : $this->getHeaderContent();

        $footerContent = ($templateSlug === 'global-footer' && $customContent !== null)
            ? $customContent
            : $this->getFooterContent();

        if ($templateSlug === 'global-header' || $templateSlug === 'global-footer') {
            $bodyContent = '<div><h2 style="color: #111827;">Exemplo de Conteúdo de E-mail</h2><p>Este é um exemplo de pré-visualização para testar o cabeçalho e rodapé do e-mail.</p><div style="margin: 24px 0;"><a href="#" style="display: inline-block; padding: 6px 24px; background-color: #1a1a1a; color: #fff; text-decoration: none; border-radius: 6px; font-weight: 600;">Ação de Exemplo</a></div></div>';
        } else {
            $bodyContent = $customContent !== null
                ? $customContent
                : $this->getBodyContent($templateSlug);
        }

        $fullContent = $this->assembleLayout($templateSlug, $headerContent, $bodyContent, $footerContent);

        $previewData = array_merge($sampleData, $this->getGlobalData());

        return $this->interpolateVariables($fullContent, $previewData);
    }

    /**
     * Reset an EmailTemplate model to its default system definition.
     */
    public function resetToDefault(EmailTemplate $template): bool
    {
        $definition = EmailTemplateRegistry::find($template->slug);

        if (! $definition) {
            return false;
        }

        $template->name = $definition['name'];
        $template->description = $definition['description'];
        $template->category = $definition['category'];
        $template->content = $definition['default_content'];

        return $template->save();
    }

    /**
     * Replace template variables in content with provided data and global settings.
     * Supports {{ variable }}, {{variable}}, {variable}, and dot-notation.
     *
     * @param  array<string, mixed>  $data
     */
    public function interpolateVariables(string $content, array $data = []): string
    {
        $allData = array_merge($this->getGlobalData(), $data);

        // Values are HTML-escaped (names, subjects and messages can come from public forms), except the
        // variables that carry markup on purpose. Flatten nested keys: ['user' => ['name' => 'Foo']] -> ['user.name' => 'Foo'].
        $escape = fn (string $key, mixed $value): string => in_array($key, self::RAW_HTML_VARIABLES, true)
            ? (string) $value
            : e((string) $value, false);

        $flatData = [];
        foreach ($allData as $key => $value) {
            $cleanedKey = trim($key, '{} ');
            if (is_array($value)) {
                foreach ($value as $nestedKey => $nestedVal) {
                    if (! is_array($nestedVal) && ! is_object($nestedVal)) {
                        $flatData["{$cleanedKey}.{$nestedKey}"] = $escape("{$cleanedKey}.{$nestedKey}", $nestedVal);
                    }
                }
            } elseif (! is_object($value)) {
                $flatData[$cleanedKey] = $escape($cleanedKey, $value);
                $flatData[$key] = $flatData[$cleanedKey];
            }
        }

        // Replace bracketed variations
        foreach ($flatData as $key => $scalarValue) {
            $content = str_replace(
                ['{'.$key.'}', '{{ '.$key.' }}', '{{'.$key.'}}', '{{  '.$key.'  }}'],
                $scalarValue,
                $content
            );
        }

        // Replace using regex for any remaining whitespace variations: {{ key }}, { key }, {{key}}, {key}
        $content = (string) preg_replace_callback('/\{\{\s*([\w\.\-]+)\s*\}\}|\{\s*([\w\.\-]+)\s*\}/', function ($matches) use ($flatData) {
            $key = ! empty($matches[1]) ? $matches[1] : ($matches[2] ?? '');

            return $flatData[$key] ?? $matches[0];
        }, $content);

        return $content;
    }

    /**
     * Fetch global data dictionary from database settings and app configuration.
     *
     * @return array<string, mixed>
     */
    public function getGlobalData(): array
    {
        $senderName = Setting::getValue('mail.sender_name') ?: config('app.name', 'Frnkln Technologies');
        $siteUrl = config('app.url', 'http://localhost');

        $rawLogo = Setting::getValue('mail.logo')
            ?: Setting::getValue('theme.site_logo')
            ?: Setting::getValue('theme.logo')
            ?: MailSettingsController::DEFAULT_LOGO;

        if ($rawLogo && is_string($rawLogo) && trim($rawLogo) !== '') {
            $trimmed = trim($rawLogo);
            if (str_starts_with($trimmed, 'http://') || str_starts_with($trimmed, 'https://') || str_starts_with($trimmed, 'data:')) {
                $logoUrl = $trimmed;
            } elseif (str_starts_with($trimmed, '/')) {
                $logoUrl = url($trimmed);
            } else {
                $logoUrl = url('/'.$trimmed);
            }
        } else {
            $logoUrl = MailSettingsController::DEFAULT_LOGO;
        }

        $logoHeightRaw = Setting::getValue('mail.logo_height', '40');
        $logoHeightDecoded = is_string($logoHeightRaw) ? json_decode($logoHeightRaw, true) : $logoHeightRaw;
        if (is_array($logoHeightDecoded)) {
            $logoHeight = ($logoHeightDecoded[0] ?? 40).'px';
        } elseif (is_numeric($logoHeightRaw)) {
            $logoHeight = $logoHeightRaw.'px';
        } else {
            $logoHeight = (string) $logoHeightRaw;
            if ($logoHeight !== '' && ! str_ends_with($logoHeight, 'px') && ! str_ends_with($logoHeight, '%') && ! str_ends_with($logoHeight, 'rem')) {
                $logoHeight .= 'px';
            }
        }

        $socialLinksRaw = Setting::getValue('mail.social_links', '[]');

        return [
            'site_name' => $senderName,
            'site_url' => $siteUrl,
            'logo' => $logoUrl,
            'logo_height' => $logoHeight,
            'year' => date('Y'),
            'social_links' => $this->buildSocialLinksHtml(is_string($socialLinksRaw) ? $socialLinksRaw : json_encode($socialLinksRaw)),
        ];
    }

    /**
     * Combine layout pieces based on template context.
     */
    protected function assembleLayout(string $templateSlug, string $header, string $body, string $footer): string
    {
        if ($templateSlug === 'global-header') {
            return $header.$body.$footer;
        }

        if ($templateSlug === 'global-footer') {
            return $header.$body.$footer;
        }

        // If template is standalone sub-component like table, don't wrap if requested directly or wrap with preview container
        return $header.$body.$footer;
    }

    /**
     * Get header HTML content from DB or default registry.
     */
    protected function getHeaderContent(): string
    {
        $header = EmailTemplate::where('slug', 'global-header')->first() ?? EmailTemplate::where('name', 'Global Header')->first();

        return $header?->content ?? EmailTemplateRegistry::getDefaultHeaderContent();
    }

    /**
     * Get footer HTML content from DB or default registry.
     */
    protected function getFooterContent(): string
    {
        $footer = EmailTemplate::where('slug', 'global-footer')->first() ?? EmailTemplate::where('name', 'Global Footer')->first();

        $content = $footer?->content ?? EmailTemplateRegistry::getDefaultFooterContent();

        if (! str_contains($content, 'social_links')) {
            $content = str_replace('<div class="email-footer">', '<div class="email-footer">'."\n            {{ social_links }}", $content);
        }

        return $content;
    }

    /**
     * Get body content for a specific template.
     */
    protected function getBodyContent(string $templateName): string
    {
        $template = EmailTemplate::where('slug', $templateName)->first() ?? EmailTemplate::where('name', $templateName)->first();

        if ($template && $template->content !== null) {
            return $template->content;
        }

        $definition = EmailTemplateRegistry::find($templateName);

        return $definition['default_content'] ?? '';
    }

    /**
     * Build HTML string for social links using email-safe PNG icons compatible with Gmail, Outlook, etc.
     */
    protected function buildSocialLinksHtml(?string $rawSocialLinks): string
    {
        if (! $rawSocialLinks) {
            return '';
        }

        $links = is_string($rawSocialLinks) ? json_decode($rawSocialLinks, true) : $rawSocialLinks;
        if (! is_array($links) || empty($links)) {
            return '';
        }

        $icons8Map = [
            'facebook' => 'facebook-new',
            'x' => 'twitterx',
            'twitter' => 'twitterx',
            'instagram' => 'instagram-new',
            'linkedin' => 'linkedin',
            'youtube' => 'youtube-play',
            'tiktok' => 'tiktok',
            'github' => 'github',
            'discord' => 'discord-logo',
            'telegram' => 'telegram-app',
            'whatsapp' => 'whatsapp',
            'threads' => 'threads',
            'snapchat' => 'snapchat',
            'pinterest' => 'pinterest',
            'reddit' => 'reddit',
            'tumblr' => 'tumblr',
            'twitch' => 'twitch',
            'steam' => 'steam',
            'dribbble' => 'dribbble',
            'behance' => 'behance',
            'medium' => 'medium-monogram',
            'spotify' => 'spotify',
            'patreon' => 'patreon',
            'skype' => 'skype',
            'slack' => 'slack-new',
            'vk' => 'vk-com',
            'google' => 'google-logo',
            'world' => 'globe--v1',
            'website' => 'globe--v1',
            'mail' => 'new-post',
            'email' => 'new-post',
            'link' => 'link--v1',
        ];

        $itemsHtml = '';
        foreach ($links as $key => $value) {
            $name = $key;
            $icon = 'world';
            $url = $value;

            // Handle array of objects format: [{"name": "GitHub", "icon": "github", "url": "..."}]
            if (is_array($value)) {
                $name = $value['name'] ?? $value['platform'] ?? (string) $key;
                $icon = strtolower((string) ($value['icon'] ?? $name));
                $url = $value['url'] ?? '';
            }

            if (! is_string($url) || trim($url) === '') {
                continue;
            }

            $cleanUrl = htmlspecialchars(trim($url), ENT_QUOTES, 'UTF-8');
            $cleanName = htmlspecialchars(ucfirst((string) $name), ENT_QUOTES, 'UTF-8');

            // Normalize icon slug for email-safe PNG delivery
            $iconKey = strtolower(trim($icon));
            $iconKey = preg_replace('/^(brand-|icon-)/', '', $iconKey);

            $iconSlug = $icons8Map[$iconKey] ?? 'globe--v1';
            $iconUrl = "https://img.icons8.com/ios-filled/60/4b5563/{$iconSlug}.png";

            $itemsHtml .= "<td style='padding: 0 10px 0 0; vertical-align: middle;'>
                <a href='{$cleanUrl}' target='_blank' rel='noopener noreferrer' title='{$cleanName}' style='display: inline-block; width: 36px; height: 36px; line-height: 31px; background-color: #f3f4f6; border: 1px solid #e5e7eb; border-radius: 50%; text-align: center; text-decoration: none;'>
                    <img src='{$iconUrl}' alt='{$cleanName}' width='20' height='20' style='vertical-align: middle; border: 0; display: inline-block;' />
                </a>
            </td>";
        }

        if ($itemsHtml === '') {
            return '';
        }

        return "<div class='social-links-container' style='margin-bottom: 20px;'>
            <table cellpadding='0' cellspacing='0' border='0' style='margin: 0;'>
                <tr>
                    {$itemsHtml}
                </tr>
            </table>
        </div>";
    }
}
