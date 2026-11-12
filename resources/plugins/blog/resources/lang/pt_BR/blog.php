<?php

return [
    'title' => 'Blog',

    'dashboard' => [
        'total_posts' => 'Total de Posts',
        'published' => 'Publicados',
        'total_categories' => 'Total de Categorias',
        'active' => 'Ativas',
    ],

    // Flash Messages
    'flash_post_created' => 'Post criado com sucesso.',
    'flash_post_updated' => 'Post atualizado com sucesso.',
    'flash_post_deleted' => 'Post excluído com sucesso.',
    'flash_posts_bulk_deleted' => 'Posts selecionados excluídos com sucesso.',
    'flash_posts_status_updated' => 'Status dos posts atualizados com sucesso.',
    'flash_no_posts_selected' => 'Nenhum post selecionado.',
    'flash_category_created' => 'Categoria criada com sucesso!',
    'flash_category_updated' => 'Categoria atualizada com sucesso!',
    'flash_category_deleted' => 'Categoria excluída com sucesso!',
    'flash_categories_bulk_deleted' => 'Categorias selecionadas excluídas com sucesso.',
    'flash_categories_status_updated' => 'Status das categorias selecionadas atualizado com sucesso.',
    'flash_no_categories_selected' => 'Nenhuma categoria selecionada.',
    'flash_blog_settings_updated' => 'Configurações do blog atualizadas com sucesso.',

    // Notifications Preferences
    'notifications_module_title' => 'Blog',
    'notifications_module_desc' => 'Publicação de artigos, criação de categorias e novos comentários recebidos.',

    // Widgets de tema
    'admin_bar' => [
        'edit_post' => 'Editar post',
    ],
    'widgets' => [
        'recent_posts' => [
            'name' => 'Posts recentes',
            'description' => 'Últimos posts publicados, com data.',
        ],
        'categories' => [
            'name' => 'Categorias do blog',
            'description' => 'Lista das categorias publicadas.',
        ],
        'fields' => [
            'limit' => 'Quantidade',
        ],
    ],
];
