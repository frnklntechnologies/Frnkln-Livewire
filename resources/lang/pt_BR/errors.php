<?php

return [
    'error' => 'Erro',
    'error_code' => 'Código do Erro: :code',
    'back_to_home' => 'Voltar para o Início',
    'back_to_dashboard' => 'Ir para o Painel',
    'go_back' => 'Voltar à página anterior',
    'reload' => 'Recarregar Página',
    'contact_support' => 'Suporte',
    'error_details' => 'Detalhes Técnicos',
    'technical_details' => 'Informações Adicionais',

    // Status codes
    '400' => [
        'title' => 'Requisição Inválida',
        'subtitle' => 'Não foi possível processar a requisição enviada.',
        'description' => 'O servidor não conseguiu entender os parâmetros fornecidos. Verifique se os dados informados estão corretos.',
    ],
    '401' => [
        'title' => 'Não Autenticado',
        'subtitle' => 'Autenticação necessária para continuar.',
        'description' => 'Você precisa estar conectado à sua conta para acessar esta área ou recurso.',
    ],
    '402' => [
        'title' => 'Pagamento Necessário',
        'subtitle' => 'Pagamento necessário para continuar.',
        'description' => 'O acesso a este recurso requer uma assinatura ativa ou confirmação de pagamento.',
    ],
    '403' => [
        'title' => 'Acesso Negado',
        'subtitle' => 'Permissão insuficiente para este recurso.',
        'description' => 'Você não tem permissão para visualizar ou executar ações nesta página. Se você acredita que isso é um erro, contate o administrador.',
    ],
    '404' => [
        'title' => 'Essa página se perdeu por aí',
        'subtitle' => 'O caminho solicitado não existe ou foi movido.',
        'description' => 'O link que você seguiu pode estar quebrado ou a página foi movida. Tente uma das rotas abaixo.',
    ],
    '419' => [
        'title' => 'Página Expirada',
        'subtitle' => 'Sua sessão de segurança expirou.',
        'description' => 'Por motivos de segurança, o token da sua sessão expirou devido ao tempo de inatividade. Atualize a página para continuar.',
    ],
    '422' => [
        'title' => 'Dados Inválidos',
        'subtitle' => 'Não foi possível validar as informações fornecidas.',
        'description' => 'Os dados enviados contêm inconsistências ou campos obrigatórios não preenchidos.',
    ],
    '429' => [
        'title' => 'Muitas Requisições',
        'subtitle' => 'Limite de requisições excedido temporariamente.',
        'description' => 'Você realizou muitas tentativas ou requisições em um curto intervalo de tempo. Por favor, aguarde alguns instantes antes de tentar novamente.',
    ],
    '500' => [
        'title' => 'Algo deu errado por aqui',
        'subtitle' => 'Ocorreu uma falha inesperada no sistema.',
        'description' => 'Nossos servidores encontraram um problema inesperado ao processar sua solicitação. O erro foi registrado para análise da equipe.',
    ],
    '502' => [
        'title' => 'Falha no Gateway',
        'subtitle' => 'Resposta inválida do servidor intermediário.',
        'description' => 'O servidor recebeu uma resposta inválida enquanto tentava processar sua requisição.',
    ],
    '503' => [
        'title' => 'Serviço Indisponível',
        'subtitle' => 'Sistema em manutenção ou temporariamente sobrecarregado.',
        'description' => 'Estamos realizando melhorias ou uma manutenção preventiva programada. O serviço estará disponível novamente em instantes.',
    ],
    '504' => [
        'title' => 'Tempo Limite Esgotado',
        'subtitle' => 'O servidor demorou muito para responder.',
        'description' => 'O tempo de resposta do servidor expirou. Por favor, tente novamente em alguns instantes.',
    ],
];
