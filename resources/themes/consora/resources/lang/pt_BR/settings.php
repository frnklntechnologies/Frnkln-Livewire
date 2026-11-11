<?php

/*
 * Labels of the Consora tabs in Settings → Theme (config/settings_schema.json).
 */
return [
    'contact' => [
        'title' => 'Contato',
        'description' => 'Telefone, e-mail e endereço exibidos no topo, no menu lateral e no rodapé do site.',
        'phone' => 'Telefone de atendimento',
        'phone_help' => 'Também vira o link de ligação (tel:) no topo e no rodapé.',
        'email' => 'E-mail de contato',
        'email_help' => 'Exibido no menu lateral do site.',
        'address' => 'Endereço',
        'address_help' => 'Exibido no topo e na coluna "Endereço" do rodapé.',
    ],
    'header' => [
        'title' => 'Cabeçalho',
        'description' => 'Botão de chamada exibido à direita do menu principal.',
        'cta_text' => 'Texto do botão',
        'cta_text_placeholder' => 'Fale conosco',
        'cta_text_help' => 'Vazio usa "Fale conosco".',
        'cta_url' => 'Link do botão',
        'cta_url_help' => 'Um caminho do site (/contato), âncora (#secao) ou endereço http(s), mailto: ou tel:.',
    ],
];
