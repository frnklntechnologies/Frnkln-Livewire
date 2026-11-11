<?php

use Illuminate\Support\Facades\Blade;

test('smart table renders schema, columns, rows and pagination in blade', function () {
    $payload = [
        'id' => 'users-table',
        'schema' => [
            'columns' => [
                [
                    'name' => 'name',
                    'label' => 'Nome',
                    'type' => 'text',
                    'sortable' => true,
                    'searchable' => true,
                    'hidden' => false,
                    'align' => 'left',
                ],
                [
                    'name' => 'email',
                    'label' => 'E-mail',
                    'type' => 'text',
                    'sortable' => true,
                    'searchable' => true,
                    'hidden' => false,
                    'align' => 'left',
                ],
                [
                    'name' => 'is_active',
                    'label' => 'Status',
                    'type' => 'boolean',
                    'sortable' => false,
                    'searchable' => false,
                    'hidden' => false,
                    'align' => 'center',
                ],
            ],
            'filters' => [
                [
                    'name' => 'role',
                    'label' => 'Função',
                    'type' => 'select',
                    'options' => [
                        ['value' => 'admin', 'label' => 'Administrador'],
                        ['value' => 'member', 'label' => 'Membro'],
                    ],
                ],
            ],
            'actions' => [
                [
                    'name' => 'edit',
                    'label' => 'Editar',
                    'context' => 'row',
                    'url' => '/admin/users/{id}/edit',
                    'method' => 'get',
                    'icon' => 'pencil-edit-02',
                ],
                [
                    'name' => 'delete',
                    'label' => 'Excluir Selecionados',
                    'context' => 'bulk',
                    'url' => '/admin/users/bulk-destroy',
                    'method' => 'delete',
                    'confirm' => 'Deseja excluir os itens selecionados?',
                    'variant' => 'destructive',
                ],
            ],
            'defaultSort' => '-id',
            'perPageOptions' => [10, 15, 25],
        ],
        'rows' => [
            [
                'id' => 1,
                'name' => 'John Doe',
                'email' => 'john@example.com',
                'is_active' => true,
            ],
            [
                'id' => 2,
                'name' => 'Jane Smith',
                'email' => 'jane@example.com',
                'is_active' => false,
                '_lock' => [
                    'is_locked' => true,
                    'user_name' => 'Admin User',
                    'is_current_user' => false,
                ],
            ],
        ],
        'meta' => [
            'current_page' => 1,
            'last_page' => 2,
            'per_page' => 10,
            'total' => 15,
            'from' => 1,
            'to' => 10,
        ],
        'state' => [
            'search' => 'john',
            'filter' => ['role' => 'admin'],
            'sort' => 'name',
            'page' => 1,
            'per_page' => 10,
        ],
    ];

    $html = Blade::render('<x-smart-table :payload="$payload" />', ['payload' => $payload]);

    expect($html)
        ->toContain('data-table-id="users-table"')
        ->toContain('John Doe')
        ->toContain('jane@example.com')
        ->toContain('Função')
        ->toContain('Administrador')
        ->toContain('<svg')
        ->toContain('Admin User está editando')
        ->toContain(Blade::render('<x-hugeicons-layout-3-column class="h-4 w-4" />'))
        ->not->toContain(Blade::render('<x-hugeicons-check-list class="h-4 w-4" />'));
});

test('smart form renders main and sidebar sections, field types and validation', function () {
    $payload = [
        'schema' => [
            'sections' => [
                [
                    'name' => 'general',
                    'title' => 'Informações Gerais',
                    'description' => 'Dados principais do artigo',
                    'placement' => 'main',
                    'fields' => [
                        [
                            'name' => 'title',
                            'label' => 'Título',
                            'type' => 'text',
                            'required' => true,
                            'span' => 8,
                        ],
                        [
                            'name' => 'slug',
                            'label' => 'Slug URL',
                            'type' => 'slug',
                            'source' => 'title',
                            'span' => 4,
                        ],
                        [
                            'name' => 'content',
                            'label' => 'Conteúdo',
                            'type' => 'textarea',
                            'span' => 12,
                        ],
                        [
                            'name' => 'price',
                            'label' => 'Preço',
                            'type' => 'currency',
                            'span' => 6,
                        ],
                        [
                            'name' => 'contact_phone',
                            'label' => 'Telefone de Contato',
                            'type' => 'phone',
                            'span' => 6,
                        ],
                    ],
                ],
                [
                    'name' => 'publish',
                    'title' => 'Publicação',
                    'description' => 'Controle de visibilidade',
                    'placement' => 'sidebar',
                    'fields' => [
                        [
                            'name' => 'is_published',
                            'label' => 'Publicado no site',
                            'type' => 'toggle',
                            'default' => true,
                        ],
                        [
                            'name' => 'featured_image',
                            'label' => 'Imagem de Destaque',
                            'type' => 'image',
                        ],
                    ],
                ],
            ],
        ],
        'values' => [
            'title' => 'Meu Primeiro Post',
            'slug' => 'meu-primeiro-post',
            'content' => 'Conteúdo do artigo...',
            'price' => '149.90',
            'contact_phone' => '(11) 99999-8888',
            'is_published' => true,
            'featured_image' => 'https://example.com/cover.jpg',
        ],
        'errors' => [],
    ];

    $html = Blade::render(
        '<x-smart-form :payload="$payload" action="/posts" method="POST" submit-text="Salvar Post" cancel-url="/posts" />',
        ['payload' => $payload]
    );

    expect($html)
        ->toContain('action="/posts"')
        ->toContain('Informações Gerais')
        ->toContain('Meu Primeiro Post')
        ->toContain('meu-primeiro-post')
        ->toContain('Conteúdo do artigo...')
        ->toContain('Publicado no site')
        ->toContain('Salvar Post')
        ->toContain('https://example.com/cover.jpg')
        ->toContain('lg:col-span-2');
});
