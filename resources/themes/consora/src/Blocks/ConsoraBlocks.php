<?php

namespace Themes\Consora\Blocks;

use Illuminate\Support\Str;
use Themes\Consora\Support\Consora;

/**
 * Catalog of the Consora Visual Builder blocks: each one renders `website::blocks.{name}` with its props,
 * declares PT-BR defaults (the template content, adapted) and the inspector fields editable in the builder.
 */
class ConsoraBlocks
{
    private const IMG = '/vendor/themes/consora/img/';

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function definitions(): array
    {
        return [
            self::block('hero', 'Image01Icon', [
                'slider' => '',
                'tag' => 'Consultoria de alto impacto',
                'showStars' => true,
                'buttonText' => 'Agende uma consultoria gratuita',
                'buttonUrl' => '/contato',
                'slides' => [
                    ['title' => "Orientação estratégica para\num amanhã sustentável", 'text' => "Destrave todo o potencial do seu negócio com a Consora,\nonde experiência estratégica encontra soluções inovadoras.", 'image' => self::IMG.'consulting/hero/thumb-1.jpg', 'label' => 'Consultoria confiável'],
                    ['title' => "Especialistas ao seu lado\npara crescer com segurança", 'text' => "Diagnóstico, planejamento e execução lado a lado\ncom o seu time, do primeiro dia aos resultados.", 'image' => self::IMG.'consulting/hero/thumb-2.jpg', 'label' => 'Soluções financeiras'],
                    ['title' => "Decisões melhores hoje,\nresultados duradouros amanhã", 'text' => "Dados, método e visão de longo prazo para transformar\ndesafios complexos em oportunidades reais.", 'image' => self::IMG.'consulting/hero/thumb-3.jpg', 'label' => 'Investimentos'],
                ],
            ], [
                self::field('slider', 'slider', 'slider', help: 'slider_help'),
                self::field('tag', 'tag'),
                self::field('showStars', 'show_stars', 'toggle'),
                self::field('buttonText', 'button_text'),
                self::field('buttonUrl', 'button_url', 'url'),
                self::repeater('slides', 'slides', 'title', [
                    self::field('title', 'title', 'textarea'),
                    self::field('text', 'text', 'textarea'),
                    self::field('image', 'image', 'image'),
                    self::field('label', 'slide_label'),
                ], help: 'slides_help'),
            ]),
            self::block('brands', 'StarIcon', [
                'logos' => array_map(fn (int $index): array => ['name' => "Parceiro {$index}", 'image' => self::IMG."finance/brand/item-{$index}.png", 'url' => ''], range(1, 5)),
            ], [
                self::repeater('logos', 'logos', 'name', [self::field('name', 'name'), self::field('image', 'image', 'image'), self::field('url', 'url', 'url')]),
            ]),
            self::block('features', 'CheckmarkBadge01Icon', [
                'items' => [
                    ['icon' => 'badge-check', 'title' => 'Flexibilidade e adaptação', 'text' => 'Ajustamos abordagem, prioridades e planos sempre que o cenário muda, sem perder de vista os seus objetivos.', 'url' => '/servicos'],
                    ['icon' => 'target', 'title' => 'Análise e pesquisa de mercado', 'text' => 'Estudos de mercado, concorrência e clientes que embasam cada decisão com dados confiáveis.', 'url' => '/servicos'],
                    ['icon' => 'support', 'title' => 'Atendimento próximo e contínuo', 'text' => 'Um time dedicado acompanha a sua empresa em cada etapa, com respostas rápidas e claras.', 'url' => '/contato'],
                ],
            ], [
                self::repeater('items', 'items', 'title', [self::iconField(), self::field('title', 'title'), self::field('text', 'text', 'textarea'), self::field('url', 'url', 'url')]),
            ]),
            self::block('about', 'Building03Icon', [
                'tag' => 'Nosso negócio floresce',
                'heading' => "Impulsionando o progresso com\niniciativas de alcance global",
                'text' => 'Trabalhamos com organizações que olham para frente e apoiamos iniciativas com impacto mensurável. Unimos visão estratégica, decisões orientadas por dados e foco no longo prazo para transformar desafios complexos em oportunidades sustentáveis.',
                'buttonText' => 'Saiba mais',
                'buttonUrl' => '/sobre-nos',
                'image' => self::IMG.'consulting/business/thumb-1.png',
            ], [
                self::field('tag', 'tag'),
                self::field('heading', 'heading', 'textarea'),
                self::field('text', 'text', 'textarea'),
                self::field('buttonText', 'button_text'),
                self::field('buttonUrl', 'button_url', 'url'),
                self::field('image', 'image', 'image'),
            ]),
            self::block('banner', 'Image02Icon', [
                'heading' => "Escala com propósito para quem\ninova em ritmo acelerado",
                'buttonText' => 'Agende uma reunião',
                'buttonUrl' => '/contato',
                'image' => self::IMG.'consulting/business/item-thumb.jpg',
            ], [
                self::field('heading', 'heading', 'textarea'),
                self::field('buttonText', 'button_text'),
                self::field('buttonUrl', 'button_url', 'url'),
                self::field('image', 'image', 'image'),
            ]),
            self::block('services', 'Briefcase01Icon', [
                'tag' => 'Nossos serviços',
                'heading' => "Apoiamos quem ousa\nconquistar o extraordinário",
                'text' => 'Consultoria estratégica, financeira e de tecnologia para empresas que querem crescer com segurança, eficiência e visão de futuro.',
                'buttonText' => 'Ver todos os serviços',
                'buttonUrl' => '/servicos',
                'items' => [
                    ['icon' => 'coins', 'title' => 'Consultoria financeira', 'text' => "Planejamento, controle e estratégia financeira\npara empresas, famílias e investidores.", 'image' => self::IMG.'consulting/service/service-thumb-1.jpg', 'url' => '/servicos', 'linkText' => 'Saiba mais'],
                    ['icon' => 'document', 'title' => 'Auditoria e conformidade', 'text' => "Processos revisados, riscos mapeados e controles\nque dão segurança às suas decisões.", 'image' => self::IMG.'consulting/service/service-thumb-2.jpg', 'url' => '/servicos', 'linkText' => 'Saiba mais'],
                    ['icon' => 'chart', 'title' => 'Dados e inteligência artificial', 'text' => "Indicadores, automação e IA aplicados ao\nnegócio para decidir melhor e mais rápido.", 'image' => self::IMG.'consulting/service/service-thumb-3.jpg', 'url' => '/servicos', 'linkText' => 'Saiba mais'],
                ],
            ], [
                self::field('tag', 'tag'),
                self::field('heading', 'heading', 'textarea'),
                self::field('text', 'text', 'textarea'),
                self::field('buttonText', 'button_text'),
                self::field('buttonUrl', 'button_url', 'url'),
                self::repeater('items', 'items', 'title', [self::iconField(), self::field('title', 'title'), self::field('text', 'text', 'textarea'), self::field('image', 'image', 'image'), self::field('url', 'url', 'url'), self::field('linkText', 'link_text')]),
            ]),
            self::block('philosophy', 'Idea01Icon', [
                'tag' => 'Filosofia Consora',
                'heading' => "Intervenções estratégicas ousadas que\nmudam o rumo dos negócios",
                'items' => [
                    ['icon' => 'briefcase', 'title' => 'Profundo conhecimento setorial', 'text' => 'Construída a partir das tecnologias, modelos de negócio e ecossistemas que moldam o mercado de cada cliente.', 'url' => '/servicos'],
                    ['icon' => 'handshake', 'title' => 'Parceria de verdade', 'text' => 'Uma atuação próxima e colaborativa para criar soluções duradouras, com foco em impacto mensurável.', 'url' => '/sobre-nos'],
                    ['icon' => 'chart', 'title' => 'Filosofia guiada por evidências', 'text' => 'Transformamos análise e pesquisa em insights baseados em dados que resolvem os problemas centrais.', 'url' => '/servicos'],
                    ['icon' => 'lightbulb', 'title' => 'Experiência do mundo real', 'text' => 'Convertemos insights em ação, rompendo barreiras estratégicas para gerar resultados concretos.', 'url' => '/portfolio'],
                ],
            ], [
                self::field('tag', 'tag'),
                self::field('heading', 'heading', 'textarea'),
                self::repeater('items', 'items', 'title', [self::iconField(), self::field('title', 'title'), self::field('text', 'text', 'textarea'), self::field('url', 'url', 'url')]),
            ]),
            self::block('counters', 'Analytics01Icon', [
                'heading' => "Ganhe mais de 2.000\nhoras por mês",
                'text' => 'Devolva tempo ao seu time para focar no que mais importa: os seus clientes.',
                'items' => [
                    ['prefix' => '', 'number' => '600', 'suffix' => '+', 'label' => 'Clientes satisfeitos'],
                    ['prefix' => 'R$', 'number' => '5', 'suffix' => 'bi', 'label' => 'Economizados pelos clientes por ano'],
                    ['prefix' => '', 'number' => '80', 'suffix' => '%', 'label' => 'Das 500 maiores empresas atendidas'],
                    ['prefix' => '>', 'number' => '90', 'suffix' => '', 'label' => 'NPS dos nossos clientes'],
                ],
            ], [
                self::field('heading', 'heading', 'textarea'),
                self::field('text', 'text', 'textarea'),
                self::repeater('items', 'items', 'label', [self::field('prefix', 'prefix'), self::field('number', 'number'), self::field('suffix', 'suffix'), self::field('label', 'label')]),
            ]),
            self::block('industries', 'Factory01Icon', [
                'tag' => 'Setores que atendemos',
                'heading' => "Inteligência multissetorial para\nresolver os desafios mais difíceis.",
                'items' => [
                    ['label' => 'Indústria e manufatura', 'url' => '/servicos'],
                    ['label' => 'Automotivo e mobilidade', 'url' => '/servicos'],
                    ['label' => 'Serviços financeiros', 'url' => '/servicos'],
                    ['label' => 'Bancos e mercado de capitais', 'url' => '/servicos'],
                    ['label' => 'Setor público e social', 'url' => '/servicos'],
                    ['label' => 'Saúde e seguros', 'url' => '/servicos'],
                    ['label' => 'Gestão de investimentos', 'url' => '/servicos'],
                    ['label' => 'Varejo e e-commerce', 'url' => '/servicos'],
                    ['label' => 'Telecomunicações', 'url' => '/servicos'],
                ],
                'linkText' => 'Conheça mais',
                'linkUrl' => '/servicos',
                'image' => self::IMG.'consulting/industries/thumb-1.png',
            ], [
                self::field('tag', 'tag'),
                self::field('heading', 'heading', 'textarea'),
                self::repeater('items', 'items', 'label', [self::field('label', 'label'), self::field('url', 'url', 'url')]),
                self::field('linkText', 'link_text'),
                self::field('linkUrl', 'link_url', 'url'),
                self::field('image', 'image', 'image'),
            ]),
            self::block('success', 'Award01Icon', [
                'tag' => 'Histórias de sucesso',
                'heading' => "80% mais transparência em tempo real\ncom uma solução sob medida\npara um cliente do varejo.",
                'buttonText' => 'Leia a história completa',
                'buttonUrl' => '/portfolio',
                'statValue' => '2,8x',
                'statText' => "Menos tempo gasto com\nrelatórios gerenciais",
                'image' => '',
                'sideImage' => self::IMG.'consulting/success/thumb-1.jpg',
                'sideTitle' => 'Consultoria de excelência',
                'sideText' => "Um ano decisivo, que mostra a história\ne a experiência por trás de cada entrega.",
            ], [
                self::field('tag', 'tag'),
                self::field('heading', 'heading', 'textarea'),
                self::field('buttonText', 'button_text'),
                self::field('buttonUrl', 'button_url', 'url'),
                self::field('statValue', 'stat_value'),
                self::field('statText', 'stat_text', 'textarea'),
                self::field('image', 'background_image', 'image'),
                self::field('sideImage', 'side_image', 'image'),
                self::field('sideTitle', 'side_title'),
                self::field('sideText', 'side_text', 'textarea'),
            ]),
            self::block('contact-form', 'Mail01Icon', [
                'text' => "Com mais de 25 anos de experiência,\nunimos conhecimento e inovação para\nentregar soluções de impacto sob medida\npara cada cliente.",
                'video' => '/vendor/themes/consora/videos/paperplane.mp4',
                'personName' => 'Sérgio Gonçalves',
                'personRole' => 'CEO e fundador',
                'heading' => "Ajudamos empresas a\ncrescer sem limites",
                'buttonText' => 'Quero uma consultoria',
                'privacyText' => 'Usamos seus dados apenas para responder ao seu contato. Veja nossa política de privacidade.',
            ], [
                self::field('text', 'text', 'textarea'),
                self::field('video', 'video', help: 'video_help'),
                self::field('personName', 'person_name'),
                self::field('personRole', 'person_role'),
                self::field('heading', 'heading', 'textarea'),
                self::field('buttonText', 'button_text'),
                self::field('privacyText', 'privacy_text', 'textarea'),
            ]),
            self::block('blog-posts', 'News01Icon', [
                'tag' => 'Últimos conteúdos',
                'heading' => "Insights e novidades para\numa gestão cada vez melhor",
                'buttonText' => 'Ver todos os artigos',
                'buttonUrl' => '/blog',
                'limit' => 3,
                'category' => '',
                'emptyText' => 'Nenhum artigo publicado ainda.',
            ], [
                self::field('tag', 'tag'),
                self::field('heading', 'heading', 'textarea'),
                self::field('buttonText', 'button_text'),
                self::field('buttonUrl', 'button_url', 'url'),
                self::field('category', 'category', 'category'),
                self::field('limit', 'limit', 'number'),
                self::field('emptyText', 'empty_text'),
            ]),
            self::block('cta', 'Megaphone01Icon', [
                'heading' => "Vamos unir forças e fazer\nacontecer com o seu time!",
                'text' => "O sucesso nunca é uma jornada solitária: é um esforço coletivo, movido por colaboração\ne visão compartilhada. Quando trabalhamos juntos, vamos mais longe.",
                'buttonText' => 'Agende uma reunião',
                'buttonUrl' => '/contato',
                'phone' => '+55 11 4002-8922',
                'image' => self::IMG.'consulting/cta/cta-bg.jpg',
            ], [
                self::field('heading', 'heading', 'textarea'),
                self::field('text', 'text', 'textarea'),
                self::field('buttonText', 'button_text'),
                self::field('buttonUrl', 'button_url', 'url'),
                self::field('phone', 'phone'),
                self::field('image', 'image', 'image'),
            ]),
            self::block('page-title', 'Heading01Icon', [
                'title' => 'Sobre nós',
                'subtitle' => "Experiência profunda em diversos setores e foco em desempenho\npara ajudar empresas a superar a complexidade.",
                'image' => self::IMG.'breadcrumb/image-1.jpg',
            ], [
                self::field('title', 'title'),
                self::field('subtitle', 'subtitle', 'textarea'),
                self::field('image', 'image', 'image'),
            ]),
            self::block('about-intro', 'UserGroupIcon', [
                'tag' => 'Quem somos',
                'heading' => "Inspirando inovação e impulsionando o\ncrescimento com planos sob medida",
                'text' => 'Na Consora, transformamos ideias em resultados. Somos uma consultoria que olha para frente e ajuda empresas a prosperar em um mercado em constante mudança, com estratégia, gestão e tecnologia trabalhando juntas.',
                'image' => self::IMG.'finance/about/about-1.jpg',
                'secondImage' => self::IMG.'finance/about/about-2.jpg',
                'facts' => [
                    ['number' => '50', 'suffix' => '+', 'text' => 'Especialistas apaixonados pelo que fazem.'],
                    ['number' => '15', 'suffix' => '+', 'text' => 'Setores atendidos no Brasil e no exterior.'],
                    ['number' => '20', 'suffix' => '+', 'text' => 'Anos ajudando empresas a prosperar.'],
                ],
            ], [
                self::field('tag', 'tag'),
                self::field('heading', 'heading', 'textarea'),
                self::field('text', 'text', 'textarea'),
                self::field('image', 'image', 'image'),
                self::field('secondImage', 'second_image', 'image'),
                self::repeater('facts', 'facts', 'text', [self::field('number', 'number'), self::field('suffix', 'suffix'), self::field('text', 'text')]),
            ]),
            self::block('vision', 'ViewIcon', [
                'tag' => 'Nossa visão',
                'heading' => 'Liderar o futuro da inovação nos negócios e da transformação digital',
                'items' => [
                    ['icon' => 'rocket', 'title' => 'Transformação que gera valor', 'text' => 'Queremos estar na linha de frente da transformação, ajudando empresas a adotar novas práticas e tecnologias para seguir competitivas.'],
                    ['icon' => 'handshake', 'title' => 'Parcerias de longo prazo', 'text' => 'Buscamos relações duradouras com os clientes, sendo o parceiro de confiança na inovação e no crescimento.'],
                ],
            ], [
                self::field('tag', 'tag'),
                self::field('heading', 'heading', 'textarea'),
                self::repeater('items', 'items', 'title', [self::iconField(), self::field('title', 'title'), self::field('text', 'text', 'textarea')]),
            ]),
            self::block('values', 'CheckListIcon', [
                'tag' => 'Nossos valores',
                'heading' => "Conhecimento no centro.\nEstratégia independente em ação.",
                'text' => 'Começamos ouvindo, com atenção e intenção. Cada decisão parte de dados reais, sinais do mercado e da visão das pessoas, não de suposições ou modismos. É essa base que nos permite entender os verdadeiros desafios e oportunidades.',
                'checklist' => "Precisão apoiada por tecnologia.\nInovação com responsabilidade financeira.\nDecisões orientadas por dados.\nO interesse do cliente vem em primeiro lugar.",
                'image' => self::IMG.'finance/value/thumb-1.jpg',
                'graphTitle' => 'Receita de vendas',
                'graphDate' => 'Últimos 30 dias',
                'graphValue' => '+769,5%',
                'graphText' => "Crescimento desde\na semana passada",
            ], [
                self::field('tag', 'tag'),
                self::field('heading', 'heading', 'textarea'),
                self::field('text', 'text', 'textarea'),
                self::field('checklist', 'checklist', 'textarea'),
                self::field('image', 'image', 'image'),
                self::field('graphTitle', 'graph_title'),
                self::field('graphDate', 'graph_date'),
                self::field('graphValue', 'graph_value'),
                self::field('graphText', 'graph_text', 'textarea'),
            ]),
            self::block('team', 'UserMultiple02Icon', [
                'tag' => 'Nosso time',
                'heading' => "O time experiente certo para\num futuro próspero para a sua empresa",
                'items' => [
                    ['name' => 'Cristina Sanches', 'role' => 'Diretora de Estratégia', 'image' => self::IMG.'finance/team/team-thumb-1.jpg', 'linkedin' => 'https://www.linkedin.com', 'email' => 'cristina@consora.com.br'],
                    ['name' => 'Marcos Albuquerque', 'role' => 'Sócio de Finanças Corporativas', 'image' => self::IMG.'finance/team/team-thumb-2.jpg', 'linkedin' => 'https://www.linkedin.com', 'email' => 'marcos@consora.com.br'],
                    ['name' => 'Helena Duarte', 'role' => 'Líder de Dados e IA', 'image' => self::IMG.'finance/team/team-thumb-3.jpg', 'linkedin' => 'https://www.linkedin.com', 'email' => 'helena@consora.com.br'],
                    ['name' => 'Rafael Monteiro', 'role' => 'Gerente de Projetos', 'image' => self::IMG.'finance/team/team-thumb-4.jpg', 'linkedin' => 'https://www.linkedin.com', 'email' => 'rafael@consora.com.br'],
                ],
            ], [
                self::field('tag', 'tag'),
                self::field('heading', 'heading', 'textarea'),
                self::repeater('items', 'members', 'name', [self::field('name', 'name'), self::field('role', 'role'), self::field('image', 'image', 'image'), self::field('linkedin', 'linkedin', 'url'), self::field('email', 'email')]),
            ]),
            self::block('testimonials', 'UserStar01Icon', [
                'tag' => 'Depoimentos',
                'heading' => "O que os nossos clientes\ndizem sobre a Consora",
                'items' => [
                    ['quote' => 'A experiência deles em finanças e conformidade foi decisiva para o crescimento da nossa empresa. Admiramos a postura sempre proativa.', 'name' => 'Cristóvão Moreira', 'role' => 'Diretor financeiro, Vértice Indústria', 'avatar' => self::IMG.'accounting/testimonial/user-1.jpg'],
                    ['quote' => 'Trouxeram clareza e estrutura para os nossos números. O planejamento tributário ficou simples, preciso e sem estresse.', 'name' => 'Juliana Rocha', 'role' => 'CEO, Nativa Cosméticos', 'avatar' => self::IMG.'accounting/testimonial/user-2.jpg'],
                    ['quote' => 'Em seis meses reorganizamos processos e reduzimos custos operacionais em 18%. Um time que entende o negócio.', 'name' => 'Paulo Henrique', 'role' => 'COO, LogPrime', 'avatar' => self::IMG.'accounting/testimonial/user-3.jpg'],
                    ['quote' => 'O diagnóstico foi certeiro e o acompanhamento, impecável. Hoje decidimos com dados, não com intuição.', 'name' => 'Marina Lopes', 'role' => 'Sócia, Lopes & Prado', 'avatar' => self::IMG.'accounting/testimonial/user-4.jpg'],
                ],
            ], [
                self::field('tag', 'tag'),
                self::field('heading', 'heading', 'textarea'),
                self::repeater('items', 'items', 'name', [self::field('quote', 'quote', 'textarea'), self::field('name', 'name'), self::field('role', 'role'), self::field('avatar', 'avatar', 'image')]),
            ]),
            self::block('faq', 'HelpCircleIcon', [
                'tag' => 'Perguntas frequentes',
                'heading' => "Decisões complexas,\nrespostas simples.",
                'category' => '',
                'limit' => 8,
                'emptyText' => 'Nenhuma pergunta cadastrada ainda.',
                'supportTitle' => "Ainda tem alguma\ndúvida?",
                'supportList' => "Diagnóstico inicial sem custo\nResposta em até um dia útil\nAtendimento por especialistas\nProposta clara e sem surpresas",
                'supportButtonText' => 'Agende uma conversa gratuita',
                'supportButtonUrl' => '/contato',
            ], [
                self::field('tag', 'tag'),
                self::field('heading', 'heading', 'textarea'),
                self::field('category', 'faq_category', help: 'faq_category_help'),
                self::field('limit', 'faq_limit', 'number'),
                self::field('emptyText', 'empty_text'),
                self::field('supportTitle', 'support_title', 'textarea'),
                self::field('supportList', 'checklist', 'textarea'),
                self::field('supportButtonText', 'button_text'),
                self::field('supportButtonUrl', 'button_url', 'url'),
            ]),
            self::block('case-studies', 'Layers01Icon', [
                'items' => [
                    ['title' => '45% mais vendas para uma rede de varejo', 'text' => 'Revisão de portfólio, precificação e canais com análise de dados e metas claras por loja.', 'image' => self::IMG.'finance/case/case-thumb-1.jpg', 'url' => '/contato'],
                    ['title' => 'Reestruturação financeira de uma indústria', 'text' => 'Renegociação de dívidas, novo orçamento base zero e controles que devolveram o caixa positivo.', 'image' => self::IMG.'finance/case/case-thumb-2.jpg', 'url' => '/contato'],
                    ['title' => 'Expansão nacional de uma rede de clínicas', 'text' => 'Estudo de viabilidade, modelo de franquia e plano de abertura de 30 unidades em dois anos.', 'image' => self::IMG.'finance/case/case-thumb-3.jpg', 'url' => '/contato'],
                    ['title' => 'Dados e IA para uma operadora logística', 'text' => 'Painéis de indicadores e previsão de demanda que reduziram em 22% o custo por entrega.', 'image' => self::IMG.'finance/case/case-thumb-4.jpg', 'url' => '/contato'],
                ],
            ], [
                self::repeater('items', 'items', 'title', [self::field('title', 'title'), self::field('text', 'text', 'textarea'), self::field('image', 'image', 'image'), self::field('url', 'url', 'url')]),
            ]),
            self::block('contact-info', 'CallIcon', [
                'tag' => 'Vamos conversar',
                'heading' => "Estamos prontos para apoiar\na jornada da sua empresa.",
                'phoneLabel' => 'Ligue para nós',
                'phone' => '+55 11 4002-8922',
                'emailLabel' => 'Precisa de ajuda?',
                'email' => 'contato@consora.com.br',
                'chatLabel' => 'Fale pelo WhatsApp',
                'chatUrl' => 'https://wa.me/551140028922',
            ], [
                self::field('tag', 'tag'),
                self::field('heading', 'heading', 'textarea'),
                self::field('phoneLabel', 'phone_label'),
                self::field('phone', 'phone'),
                self::field('emailLabel', 'email_label'),
                self::field('email', 'email'),
                self::field('chatLabel', 'chat_label'),
                self::field('chatUrl', 'chat_url', 'url'),
            ]),
            self::block('image', 'Image02Icon', [
                'image' => self::IMG.'finance/banner/banner-bg-2.jpg',
                'alt' => '',
            ], [
                self::field('image', 'image', 'image'),
                self::field('alt', 'alt'),
            ]),
            self::block('map', 'Location01Icon', [
                'address' => 'Av. Paulista, 1000 - Bela Vista, São Paulo - SP',
                'mapUrl' => '',
            ], [
                self::field('address', 'address', help: 'address_help'),
                self::field('mapUrl', 'map_url', 'url'),
            ]),
            self::block('content', 'TextFontIcon', [
                'tag' => '',
                'heading' => 'Introdução',
                'body' => '<p>Escreva aqui o conteúdo da seção. Você pode usar <strong>negrito</strong>, <em>itálico</em>, links e listas.</p>',
                'image' => '',
            ], [
                self::field('tag', 'tag'),
                self::field('heading', 'heading'),
                self::field('body', 'body', 'textarea', help: 'body_help'),
                self::field('image', 'image', 'image'),
            ]),
        ];
    }

