---
name: frnkln-plugin-development
description: 'Guia completo e definitivo para arquitetura, criação, desenvolvimento, extensão e publicação de plugins modulares no Frnkln CMS (Laravel 13, Blade, Alpine.js, Livewire 4 navigation, Tailwind CSS v4). Abrange manifestos plugin.json, classe principal PluginInterface, scaffolding via Artisan, padrão de banco de dados (UUID, Auditable, SoftDeletes), CRUD automático com TableAbstract e FormAbstract, páginas de configurações (declarativa com settings_schema.json vs customizada com SystemSettingsLayout em Blade/Livewire), extensões via Blade Hooks (@hook), componentes Livewire, módulos JS sem build, notificações centralizadas, templates de e-mail, temas públicos e ciclo de vida seguro.'
license: MIT
metadata:
  author: frnkln
---

# Frnkln Plugin Development

Este guia estabelece os padrões arquiteturais, características técnicas, formatos de arquivos e diretrizes de design visual para o desenvolvimento de plugins modulares no **Frnkln CMS**.

Todos os plugins residem em `resources/plugins/{plugin-id}` e são gerenciados centralmente pelo `Frnkln\Plugins\PluginManager`. Não há build de front-end: os módulos JS em `resources/js` são servidos como ES modules nativos (rota `/_assets/plugins/{plugin-id}/js/...`) e os arquivos em `resources/js/components/*.js` viram componentes Alpine lazy (`data-alpine-lazy`) automaticamente.

---

## 1. Arquitetura e Estrutura de Diretórios Moderna

Um plugin Frnkln moderno segue uma estrutura padronizada e modular:

```
resources/plugins/{plugin-id}/
├── plugin.json                              # Manifesto obrigatório de metadados e configuração
├── screenshot.png                           # Imagem de pré-visualização (PNG) na galeria de plugins
├── config/
│   ├── permissions.php                      # Lista de permissões registradas no Spatie Permission
│   ├── menu.php                             # Item de navegação na barra lateral do painel admin
│   ├── settings.php                         # Entrada no Hub de Configurações do sistema
│   ├── settings_schema.json                 # Esquema declarativo para UI automática de configurações
│   ├── profile_settings.php                 # (Opcional) Extensão de abas na página de perfil
│   ├── email_templates.php                  # (Opcional) Templates de e-mail registrados no sistema
│   ├── blueprints.php                       # (Opcional) Conjunto de blueprints pré-definidos do plugin
│   └── search.php                           # (Opcional) Configuração de busca global (Cmd+K)
├── database/
│   ├── migrations/                          # Migrações executadas ao ativar, revertidas na exclusão
│   └── seeders/
│       └── {StudlyName}DatabaseSeeder.php   # Seeder com dados iniciais do plugin
├── routes/
│   ├── web.php                              # Rotas web administrativas e públicas
│   └── api.php                              # Rotas de API opcionais
├── resources/
│   ├── lang/
│   │   ├── en/{plugin-id}.php               # Traduções em inglês
│   │   └── pt_BR/{plugin-id}.php            # Traduções em português do Brasil
│   └── views/                               # Views Blade (namespace: '{plugin-id}::view-name')
│       ├── {entities}/                      # Views de listagem e formulários (index.blade.php, form.blade.php)
│       ├── components/                      # Componentes Blade e Livewire do plugin
│       ├── dashboard/                       # Cards e widgets do painel admin
│       └── settings.blade.php               # Página customizada de configurações
├── public/                                  # Assets estáticos publicados em public/vendor/plugins/{plugin-id}
└── src/                                     # Classes PHP PSR-4 (Plugins\{StudlyName}\)
    ├── {StudlyName}Plugin.php               # Classe principal (PluginInterface, PermissionProviderInterface)
    ├── Providers/
    │   └── {StudlyName}ServiceProvider.php  # Service Provider principal
    ├── Http/
    │   ├── Controllers/                     # Controllers do plugin
    │   ├── Livewire/                        # Componentes Livewire do plugin
    │   ├── Requests/                        # Form Requests de validação
    │   └── Middleware/                      # Middlewares do plugin
    ├── Models/                              # Eloquent Models (HasUuid, Auditable, SoftDeletes)
    ├── Policies/                            # Policies de autorização
    ├── Tables/                              # Tabelas padronizadas (TableAbstract / SmartTable)
    ├── Forms/                               # Formulários padronizados (FormAbstract / SmartForm)
    ├── Widgets/                             # Widgets de dashboard (DashboardWidgetInterface)
    └── Search/                              # Provedor de busca global (SearchProviderInterface)
```

---

## 2. Comandos Artisan para Criação e Gestão

A plataforma disponibiliza comandos Artisan de alto nível para automação e validação de plugins:

### 2.1 Criar Novo Plugin (`frnkln:plugin:create`)
```bash
php artisan frnkln:plugin:create {Name} --description="Descrição do plugin" --author="Sua Empresa"
```
Este comando gera instantaneamente:
- O diretório `resources/plugins/{kebab-name}`.
- O manifesto `plugin.json` configurado.
- A classe principal `src/{StudlyName}Plugin.php` com suporte a permissões.
- O `src/Providers/{StudlyName}ServiceProvider.php`.
- Todos os arquivos de configuração padrão (`permissions.php`, `menu.php`, `settings.php`, `settings_schema.json`).
- Estrutura de views Blade (`resources/views/`).
- Arquivos de tradução (`pt_BR` e `en`).
- Seeder e rotas base.
- Reconstrução do cache do manifesto (`bootstrap/cache/plugins.php`).

### 2.2 Gerar CRUD Completo no Plugin (`frnkln:make:crud`)
```bash
php artisan frnkln:make:crud {ModelName} --plugin={plugin-id}
```
Gera um fluxo CRUD pronto para produção dentro do plugin:
- Model (`src/Models/{Name}.php`) com `HasFactory`, `SoftDeletes`, `HasUuid` e `Auditable`.
- Migration correspondente com `id`, `uuid`, `status`, `timestamps` e `softDeletes`.
- Tabela backend (`src/Tables/{Name}sTable.php` estendendo `TableAbstract`).
- Formulário backend (`src/Forms/{Name}Form.php` estendendo `FormAbstract`).
- Controller (`src/Http/Controllers/{Name}Controller.php`).
- Views Blade (`resources/views/{name}/index.blade.php` com `<x-smart-table>` e `form.blade.php` com `<x-smart-form>`).
- Vinculação automática de rotas em `routes/web.php` e permissões em `config/permissions.php`.

### 2.3 Validar e Auditar Plugins (`frnkln:plugin:validate`)
```bash
# Validar todos os plugins
php artisan frnkln:plugin:validate

# Validar um plugin específico
php artisan frnkln:plugin:validate {plugin-id}
```
Verifica integridade de manifestos, classes de Provider, dependências entre plugins, sintaxe do `settings_schema.json` e existência de rotas.


### 2.4 Outros Comandos de Ciclo de Vida
```bash
php artisan frnkln:plugin:enable {name}        # Ativa o plugin e executa migrações
php artisan frnkln:plugin:disable {name}       # Desativa o plugin
php artisan frnkln:plugin:delete {name}        # Exclui o plugin, reverte permissões e limpa assets
php artisan frnkln:plugin:publish {name?}      # Publica assets de public/ para public/vendor/plugins/
php artisan frnkln:plugin:sync-permissions {name} # Sincroniza permissões no banco
```

---

## 3. Manifesto do Plugin (`plugin.json`)

O `plugin.json` é a fonte única de verdade dos metadados e recursos do plugin:

```json
{
    "id": "slider",
    "name": "Slider",
    "icon": "IconSlideshow",
    "description": "Crie e gerencie sliders e carrosséis visuais para seu website.",
    "version": "1.0.0",
    "author": "Frnkln Technologies",
    "provider": "Plugins\\Slider\\Providers\\SliderServiceProvider",
    "class": "Plugins\\Slider\\SliderPlugin",
    "dependencies": [
        "media-manager"
    ],
    "permissions_namespace": "slider",
    "minimum_core_version": "1.0.0",
    "settings_url": "settings.slider",
    "search_provider": "Plugins\\Slider\\Search\\SliderSearchProvider",
    "widgets": [
        "Plugins\\Slider\\Widgets\\SliderStatsWidget"
    ],
    "blueprints": {
        "entities": [
            {
                "alias": "slider_item",
                "model": "Plugins\\Slider\\Models\\SliderItem",
                "label": "Slides",
                "category": "Visual",
                "icon": "IconPhoto"
            }
        ]
    },
    "frontend": {
        "root": "resources/js"
    }
}
```

### Especificação dos Campos:
| Campo | Tipo | Descrição |
| :--- | :--- | :--- |
| `id` | `string` | Identificador único em kebab-case (`^[a-z0-9][a-z0-9\-]*$`). |
| `name` | `string` | Nome de exibição em StudlyCase. |
| `icon` | `string` | Nome do ícone Tabler (ex: `IconSlideshow`, `IconUsers`, `IconArticle`, `IconPuzzle`). |
| `description` | `string` | Resumo descritivo da funcionalidade. |
| `version` | `string` | Versão semântica (ex: `1.0.0`). |
| `author` | `string` | Autor ou empresa responsável. |
| `provider` | `string` | Classe FQCN do Service Provider. |
| `class` | `string` | Classe FQCN principal que implementa `PluginInterface`. |
| `dependencies` | `array` | IDs de outros plugins obrigatórios para ativação deste plugin. |
| `permissions_namespace`| `string` | Prefixo das permissões no Spatie (ex: `slider.*`). |
| `minimum_core_version` | `string` | Versão mínima do Frnkln CMS necessária. |
| `settings_url` | `string` | (Opcional) Rota nomeada ou caminho da página de configurações. |
| `search_provider` | `string` | (Opcional) Classe FQCN para busca global (`Cmd+K`). |
| `widgets` | `array` | (Opcional) Classes FQCN de widgets para a tela inicial do dashboard. |
| `blueprints` | `object` | (Opcional) Registro de entidades suportadas pelo sistema de Blueprints. |
| `frontend.root` | `string` | Raiz dos arquivos de front-end (padrão: `resources/js`). Não há dependências NPM: bibliotecas de terceiros entram como arquivo ESM em `public/vendor/libs/js` + entrada em `FrontendAssetService::VENDOR_MODULES`. |

