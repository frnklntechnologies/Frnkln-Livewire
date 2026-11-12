<?php

namespace Themes\Landor\Database\Seeders;

use App\Models\Menu;
use App\Models\MenuItem;
use App\Models\Page;
use App\Models\Setting;
use App\Models\User;
use App\Services\ThemeContextService;
use Frnkln\Themes\Options\ThemeOptions;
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
use Themes\Landor\Blocks\LandorBlocks;

/**
 * Demo content for the Landor theme ("real-estate" preset of theme.json): media library images, blog, FAQ,
 * Visual Builder pages, menus, site settings and theme options. Idempotent: records are matched by slug.
 *
 *   php artisan frnkln:theme:demo landor
 */
class LandorDemoSeeder extends Seeder
{
    private const MEDIA_DIR = 'landor-demo';

    /** FAQ categories created by this seeder; the FAQ blocks list only these (other themes' demo questions stay out). */
    private const FAQ_CATEGORIES = 'compra-de-imoveis,investimento';

    /** @var array<string, string> image name => public URL path */
    private array $media = [];

    private ?User $author = null;

    public function run(): void
    {
        $this->author = User::query()->orderBy('id')->first();

        $this->seedMedia();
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
            'page-title.jpg' => 'hero/hero-gallery-4.jpg', 'backdrop-1.jpg' => 'hero/hero-gallery-1.jpg', 'backdrop-2.jpg' => 'hero/hero-gallery-2.jpg',
            'backdrop-3.jpg' => 'hero/hero-gallery-3.jpg', 'about.jpg' => 'about/about-thumb.jpg', 'about-2.jpg' => 'about/about-thumb-2.jpg',
            'blog-1.jpg' => 'blog/blog-thumb-1.jpg', 'blog-2.jpg' => 'blog/blog-thumb-2.jpg', 'blog-3.jpg' => 'blog/blog-thumb-3.jpg',
            'blog-4.jpg' => 'blog/blog-thumb-4.jpg', 'blog-5.jpg' => 'blog/blog-thumb-5.jpg', 'blog-6.jpg' => 'blog/blog-thumb-6.jpg',
            'project-1.jpg' => 'project/project-thumb.jpg', 'project-2.jpg' => 'project/project-thumb-2.jpg', 'project-3.jpg' => 'project/project-thumb-3.jpg',
        ];

        $folder = class_exists(Folder::class)
            ? Folder::query()->firstOrCreate(['name' => 'Landor (demonstração)', 'parent_id' => null], ['user_id' => $this->author?->id])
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

    private function image(string $name, string $bundled): string
    {
        return $this->media[$name] ?? '/vendor/themes/landor/img/'.$bundled;
    }