    /**
     * Builder content of the default homepage (used when no homepage was built yet and by the demo seeder).
     *
     * @param  array<string, array<string, mixed>>  $overrides  Props per block name.
     * @return array<string, mixed>
     */
    public static function homepageContent(array $overrides = []): array
    {
        return self::pageContent([
            'hero', 'brands', 'features', 'about', 'banner', 'services', 'philosophy', 'counters',
            'industries', 'success', 'contact-form', 'blog-posts', 'cta',
        ], $overrides);
    }

    /**
     * Builder content made of full-width Consora sections, one block per section.
     *
     * @param  array<int, string|array{0: string, 1: array<string, mixed>}>  $blocks  Block names, or [name, props].
     * @param  array<string, array<string, mixed>>  $overrides
     * @return array<string, mixed>
     */
    public static function pageContent(array $blocks, array $overrides = []): array
    {
        $defaults = collect(self::definitions())->keyBy('type');
        $sections = [];

        foreach ($blocks as $index => $entry) {
            [$name, $props] = is_array($entry) ? $entry : [$entry, []];
            $type = "consora/{$name}";
            $props = array_replace($defaults[$type]['defaultProps'] ?? [], $overrides[$name] ?? [], $props);
            $id = Str::lower(Str::random(8));

            $sections[] = [
                'id' => "sec_{$id}",
                'settings' => [
                    'fullWidth' => true,
                    'containerType' => 'fluid',
                    'padding' => ['top' => '0px', 'bottom' => '0px', 'left' => '0px', 'right' => '0px'],
                ],
                'rows' => [[
                    'id' => "row_{$id}",
                    'columns' => [[
                        'id' => "col_{$id}",
                        'width' => 12,
                        'blocks' => [[
                            'id' => "blk_{$id}_{$index}",
                            'type' => $type,
                            'props' => $props,
                        ]],
                    ]],
                ]],
            ];
        }

        return ['version' => '1.0', 'settings' => ['custom_css' => '', 'page_background' => '#ffffff'], 'sections' => $sections];
    }

