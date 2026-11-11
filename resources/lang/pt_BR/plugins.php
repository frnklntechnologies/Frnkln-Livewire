<?php

return [
    'title' => 'Plugins',
    'description' => 'Gerencie facilmente os plugins que você ama.',
    'search' => 'Pesquisar plugins...',
    'search_placeholder' => 'Pesquisar plugins...',
    'no_plugins_found' => 'Nenhum plugin encontrado.',
    'filters' => [
        'title' => 'Filtrar por status',
        'all' => 'Todos os Plugins',
        'activated' => 'Ativado',
        'deactivated' => 'Desativado',
    ],
    'views' => [
        'grid' => 'Visualização em grade',
        'list' => 'Visualização em lista',
    ],
    'table' => [
        'plugin' => 'Plugin',
        'name' => 'Nome',
        'version' => 'Versão',
        'author' => 'Autor',
        'status' => 'Status',
        'description' => 'Descrição',
        'actions' => 'Ações',
    ],
    'empty' => [
        'no_matching' => 'Nenhum plugin correspondente',
        'no_found' => 'Nenhum plugin encontrado',
        'adjust_filters' => 'Tente ajustar sua pesquisa ou filtros.',
        'upload_hint' => 'Envie plugins para o diretório :path para vê-los aqui.',
        'clear_filters' => 'Limpar filtros',
    ],
    'pagination' => [
        'rows_per_page' => 'Linhas por página',
        'of' => 'de',
        'first' => 'Ir para a primeira página',
        'previous' => 'Ir para a página anterior',
        'next' => 'Ir para a próxima página',
        'last' => 'Ir para a última página',
    ],
    'actions' => [
        'activate' => 'Ativar',
        'deactivate' => 'Desativar',
        'activating' => 'Ativando...',
        'deactivating' => 'Desativando...',
        'settings' => 'Configurações',
        'remove' => 'Remover Plugin',
        'removing' => 'Removendo...',
    ],
    'dialogs' => [
        'activate' => [
            'title' => 'Ativar Plugin',
            'description' => 'Tem certeza de que deseja ativar o plugin :name?',
        ],
        'deactivate' => [
            'title' => 'Desativar Plugin',
            'description' => 'Tem certeza de que deseja desativar o plugin :name? Isso pode afetar recursos que dependem deste plugin.',
        ],
        'delete' => [
            'title' => 'Tem certeza?',
            'description' => 'Isso excluirá permanentemente o plugin :name e removerá todos os seus arquivos do servidor. Esta ação não pode ser desfeita.',
        ],
    ],
    'status' => [
        'activated' => 'Ativado',
        'deactivated' => 'Desativado',
    ],
    'flash_not_found' => 'Plugin não encontrado.',
    'flash_invalid_id' => 'Identificador de plugin inválido.',
    'flash_settings_updated' => 'Configurações de :name atualizadas com sucesso!',
    'settings_description' => 'Gerencie as configurações e preferências do plugin :name.',
    'author_unknown' => 'Desconhecido',
    'no_description' => 'Nenhuma descrição disponível.',
];
