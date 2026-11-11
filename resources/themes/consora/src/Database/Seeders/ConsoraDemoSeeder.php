<?php

namespace Themes\Consora\Database\Seeders;

use App\Models\Menu;
use App\Models\MenuItem;
use App\Models\Page;
use App\Models\Setting;
use App\Models\User;
use App\Services\ThemeContextService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Plugins\Blog\Models\Category;
use Plugins\Blog\Models\Post;
use Plugins\Blog\Models\Tag;
use Plugins\Faq\Models\FaqCategory;
use Plugins\Faq\Models\FaqItem;
use Plugins\MediaManager\Models\Folder;
use Plugins\MediaManager\Models\Media;
use Plugins\Slider\Models\Slider;
use Themes\Consora\Blocks\ConsoraBlocks;

/**
 * Demo content for the Consora theme: media library images, hero slider, blog, FAQ, Visual Builder pages,
 * menus and site settings. Idempotent: records are matched by slug/key.
 *
 *   php artisan consora:demo
 */
class ConsoraDemoSeeder extends Seeder
{
    private const MEDIA_DIR = 'consora-demo';

    /** @var array<string, string> image name => public URL path */
    private array $media = [];

    private ?User $author = null;

    public function run(): void
    {
        $this->author = User::query()->orderBy('id')->first();

        $this->seedMedia();
        $this->seedSlider();
        $this->seedBlog();
        $this->seedFaq();
        $pages = $this->seedPages();
        $this->seedMenus($pages);
        $this->seedSettings($pages['home']);
        $this->clearCaches();
    }

    /**
     * Copy the bundled demo images into the public disk and register them in the media library.
     */
    private function seedMedia(): void
    {
        $source = dirname(__DIR__, 3).'/public/img';
        $images = [
            'hero-1.jpg' => 'consulting/hero/thumb-1.jpg', 'hero-2.jpg' => 'consulting/hero/thumb-2.jpg', 'hero-3.jpg' => 'consulting/hero/thumb-3.jpg',
            'page-title.jpg' => 'breadcrumb/image-1.jpg', 'about-1.jpg' => 'finance/about/about-1.jpg', 'about-2.jpg' => 'finance/about/about-2.jpg',
            'values.jpg' => 'finance/value/thumb-1.jpg', 'office.jpg' => 'finance/banner/banner-bg-2.jpg',
            'blog-1.jpg' => 'blog/blog-thumb-1.jpg', 'blog-2.jpg' => 'blog/blog-thumb-2.jpg', 'blog-3.jpg' => 'blog/blog-thumb-3.jpg',
            'blog-4.jpg' => 'blog/blog-thumb-4.jpg', 'blog-5.jpg' => 'blog/blog-details-thumb.jpg',
            'case-1.jpg' => 'finance/case/case-thumb-1.jpg', 'case-2.jpg' => 'finance/case/case-thumb-2.jpg', 'case-3.jpg' => 'finance/case/case-thumb-3.jpg',
            'case-4.jpg' => 'finance/case/case-thumb-4.jpg', 'case-5.jpg' => 'finance/case/case-thumb-5.jpg', 'case-6.jpg' => 'finance/case/case-thumb-6.jpg',
        ];

        $folder = class_exists(Folder::class)
            ? Folder::query()->firstOrCreate(['name' => 'Consora (demonstração)', 'parent_id' => null], ['user_id' => $this->author?->id])
            : null;

        foreach ($images as $name => $relative) {
            $file = "{$source}/{$relative}";
            if (! File::exists($file)) {
                continue;
            }

            $path = self::MEDIA_DIR.'/'.$name;
            if (! Storage::disk('public')->exists($path)) {
                Storage::disk('public')->put($path, File::get($file));
            }
            $this->media[$name] = '/storage/'.$path;

            if (class_exists(Media::class)) {
                Media::query()->updateOrCreate(['path' => $path], [
                    'user_id' => $this->author?->id,
                    'media_folder_id' => $folder?->id,
                    'name' => $name,
                    'mime_type' => File::mimeType($file),
                    'size' => File::size($file),
                    'type' => 'image',
                    'alt_text' => Str::headline(pathinfo($name, PATHINFO_FILENAME)),
                ]);
            }
        }
    }