    /**
     * @param  array<string, mixed>  $defaults
     * @param  array<int, array<string, mixed>>  $fields
     * @return array<string, mixed>
     */
    private static function block(string $name, string $icon, array $defaults, array $fields): array
    {
        $key = str_replace('-', '_', $name);

        return [
            'type' => "consora/{$name}",
            'name' => __("consora::blocks.{$key}.name"),
            'description' => __("consora::blocks.{$key}.description"),
            'category' => 'theme',
            'icon' => $icon,
            'view' => "website::blocks.{$name}",
            'section' => true,
            'defaultProps' => $defaults,
            'fields' => $fields,
        ];
    }

    /**
     * @param  array<string, string>  $options  value => label key
     * @return array<string, mixed>
     */
    private static function field(string $key, string $label, string $type = 'text', array $options = [], ?string $help = null): array
    {
        $field = ['key' => $key, 'label' => __("consora::blocks.fields.{$label}"), 'type' => $type];

        if ($options) {
            $field['options'] = collect($options)->map(fn (string $optionLabel, string|int $value): array => [
                'value' => (string) $value,
                'label' => __("consora::blocks.fields.{$optionLabel}"),
            ])->values()->all();
        }

        if ($help) {
            $field['help'] = __("consora::blocks.fields.{$help}");
        }

        return $field;
    }

    /**
     * @param  array<int, array<string, mixed>>  $fields
     * @return array<string, mixed>
     */
    private static function repeater(string $key, string $label, ?string $itemLabel, array $fields, ?string $help = null): array
    {
        return [...self::field($key, $label, 'repeater', help: $help), 'itemLabel' => $itemLabel, 'fields' => $fields];
    }

    /**
     * @return array<string, mixed>
     */
    private static function iconField(): array
    {
        return [
            'key' => 'icon',
            'label' => __('consora::blocks.fields.icon'),
            'type' => 'select',
            'options' => Consora::iconOptions(),
        ];
    }
}