---

## 4. Classe Principal do Plugin (`src/{StudlyName}Plugin.php`)

A classe principal implementa os contratos do Frnkln para controle de ciclo de vida e permissões:

```php
<?php

namespace Plugins\Slider;

use Frnkln\Plugins\Contracts\PermissionProviderInterface;
use Frnkln\Plugins\Contracts\PluginInterface;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

class SliderPlugin implements PermissionProviderInterface, PluginInterface
{
    public function getId(): string
    {
        return 'slider';
    }

    public function getName(): string
    {
        return 'Slider';
    }

    public function getVersion(): string
    {
        return '1.0.0';
    }

    public function getDescription(): string
    {
        return 'Crie e gerencie sliders e carrosséis visuais para seu website.';
    }

    public function getDependencies(): array
    {
        return ['media-manager'];
    }

    public function boot(): void
    {
        // Executado durante a inicialização do plugin ativado
    }

    public function register(): void
    {
        // Registro de bindings no container
    }

    public function install(): void
    {
        $this->registerPermissions();
    }

    public function uninstall(): void
    {
        // Limpeza segura e completa de permissões do Spatie
        $namespace = $this->getPermissionNamespace();
        $permissions = Permission::where('name', 'like', "{$namespace}.%")->get();
        
        foreach ($permissions as $permission) {
            $permission->roles()->detach();
            $permission->users()->detach();
            $permission->delete();
        }
        
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function getPermissions(): array
    {
        $configPath = __DIR__.'/../config/permissions.php';
        if (file_exists($configPath)) {
            return require $configPath;
        }

        return ['view', 'create', 'edit', 'delete', 'settings.view', 'settings.edit'];
    }

    public function registerPermissions(): void
    {
        $namespace = $this->getPermissionNamespace();
        $permissions = $this->getPermissions();

        foreach ($permissions as $permission) {
            Permission::firstOrCreate([
                'name' => "{$namespace}.{$permission}",
                'guard_name' => 'web',
            ]);
        }
    }

    public function getPermissionNamespace(): string
    {
        return 'slider';
    }
}
```

---

## 5. Padrão de Banco de Dados, Migrations & Models em Plugins

Para manter paridade completa com o Core do Frnkln, todas as tabelas e modelos de plugins devem seguir rigorosamente o padrão abaixo:

### 5.1 Nomenclatura de Tabelas
- **Padrão**: `{plugin_id}_{plural_snake}` (Ex: `slider_sliders`, `slider_items`, `blog_posts`, `blog_categories`).
- **Tabelas Pivot**: `{plugin_id}_{singular}_{singular}` (Ex: `blog_post_categories`, `blog_post_tags`).

### 5.2 Estrutura Obrigatória da Migration
1. `$table->id();`
2. `$table->uuid('uuid')->nullable()->unique();` (Obrigatório para rotas e segurança).
3. `$table->string('status', 20)->default('draft')->index();` (Onde aplicável).
4. `$table->timestamps();`
5. `$table->softDeletes();` (Para exclusão recuperável).
6. Índices compostos para filtros comuns (ex: `['status', 'created_at']`).

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('slider_sliders', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->nullable()->unique();
            $table->string('name');
            $table->string('key')->unique();
            $table->text('description')->nullable();
            $table->string('status', 20)->default('draft')->index();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('slider_sliders');
    }
};
```

### 5.3 Padrão do Eloquent Model no Plugin
O Model deve sempre implementar os traits de suporte do Core:
```php
<?php

namespace Plugins\Slider\Models;

use App\Support\Traits\Auditable;
use App\Support\Traits\HasUuid;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Slider extends Model
{
    use Auditable, HasFactory, HasUuid, SoftDeletes;

    protected $table = 'slider_sliders';

    protected $fillable = [
        'name',
        'key',
        'description',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'status' => 'string',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
            'deleted_at' => 'datetime',
        ];
    }

    public function items(): HasMany
    {
        return $this->hasMany(SliderItem::class, 'slider_id')->orderBy('order');
    }
}
```

---

## 6. Tabelas do Plugin com `TableAbstract` & `SmartTable`

Toda listagem e gerenciamento de registros em plugins DEVE usar o engine declarativo `TableAbstract`.

### 6.1 Regras de Implementação da Tabela:
1. **Estender `Frnkln\Tables\TableAbstract`**.
2. **Lock de Edição Concorrente**: Usar `use HasEditLock;` e declarar `protected string $lockResourceType = '{plugin}.{resource}';`.
3. **URLs de Ações por Linha**: OBRIGATÓRIO usar `self::routeWithIdPlaceholder('rota.name')`. Isso gera o template contendo `{id}` que o frontend `SmartTable` substitui pelo UUID ou ID de cada linha dinamicamente.
4. **Transformação de Linhas (`transformRows`)**: Mapear `$out['id'] = $identifier; $out['uuid'] = data_get($row, 'uuid'); $out['_id'] = data_get($row, 'id');` e injetar dados de relacionamentos necessários.

```php
<?php