    /**
     * Default props of a Consora block.
     *
     * @return array<string, mixed>
     */
    private function blockDefaults(string $name): array
    {
        return collect(ConsoraBlocks::definitions())->firstWhere('type', "consora/{$name}")['defaultProps'] ?? [];
    }

    private function image(string $name, string $bundled): string
    {
        return $this->media[$name] ?? '/vendor/themes/consora/img/'.$bundled;
    }

    private function seedSlider(): void
    {
        if (! class_exists(Slider::class)) {
            return;
        }

        $slider = Slider::query()->where('key', 'consora-hero')->first() ?? new Slider;
        $slider->fill([
            'key' => 'consora-hero',
            'name' => 'Consora · Hero da página inicial',
            'description' => 'Slides do topo da home (bloco Consora · Hero com slider).',
            'status' => 'published',
        ])->save();

        $slider->items()->delete();
        $slides = [
            ["Orientação estratégica para\num amanhã sustentável", 'Destrave todo o potencial do seu negócio com a Consora, onde experiência estratégica encontra soluções inovadoras.', 'hero-1.jpg', 'consulting/hero/thumb-1.jpg', '/contato'],
            ["Especialistas ao seu lado\npara crescer com segurança", 'Diagnóstico, planejamento e execução lado a lado com o seu time, do primeiro dia aos resultados.', 'hero-2.jpg', 'consulting/hero/thumb-2.jpg', '/servicos'],
            ["Decisões melhores hoje,\nresultados duradouros amanhã", 'Dados, método e visão de longo prazo para transformar desafios complexos em oportunidades reais.', 'hero-3.jpg', 'consulting/hero/thumb-3.jpg', '/sobre-nos'],
        ];

        foreach ($slides as $order => [$title, $description, $image, $bundled, $url]) {
            $slider->items()->create([
                'title' => $title,
                'description' => $description,
                'image' => $this->image($image, $bundled),
                'url' => $url,
                'target' => '_self',
                'order' => $order,
            ]);
        }
    }

