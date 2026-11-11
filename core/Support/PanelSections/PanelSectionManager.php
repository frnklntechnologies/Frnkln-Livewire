<?php

namespace Frnkln\Support\PanelSections;

use Frnkln\Plugins\Facades\Hook;

class PanelSectionManager
{
    /** @var array<string, PanelSection> */
    protected array $sections = [];

    protected bool $initialized = false;

    /**
     * Register or retrieve a panel section.
     */
    public function registerSection(PanelSection $section): static
    {
        $this->sections[$section->getId()] = $section;

        return $this;
    }

    /**
     * Get or create a section by ID.
     */
    public function section(string $id): PanelSection
    {
        if (! isset($this->sections[$id])) {
            $this->sections[$id] = new PanelSection($id);
        }

        return $this->sections[$id];
    }

    /**
     * Register an item into a section.
     */
    public function registerItem(string $sectionId, PanelSectionItem $item): static
    {
        $this->section($sectionId)->registerItem($item);

        return $this;
    }

    /**
     * Get all authorized panel sections, sorted by priority and filtered by permissions.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getSections(): array
    {
        $this->ensureDefaultSections();

        $authorizedSections = array_filter(
            $this->sections,
            fn (PanelSection $s) => $s->isAuthorized()
        );

        usort($authorizedSections, fn (PanelSection $a, PanelSection $b) => $a->getPriority() <=> $b->getPriority());

        $result = array_map(fn (PanelSection $s) => $s->toArray(), $authorizedSections);

        // Allow plugins to filter or modify panel sections dynamically
        return Hook::filter('panel_sections', $result);
    }

    /**
     * Register core default sections if not already registered.
     */
    protected function ensureDefaultSections(): void
    {
        if ($this->initialized) {
            return;
        }

        $this->initialized = true;

        if (! isset($this->sections['general'])) {
            $general = $this->section('general')
                ->setTitle('settings.sections.general')
                ->setDescription('settings.sections.general_desc')
                ->setIcon('IconSettings')
                ->setPriority(10);

            $general->registerItem(
                PanelSectionItem::make('general')
                    ->setTitle('settings.general')
                    ->setDescription('settings.general_description')
                    ->setIcon('IconSettings')
                    ->setRoute('settings.general')
                    ->setPermission('settings.general')
                    ->setPriority(10)
            )->registerItem(
                PanelSectionItem::make('smart_tables')
                    ->setTitle('settings.smart_tables')
                    ->setDescription('settings.smart_tables_description')
                    ->setIcon('IconTable')
                    ->setRoute('settings.smart-tables')
                    ->setPermission('settings.general')
                    ->setPriority(20)
            )->registerItem(
                PanelSectionItem::make('theme_options')
                    ->setTitle('settings.theme_options')
                    ->setDescription('settings.theme_options_description')
                    ->setIcon('IconPalette')
                    ->setRoute('settings.theme')
                    ->setPermission('settings.theme')
                    ->setPriority(30)
            );
        }

        if (! isset($this->sections['communications'])) {
            $comms = $this->section('communications')
                ->setTitle('settings.sections.communications')
                ->setDescription('settings.sections.communications_desc')
                ->setIcon('IconMail')
                ->setPriority(20);

            $comms->registerItem(
                PanelSectionItem::make('mail_settings')
                    ->setTitle('settings.mail_settings')
                    ->setDescription('settings.mail_settings_description')
                    ->setIcon('IconMail')
                    ->setRoute('settings.mail')
                    ->setPermission('settings.mail')
                    ->setPriority(10)
            );
        }

        if (! isset($this->sections['integrations'])) {
            $integrations = $this->section('integrations')
                ->setTitle('settings.sections.integrations')
                ->setDescription('settings.sections.integrations_desc')
                ->setIcon('IconPlug')
                ->setPriority(30);

            $integrations->registerItem(
                PanelSectionItem::make('google_analytics')
                    ->setTitle('settings.google_analytics')
                    ->setDescription('settings.google_analytics_description')
                    ->setIcon('IconChartBar')
                    ->setRoute('settings.google-analytics')
                    ->setPermission('settings.google_analytics')
                    ->setPriority(10)
            )->registerItem(
                PanelSectionItem::make('website_tracking')
                    ->setTitle('settings.website_tracking')
                    ->setDescription('settings.website_tracking_description')
                    ->setIcon('IconWorld')
                    ->setRoute('settings.website-tracking')
                    ->setPermission('settings.google_analytics')
                    ->setPriority(20)
            )->registerItem(
                PanelSectionItem::make('captcha')
                    ->setTitle('settings.captcha')
                    ->setDescription('settings.captcha_description')
                    ->setIcon('IconShieldCheck')
                    ->setRoute('settings.captcha')
                    ->setPermission('settings.captcha')
                    ->setPriority(30)
            )->registerItem(
                PanelSectionItem::make('social_login')
                    ->setTitle('settings.social_login')
                    ->setDescription('settings.social_login_description')
                    ->setIcon('IconBrandGoogle')
                    ->setRoute('settings.social-login')
                    ->setPermission('settings.social_login')
                    ->setPriority(40)
            )->registerItem(
                PanelSectionItem::make('api_settings')
                    ->setTitle('settings.api_settings')
                    ->setDescription('settings.api_settings_description')
                    ->setIcon('IconKey')
                    ->setRoute('settings.api')
                    ->setPermission('settings.api_key')
                    ->setPriority(50)
            );
        }

        if (! isset($this->sections['system'])) {
            $this->section('system')
                ->setTitle('settings.sections.system')
                ->setDescription('settings.sections.system_desc')
                ->setIcon('IconCpu')
                ->setPriority(90);
        }
    }
}