namespace Plugins\Slider\Tables;

use Frnkln\Tables\Actions\Action;
use Frnkln\Tables\Columns\Column;
use Frnkln\Tables\Filters\Filter;
use Frnkln\Tables\TableAbstract;
use Frnkln\Tables\Traits\HasEditLock;
use Illuminate\Database\Eloquent\Builder;
use Plugins\Slider\Models\Slider;

class SlidersTable extends TableAbstract
{
    use HasEditLock;

    protected string $lockResourceType = 'slider.sliders';
    protected string $defaultSort = '-created_at';
    protected int $perPage = 10;

    public function query(): Builder
    {
        return Slider::query()->withCount('items');
    }

    public function columns(): array
    {
        return [
            Column::make('name')
                ->label(__('slider::slider.fields.name'))
                ->searchable()
                ->sortable(),
            Column::make('key')
                ->label(__('slider::slider.fields.key'))
                ->searchable(),
            Column::make('items_count')
                ->label(__('slider::slider.fields.items'))
                ->type(Column::TYPE_NUMBER),
            Column::make('status')
                ->label(__('slider::slider.fields.status'))
                ->type(Column::TYPE_STATUS)
                ->sortable()
                ->options([
                    'published' => ['label' => __('common.published'), 'color' => 'text-green-600'],
                    'draft' => ['label' => __('common.draft'), 'color' => 'text-yellow-600'],
                ]),
            Column::make('created_at')
                ->label(__('common.created_at'))
                ->type(Column::TYPE_DATETIME)
                ->sortable(),
        ];
    }

    public function filters(): array
    {
        return [
            Filter::make('status')
                ->label(__('slider::slider.fields.status'))
                ->type(Filter::TYPE_SELECT)
                ->options([
                    ['value' => 'published', 'label' => __('common.published')],
                    ['value' => 'draft', 'label' => __('common.draft')],
                ]),
        ];
    }

    public function actions(): array
    {
        $editUrl = self::routeWithIdPlaceholder('slider.edit');
        $deleteUrl = self::routeWithIdPlaceholder('slider.destroy');

        return [
            Action::row('edit')
                ->label(__('common.edit'))
                ->icon('pencil')
                ->url($editUrl)
                ->method('get')
                ->permission('slider.edit'),

            Action::row('delete')
                ->label(__('common.delete'))
                ->icon('trash')
                ->url($deleteUrl)
                ->method('delete')
                ->variant('destructive')
                ->confirm(__('common.delete_warning'))
                ->permission('slider.delete'),

            Action::bulk('bulk_destroy')
                ->label(__('common.delete_selected'))
                ->icon('trash')
                ->url(route('slider.bulk_destroy', [], false))
                ->method('delete')
                ->variant('destructive')
                ->confirm(__('common.bulk_delete_warning'))
                ->permission('slider.delete'),

            Action::bulk('bulk_status_published')
                ->label(__('common.published'))
                ->icon('check')
                ->group(__('common.status'))
                ->url(route('slider.bulk_status', [], false))
                ->method('put')
                ->payload(['status' => 'published'])
                ->permission('slider.edit'),
        ];
    }

    protected function transformRows(array $rows): array
    {
        $columns = $this->getColumns();

        return array_map(function (object $row) use ($columns) {
            $identifier = data_get($row, 'uuid') ?: data_get($row, 'id');
            $out = [];
            foreach ($columns as $column) {
                $out[$column->getName()] = $column->resolveValue($row);
            }
            $out['id'] = $identifier;
            $out['uuid'] = data_get($row, 'uuid');
            $out['_id'] = data_get($row, 'id');
            $out['description'] = $row->description ?? null;

            return $out;
        }, $rows);
    }
}
```

---

## 7. Formulários do Plugin com `FormAbstract` & `SmartForm`

Os formulários de CRUD de plugins devem estender `Frnkln\Forms\FormAbstract`:

```php
<?php

namespace Plugins\Slider\Forms;

use Frnkln\Forms\Fields\Field;
use Frnkln\Forms\FormAbstract;
use Frnkln\Forms\Sections\Section;

class SliderForm extends FormAbstract
{
    public function sections(): array
    {
        return [
            Section::make('details')
                ->title(__('slider::slider.sections.details'))
                ->fields([
                    Field::make('name')
                        ->required()
                        ->maxLength(255)
                        ->span(12),

                    Field::make('key')
                        ->type(Field::TYPE_SLUG)
                        ->from('name')
                        ->rules(['required', 'string', 'max:255'])
                        ->span(12),

                    Field::make('description')
                        ->type(Field::TYPE_TEXTAREA)
                        ->span(12),
                ]),

            Section::make('publishing')
                ->sidebar()
                ->title(__('common.publishing'))
                ->fields([
                    Field::make('status')
                        ->type(Field::TYPE_SELECT)
                        ->required()
                        ->default('draft')
                        ->options([
                            ['value' => 'draft', 'label' => __('common.draft')],
                            ['value' => 'published', 'label' => __('common.published')],
                        ]),
                ]),
        ];
    }
}
```

---

## 8. Controllers e Rotas Administrativas Seguras

### 8.1 Rotas em `routes/web.php`
- Sempre use o middleware `['web', 'auth', 'verified']`.
- Prefixo com `config('frnkln.admin_dir', 'dashboard') . '/{plugin-id}'`.
- Nome das rotas: `{plugin-id}.{resource}.*`.
- Proteja ações destrutivas com `throttle:frnkln.destructive` e permissões do Spatie.

```php
<?php