    private function seedBlog(): void
    {
        if (! class_exists(Post::class)) {
            return;
        }

        $categoryData = [
            'estrategia' => ['Estratégia', 'Planejamento, crescimento e posicionamento de mercado.'],
            'financas' => ['Finanças', 'Gestão financeira, custos, investimentos e tributos.'],
            'gestao' => ['Gestão', 'Processos, governança e eficiência operacional.'],
            'dados-e-tecnologia' => ['Dados e tecnologia', 'Indicadores, automação e transformação digital.'],
            'pessoas' => ['Pessoas', 'Liderança, cultura e desenvolvimento de times.'],
        ];

        $categories = collect($categoryData)->map(fn (array $data, string $slug) => Category::query()->updateOrCreate(['slug' => $slug], [
            'name' => $data[0],
            'description' => $data[1],
            'status' => 'published',
        ]));

        $tags = collect(['Planejamento', 'Fluxo de caixa', 'Custos', 'Indicadores', 'Governança', 'ESG', 'Liderança', 'Inteligência artificial', 'Tributário', 'Expansão'])
            ->mapWithKeys(fn (string $name) => [$name => Tag::query()->updateOrCreate(['slug' => Str::slug($name)], ['name' => $name])]);

        $posts = [
            ['Planejamento estratégico que sai do papel', 'estrategia', ['Planejamento', 'Indicadores'], 'blog-1.jpg', 'blog/blog-thumb-1.jpg', 'Como transformar a estratégia em metas, rotinas e indicadores que o time acompanha toda semana.'],
            ['Fluxo de caixa: o painel de controle da empresa', 'financas', ['Fluxo de caixa', 'Custos'], 'blog-2.jpg', 'blog/blog-thumb-2.jpg', 'Projeções simples e disciplina diária para decidir com antecedência e evitar sustos no fim do mês.'],
            ['Redução de custos sem perder qualidade', 'financas', ['Custos', 'Indicadores'], 'blog-3.jpg', 'blog/blog-thumb-3.jpg', 'Onde procurar desperdícios, como priorizar cortes e o que nunca deve ser reduzido.'],
            ['Governança corporativa para empresas em crescimento', 'gestao', ['Governança', 'Planejamento'], 'blog-4.jpg', 'blog/blog-thumb-4.jpg', 'Conselhos, papéis claros e prestação de contas que preparam a empresa para o próximo ciclo.'],
            ['Indicadores que realmente orientam decisões', 'dados-e-tecnologia', ['Indicadores', 'Inteligência artificial'], 'blog-5.jpg', 'blog/blog-details-thumb.jpg', 'Poucos números, bem definidos e acompanhados com frequência: o segredo de uma gestão orientada por dados.'],
            ['Inteligência artificial aplicada à gestão', 'dados-e-tecnologia', ['Inteligência artificial', 'Indicadores'], 'case-1.jpg', 'finance/case/case-thumb-1.jpg', 'Casos práticos de IA em previsão de demanda, atendimento e análise financeira.'],
            ['Planejamento tributário com segurança', 'financas', ['Tributário', 'Planejamento'], 'case-2.jpg', 'finance/case/case-thumb-2.jpg', 'Como escolher o regime certo e aproveitar incentivos dentro da lei, sem riscos para o negócio.'],
            ['ESG como vantagem competitiva', 'estrategia', ['ESG', 'Governança'], 'case-3.jpg', 'finance/case/case-thumb-3.jpg', 'Práticas ambientais, sociais e de governança que geram valor para clientes, investidores e times.'],
            ['Liderança em tempos de mudança', 'pessoas', ['Liderança', 'Expansão'], 'case-4.jpg', 'finance/case/case-thumb-4.jpg', 'O papel dos líderes para engajar pessoas e sustentar resultados durante transformações.'],
        ];

        foreach ($posts as $index => [$title, $categorySlug, $tagNames, $image, $bundled, $description]) {
            $slug = Str::slug($title);
            $post = Post::query()->where('slug', $slug)->first() ?? new Post;

            $post->fill([
                'title' => $title,
                'slug' => $slug,
                'status' => 'published',
                'image' => $this->image($image, $bundled),
                'description' => $description,
                'content' => $this->postContent($title, $description),
                'published_at' => now()->subDays(($index * 5) + 1)->setTime(9, 0),
                'author_id' => $post->author_id ?? $this->author?->id,
                'seo_title' => $title,
                'seo_description' => $description,
            ]);
            if (! $post->exists) {
                $post->views = random_int(80, 1200);
            }
            $post->save();

            $post->categories()->sync([$categories[$categorySlug]->id]);
            $post->tags()->sync(collect($tagNames)->map(fn (string $name) => $tags[$name]->id)->all());
        }
    }

    private function postContent(string $title, string $description): string
    {
        return <<<HTML
<p>{$description} Neste artigo reunimos o que aprendemos em projetos de consultoria com empresas de diferentes portes e setores.</p>
<h2>Por que isso importa</h2>
<p>Empresas que tratam gestão como prioridade reagem mais rápido ao mercado, usam melhor os recursos e crescem com mais segurança. O tema <strong>{$title}</strong> está no centro dessa disciplina.</p>
<h2>Como começar</h2>
<ul>
<li>Faça um diagnóstico honesto da situação atual e dos principais gargalos.</li>
<li>Defina poucas metas, mensuráveis e com responsáveis claros.</li>
<li>Comece por um piloto de escopo pequeno e aprenda com ele.</li>
<li>Acompanhe os resultados com frequência e ajuste a rota sem medo.</li>
</ul>
<blockquote>Estratégia sem execução é só intenção. O que muda o jogo é a rotina de acompanhamento.</blockquote>
<h2>Próximos passos</h2>
<p>Se quiser conversar sobre como aplicar essas ideias na sua empresa, <a href="/contato">fale com o nosso time</a>. Vamos entender o seu contexto e sugerir um plano de ação.</p>
HTML;
    }

