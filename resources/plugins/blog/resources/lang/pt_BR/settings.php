<?php

return [
    'nav_title' => 'Blog',
    'nav_description' => 'Configure como seu blog se comporta',
    'title' => 'Configurações do Blog',
    'description' => 'Configure como o seu blog se comporta.',
    'fields' => [
        'blog_page' => 'Página do Blog',
        'posts_per_page' => 'Postagens por página na categoria',
        'enable_schema' => 'Habilitar Schema para o Blog',
        'schema_type' => 'Tipo de Schema',
    ],
    'placeholders' => [
        'select_page' => 'Selecione uma página',
        'select_schema' => 'Selecione o tipo de esquema',
    ],
    'help' => [
        'blog_page' => 'Determine qual página é marcada como a página principal do blog.',
        'posts_per_page' => 'Intervalo entre 5 e 25.',
        'schema_org' => 'Saiba mais: ',
    ],
    'posts_count' => ':count postagens',
];
