<?php

/*
 * Labels of the Landor tabs in Settings → Theme (config/options.json).
 */
return [
    'contact' => [
        'title' => 'Contact',
        'description' => 'Phone, e-mail and address shown in the header, side menu, contact blocks and footer.',
        'phone' => 'Phone',
        'phone_help' => 'Also becomes the call link (tel:) in the header and footer.',
        'email' => 'Contact e-mail',
        'email_help' => 'Shown in the side menu, footer and contact block.',
        'address' => 'Address',
        'address_help' => 'Shown in the footer and used by the contact block map when it has no address of its own.',
    ],
    'header' => [
        'title' => 'Header',
        'description' => 'Call-to-action button and light logo used over dark backgrounds.',
        'cta_text' => 'Button text',
        'cta_text_placeholder' => 'Get in touch',
        'cta_text_help' => 'Empty uses "Get in touch".',
        'cta_url' => 'Button link',
        'cta_url_help' => 'A site path (/contact), an anchor (#section) or an http(s), mailto: or tel: address.',
        'logo_light' => 'Light logo',
        'logo_light_help' => 'White version of the logo, used on the transparent header of inner pages and the 404 page. Empty uses the theme logo.',
    ],
    'footer' => [
        'title' => 'Footer',
        'description' => 'Closing call-to-action and large logo of the last band of the site.',
        'heading' => 'Closing heading',
        'heading_placeholder' => 'Let’s work together',
        'heading_help' => 'Line breaks split the lines; *asterisks* highlight words.',
        'button_text' => 'Button text',
        'button_text_placeholder' => 'Get a free quote',
        'button_url' => 'Button link',
        'big_logo' => 'Large logo',
        'big_logo_help' => 'Wide image (about 1150 × 200 px) shown on the last band of the footer. Empty uses the theme logo.',
    ],
    'appearance' => [
        'title' => 'Appearance',
        'description' => 'Colors and fonts of the template. Values that differ from the defaults replace the theme CSS variables across the site.',
        'primary_color' => 'Primary color',
        'primary_color_help' => 'Buttons, highlighted headings and dark backgrounds.',
        'accent_color' => 'Accent color',
        'accent_color_help' => 'The template’s lime yellow: badges, underlines and details.',
        'highlight_color' => 'Highlight color',
        'body_text_color' => 'Text color',
        'body_font' => 'Main font',
        'font_help' => 'Loaded from Google Fonts when it differs from the default.',
        'accent_font' => 'Accent font',
        'accent_font_help' => 'Serif font of the highlighted words in headings.',
    ],
];