use Illuminate\Support\Facades\Route;
use Plugins\Slider\Http\Controllers\SliderController;

Route::middleware(['web', 'auth', 'verified'])
    ->prefix(config('frnkln.admin_dir', 'dashboard').'/slider')
    ->name('slider.')
    ->group(function () {
        Route::delete('bulk-destroy', [SliderController::class, 'bulkDestroy'])
            ->middleware(['can:slider.delete', 'throttle:frnkln.destructive'])
            ->name('bulk_destroy');

        Route::put('bulk-status', [SliderController::class, 'bulkStatus'])
            ->middleware('can:slider.edit')
            ->name('bulk_status');

        Route::get('/', [SliderController::class, 'index'])
            ->middleware('can:slider.view')
            ->name('index');

        Route::get('create', [SliderController::class, 'create'])
            ->middleware('can:slider.create')
            ->name('create');

        Route::post('/', [SliderController::class, 'store'])
            ->middleware('can:slider.create')
            ->name('store');

        Route::get('{slider}/edit', [SliderController::class, 'edit'])
            ->middleware('can:slider.edit')
            ->name('edit');

        Route::put('{slider}', [SliderController::class, 'update'])
            ->middleware('can:slider.edit')
            ->name('update');

        Route::delete('{slider}', [SliderController::class, 'destroy'])
            ->middleware(['can:slider.delete', 'throttle:frnkln.destructive'])
            ->name('destroy');
    });
```

### 8.2 Controller do Plugin:
```php
<?php

namespace Plugins\Slider\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Plugins\Slider\Forms\SliderForm;
use Plugins\Slider\Models\Slider;
use Plugins\Slider\Tables\SlidersTable;

