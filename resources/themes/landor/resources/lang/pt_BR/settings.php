<?php

/*
 * Labels of the Landor tabs in Settings → Theme (config/options.json).
 */
return [
    'contact' => [
        'title' => 'Contato',
        'description' => 'Telefone, e-mail e endereço exibidos no cabeçalho, no menu lateral, nos blocos de contato e no rodapé.',
        'phone' => 'Telefone de atendimento',
        'phone_help' => 'Também vira o link de ligação (tel:) no cabeçalho e no rodapé.',
        'email' => 'E-mail de contato',
        'email_help' => 'Exibido no menu lateral, no rodapé e no bloco de contato.',
        'address' => 'Endereço',
        'address_help' => 'Exibido no rodapé e usado pelo mapa do bloco de contato quando ele não tem endereço próprio.',
    ],
    'header' => [
        'title' => 'Cabeçalho',
        'description' => 'Botão de chamada e logotipo claro usado sobre fundos escuros.',
        'cta_text' => 'Texto do botão',
        'cta_text_placeholder' => 'Fale conosco',
        'cta_text_help' => 'Vazio usa "Fale conosco".',
        'cta_url' => 'Link do botão',
        'cta_url_help' => 'Um caminho do site (/contato), âncora (#secao) ou endereço http(s), mailto: ou tel:.',
        'logo_light' => 'Logotipo claro',
        'logo_light_help' => 'Versão branca do logotipo, usada no cabeçalho transparente das páginas internas e da página 404. Vazio usa o logotipo do tema.',
    ],
    'footer' => [
        'title' => 'Rodapé',
        'description' => 'Chamada de fechamento e logotipo grande da faixa final do site.',
        'heading' => 'Título de fechamento',
        'heading_placeholder' => 'Vamos trabalhar juntos',
        'heading_help' => 'Quebras de linha separam as linhas; *asteriscos* destacam palavras.',
        'button_text' => 'Texto do botão',
        'button_text_placeholder' => 'Solicite uma proposta',
        'button_url' => 'Link do botão',
        'big_logo' => 'Logotipo grande',
        'big_logo_help' => 'Imagem larga (cerca de 1150 × 200 px) exibida na faixa final do rodapé. Vazio usa o logotipo do tema.',
    ],
    'appearance' => [
        'title' => 'Aparência',
        'description' => 'Cores e fontes do template. Valores diferentes do padrão substituem as variáveis CSS do tema em todo o site.',
        'primary_color' => 'Cor principal',
        'primary_color_help' => 'Botões, títulos de destaque e fundos escuros.',
        'accent_color' => 'Cor de destaque',
        'accent_color_help' => 'O amarelo-limão do template: selos, sublinhados e detalhes.',
        'highlight_color' => 'Cor de realce',
        'body_text_color' => 'Cor do texto',
        'body_font' => 'Fonte principal',
        'font_help' => 'Carregada do Google Fonts quando diferente da padrão.',
        'accent_font' => 'Fonte de destaque',
        'accent_font_help' => 'Fonte serifada das palavras destacadas nos títulos.',
    ],
];
