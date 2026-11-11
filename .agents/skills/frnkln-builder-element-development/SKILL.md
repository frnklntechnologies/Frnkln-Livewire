---
name: frnkln-builder-element-development
description: 'Guia completo para desenvolver elementos e blocos modulares para o Visual Builder no Frnkln (Laravel 13, Blade, Alpine.js, Livewire, Tailwind CSS v4). Ensina a estruturar, registrar via backend UiBlocksRegistry, implementar auto-descoberta no plugin, definir propriedades e schema de dados, renderizar no canvas e no tema público mantendo 100% de paridade visual.'
license: MIT
metadata:
  author: frnkln
---

# Frnkln Builder Element Development

Este guia detalha o fluxo arquitetural para criar novos elementos e blocos modulares para o **Visual Page Builder** do Frnkln a partir de qualquer plugin ou tema, utilizando **Blade**, **Alpine.js**, **UiBlocksRegistry** e **ShortcodeManager**.

---

## ⚠️ REGRA DE OURO: Paridade Visual 100% Obrigatória

> [!IMPORTANT]
> **Tudo o que for desenvolvido para o Visual Builder DEVE SER 100% IGUAL no Canvas do Builder e no Frontend público do tema.**
> - Os títulos, cabeçalhos de seção, fontes, pesos tipográficos, espaçamentos, cores de borda, cartões, badges, botões, responsividade e estados vazios devem ser idênticos.
> - **Nunca use classes que quebrem contraste no canvas claro**: use a paleta sólida do tema (`text-slate-900`, `text-slate-600`, `border-slate-900`, etc.) ou variáveis com contraste garantido.
> - Se o tema usa o padrão `SectionHeader` com barra inferior espessa (`border-b-2 border-slate-900 pb-2.5 mb-6`) e link "Ver Tudo" à direita com chevron, o elemento do Builder DEVE seguir exatamente a mesma estrutura.

---

## 1. Estrutura de Arquitetura do Visual Builder

O Visual Builder no Frnkln combina PHP no backend com Blade e Alpine.js no frontend:

```
Plugin ServiceProvider (UiBlocksRegistry::registerBlock + UiBlocksRegistry::register + ShortcodeManager)
       │
       ├─────────────────────────────────┐
       ▼                                 ▼
Builder Canvas (pages/builder/index.blade.php)   Public Theme (<x-builder.renderer> / page.blade.php)
       │                                 │
       └────────────────┬────────────────┘
                        ▼
Blade Component / View ('{plugin}::components.{bloco}') com 100% de Paridade Visual
```

---

## 1.1 Blocos de TEMA: pasta `blocks/` descoberta pelo core (obrigatório)

Elementos de um tema **não** são registrados em PHP pelo tema. Cada elemento é uma pasta autocontida, e o core descobre, valida e registra somente os blocos do tema **ativo**:

```
resources/themes/{tema}/
├── theme.json                 "supports": ["builder-blocks"]   ← o tema declara a capacidade
└── blocks/
    ├── options.json           (opcional) conjuntos de opções: { "icons": [ { "value": "x", "label": "X" } ] }
    └── {bloco}/               nome kebab-case (^[a-z0-9][a-z0-9-]*$)
        ├── block.json         só dados: name?, description?, icon, section, defaultProps, fields
        └── view.blade.php     renderizada com $props (site público e iframe do builder)
```

- O core deriva `type` = `{tema}/{bloco}`, `category` = `theme` e `view` = `{tema}-blocks::{bloco}.view`. Chaves desconhecidas no `block.json` (inclusive `type`, `view`, `category`) invalidam o bloco.
- `name`/`description` padrão: `{tema}::blocks.{bloco_snake}.name|description`; `label` de campo padrão: `{tema}::blocks.fields.{key_snake}`.
- Todo campo precisa de entrada em `defaultProps`; tipos aceitos: text, textarea, url, number, select, toggle, image, slider, category, repeater (itens sem repeater aninhado).
- `"options": "icons"` usa um conjunto nomeado: registrado pelo provider do tema (`ThemeBlockCatalog::registerOptionSet('{tema}', 'icons', fn () => [...])`) ou declarado em `blocks/options.json`.
- `{theme_assets}` nos defaults vira `/vendor/themes/{tema}`.
- Props salvas que não são `defaultProps` nem campos são descartadas antes de renderizar (`strictProps`). A view continua responsável por escapar (`{{ }}`) e sanitizar URLs.
- Pastas com symlink, JSON inválido, manifestos > 256 KB ou sem `view.blade.php` são ignorados um a um e registrados em log. Diagnóstico: `php artisan frnkln:theme:blocks {tema}` (reconstrói o manifesto e lista erros; exit 1 se houver).
- Presets de página: `app(ThemeBlockCatalog::class)->pageContent('{tema}', ['hero', ['cta', [...props]]])`.

