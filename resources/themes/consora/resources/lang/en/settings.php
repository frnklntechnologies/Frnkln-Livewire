<?php

/*
 * Labels of the Consora tabs in Settings → Theme (config/settings_schema.json).
 */
return [
    'contact' => [
        'title' => 'Contact',
        'description' => 'Phone, email and address shown in the site header, side menu and footer.',
        'phone' => 'Phone number',
        'phone_help' => 'Also used as the call link (tel:) in the header and footer.',
        'email' => 'Contact email',
        'email_help' => 'Shown in the site side menu.',
        'address' => 'Address',
        'address_help' => 'Shown in the header and in the footer "Location" column.',
    ],
    'header' => [
        'title' => 'Header',
        'description' => 'Call-to-action button shown to the right of the main menu.',
        'cta_text' => 'Button text',
        'cta_text_placeholder' => 'Get in touch',
        'cta_text_help' => 'Empty uses "Get in touch".',
        'cta_url' => 'Button link',
        'cta_url_help' => 'A site path (/contact), anchor (#section) or http(s), mailto: or tel: address.',
    ],
];