    private function seedFaq(): void
    {
        if (! class_exists(FaqCategory::class)) {
            return;
        }

        $groups = [
            'consultoria' => ['Consultoria', [
                ['Quais serviços de consultoria vocês oferecem?', 'Atuamos com estratégia, finanças corporativas, auditoria e conformidade, processos e gestão, dados e inteligência artificial.'],
                ['Vocês atendem empresas de qual porte?', 'De empresas familiares a grandes grupos, com times e formatos de contrato ajustados a cada realidade.'],
                ['O trabalho é remoto ou presencial?', 'Os dois. Combinamos encontros presenciais nas etapas-chave com acompanhamento remoto no dia a dia.'],
            ]],
            'projetos-e-investimento' => ['Projetos e investimento', [
                ['Quanto tempo dura um projeto?', 'Depende do escopo. Diagnósticos levam de duas a quatro semanas; projetos de implantação, de três a nove meses.'],
                ['Como é definido o investimento?', 'Depois de uma conversa inicial gratuita, enviamos uma proposta com escopo, cronograma e valores detalhados.'],
                ['Como acompanho os resultados?', 'Você recebe relatórios periódicos, participa de reuniões de acompanhamento e tem acesso aos indicadores combinados.'],
            ]],
            'atendimento' => ['Atendimento', [
                ['Em quanto tempo vocês respondem um contato?', 'Respondemos todos os contatos em até um dia útil.'],
                ['Posso falar diretamente com um consultor?', 'Sim. Cada cliente tem um consultor responsável, com contato direto por telefone, e-mail ou WhatsApp.'],
            ]],
            'dados-e-confidencialidade' => ['Dados e confidencialidade', [
                ['Como vocês protegem as informações da minha empresa?', 'Assinamos acordo de confidencialidade e seguimos a LGPD, com acesso restrito por perfil e armazenamento seguro.'],
                ['Vocês ajudam na adequação à LGPD?', 'Sim. Mapeamos dados pessoais, revisamos processos e contratos e implantamos os controles necessários.'],
            ]],
        ];

        $order = 0;

        foreach ($groups as $slug => [$name, $items]) {
            $category = FaqCategory::query()->where('slug', $slug)->first() ?? new FaqCategory;
            $category->fill(['slug' => $slug, 'name' => $name, 'description' => null, 'order' => $order++, 'status' => 'published'])->save();

            FaqItem::query()->where('category_id', $category->id)->delete();
            foreach ($items as $itemOrder => [$question, $answer]) {
                FaqItem::query()->create([
                    'category_id' => $category->id,
                    'question' => $question,
                    'answer' => "<p>{$answer}</p>",
                    'order' => $itemOrder,
                    'status' => 'published',
                ]);
            }
        }
    }