    private function seedBlog(): void
    {
        if (! class_exists(Post::class)) {
            return;
        }

        $categoryData = [
            'mercado-imobiliario' => ['Mercado imobiliário', 'Tendências, preços e oportunidades do mercado.'],
            'arquitetura' => ['Arquitetura', 'Projetos, design de interiores e paisagismo.'],
            'investimentos' => ['Investimentos', 'Renda com imóveis, financiamento e valorização.'],
            'vida-no-condominio' => ['Vida no condomínio', 'Convivência, serviços e bem-estar.'],
        ];

        $categories = collect($categoryData)->map(fn (array $data, string $slug) => Category::query()->updateOrCreate(['slug' => $slug], [
            'name' => $data[0],
            'description' => $data[1],
            'status' => 'published',
        ]));

        $tags = collect(['Lançamentos', 'Financiamento', 'Alto padrão', 'Sustentabilidade', 'Decoração', 'Renda passiva', 'Localização'])
            ->mapWithKeys(fn (string $name) => [$name => Tag::query()->updateOrCreate(['slug' => Str::slug($name)], ['name' => $name])]);

        $posts = [
            ['Como escolher o bairro ideal para morar', 'mercado-imobiliario', ['Localização', 'Lançamentos'], 'blog-1.jpg', 'blog/blog-thumb-1.jpg', 'Mobilidade, serviços, segurança e potencial de valorização: o que observar antes de decidir onde viver.'],
            ['Arquitetura que valoriza o imóvel', 'arquitetura', ['Alto padrão', 'Decoração'], 'blog-2.jpg', 'blog/blog-thumb-2.jpg', 'Plantas inteligentes, luz natural e materiais duráveis fazem diferença no conforto e no preço de revenda.'],
            ['Imóvel na planta: vantagens e cuidados', 'investimentos', ['Lançamentos', 'Financiamento'], 'blog-3.jpg', 'blog/blog-thumb-3.jpg', 'Preço de lançamento, condições de pagamento e o que conferir no contrato antes de assinar.'],
            ['Financiamento imobiliário sem sustos', 'investimentos', ['Financiamento'], 'blog-4.jpg', 'blog/blog-thumb-4.jpg', 'Sistemas de amortização, taxas e simulações para escolher a melhor opção para o seu bolso.'],
            ['Condomínios sustentáveis estão em alta', 'vida-no-condominio', ['Sustentabilidade', 'Alto padrão'], 'blog-5.jpg', 'blog/blog-thumb-5.jpg', 'Energia solar, reúso de água e áreas verdes reduzem custos e aumentam a qualidade de vida.'],
            ['Imóveis para renda: por onde começar', 'investimentos', ['Renda passiva', 'Localização'], 'blog-6.jpg', 'blog/blog-thumb-6.jpg', 'Locação tradicional, por temporada ou comercial: como comparar retorno, risco e liquidez.'],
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
                'published_at' => now()->subDays(($index * 4) + 1)->setTime(10, 0),
                'author_id' => $post->author_id ?? $this->author?->id,
                'seo_title' => $title,
                'seo_description' => $description,
            ]);
            if (! $post->exists) {
                $post->views = random_int(60, 900);
            }
            $post->save();

