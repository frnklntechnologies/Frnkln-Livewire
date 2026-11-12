<?php

namespace Frnkln\Themes\Settings;

/**
 * Font families offered by `font` option fields that declare no options of their own, and the Google Fonts
 * stylesheet URL @themeHead loads for the families the active theme options use.
 */
class ThemeFonts
{
    /**
     * @var array<int, string>
     */
    public const FAMILIES = [
        'Inter', 'Manrope', 'DM Sans', 'Outfit', 'Plus Jakarta Sans', 'Poppins', 'Montserrat', 'Roboto', 'Open Sans',
        'Lato', 'Nunito Sans', 'Work Sans', 'Raleway', 'Urbanist', 'Sora', 'Space Grotesk', 'Figtree', 'Onest',
        'Playfair Display', 'Cormorant Garamond', 'Lora', 'Merriweather', 'Fraunces', 'Libre Baskerville',
        'DM Serif Display', 'Instrument Serif',
    ];

    /**
     * Families rendered by the browser without a download (never requested from Google Fonts).
     *
     * @var array<int, string>
     */
    public const SYSTEM = ['Arial', 'Helvetica', 'Georgia', 'Times New Roman', 'system-ui', 'sans-serif', 'serif'];

    /**
     * Google Fonts css2 URL for the given families (null when none needs downloading).
     *
     * @param  array<int, string>  $families
     */
    public static function googleUrl(array $families, string $weights = '400;500;600;700'): ?string
    {
        $families = array_values(array_unique(array_filter(
            array_map(fn (string $family): string => trim(preg_replace('/[^A-Za-z0-9 \-]/', '', $family) ?? ''), $families),
            fn (string $family): bool => $family !== '' && ! in_array($family, self::SYSTEM, true),
        )));

        if ($families === []) {
            return null;
        }

        $query = implode('&', array_map(
            fn (string $family): string => 'family='.str_replace(' ', '+', $family).':wght@'.$weights,
            $families,
        ));

        return 'https://fonts.googleapis.com/css2?'.$query.'&display=swap';
    }
}