    /**
     * @return array<string, Page>
     */
    private function seedPages(): array
    {
        $pageTitle = $this->image('page-title.jpg', 'breadcrumb/image-1.jpg');

        $home = Page::query()->where(fn ($q) => $q->whereNull('slug')->orWhere('slug', ''))->first() ?? new Page;
        $home->fill([
            'title' => 'Início',
            'slug' => null,
            'description' => 'Consultoria em estratégia, finanças, gestão e dados para empresas que querem crescer com segurança.',
            'status' => 'published',
            'template' => 'default',
            'user_id' => $home->user_id ?? $this->author?->id,
        ]);
        $home->builder_content = ConsoraBlocks::homepageContent([
            'hero' => ['slider' => class_exists(Slider::class) ? 'consora-hero' : ''],
            'blog-posts' => ['limit' => 3],
        ]);
        $home->use_builder = true;
        $home->content = null;
        $home->save();

        $pages = ['home' => $home];
        $definitions = [
            'sobre-nos' => ['Sobre nós', 'Conheça a história, a visão e os valores da Consora.', [
                ['page-title', ['title' => 'Sobre nós', 'subtitle' => "Experiência em diversos setores e foco em desempenho\npara ajudar empresas a superar a complexidade.", 'image' => $pageTitle]],
                ['about-intro', ['image' => $this->image('about-1.jpg', 'finance/about/about-1.jpg'), 'secondImage' => $this->image('about-2.jpg', 'finance/about/about-2.jpg')]],
                'vision',
                ['values', ['image' => $this->image('values.jpg', 'finance/value/thumb-1.jpg')]],
                'success', 'cta',
            ]],
            'time' => ['Time', 'Os especialistas que conduzem os projetos da Consora.', [
                ['page-title', ['title' => 'Nosso time', 'subtitle' => "Consultores experientes, próximos e comprometidos\ncom os resultados de cada cliente.", 'image' => $pageTitle]],
                ['team', ['items' => [
                    ...$this->blockDefaults('team')['items'],
                    ['name' => 'Luiza Fernandes', 'role' => 'Consultora Tributária', 'image' => '/vendor/themes/consora/img/finance/team/team-thumb-5.jpg', 'linkedin' => 'https://www.linkedin.com', 'email' => 'luiza@consora.com.br'],
                    ['name' => 'André Campos', 'role' => 'Especialista em Processos', 'image' => '/vendor/themes/consora/img/finance/team/team-thumb-6.jpg', 'linkedin' => 'https://www.linkedin.com', 'email' => 'andre@consora.com.br'],
                    ['name' => 'Beatriz Nogueira', 'role' => 'Analista de Dados', 'image' => '/vendor/themes/consora/img/finance/team/team-thumb-7.jpg', 'linkedin' => 'https://www.linkedin.com', 'email' => 'beatriz@consora.com.br'],
                    ['name' => 'Tiago Ribeiro', 'role' => 'Consultor de Estratégia', 'image' => '/vendor/themes/consora/img/finance/team/team-thumb-8.jpg', 'linkedin' => 'https://www.linkedin.com', 'email' => 'tiago@consora.com.br'],
                ]]],
                'counters', 'testimonials', 'cta',
            ]],
            'servicos' => ['Serviços', 'Estratégia, finanças, auditoria, gestão e dados para o seu negócio.', [
                ['page-title', ['title' => 'Serviços', 'subtitle' => "Soluções completas para cada etapa da jornada,\ndo diagnóstico aos resultados.", 'image' => $pageTitle]],
                'features', 'services', 'philosophy', 'industries', ['banner', ['image' => $this->image('office.jpg', 'finance/banner/banner-bg-2.jpg')]], 'cta',
            ]],
            'portfolio' => ['Projetos', 'Cases e resultados entregues para clientes de diversos setores.', [
                ['page-title', ['title' => 'Projetos e cases', 'subtitle' => "Uma seleção de trabalhos em estratégia, finanças,\ngestão e dados.", 'image' => $pageTitle]],
                ['case-studies', ['items' => [
                    ['title' => '45% mais vendas para uma rede de varejo', 'text' => 'Revisão de portfólio, precificação e canais com análise de dados e metas claras por loja.', 'image' => $this->image('case-1.jpg', 'finance/case/case-thumb-1.jpg'), 'url' => '/contato'],
                    ['title' => 'Reestruturação financeira de uma indústria', 'text' => 'Renegociação de dívidas, orçamento base zero e controles que devolveram o caixa positivo.', 'image' => $this->image('case-2.jpg', 'finance/case/case-thumb-2.jpg'), 'url' => '/contato'],
                    ['title' => 'Expansão nacional de uma rede de clínicas', 'text' => 'Estudo de viabilidade, modelo de franquia e plano de abertura de 30 unidades em dois anos.', 'image' => $this->image('case-3.jpg', 'finance/case/case-thumb-3.jpg'), 'url' => '/contato'],
                    ['title' => 'Dados e IA para uma operadora logística', 'text' => 'Painéis de indicadores e previsão de demanda que reduziram em 22% o custo por entrega.', 'image' => $this->image('case-4.jpg', 'finance/case/case-thumb-4.jpg'), 'url' => '/contato'],
                    ['title' => 'Governança para uma empresa familiar', 'text' => 'Conselho consultivo, acordo de sócios e plano de sucessão para a segunda geração.', 'image' => $this->image('case-5.jpg', 'finance/case/case-thumb-5.jpg'), 'url' => '/contato'],
                    ['title' => 'Eficiência operacional no agronegócio', 'text' => 'Processos redesenhados e indicadores de produtividade em 12 unidades produtivas.', 'image' => $this->image('case-6.jpg', 'finance/case/case-thumb-6.jpg'), 'url' => '/contato'],
                ]]],
                'success', 'cta',
            ]],
            'blog' => ['Blog', 'Insights, novidades e boas práticas de gestão e consultoria.', [
                ['page-title', ['title' => 'Blog', 'subtitle' => "Conteúdo para quem lidera e decide:\nestratégia, finanças, gestão e dados.", 'image' => $pageTitle]],
                ['blog-posts', ['tag' => '', 'heading' => '', 'buttonText' => '', 'limit' => 12]],
                'cta',
            ]],
            'faq' => ['FAQ', 'Respostas para as perguntas mais frequentes sobre a Consora.', [
                ['page-title', ['title' => 'Perguntas frequentes', 'subtitle' => "Não encontrou o que procurava?\nFale com a gente.", 'image' => $pageTitle]],
                ['faq', ['limit' => 12]],
                'testimonials',
            ]],
            'contato' => ['Contato', 'Fale com o time da Consora.', [
                ['page-title', ['title' => 'Contato', 'subtitle' => "Conte o seu desafio. Respondemos\nem até um dia útil.", 'image' => $pageTitle]],
                'contact-info',
                ['image', ['image' => $this->image('office.jpg', 'finance/banner/banner-bg-2.jpg')]],
                'map',
            ]],
        ];

        foreach ($definitions as $slug => [$title, $description, $blocks]) {
            $page = Page::query()->firstOrNew(['slug' => $slug]);
            $page->fill([
                'title' => $title,
                'description' => $description,
                'status' => 'published',
                'template' => 'default',
                'user_id' => $page->user_id ?? $this->author?->id,
            ]);
            $page->builder_content = ConsoraBlocks::pageContent($blocks);
            $page->use_builder = true;
            $page->content = null;
            $page->save();
            $pages[$slug] = $page;
        }

        $terms = Page::query()->firstOrNew(['slug' => 'termos-de-uso']);
        $terms->fill([
            'title' => 'Termos de uso',
            'description' => 'Condições de uso do site e dos serviços da Consora.',
            'content' => '<h2>1. Aceitação</h2><p>Ao acessar este site você concorda com estes termos e com a nossa política de privacidade.</p><h2>2. Uso do conteúdo</h2><p>Os textos, imagens e marcas aqui publicados pertencem à Consora ou a seus parceiros e não podem ser reproduzidos sem autorização.</p><h2>3. Dados pessoais</h2><p>Os dados enviados pelos formulários são usados apenas para responder ao seu contato, conforme a LGPD.</p><h2>4. Contato</h2><p>Dúvidas sobre estes termos podem ser enviadas pela <a href="/contato">página de contato</a>.</p>',
            'status' => 'published',
            'template' => 'default',
            'use_builder' => false,
            'builder_content' => null,
            'user_id' => $terms->user_id ?? $this->author?->id,
        ]);
        $terms->save();
        $pages['termos-de-uso'] = $terms;

        return $pages;
    }

