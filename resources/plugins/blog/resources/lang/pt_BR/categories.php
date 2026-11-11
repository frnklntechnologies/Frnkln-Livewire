<?php

return [
    'title' => 'Categorias',
    'create' => 'Criar Categoria',
    'edit' => 'Editar Categoria',
    'description' => 'Gerencie as categorias do seu blog aqui.',
    'search' => 'Buscar categorias...',
    'fields' => [
        'id' => 'Id',
        'name' => 'Nome',
        'slug' => 'Link Permanente',
        'description' => 'Descrição',
        'parent' => 'Categoria Pai',
        'status' => 'Status',
        'date' => 'Data',
    ],
    'placeholders' => [
        'name' => 'Nome da categoria',
        'description' => 'Descrição da categoria...',
    ],
    'help' => [
        'slug' => 'Esta será a versão amigável da URL para o nome.',
    ],
    'publishing' => 'Publicação',
    'actions' => [
        'create' => 'Criar Categoria',
        'update' => 'Atualizar Categoria',
    ],
    'statuses' => [
        'draft' => 'Rascunho',
        'published' => 'Publicado',
    ],
    'posts_in_category' => 'Posts vinculados a esta categoria.',
];