class SliderController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('slider.view');

        return view('slider::index', [
            'table' => new SlidersTable($request),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('slider.create');

        return view('slider::form', [
            'form' => new SliderForm(),
            'action' => route('slider.store'),
            'method' => 'POST',
            'model' => null,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('slider.create');

        $data = (new SliderForm())->validate($request);
        Slider::create($data);

        return redirect()
            ->route('slider.index')
            ->with('success', __('slider::slider.messages.created'));
    }

    public function edit(Slider $slider): View
    {
        Gate::authorize('slider.edit');

        return view('slider::form', [
            'form' => (new SliderForm())->fillFromModel($slider),
            'action' => route('slider.update', $slider),
            'method' => 'PUT',
            'model' => $slider,
        ]);
    }

    public function update(Request $request, Slider $slider): RedirectResponse
    {
        Gate::authorize('slider.edit');

        $data = (new SliderForm())->ignoreId($slider->id)->validate($request);
        $slider->update($data);

        return redirect()
            ->route('slider.index')
            ->with('success', __('slider::slider.messages.updated'));
    }

    public function destroy(Slider $slider): RedirectResponse
    {
        Gate::authorize('slider.delete');

        $slider->delete();

        return redirect()->back()->with('success', __('slider::slider.messages.deleted'));
    }

    public function bulkDestroy(Request $request): RedirectResponse
    {
        Gate::authorize('slider.delete');

        $validated = $request->validate([
            'ids' => 'required|array',
            'ids.*' => 'string',
        ]);

        Slider::byIdentifiers($validated['ids'])->delete();

        return redirect()->back()->with('success', __('slider::slider.messages.bulk_deleted'));
    }

    public function bulkStatus(Request $request): RedirectResponse
    {
        Gate::authorize('slider.edit');

        $validated = $request->validate([
            'ids' => 'required|array',
            'ids.*' => 'string',
            'status' => 'required|string|in:draft,published',
        ]);

        Slider::byIdentifiers($validated['ids'])->update([
            'status' => $validated['status'],
        ]);

        return redirect()->back()->with('success', __('slider::slider.messages.bulk_updated'));
    }
}
```

---

## 9. Páginas de Configurações de Plugins (Settings)

O Frnkln disponibiliza **dois formatos arquiteturais** para telas de configurações de plugins:

### FORMATO A: Configurações Declarativas Automáticas (`settings_schema.json`)
> [!TIP]
> **Recomendado para 90% dos plugins**: Zero boilerplate, geração automática de formulário com `SmartForm`, persistência automática na tabela `settings` (sob a chave `{pluginId}.{nome_campo}`), criptografia/máscara de senhas e auditoria no `AuditLog`.

Basta criar o arquivo `config/settings_schema.json`:
```json
{
    "title": "Slider",
    "description": "Configure a velocidade de transição e animações dos sliders.",
    "sections": [
        {
            "name": "general",
            "title": "Comportamento Geral",
            "description": "Opções de reprodução e controles dos sliders.",
            "fields": [
                {
                    "name": "autoplay",
                    "label": "Reprodução Automática (Autoplay)",
                    "type": "toggle",
                    "default": true,
                    "help": "Avança os slides automaticamente sem precisar de interação do usuário."
                },
                {
                    "name": "speed",
                    "label": "Intervalo de Transição (ms)",
                    "type": "number",
                    "default": 4000,
                    "span": 6,
                    "help": "Tempo em milissegundos que cada slide fica visível."
                },
                {
                    "name": "animation_effect",
                    "label": "Efeito de Transição",
                    "type": "select",
                    "default": "slide",
                    "span": 6,
                    "options": [
                        { "value": "slide", "label": "Deslizar (Slide)" },
                        { "value": "fade", "label": "Esmaecer (Fade)" },
                        { "value": "zoom", "label": "Zoom Suave" }
                    ]
                }
            ]
        }
    ]
}
```

---

### FORMATO B: Página de Configurações Customizada (Blade / Livewire)
Utilize quando o plugin exigir seleções complexas, uploaders ou tabs dinâmicas (ex.: `resources/plugins/blog/resources/views/settings.blade.php`).

#### Regras Mandatórias de Design (OBRIGATÓRIO):
1. **Estrutura de Layout**: Envolva sempre com `<x-layouts.system-settings>`.
2. **Formulário Padronizado**: Envolva as seções em `<form method="POST" action="{{ route('...') }}" class="space-y-6">` com `@csrf` e `@method('PUT')`.
3. **Agrupamento de Configurações em Cards**:
   - Use SEMPRE `<x-ui.card>` com `<x-card-head icon="..." title="..." description="..." />`.
   - O corpo do card DEVE ser envolvido em `<x-ui.card-content class="space-y-6">`.
4. **Linhas de Opções (Option Rows)**:
   - Configurações simples / toggles DEVEM ser envolvidas em:
     `class="flex items-center justify-between gap-4 p-3.5 rounded-xl border bg-card/60 transition-colors"`.
   - Seções detalhadas ou blocos de configuração DEVEM ser envolvidos em:
     `class="rounded-xl border border-border/80 p-4 space-y-4 bg-card/60"`.
5. **Labels e Ajuda**:
   - Título em `<label class="text-sm font-semibold cursor-pointer">`
   - Descrição em `<p class="text-xs text-muted-foreground">`
6. **Selects e Comboboxes em Largura Total (`w-full`)**:
   - Todo componente `<x-ui.select>`, `<x-ui.combobox>` ou dropdown de formulário DEVE ter `class="w-full"` para não encolher.
7. **Botão de Salvar**:
   - Usar `<x-ui.button type="submit">` com `<x-hugeicons-floppy-disk class="mr-2 h-4 w-4" />`.
8. **Notificações de Feedback**:
   - Use mensagens de flash de sessão (`session()->flash('success', ...)`) ou `window.$toast.success(...)` no Alpine; ambos são exibidos pelo `<x-ui.toast-group>`.

#### Exemplo Canônico de Página de Configurações do Plugin:
```blade
{{-- resources/plugins/{plugin-id}/resources/views/settings.blade.php --}}
@props([
    'settings' => [],
])

@php
    $autoplay = old('autoplay', $settings['autoplay'] ?? true);
    $speed = old('speed', $settings['speed'] ?? 4000);
@endphp

<x-layouts.system-settings>
    <div
        class="space-y-6"
        x-data="{
            autoplay: {{ $autoplay ? 'true' : 'false' }},
            speed: {{ (int) $speed }}
        }"
    >
        <x-heading
            variant="xsmall"
            :title="trans_fb('slider::slider.settings', 'Configurações de Slides')"
            :description="trans_fb('slider::slider.settings_desc', 'Personalize o comportamento e transições dos banners.')"
        />

        <form method="POST" action="{{ route('slider.settings.update') }}" class="space-y-6">
            @csrf
            @method('PUT')

            <x-ui.card>
                <x-card-head
                    icon="sliders-horizontal"
                    :title="trans_fb('slider::slider.general_settings', 'Configurações Gerais')"
                    :description="trans_fb('slider::slider.general_settings_desc', 'Controle de reprodução e intervalos.')"
                />
                <x-ui.card-content class="space-y-4">
                    {{-- Linha de Opção Padronizada --}}
                    <div class="flex items-center justify-between gap-4 p-3.5 rounded-xl border bg-card/60 transition-colors">
                        <div class="space-y-0.5">
                            <label for="autoplay" class="text-sm font-semibold cursor-pointer">
                                {{ trans_fb('slider::slider.autoplay', 'Reprodução Automática') }}
                            </label>
                            <p class="text-xs text-muted-foreground">
                                {{ trans_fb('slider::slider.autoplay_help', 'Avança os banners periodicamente.') }}
                            </p>
                        </div>
                        <x-ui.switch
                            id="autoplay"
                            name="autoplay"
                            :checked="$autoplay"
                            x-model="autoplay"
                        />
                    </div>

                    {{-- Campo Numérico em Bloco --}}
                    <div class="rounded-xl border border-border/80 p-4 space-y-2 bg-card/60">
                        <label for="speed" class="text-sm font-semibold">
                            {{ trans_fb('slider::slider.speed', 'Velocidade da Transição (ms)') }}
                        </label>
                        <x-ui.input
                            id="speed"
                            name="speed"
                            type="number"
                            :value="$speed"
                            class="w-full"
                        />
                        @error('speed')
                            <p class="text-xs text-destructive mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                </x-ui.card-content>
            </x-ui.card>

            <div class="flex justify-start">
                <x-ui.button type="submit">
                    <x-hugeicons-floppy-disk class="mr-2 h-4 w-4" />
                    <span>{{ __('common.save') }}</span>
                </x-ui.button>
            </div>
        </form>
    </div>
</x-layouts.system-settings>
```

---

### 9.1 Padrão Oficial de Cards no Plugin (Dashboard, Widgets e Páginas)

O ecossistema Frnkln adota uma padronização visual única para componentes do tipo **Card** em toda a aplicação (dashboard, widgets de estatísticas, extensões e telas de detalhes):

1. **Imports Canônicos**:
   - `Card`, `CardContent`, `CardDescription`, `CardHeader`, `CardTitle` de `@/components/ui/card`.
   - `CardHead` de `@/components/card-head`.
2. **Estrutura Obrigatória de Card com Cabeçalho**:
   - NUNCA crie cabeçalhos de cartão manuais com `div`s ad-hoc.
   - SEMPRE use `<Card>` envolvendo `<CardHead icon={IconComponent} title={...} description={...} action={...} />` e `<CardContent>`.
3. **Containers de Linhas e Itens Internos**:
   - Para listas de opções, switches ou itens resumidos:
     `className="flex items-center justify-between gap-4 p-3.5 rounded-xl border bg-card/60 transition-colors"`
   - Para grupos de campos ou blocos destacados:
     `className="rounded-xl border border-border/80 p-4 space-y-4 bg-card/60"`
4. **Widgets de Dashboard**:
   - Widgets de métricas e gráficos devem usar `<x-ui.card>`, garantindo coerência visual absoluta com o painel central.

---

### 9.2 Padrões Transversais de Componentes de UI nos Plugins:
- **Alert Component (`@/components/ui/alert`)**:
  - **NUNCA** crie caixas de aviso manuais com `<div className="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 ...">` ou equivalentes ad-hoc.
  - **SEMPRE** use `<Alert>`, `<AlertTitle>` e `<AlertDescription>` de `@/components/ui/alert`.
  - **SEMPRE** use variantes semânticas: `variant="default" | "info" | "warning" | "success" | "error" | "destructive" | "danger" | "muted"`.
  - **Ícone Filho Direto**: O `<Icon icon={...} />` **DEVE ser filho direto** do `<Alert>`, pois o grid CSS interno do Alert se encarrega de dimensionar para `size-4`, aplicar espaçamento e posicionar o `<AlertTitle>` e `<AlertDescription>` na coluna 2 (`col-start-2`).
- **Botões com Ícone (`mr-2`)**:
  - Todo botão que contenha um `<Icon />` leading acompanhado de texto DEVE conter `mr-2` nas classes do ícone (`<Icon icon={...} className="h-4 w-4 mr-2" />`).
  - Botões que são exclusivamente ícones (`size="icon"` ou sem texto) **NÃO** devem ter `mr-2` para não descentralizar o ícone.
- **Selects em Largura Total**:
  - Todo `<Select>`, `<SelectTrigger>` e dropdown Radix DEVE possuir classe `w-full` para harmonizar com os demais campos.
- **Inputs com Ícone**:
  - Envolver em container `relative`, ícone absoluto (`className="absolute left-3 top-1/2 -translate-y-1/2 size-4 text-muted-foreground pointer-events-none"`), input com `pl-9 h-9.5 text-sm` e `<InputError message={errors.field} />` abaixo.
- **Modais de Confirmação (Sem `alert()` nativo)**:
  - **NUNCA** use `window.alert()`, `confirm()` ou `prompt()`. Use sempre `AlertDialog` de `@/components/ui/alert-dialog` ou `Dialog` de `@/components/ui/dialog`.

---

## 10. Configuração de Menu na Barra Lateral (`config/menu.php`)

O item de menu lateral do plugin é registrado em `config/menu.php`. Suporta submenus (`children`), ícones Tabler, permissões e ordenação:

```php
<?php

return [
    'id' => 'slider',
    'name' => 'Sliders',
    'icon' => 'IconSlideshow',
    'href' => '/'.config('frnkln.admin_dir', 'dashboard').'/slider',
    'permission' => 'slider.view',
    'order' => 45,
    'children' => [
        [
            'id' => 'slider-list',
            'name' => 'Todos os Sliders',
            'href' => '/'.config('frnkln.admin_dir', 'dashboard').'/slider',
            'permission' => 'slider.view',
        ],
        [
            'id' => 'slider-create',
            'name' => 'Criar Slider',
            'href' => '/'.config('frnkln.admin_dir', 'dashboard').'/slider/create',
            'permission' => 'slider.create',
        ],
    ],
];
```

---

## 11. Injeção de UI, Hooks Blade e Componentes Livewire

Plugins injetam conteúdo visual no Core utilizando o sistema de **Hooks do Blade** (`Hook::addAction`, `Hook::addFilter`, diretiva `@hook('slot-name')`) e componentes Livewire registrados:

### 11.1 Blade Hooks (`Frnkln\Plugins\Facades\Hook`):
```php
use Frnkln\Plugins\Facades\Hook;

// No ServiceProvider do Plugin:
public function boot(): void
{
    // Injeta um botão de ação rápida antes do conteúdo da página
    Hook::addAction('content.before', function () {
        echo view('slider::components.quick-action-banner')->render();
    });

    // Filtra itens de menus da plataforma para injetar recursos do plugin
    Hook::addFilter('menus.available_items', function (array $items) {
        $items['sliders'] = Slider::select('id', 'name as title')->get()->toArray();
        return $items;
    });
}
```

### 11.2 Componentes Livewire no Plugin:
```php
use Livewire\Livewire;
use Plugins\Slider\Http\Livewire\SlideReorder;

public function boot(): void
{
    Livewire::component('slider::slide-reorder', SlideReorder::class);
}
```
Nas views Blade do plugin ou do tema:
```blade
<livewire:slider::slide-reorder :slider-id="$slider->id" />
```

---

## 12. Integração com o Sistema Centralizado de Notificações

Plugins nunca devem criar tabelas isoladas de notificação. Utilize o `NotificationService` do sistema:

```php
use App\Services\NotificationService;
use App\Support\Notifications\NotificationData;

app(NotificationService::class)->send(
    new NotificationData(
        userId: $user->id,
        title: __('slider::notifications.slider_created.title'),
        message: __('slider::notifications.slider_created.message', ['name' => $slider->name]),
        level: 'success', // 'info' | 'success' | 'warning' | 'danger'
        actionUrl: route('slider.edit', $slider),
        plugin: 'slider',
        icon: 'IconSlideshow'
    )
);
```

As chaves de tradução devem ser registradas em `resources/plugins/{plugin}/resources/lang/pt_BR/notifications.php` e `en/notifications.php`.

---

## 13. Templates de E-mail Declarativos (`config/email_templates.php`)

Plugins que enviam notificações por e-mail devem registrar seus templates em `config/email_templates.php`. Eles aparecerão automaticamente na tela de gestão de e-mails do CMS:

```php
<?php

return [
    'slider-campaign-report' => [
        'name' => 'Relatório de Campanha de Sliders',
        'slug' => 'slider-campaign-report',
        'description' => 'Disparado com estatísticas de visualização dos banners.',
        'category' => 'Marketing',
        'default_content' => '<h2>Resumo de Banners</h2><p>Olá {{ name }}, seus banners tiveram {{ total_clicks }} cliques.</p>',
        'variables' => [
            ['key' => '{{ name }}', 'label' => 'Nome do Usuário', 'description' => 'Nome do destinatário'],
            ['key' => '{{ total_clicks }}', 'label' => 'Total de Cliques', 'description' => 'Número consolidado de cliques'],
        ],
        'sample_data' => [
            'name' => 'Equipe de Marketing',
            'total_clicks' => '1.240',
        ],
    ],
];
```

---

## 14. Checklist de Qualidade para Novos Plugins

Antes de finalizar qualquer plugin, valide:
- [ ] **Validação do Manifesto**: Execute `php artisan frnkln:plugin:validate {plugin-id}` e assegure status `PASS`.
- [ ] **Banco de Dados Padronizado**: Tabelas nomeadas `{plugin_id}_{plural_snake}`, contendo `id`, `uuid` único, `timestamps` e `softDeletes`.
- [ ] **Model Padronizado**: Model usa `HasUuid`, `Auditable`, `SoftDeletes` e `HasFactory`.
- [ ] **TableAbstract & SmartTable**: Tabela estende `TableAbstract`, usa `self::routeWithIdPlaceholder` para row actions, `HasEditLock`, e `transformRows` com `uuid`, `id` e `_id`.
- [ ] **FormAbstract & SmartForm**: Formulário estende `FormAbstract` e conecta com Blueprints.
- [ ] **Rotas Destrutivas Seguras**: Rotas de `destroy` e `bulk-destroy` protegidas com `throttle:frnkln.destructive` e permissões Spatie.
- [ ] **Permissões Limpas**: O método `uninstall()` do `{Plugin}Plugin.php` remove todas as permissões registradas do Spatie.
- [ ] **Migrações Reversíveis**: Todas as migrations têm método `down()` implementado.
- [ ] **Internacionalização**: Todos os textos visíveis usam `pt_BR` e `en`.
- [ ] **Imports JS**: Imports relativos com extensão `.js` e só especificadores mapeados em `FrontendAssetService::VENDOR_MODULES` (coberto por `tests/Feature/FrontendAssetsTest.php`).