    /**
     * @param  array<string, Page>  $pages
     */
    private function seedMenus(array $pages): void
    {
        $main = Menu::query()->updateOrCreate(['slug' => 'main-menu'], ['name' => 'Menu principal', 'location' => 'main_navigation', 'is_active' => true]);
        $this->replaceMenuItems($main, [
            ['Início', $pages['home']],
            ['Empresa', $pages['sobre-nos'], [['Sobre nós', $pages['sobre-nos']], ['Time', $pages['time']], ['FAQ', $pages['faq']]]],
            ['Serviços', $pages['servicos']],
            ['Projetos', $pages['portfolio']],
            ['Blog', $pages['blog']],
            ['Contato', $pages['contato']],
        ]);

        $footer = Menu::query()->updateOrCreate(['slug' => 'footer'], ['name' => 'Rodapé', 'location' => 'footer', 'is_active' => true]);
        $this->replaceMenuItems($footer, [
            ['Empresa', null, [['Sobre nós', $pages['sobre-nos']], ['Time', $pages['time']], ['Projetos', $pages['portfolio']], ['Blog', $pages['blog']]]],
            ['Atendimento', null, [['Serviços', $pages['servicos']], ['FAQ', $pages['faq']], ['Contato', $pages['contato']], ['Termos de uso', $pages['termos-de-uso']]]],
        ]);
    }

