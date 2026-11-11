<?php

return [
    'title' => 'Relatórios',
    'description' => 'Análises e estatísticas do blog.',
    'metrics' => [
        'total_posts' => 'Total de Postagens',
        'total_views' => 'Total de Visualizações',
        'avg_views' => 'Média de Visualizações por Postagem',
        'top_category' => 'Categoria Principal',
        'published' => ':count publicadas',
        'drafts' => ':count rascunhos',
        'archived' => ':count arquivadas',
        'views_change' => 'nos últimos 30 dias',
        'posts_count' => ':count postagens',
    ],
    'charts' => [
        'posts_by_category' => [
            'title' => 'Posts por Categoria',
            'description' => 'Distribuição de posts em diferentes categorias.',
        ],
        'views_by_category' => [
            'title' => 'Visualizações por Categoria',
            'description' => 'Distribuição de visualizações em diferentes categorias de conteúdo.',
        ],
        'no_data' => 'Nenhum dado disponível',
    ],
    'top_posts' => [
        'title' => 'Posts com Melhor Desempenho',
        'description' => 'Os artigos mais visualizados no seu site.',
        'views_count' => ':count visualizações',
    ],
];
