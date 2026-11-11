<?php

return [
    'blog-new-comment' => [
        'name' => 'Novo Comentário no Post',
        'slug' => 'blog-new-comment',
        'description' => 'Notificação enviada ao autor quando um novo comentário é publicado em um post.',
        'category' => 'Blog',
        'default_content' => '<h2>Novo Comentário no Post</h2>
<p>Olá {{ author_name }},</p>
<p>Um novo comentário foi publicado no post <strong>{{ post_title }}</strong> por <strong>{{ commenter_name }}</strong>.</p>

<div style="background-color: #f9fafb; border-left: 4px solid #1a1a1a; padding: 16px; margin: 20px 0; border-radius: 4px;">
    <p style="margin: 0; color: #374151; font-style: italic;">"{{ comment_content }}"</p>
</div>

<div class="button-container">
    <a href="{{ post_url }}" class="cta-button">Ver Comentário</a>
</div>

<p>Atenciosamente,<br>{{ site_name }}</p>',
        'variables' => [
            ['key' => '{{ author_name }}', 'label' => 'Nome do Autor', 'description' => 'Nome do autor do post'],
            ['key' => '{{ post_title }}', 'label' => 'Título do Post', 'description' => 'Título da publicação comentada'],
            ['key' => '{{ commenter_name }}', 'label' => 'Nome do Comentarista', 'description' => 'Nome da pessoa que comentou'],
            ['key' => '{{ comment_content }}', 'label' => 'Conteúdo do Comentário', 'description' => 'Texto do comentário enviado'],
            ['key' => '{{ post_url }}', 'label' => 'URL do Post', 'description' => 'Link direto para o post no blog'],
            ['key' => '{{ site_name }}', 'label' => 'Nome do Site', 'description' => 'Nome do sistema'],
        ],
        'sample_data' => [
            'author_name' => 'Carlos Silva',
            'post_title' => 'Novidades do Ecossistema Laravel 12',
            'commenter_name' => 'Mariana Souza',
            'comment_content' => 'Excelente artigo! Ajudou muito a esclarecer as novas funcionalidades de plugins e templates.',
            'post_url' => url('/blog/novidades-do-ecossistema-laravel-12'),
        ],
    ],
];