    /**
     * @param  array<int, array{0: string, 1: Page|null, 2?: array<int, mixed>}>  $items
     */
    private function replaceMenuItems(Menu $menu, array $items, ?int $parentId = null): void
    {
        if ($parentId === null) {
            MenuItem::query()->where('menu_id', $menu->id)->delete();
        }

        foreach ($items as $order => $entry) {
            [$title, $page] = $entry;
            $item = MenuItem::query()->create([
                'menu_id' => $menu->id,
                'parent_id' => $parentId,
                'title' => $title,
                'url' => $page ? '/'.ltrim((string) $page->slug, '/') : '#',
                'target' => '_self',
                'order' => $order,
                'type' => $page ? 'page' : 'custom',
                'reference_type' => $page ? Page::class : null,
                'reference_id' => $page?->id,
            ]);

            if (! empty($entry[2])) {
                $this->replaceMenuItems($menu, $entry[2], $item->id);
            }
        }
    }

    private function seedSettings(Page $home): void
    {
        $settings = [
            'site_title' => 'Consora',
            'site_description' => 'Consultoria em estratégia, finanças, gestão e dados para empresas que querem crescer com segurança e visão de futuro.',
            'copyright' => '© %Y Consora Consultoria. Todos os direitos reservados.',
            'social_links' => json_encode([
                ['name' => 'LinkedIn', 'icon' => 'linkedin', 'url' => 'https://www.linkedin.com'],
                ['name' => 'Instagram', 'icon' => 'instagram', 'url' => 'https://www.instagram.com'],
                ['name' => 'YouTube', 'icon' => 'youtube', 'url' => 'https://www.youtube.com'],
                ['name' => 'X', 'icon' => 'x', 'url' => 'https://x.com'],
            ]),
            'contact_phone' => '+55 11 4002-8922',
            'contact_email' => 'contato@consora.com.br',
            'contact_address' => 'Av. Paulista, 1000 – Bela Vista, São Paulo – SP',
            'header_cta_text' => 'Consultoria gratuita',
            'header_cta_url' => '/contato',
            'homepage_id' => (string) $home->id,
        ];

        foreach ($settings as $key => $value) {
            Setting::query()->updateOrCreate(['key' => "theme.{$key}"], ['value' => $value]);
        }
    }

    private function clearCaches(): void
    {
        ThemeContextService::clearMenuCaches();
        foreach (['theme_settings', 'theme_settings_map', 'theme_page_null', 'theme_page_', 'theme_page_home'] as $key) {
            Cache::forget($key);
        }
        Setting::clearRuntimeCache();
    }
}