            $post->categories()->sync([$categories[$categorySlug]->id]);
            $post->tags()->sync(collect($tagNames)->map(fn (string $name) => $tags[$name]->id)->all());
        }
    }

    private function postContent(string $title, string $description): string
    {
        return <<<HTML
<p>{$description} Reunimos aqui o que aprendemos em mais de duas décadas desenvolvendo e vendendo empreendimentos.</p>
<h2>O que considerar</h2>
<p>Comprar, vender ou investir em um imóvel é uma decisão de longo prazo. Entender <strong>{$title}</strong> ajuda a decidir com segurança e a evitar surpresas.</p>
<ul>
<li>Defina objetivos claros: morar, alugar ou revender.</li>
<li>Compare localização, infraestrutura e potencial de valorização.</li>
<li>Confira documentação, prazos e condições de pagamento.</li>
<li>Conte com profissionais que acompanhem cada etapa.</li>
</ul>
<blockquote>Um bom imóvel é aquele que continua fazendo sentido daqui a dez anos.</blockquote>
<h2>Próximos passos</h2>
<p>Quer conversar sobre o seu próximo imóvel? <a href="/contato">Fale com um dos nossos corretores</a> e receba uma orientação personalizada.</p>
HTML;
    }

    private function seedFaq(): void
    {
        if (! class_exists(FaqCategory::class)) {
            return;
        }

        $groups = [
            'compra-de-imoveis' => ['Compra de imóveis', [
                ['Como começo o processo de compra de um imóvel?', 'Agende uma conversa com um corretor: entendemos seu objetivo, orçamento e prazos e montamos uma seleção de opções para visitar.'],
                ['Quais serviços a Landor oferece?', 'Incorporação, vendas, administração de imóveis, consultoria de investimentos e acompanhamento jurídico da compra.'],
                ['Vocês ajudam com a documentação e o cartório?', 'Sim. Nossa equipe acompanha certidões, contrato, financiamento e registro até a entrega das chaves.'],
            ]],
            'investimento' => ['Investimento', [
                ['Quais empreendimentos são mais seguros para o longo prazo?', 'Projetos bem localizados, com construtora sólida e demanda comprovada de moradores ou inquilinos.'],
                ['É possível comprar na planta com parcelas durante a obra?', 'Sim. Os lançamentos têm tabelas com entrada, parcelas mensais durante a obra e saldo financiado na entrega.'],
                ['Vocês administram imóveis para locação?', 'Sim. Cuidamos do anúncio, da análise do inquilino, do contrato e do repasse mensal do aluguel.'],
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
        $pageTitle = $this->image('page-title.jpg', 'hero/hero-gallery-4.jpg');

        $home = Page::query()->where(fn ($q) => $q->whereNull('slug')->orWhere('slug', ''))->first() ?? new Page;
        $home->fill([
            'title' => 'Início',
            'slug' => null,
            'description' => 'Incorporação, vendas e administração de imóveis residenciais e comerciais.',
            'status' => 'published',
            'template' => 'default',
            'user_id' => $home->user_id ?? $this->author?->id,
        ]);
        $home->builder_content = LandorBlocks::homepageContent([
            'features' => ['image' => $this->image('backdrop-1.jpg', 'hero/hero-gallery-1.jpg')],
            'about' => ['image' => $this->image('about.jpg', 'about/about-thumb.jpg')],
        ]);
        $home->use_builder = true;
        $home->content = null;
        $home->save();

        $pages = ['home' => $home];
        $definitions = [
            'sobre-nos' => ['Sobre nós', 'Conheça a história, os valores e o jeito Landor de construir.', [
                ['page-title', ['title' => 'Sobre nós', 'image' => $pageTitle]],
                ['about-intro', ['image' => $this->image('about-2.jpg', 'about/about-thumb-2.jpg')]],
                ['highlight', ['image' => $this->image('backdrop-2.jpg', 'hero/hero-gallery-2.jpg')]],
                'heritage', 'team', ['faq', ['category' => self::FAQ_CATEGORIES]],
            ]],
            'time' => ['Equipe', 'Corretores, arquitetos e engenheiros que fazem a Landor.', [
                ['page-title', ['title' => 'Nossa equipe', 'image' => $pageTitle]],
                'team-grid', 'testimonials',
            ]],
            'servicos' => ['Serviços', 'Incorporação, vendas, gestão de obras, investimento e arquitetura.', [
                ['page-title', ['title' => 'Serviços', 'image' => $pageTitle]],
                'services-grid', 'services', 'choose', 'brands',
            ]],
            'portfolio' => ['Empreendimentos', 'Residenciais, comerciais e projetos de uso misto.', [
                ['page-title', ['title' => 'Empreendimentos', 'image' => $pageTitle]],
                'projects',
                ['contact-form', ['image' => $this->image('backdrop-3.jpg', 'hero/hero-gallery-3.jpg')]],
            ]],
            'blog' => ['Blog', 'Mercado imobiliário, arquitetura, investimentos e vida no condomínio.', [
                ['page-title', ['title' => 'Blog', 'image' => $pageTitle]],
                'blog-grid',
            ]],
            'faq' => ['FAQ', 'Respostas para as dúvidas mais comuns sobre compra, venda e investimento.', [
                ['page-title', ['title' => 'Perguntas frequentes', 'image' => $pageTitle]],
                ['faq', ['category' => self::FAQ_CATEGORIES, 'limit' => 12]],
                ['contact-form', ['image' => $this->image('backdrop-3.jpg', 'hero/hero-gallery-3.jpg')]],
            ]],
            'contato' => ['Contato', 'Fale com a Landor: unidades, telefone, e-mail e formulário.', [
                ['page-title', ['title' => 'Contato', 'image' => $pageTitle]],
                'contact',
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
            $page->builder_content = LandorBlocks::pageContent($blocks);
            $page->use_builder = true;
            $page->content = null;
            $page->save();
            $pages[$slug] = $page;
        }

        $legal = [
            'termos-de-uso' => ['Termos de uso', 'Condições de uso do site e dos serviços da Landor.', '<h2>1. Aceitação</h2><p>Ao acessar este site você concorda com estes termos e com a nossa política de privacidade.</p><h2>2. Informações dos imóveis</h2><p>Imagens, plantas e valores são ilustrativos e podem mudar sem aviso. Confirme sempre as condições com um corretor.</p><h2>3. Uso do conteúdo</h2><p>Textos, imagens e marcas pertencem à Landor ou a seus parceiros e não podem ser reproduzidos sem autorização.</p><h2>4. Contato</h2><p>Dúvidas podem ser enviadas pela <a href="/contato">página de contato</a>.</p>'],
            'privacidade' => ['Privacidade', 'Como a Landor trata os seus dados pessoais.', '<h2>Dados coletados</h2><p>Coletamos apenas os dados que você informa nos formulários: nome, e-mail, telefone e mensagem.</p><h2>Finalidade</h2><p>Usamos esses dados para responder ao seu contato e enviar informações sobre imóveis que você solicitou, conforme a LGPD.</p><h2>Seus direitos</h2><p>Você pode pedir acesso, correção ou exclusão dos seus dados a qualquer momento pela <a href="/contato">página de contato</a>.</p>'],
        ];

        foreach ($legal as $slug => [$title, $description, $content]) {
            $page = Page::query()->firstOrNew(['slug' => $slug]);
            $page->fill([
                'title' => $title,
                'description' => $description,
                'content' => $content,
                'status' => 'published',
                'template' => 'default',
                'use_builder' => false,
                'builder_content' => null,
                'user_id' => $page->user_id ?? $this->author?->id,
            ]);
            $page->save();
            $pages[$slug] = $page;
        }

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
            ['Empresa', $pages['sobre-nos'], [['Sobre nós', $pages['sobre-nos']], ['Equipe', $pages['time']], ['FAQ', $pages['faq']]]],
            ['Serviços', $pages['servicos']],
            ['Empreendimentos', $pages['portfolio']],
            ['Blog', $pages['blog']],
            ['Contato', $pages['contato']],
        ]);

        $footer = Menu::query()->updateOrCreate(['slug' => 'footer'], ['name' => 'Rodapé', 'location' => 'footer', 'is_active' => true]);
        $this->replaceMenuItems($footer, [
            ['Empresa', null, [['Sobre nós', $pages['sobre-nos']], ['Equipe', $pages['time']], ['Serviços', $pages['servicos']], ['Empreendimentos', $pages['portfolio']]]],
            ['Atendimento', null, [['Blog', $pages['blog']], ['FAQ', $pages['faq']], ['Contato', $pages['contato']], ['Termos de uso', $pages['termos-de-uso']]]],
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
        // Site-wide settings (Settings → Theme core tabs), shared by every theme.
        $settings = [
            'site_title' => 'Landor',
            'site_description' => 'Incorporadora e imobiliária: empreendimentos residenciais e comerciais com arquitetura autoral e atendimento próximo.',
            'copyright' => '© %Y Landor Empreendimentos. Todos os direitos reservados.',
            'social_links' => json_encode([
                ['name' => 'Instagram', 'icon' => 'instagram', 'url' => 'https://www.instagram.com'],
                ['name' => 'Facebook', 'icon' => 'facebook', 'url' => 'https://www.facebook.com'],
                ['name' => 'LinkedIn', 'icon' => 'linkedin', 'url' => 'https://www.linkedin.com'],
                ['name' => 'YouTube', 'icon' => 'youtube', 'url' => 'https://www.youtube.com'],
            ]),
            'homepage_id' => (string) $home->id,
        ];

        foreach ($settings as $key => $value) {
            Setting::query()->updateOrCreate(['key' => "theme.{$key}"], ['value' => $value]);
        }

        // Landor options (config/options.json), scoped to the theme.
        $options = [
            'contact_phone' => '+55 11 4002-8922',
            'contact_email' => 'contato@landor.com.br',
            'contact_address' => 'Av. Brigadeiro Faria Lima, 3000 – Itaim Bibi, São Paulo – SP',
            'header_cta_text' => 'Fale conosco',
            'header_cta_url' => '/contato',
            'footer_heading' => "Vamos trabalhar\njuntos",
            'footer_button_text' => 'Solicite uma proposta',
            'footer_button_url' => '/contato',
        ];

        foreach ($options as $key => $value) {
            Setting::query()->updateOrCreate(['key' => ThemeOptions::key(LandorBlocks::THEME, $key)], ['value' => $value]);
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