---

## 2. Registro no Backend (`ServiceProvider`) — blocos de PLUGIN

No `ServiceProvider` do plugin, utilize o `UiBlocksRegistry` e `ShortcodeManager`:
1. **Compartilhar dados reais** com o builder (`$registry->register(...)`).
2. **Registrar o tipo do bloco**, ícone Hugeicons, categoria, descrição e propriedades padrão (`$registry->registerBlock(...)`).
3. **Registrar o Shortcode** correspondente para renderização em Blade.

```php
namespace Plugins\MeuPlugin\Providers;

use App\Services\UiBlocksRegistry;
use Frnkln\Shortcode\ShortcodeManager;
use Illuminate\Support\ServiceProvider;
use Plugins\MeuPlugin\Models\Item;

class MeuPluginServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $pluginPath = __DIR__.'/../..';

        // 1. Carregar Views do Plugin
        $this->loadViewsFrom($pluginPath.'/resources/views', 'meu-plugin');

        // 2. Registrar Shortcode para renderização pública e em Blade
        if ($this->app->bound(ShortcodeManager::class)) {
            $this->app->make(ShortcodeManager::class)->register('meu-elemento', function (array $attrs): string {
                $limit = max(1, (int) ($attrs['limit'] ?? 3));
                $title = (string) ($attrs['title'] ?? 'Destaques');
                $items = Item::published()->latest()->take($limit)->get();

                return view('meu-plugin::components.meu-elemento', compact('items', 'title', 'attrs'))->render();
            });
        }

        // 3. Registrar no UiBlocksRegistry do Visual Builder
        if ($this->app->bound(UiBlocksRegistry::class)) {
            $registry = $this->app->make(UiBlocksRegistry::class);

            // Compartilhar dados reais com o editor do Builder
            $registry->register(function () {
                return [
                    'hasMeuPlugin' => true,
                    'meuPluginItens' => Item::published()
                        ->latest()
                        ->take(30)
                        ->get(['id', 'title', 'slug', 'image', 'description'])
                        ->toArray(),
                ];
            });

            // Registrar metadados e propriedades padrão do bloco
            $registry->registerBlock([
                'type' => 'plugin/meu-elemento',
                'name' => 'Meu Elemento em Destaque',
                'category' => 'plugins',
                'icon' => 'SparklesIcon',
                'description' => 'Exibe grade personalizada com itens reais do plugin.',
                'defaultProps' => [
                    'title' => 'Destaques Especiais',
                    'subtitle' => 'Confira nossos destaques recentes',
                    'limit' => 3,
                    'layout' => 'grid',
                    'columns' => 3,
                    'showImage' => true,
                    'showExcerpt' => true,
                    'showViewAll' => true,
                    'viewAllText' => 'Ver Todos',
                    'viewAllUrl' => '/meu-plugin',
                ],
            ]);
        }
    }
}
```

---

## 3. Renderização do Bloco em Blade (`resources/views/components/meu-elemento.blade.php`)

O componente Blade é reutilizado tanto pelo shortcode quanto pela renderização no Canvas e tema público:

```blade
@props([
    'items' => [],
    'title' => 'Destaques',
    'subtitle' => null,
    'limit' => 3,
    'columns' => 3,
    'showImage' => true,
    'showExcerpt' => true,
    'showViewAll' => true,
    'viewAllText' => 'Ver Todos',
    'viewAllUrl' => '#',
])

@php
    $gridCols = match((int) $columns) {
        1 => 'grid-cols-1',
        2 => 'grid-cols-1 sm:grid-cols-2',
        4 => 'grid-cols-1 sm:grid-cols-2 lg:grid-cols-4',
        default => 'grid-cols-1 sm:grid-cols-2 lg:grid-cols-3',
    };
@endphp

<section class="w-full my-8">
    {{-- Cabeçalho da Seção com Paridade de Estilo --}}
    @if(!empty($title))
        <div class="flex items-center justify-between pb-3 mb-6 border-b-2 border-slate-900 dark:border-white/20">
            <div>
                <h3 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900 dark:text-white">
                    {{ $title }}
                </h3>
                @if(!empty($subtitle))
                    <p class="text-xs sm:text-sm text-slate-600 dark:text-slate-400 mt-1">
                        {{ $subtitle }}
                    </p>
                @endif
            </div>

            @if($showViewAll && !empty($viewAllUrl))
                <a
                    href="{{ $viewAllUrl }}"
                    class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-900 dark:text-white hover:text-primary transition-colors"
                >
                    <span>{{ $viewAllText ?: 'Ver Todos' }}</span>
                    <x-hugeicons-arrow-right-01 class="size-3.5" />
                </a>
            @endif
        </div>
    @endif

    {{-- Grade de Itens --}}
    <div class="grid {{ $gridCols }} gap-6">
        @forelse(collect($items)->take((int) $limit) as $item)
            <article class="group flex flex-col rounded-2xl border border-slate-200 dark:border-white/10 bg-white dark:bg-white/5 overflow-hidden shadow-xs hover:shadow-md transition-all">
                @if($showImage && !empty($item['image']))
                    <div class="aspect-16/10 overflow-hidden bg-slate-100 dark:bg-slate-800">
                        <img
                            src="{{ $item['image'] }}"
                            alt="{{ $item['title'] ?? '' }}"
                            class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300"
                            loading="lazy"
                        />
                    </div>
                @endif

                <div class="p-5 flex-1 flex flex-col justify-between">
                    <div>
                        <h4 class="font-bold text-base text-slate-900 dark:text-white group-hover:text-primary transition-colors line-clamp-2">
                            <a href="{{ $item['url'] ?? '#' }}">{{ $item['title'] ?? '' }}</a>
                        </h4>

                        @if($showExcerpt && !empty($item['description']))
                            <p class="text-xs text-slate-600 dark:text-slate-400 mt-2 line-clamp-3">
                                {{ $item['description'] }}
                            </p>
                        @endif
                    </div>

                    <div class="mt-4 pt-3 border-t border-slate-100 dark:border-white/10 flex items-center justify-between text-xs text-slate-500">
                        <span class="inline-flex items-center text-primary font-medium">
                            Saiba mais <x-hugeicons-chevron-right class="size-3 ml-1" />
                        </span>
                    </div>
                </div>
            </article>
        @empty
            <div class="col-span-full py-12 text-center rounded-2xl border border-dashed border-slate-300 dark:border-white/10 p-8 text-slate-500">
                <x-hugeicons-sparkles class="mx-auto size-8 text-slate-400 mb-2" />
                <p class="text-sm font-medium">Nenhum item disponível para exibição no momento.</p>
            </div>
        @endforelse
    </div>
</section>
```

---

## 4. Integração no `renderer.blade.php` e Temas Públicos

O componente `<x-builder.renderer :content="$page['builder_content']" />` processa as seções da página. Para adicionar renderização nativa de um bloco customizado no motor do builder:

```blade
{{-- Dentro de resources/dashboard/views/components/builder/renderer.blade.php --}}
@case('plugin/meu-elemento')
    <x-meu-plugin::components.meu-elemento
        :items="$registeredData['meuPluginItens'] ?? []"
        :title="$props['title'] ?? 'Destaques'"
        :subtitle="$props['subtitle'] ?? null"
        :limit="$props['limit'] ?? 3"
        :columns="$props['columns'] ?? 3"
        :show-image="$props['showImage'] ?? true"
        :show-excerpt="$props['showExcerpt'] ?? true"
        :show-view-all="$props['showViewAll'] ?? true"
        :view-all-text="$props['viewAllText'] ?? 'Ver Todos'"
        :view-all-url="$props['viewAllUrl'] ?? '#'"
    />
    @break
```

---

## 5. Checklist de Qualidade do Bloco

- [ ] **Paridade 100%**: O bloco renderiza idêntico no preview do editor do Visual Builder e na página final do tema público.
- [ ] **Modo Escuro**: Classes suportam `dark:` de forma consistente e legível.
- [ ] **Estado Vazio**: Exibe um placeholder elegante quando não houver itens cadastrados na base.
- [ ] **N+1 Evitado**: No ServiceProvider, os dados compartilhados com o Builder utilizam `take()` e queries otimizadas.
- [ ] **Bilingual**: Textos e labels traduzidos com `__()` e `trans_fb()`.
