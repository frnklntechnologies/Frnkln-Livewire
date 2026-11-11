<?php

use Frnkln\Support\Helpers;

return [
    'contact-received' => [
        'name' => 'Novo Contato Recebido',
        'slug' => 'contact-received',
        'description' => 'Notificação enviada aos administradores quando uma nova mensagem é enviada através do formulário de contato.',
        'category' => 'Contatos',
        'default_content' => '<h2>Novo Contato Recebido</h2>
<p>Uma nova mensagem de contato foi enviada pelo website através do formulário público.</p>

<table style="width: 100%; border-collapse: collapse; margin: 20px 0; font-size: 14px;">
    <tr>
        <td style="padding: 8px 12px; font-weight: 600; width: 140px; border-bottom: 1px solid #e5e7eb; color: #4b5563;">Nome:</td>
        <td style="padding: 8px 12px; border-bottom: 1px solid #e5e7eb; color: #111827;">{{ contact_name }}</td>
    </tr>
    <tr>
        <td style="padding: 8px 12px; font-weight: 600; border-bottom: 1px solid #e5e7eb; color: #4b5563;">E-mail:</td>
        <td style="padding: 8px 12px; border-bottom: 1px solid #e5e7eb; color: #111827;"><a href="mailto:{{ contact_email }}" style="color: #2563eb; text-decoration: none;">{{ contact_email }}</a></td>
    </tr>
    <tr>
        <td style="padding: 8px 12px; font-weight: 600; border-bottom: 1px solid #e5e7eb; color: #4b5563;">Telefone:</td>
        <td style="padding: 8px 12px; border-bottom: 1px solid #e5e7eb; color: #111827;">{{ contact_phone }}</td>
    </tr>
    <tr>
        <td style="padding: 8px 12px; font-weight: 600; border-bottom: 1px solid #e5e7eb; color: #4b5563;">Endereço:</td>
        <td style="padding: 8px 12px; border-bottom: 1px solid #e5e7eb; color: #111827;">{{ contact_address }}</td>
    </tr>
    <tr>
        <td style="padding: 8px 12px; font-weight: 600; border-bottom: 1px solid #e5e7eb; color: #4b5563;">Assunto:</td>
        <td style="padding: 8px 12px; border-bottom: 1px solid #e5e7eb; color: #111827;"><strong>{{ contact_subject }}</strong></td>
    </tr>
</table>

<div style="background-color: #f9fafb; border: 1px solid #10b981; padding: 16px; margin: 20px 0; border-radius: 4px;">
    <p style="margin: 0; color: #374151; white-space: pre-line;">{{ contact_message }}</p>
</div>

<div class="button-container" style="margin: 25px 0; text-align: center;">
    <a href="{{ view_url }}" class="cta-button" style="display: inline-block; background-color: #111827; color: #ffffff; padding: 12px 24px; border-radius: 6px; text-decoration: none; font-weight: 600;">Visualizar e Responder no Painel</a>
</div>

<p style="color: #6b7280; font-size: 13px;">Mensagem enviada em {{ date }} a partir do IP {{ ip_address }}.</p>',
        'variables' => [
            ['key' => '{{ contact_name }}', 'label' => 'Nome do Contato', 'description' => 'Nome informado no formulário'],
            ['key' => '{{ contact_email }}', 'label' => 'E-mail do Contato', 'description' => 'E-mail informado pelo remetente'],
            ['key' => '{{ contact_phone }}', 'label' => 'Telefone', 'description' => 'Telefone de contato informado'],
            ['key' => '{{ contact_address }}', 'label' => 'Endereço', 'description' => 'Endereço informado'],
            ['key' => '{{ contact_subject }}', 'label' => 'Assunto', 'description' => 'Assunto da mensagem'],
            ['key' => '{{ contact_message }}', 'label' => 'Conteúdo da Mensagem', 'description' => 'Texto da mensagem enviada'],
            ['key' => '{{ view_url }}', 'label' => 'URL no Painel', 'description' => 'Link direto para ver e responder ao contato'],
            ['key' => '{{ date }}', 'label' => 'Data e Hora', 'description' => 'Momento em que o contato foi enviado'],
            ['key' => '{{ ip_address }}', 'label' => 'Endereço IP', 'description' => 'IP de origem do remetente'],
            ['key' => '{{ site_name }}', 'label' => 'Nome do Site', 'description' => 'Nome do sistema'],
        ],
        'sample_data' => [
            'contact_name' => 'João Ferreira',
            'contact_email' => 'joao.ferreira@example.com',
            'contact_phone' => '+55 (11) 98765-4321',
            'contact_address' => 'Av. Paulista, 1000, São Paulo - SP',
            'contact_subject' => 'Dúvida sobre os serviços',
            'contact_message' => 'Gostaria de saber mais informações sobre a implantação do sistema e os valores para planos empresariais.',
            'view_url' => url('/'.Helpers::adminPrefix().'/contacts'),
            'date' => date('d/m/Y H:i'),
            'ip_address' => '127.0.0.1',
        ],
    ],

    'contact-reply' => [
        'name' => 'Resposta ao Contato',
        'slug' => 'contact-reply',
        'description' => 'E-mail enviado ao visitante quando um administrador responde à sua mensagem.',
        'category' => 'Contatos',
        'default_content' => '<h2>Resposta à sua mensagem</h2>
<p>Olá <strong>{{ contact_name }}</strong>,</p>

<p>Agradecemos o seu contato. Segue abaixo a resposta da nossa equipe para a sua solicitação a respeito de <em>"{{ contact_subject }}"</em>:</p>

<div style="background-color: #f0fdf4; border: 1px solid #16a34a; padding: 18px; margin: 22px 0; border-radius: 4px;">
    <p style="margin: 0; color: #15803d; font-size: 15px; line-height: 1.6; white-space: pre-line;">{{ reply_content }}</p>
</div>

<p style="margin-top: 25px; color: #4b5563; font-size: 14px;">Atenciosamente,<br><strong>{{ admin_name }}</strong><br>{{ site_name }}</p>

<hr style="border: none; border-top: 1px solid #e5e7eb; margin: 30px 0 20px;" />

<h4 style="color: #6b7280; font-size: 13px; text-transform: uppercase; margin-bottom: 8px;">Histórico da sua mensagem original:</h4>
<div style="background-color: #f9fafb; padding: 12px 16px; border-radius: 4px; color: #6b7280; font-size: 13px; font-style: italic;">
    <p style="margin: 0; white-space: pre-line;">"{{ original_message }}"</p>
</div>',
        'variables' => [
            ['key' => '{{ contact_name }}', 'label' => 'Nome do Contato', 'description' => 'Nome da pessoa que entrou em contato'],
            ['key' => '{{ contact_subject }}', 'label' => 'Assunto do Contato', 'description' => 'Assunto original da mensagem'],
            ['key' => '{{ reply_content }}', 'label' => 'Conteúdo da Resposta', 'description' => 'Texto da resposta escrito pelo administrador'],
            ['key' => '{{ original_message }}', 'label' => 'Mensagem Original', 'description' => 'Texto da mensagem original enviada'],
            ['key' => '{{ admin_name }}', 'label' => 'Nome do Atendente', 'description' => 'Nome do administrador que respondeu'],
            ['key' => '{{ site_name }}', 'label' => 'Nome do Site', 'description' => 'Nome do sistema'],
            ['key' => '{{ site_url }}', 'label' => 'URL do Site', 'description' => 'Endereço web do site'],
        ],
        'sample_data' => [
            'contact_name' => 'João Ferreira',
            'contact_subject' => 'Dúvida sobre os serviços',
            'reply_content' => "Olá João,\n\nMuito obrigado pelo interesse! Nossa equipe comercial terá o maior prazer em apresentar nossa solução detalhada.\n\nNosso plano empresarial inclui suporte prioritário e treinamento completo.",
            'original_message' => 'Gostaria de saber mais informações sobre a implantação do sistema e os valores para planos empresariais.',
            'admin_name' => 'Suporte Frnkln',
        ],
    ],
];
