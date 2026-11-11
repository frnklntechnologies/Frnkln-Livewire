<?php

return [
    'title' => 'Central de Notificações',
    'description' => 'Acompanhe todos os eventos, ordens de serviço, alertas financeiros e atualizações dos módulos.',
    'bell' => [
        'title' => 'Notificações',
        'unread' => ':count nova|:count novas',
        'all_caught_up' => 'Tudo em dia',
        'mark_all_read' => 'Ler todas',
        'empty_title' => 'Nenhuma notificação',
        'empty_description' => 'Você está atualizado com todos os alertas e atividades do sistema.',
        'view_all' => 'Ver todas as notificações',
        'open_action' => 'Abrir',
    ],
    'filters' => [
        'search_placeholder' => 'Buscar notificações...',
        'status' => 'Status',
        'all' => 'Todas',
        'unread' => 'Não lidas',
        'read' => 'Lidas',
        'module' => 'Módulo',
        'all_modules' => 'Todos os módulos',
        'clear_filters' => 'Limpar filtros',
    ],
    'actions' => [
        'mark_all_as_read' => 'Marcar todas como lidas',
        'clear_read' => 'Limpar lidas',
        'view_details' => 'Ver detalhes',
        'mark_as_read' => 'Marcar como lida',
        'delete' => 'Excluir notificação',
    ],
    'empty' => [
        'title' => 'Nenhuma notificação encontrada',
        'unread_description' => 'Você leu todas as notificações pendentes.',
        'filter_description' => 'Nenhum alerta ou notificação corresponde aos filtros selecionados.',
    ],
    'dialogs' => [
        'mark_read_title' => 'Marcar Notificação como Lida',
        'mark_read_description' => 'Deseja marcar esta notificação como lida?',
        'mark_read_confirm' => 'Sim, marcar como lida',
        'marking_read' => 'Marcando...',
        'mark_all_read_title' => 'Marcar Todas como Lidas',
        'mark_all_read_description' => 'Deseja marcar todas as notificações pendentes como lidas?',
        'mark_all_read_confirm' => 'Sim, marcar todas',
        'clear_read_title' => 'Limpar Notificações Lidas',
        'clear_read_description' => 'Deseja realmente remover todas as notificações que já foram lidas? Esta ação excluirá permanentemente os registros e não poderá ser desfeita.',
        'clear_read_confirm' => 'Sim, limpar lidas',
        'clearing_read' => 'Apagando...',
        'delete_title' => 'Excluir Notificação',
        'delete_description' => 'Deseja realmente excluir permanentemente esta notificação?',
        'delete_confirm' => 'Sim, excluir',
        'deleting' => 'Apagando...',
        'cancel' => 'Cancelar',
    ],
    'time' => [
        'just_now' => 'Agora mesmo',
        'minute_ago' => 'há :count minuto',
        'minutes_ago' => 'há :count minutos',
        'hour_ago' => 'há :count hora',
        'hours_ago' => 'há :count horas',
        'day_ago' => 'há :count dia',
        'days_ago' => 'há :count dias',
        'received_at' => 'Recebido :time',
        'read_at' => 'Lido :time',
        'received_label' => 'Recebido',
        'read_label' => 'Lido',
    ],
    'messages' => [
        'marked_as_read' => 'Notificação marcada como lida.',
        'all_marked_as_read' => 'Todas as notificações foram marcadas como lidas.',
        'cleared_read' => 'Notificações lidas foram removidas com sucesso.',
        'deleted' => 'Notificação excluída com sucesso.',
    ],
    'events' => [
        'login' => [
            'title' => 'Novo Acesso à Conta',
            'message' => 'Um novo login foi realizado na sua conta em :time (IP: :ip).',
        ],
        'password_changed' => [
            'title' => 'Senha Alterada',
            'message' => 'A senha da sua conta foi alterada com sucesso.',
        ],
        'password_reset' => [
            'title' => 'Senha Redefinida',
            'message' => 'A senha da sua conta foi redefinida com sucesso.',
        ],
        '2fa_enabled' => [
            'title' => 'Autenticação 2FA Ativada',
            'message' => 'A autenticação em dois fatores (2FA) foi ativada com sucesso para a sua conta.',
        ],
        '2fa_disabled' => [
            'title' => 'Autenticação 2FA Desativada',
            'message' => 'A autenticação em dois fatores (2FA) foi desativada da sua conta.',
        ],
        'maintenance_activated' => [
            'title' => 'Modo de Manutenção Ativado',
            'message' => 'O modo de manutenção foi ativado por :user.',
        ],
        'maintenance_deactivated' => [
            'title' => 'Modo de Manutenção Desativado',
            'message' => 'O sistema voltou à operação normal (desativado por :user).',
        ],
        'page_created' => [
            'title' => 'Nova Página Criada',
            'message' => 'A página ":title" foi criada por :user.',
        ],
        'page_updated' => [
            'title' => 'Página Atualizada',
            'message' => 'A página ":title" foi modificada por :user.',
        ],
        'page_deleted' => [
            'title' => 'Página Excluída',
            'message' => 'A página ":title" foi excluída por :user.',
        ],
        'page_bulk_deleted' => [
            'title' => 'Páginas Excluídas',
            'message' => ':count página(s) foram excluídas por :user.',
        ],
        'page_bulk_updated' => [
            'title' => 'Páginas Atualizadas',
            'message' => ':count página(s) foram atualizadas por :user.',
        ],
        'user_created' => [
            'title' => 'Novo Usuário Criado',
            'message' => 'O usuário ":name" foi cadastrado por :user.',
        ],
        'user_updated' => [
            'title' => 'Usuário Atualizado',
            'message' => 'O usuário ":name" foi atualizado por :user.',
        ],
        'user_deleted' => [
            'title' => 'Usuário Excluído',
            'message' => 'O usuário ":name" foi excluído por :user.',
        ],
        'user_bulk_deleted' => [
            'title' => 'Usuários Excluídos',
            'message' => ':count usuário(s) foram excluídos por :user.',
        ],
        'role_created' => [
            'title' => 'Nova Função Criada',
            'message' => 'O perfil de acesso ":name" foi criado por :user.',
        ],
        'role_updated' => [
            'title' => 'Função Atualizada',
            'message' => 'O perfil de acesso ":name" foi atualizado por :user.',
        ],
        'role_deleted' => [
            'title' => 'Função Excluída',
            'message' => 'O perfil de acesso ":name" foi excluído por :user.',
        ],
        'menu_created' => [
            'title' => 'Novo Menu Criado',
            'message' => 'O menu ":name" foi criado por :user.',
        ],
        'menu_updated' => [
            'title' => 'Menu Atualizado',
            'message' => 'O menu ":name" foi modificado por :user.',
        ],
        'menu_deleted' => [
            'title' => 'Menu Excluído',
            'message' => 'O menu ":name" foi excluído por :user.',
        ],
    ],
];
