<?php

namespace Frnkln\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

/**
 * Scaffolds a complete CRUD resource inside a plugin, wired up to
 * TableAbstract (Phase 2.1) and FormAbstract (Phase 2.2). Produces a
 * working baseline that a developer refines — not a one-shot generator.
 *
 * Generated files:
 *   - src/Models/{Name}.php
 *   - database/migrations/xxx_create_{plugin}_{plural}_table.php
 *   - src/Tables/{Name}sTable.php
 *   - src/Forms/{Name}Form.php
 *   - src/Http/Controllers/{Name}Controller.php
 *   - resources/views/{pluralKebab}/index.blade.php
 *   - resources/views/{pluralKebab}/form.blade.php
 *
 * Also appends routes to routes/web.php and permissions to
 * config/permissions.php (creating the latter if missing).
 */
class MakeCrudCommand extends Command
{
    protected $signature = 'frnkln:make:crud
                            {name : Resource name in singular StudlyCase (e.g. Product)}
                            {--plugin= : Plugin id to generate into (required)}';

    protected $aliases = ['make:crud', 'plugin:make:crud', 'cms:plugin:make:crud'];

    protected $description = 'Scaffold a CRUD resource inside a plugin using TableAbstract + FormAbstract';

    protected array $names = [];

    public function handle(): int
    {
        $pluginId = (string) $this->option('plugin');
        if ($pluginId === '') {
            $this->error('The --plugin option is required. Example: --plugin=blog');

            return 1;
        }

        $pluginPath = resource_path('plugins/'.$pluginId);
        if (! File::isDirectory($pluginPath)) {
            $this->error("Plugin [{$pluginId}] not found at {$pluginPath}");

            return 1;
        }

        $this->names = $this->deriveNames((string) $this->argument('name'), $pluginId);

        $this->writeModel($pluginPath);
        $this->writeMigration($pluginPath);
        $this->writeTable($pluginPath);
        $this->writeForm($pluginPath);
        $this->writeController($pluginPath);
        $this->writeBladeIndex($pluginPath);
        $this->writeBladeForm($pluginPath);
        $this->appendRoutes($pluginPath);
        $this->mergePermissions($pluginPath);

        $this->newLine();
        $this->info("CRUD for [{$this->names['studly']}] scaffolded in plugin [{$pluginId}].");
        $this->line('Next steps:');
        $this->line('  1. Review the generated migration and adjust columns.');
        $this->line('  2. Run: php artisan migrate');
        $this->line('  3. Run: php artisan frnkln:plugin:sync-permissions '.$pluginId);

        return 0;
    }

    /**
     * @return array{studly:string,camel:string,snake:string,kebab:string,plural:string,pluralKebab:string,pluralSnake:string,pluralStudly:string,pluginStudly:string,pluginId:string,tableName:string}
     */
    protected function deriveNames(string $name, string $pluginId): array
    {
        $studly = Str::studly($name);
        $pluralStudly = Str::pluralStudly($studly);

        return [
            'studly' => $studly,
            'camel' => Str::camel($studly),
            'snake' => Str::snake($studly),
            'kebab' => Str::kebab($studly),
            'plural' => Str::plural($studly),
            'pluralKebab' => Str::kebab($pluralStudly),
            'pluralSnake' => Str::snake($pluralStudly),
            'pluralStudly' => $pluralStudly,
            'pluginStudly' => Str::studly($pluginId),
            'pluginId' => $pluginId,
            'tableName' => $pluginId.'_'.Str::snake($pluralStudly),
        ];
    }

    protected function writeModel(string $pluginPath): void
    {
        $n = $this->names;
        $path = "{$pluginPath}/src/Models/{$n['studly']}.php";
        $this->ensureDir(dirname($path));

        $stub = <<<PHP
<?php

namespace Plugins\\{$n['pluginStudly']}\\Models;

use App\\Support\\Traits\\Auditable;
use App\\Support\\Traits\\HasUuid;
use Illuminate\\Database\\Eloquent\\Factories\\HasFactory;
use Illuminate\\Database\\Eloquent\\Model;
use Illuminate\\Database\\Eloquent\\SoftDeletes;

class {$n['studly']} extends Model
{
    use Auditable, HasFactory, HasUuid, SoftDeletes;

    protected \$table = '{$n['tableName']}';

    protected \$fillable = [
        'name',
        'slug',
        'description',
        'status',
    ];
}
PHP;

        $this->writeFile($path, $stub);
    }

    protected function writeMigration(string $pluginPath): void
    {
        $n = $this->names;
        $timestamp = date('Y_m_d_His');
        $path = "{$pluginPath}/database/migrations/{$timestamp}_create_{$n['tableName']}_table.php";
        $this->ensureDir(dirname($path));

        $stub = <<<PHP
<?php

use Illuminate\\Database\\Migrations\\Migration;
use Illuminate\\Database\\Schema\\Blueprint;
use Illuminate\\Support\\Facades\\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('{$n['tableName']}', function (Blueprint \$table) {
            \$table->id();
            \$table->uuid('uuid')->nullable()->unique();
            \$table->string('name');
            \$table->string('slug')->unique();
            \$table->text('description')->nullable();
            \$table->string('status', 20)->default('draft')->index();
            \$table->timestamps();
            \$table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('{$n['tableName']}');
    }
};
PHP;

        $this->writeFile($path, $stub);
    }

    protected function writeTable(string $pluginPath): void
    {
        $n = $this->names;
        $path = "{$pluginPath}/src/Tables/{$n['pluralStudly']}Table.php";
        $this->ensureDir(dirname($path));

        $stub = <<<PHP
<?php

namespace Plugins\\{$n['pluginStudly']}\\Tables;

use Frnkln\\Tables\\Actions\\Action;
use Frnkln\\Tables\\Columns\\Column;
use Frnkln\\Tables\\Filters\\Filter;
use Frnkln\\Tables\\TableAbstract;
use Illuminate\\Database\\Eloquent\\Builder;
use Plugins\\{$n['pluginStudly']}\\Models\\{$n['studly']};

class {$n['pluralStudly']}Table extends TableAbstract
{
    protected string \$defaultSort = '-created_at';
    protected int \$perPage = 15;

    public function query(): Builder
    {
        return {$n['studly']}::query();
    }

    public function columns(): array
    {
        return [
            Column::make('id')->label('ID')->sortable()->width('80px'),
            Column::make('name')->label('Name')->searchable()->sortable(),
            Column::make('status')
                ->type(Column::TYPE_STATUS)
                ->sortable()
                ->options([
                    'draft' => ['label' => 'Draft', 'color' => 'bg-yellow-100 text-yellow-800'],
                    'published' => ['label' => 'Published', 'color' => 'bg-green-100 text-green-800'],
                    'archived' => ['label' => 'Archived', 'color' => 'bg-gray-100 text-gray-800'],
                ]),
            Column::make('created_at')->label('Created')->type(Column::TYPE_DATETIME)->sortable(),
        ];
    }

    public function filters(): array
    {
        return [
            Filter::make('status')
                ->type(Filter::TYPE_MULTI_SELECT)
                ->options([
                    ['value' => 'draft', 'label' => 'Draft'],
                    ['value' => 'published', 'label' => 'Published'],
                    ['value' => 'archived', 'label' => 'Archived'],
                ]),
        ];
    }

    public function actions(): array
    {
        return [
            Action::row('edit')
                ->label('Edit')
                ->url(self::routeWithIdPlaceholder('{$n['pluginId']}.{$n['pluralSnake']}.edit'))
                ->permission('{$n['pluginId']}.{$n['pluralSnake']}.edit'),

            Action::row('delete')
                ->label('Delete')
                ->url(self::routeWithIdPlaceholder('{$n['pluginId']}.{$n['pluralSnake']}.destroy'))
                ->method('delete')
                ->variant('destructive')
                ->confirm('Are you sure you want to delete this {$n['camel']}?')
                ->permission('{$n['pluginId']}.{$n['pluralSnake']}.delete'),

            Action::bulk('delete')
                ->label('Delete selected')
                ->icon('trash')
                ->url(route('{$n['pluginId']}.{$n['pluralSnake']}.bulk_destroy'))
                ->method('delete')
                ->variant('destructive')
                ->confirm('Delete the selected {$n['pluralSnake']}?')
                ->permission('{$n['pluginId']}.{$n['pluralSnake']}.delete'),
        ];
    }
}
PHP;

        $this->writeFile($path, $stub);
    }

    protected function writeForm(string $pluginPath): void
    {
        $n = $this->names;
        $path = "{$pluginPath}/src/Forms/{$n['studly']}Form.php";
        $this->ensureDir(dirname($path));

        $stub = <<<PHP
<?php

namespace Plugins\\{$n['pluginStudly']}\\Forms;

use Frnkln\\Forms\\Fields\\Field;
use Frnkln\\Forms\\FormAbstract;
use Frnkln\\Forms\\Sections\\Section;

class {$n['studly']}Form extends FormAbstract
{
    public function sections(): array
    {
        return [
            Section::make('content')
                ->title('{$n['studly']} details')
                ->fields([
                    Field::make('name')
                        ->required()
                        ->maxLength(255)
                        ->span(12),

                    Field::make('slug')
                        ->type(Field::TYPE_SLUG)
                        ->from('name')
                        ->rules(['required', 'string', 'max:255'])
                        ->span(12),

                    Field::make('description')
                        ->type(Field::TYPE_TEXTAREA)
                        ->span(12),
                ]),

            Section::make('publish')
                ->sidebar()
                ->title('Publish')
                ->fields([
                    Field::make('status')
                        ->type(Field::TYPE_SELECT)
                        ->required()
                        ->default('draft')
                        ->options([
                            ['value' => 'draft', 'label' => 'Draft'],
                            ['value' => 'published', 'label' => 'Published'],
                            ['value' => 'archived', 'label' => 'Archived'],
                        ]),
                ]),
        ];
    }
}
PHP;

        $this->writeFile($path, $stub);
    }

    protected function writeController(string $pluginPath): void
    {
        $n = $this->names;
        $path = "{$pluginPath}/src/Http/Controllers/{$n['studly']}Controller.php";
        $this->ensureDir(dirname($path));

        $stub = <<<PHP
<?php

namespace Plugins\\{$n['pluginStudly']}\\Http\\Controllers;

use App\\Http\\Controllers\\Controller;
use Frnkln\\Plugins\\Facades\\Hook;
use Illuminate\\Contracts\\View\\View;
use Illuminate\\Http\\RedirectResponse;
use Illuminate\\Http\\Request;
use Illuminate\\Support\\Facades\\Gate;
use Plugins\\{$n['pluginStudly']}\\Forms\\{$n['studly']}Form;
use Plugins\\{$n['pluginStudly']}\\Models\\{$n['studly']};
use Plugins\\{$n['pluginStudly']}\\Tables\\{$n['pluralStudly']}Table;

class {$n['studly']}Controller extends Controller
{
    public function index(Request \$request): View
    {
        Gate::authorize('{$n['pluginId']}.{$n['pluralSnake']}.view');

        return view('{$n['pluginId']}::{$n['pluralKebab']}.index', [
            'table' => (new {$n['pluralStudly']}Table(\$request))->toArray(),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('{$n['pluginId']}.{$n['pluralSnake']}.create');

        return view('{$n['pluginId']}::{$n['pluralKebab']}.form', [
            'form' => (new {$n['studly']}Form())->toArray(),
            'action' => [
                'url' => route('{$n['pluginId']}.{$n['pluralSnake']}.store'),
                'method' => 'post',
            ],
        ]);
    }

    public function store(Request \$request): RedirectResponse
    {
        Gate::authorize('{$n['pluginId']}.{$n['pluralSnake']}.create');

        \$data = (new {$n['studly']}Form())->validate(\$request);
        \${$n['camel']} = {$n['studly']}::create(\$data);

        Hook::action('entity.form.saved', \${$n['camel']}, \$request);

        return redirect()
            ->route('{$n['pluginId']}.{$n['pluralSnake']}.index')
            ->with('success', '{$n['studly']} created.');
    }

    public function edit({$n['studly']} \${$n['camel']}): View
    {
        Gate::authorize('{$n['pluginId']}.{$n['pluralSnake']}.edit');

        return view('{$n['pluginId']}::{$n['pluralKebab']}.form', [
            'form' => (new {$n['studly']}Form())->fillFromModel(\${$n['camel']})->toArray(),
            'action' => [
                'url' => route('{$n['pluginId']}.{$n['pluralSnake']}.update', \${$n['camel']}),
                'method' => 'put',
            ],
            'model' => \${$n['camel']},
        ]);
    }

    public function update(Request \$request, {$n['studly']} \${$n['camel']}): RedirectResponse
    {
        Gate::authorize('{$n['pluginId']}.{$n['pluralSnake']}.edit');

        \$data = (new {$n['studly']}Form())->validate(\$request);
        \${$n['camel']}->update(\$data);

        Hook::action('entity.form.saved', \${$n['camel']}, \$request);

        return redirect()
            ->route('{$n['pluginId']}.{$n['pluralSnake']}.index')
            ->with('success', '{$n['studly']} updated.');
    }

    public function destroy({$n['studly']} \${$n['camel']}): RedirectResponse
    {
        Gate::authorize('{$n['pluginId']}.{$n['pluralSnake']}.delete');

        \${$n['camel']}->delete();

        return redirect()->back()->with('success', '{$n['studly']} deleted.');
    }

    public function bulkDestroy(Request \$request): RedirectResponse
    {
        Gate::authorize('{$n['pluginId']}.{$n['pluralSnake']}.delete');

        \$validated = \$request->validate([
            'ids' => 'required|array',
            'ids.*' => 'required',
        ]);

        {$n['studly']}::byIdentifiers(\$validated['ids'])->get()->each->delete();

        return redirect()->back()->with('success', '{$n['pluralStudly']} deleted.');
    }
}
PHP;

        $this->writeFile($path, $stub);
    }

    protected function writeBladeIndex(string $pluginPath): void
    {
        $n = $this->names;
        $path = "{$pluginPath}/resources/views/{$n['pluralKebab']}/index.blade.php";
        $this->ensureDir(dirname($path));

        $stub = <<<BLADE
@props([
    'table',
])

@php
    \$canCreate = auth()->user()?->can('{$n['pluginId']}.{$n['pluralSnake']}.create') ?? true;
@endphp

<x-layouts.app
    :breadcrumbs="[
        ['title' => '{$n['pluginStudly']}', 'href' => '#'],
        ['title' => '{$n['pluralStudly']}', 'href' => route('{$n['pluginId']}.{$n['pluralSnake']}.index')],
    ]"
>
    <div class="container py-6 px-4 mx-auto">
        <div class="flex items-center justify-between mb-6">
            <x-heading
                variant="small"
                title="{$n['pluralStudly']}"
                description="Manage {$n['pluralSnake']}"
                no-margin
            />

            @if(\$canCreate)
                <x-ui.button as-child>
                    <a href="{{ route('{$n['pluginId']}.{$n['pluralSnake']}.create') }}">
                        <x-ui.icon name="plus" class="mr-2 h-4 w-4" />
                        <span>New {$n['studly']}</span>
                    </a>
                </x-ui.button>
            @endif
        </div>

        <x-smart-table
            :table="\$table"
            wrap-in-card
        />
    </div>
</x-layouts.app>
BLADE;

        $this->writeFile($path, $stub);
    }

    protected function writeBladeForm(string $pluginPath): void
    {
        $n = $this->names;
        $path = "{$pluginPath}/resources/views/{$n['pluralKebab']}/form.blade.php";
        $this->ensureDir(dirname($path));

        $stub = <<<BLADE
@props([
    'form',
    'action' => [],
    'model' => null,
])

@php
    \$isEdit = !empty(\$model);
    \$title = \$isEdit ? 'Edit {$n['studly']}' : 'New {$n['studly']}';
@endphp

<x-layouts.app
    :breadcrumbs="[
        ['title' => '{$n['pluginStudly']}', 'href' => '#'],
        ['title' => '{$n['pluralStudly']}', 'href' => route('{$n['pluginId']}.{$n['pluralSnake']}.index')],
        ['title' => \$title, 'href' => '#'],
    ]"
>
    <div class="container py-6 px-4 mx-auto">
        <x-page-header
            :title="\$title"
            :back-href="route('{$n['pluginId']}.{$n['pluralSnake']}.index')"
        />

        <form method="POST" action="{{ \$action['url'] ?? '#' }}" class="space-y-6">
            @csrf
            @if((\$action['method'] ?? 'post') !== 'post')
                @method(\$action['method'])
            @endif

            <x-smart-form
                :payload="\$form"
            />
        </form>
    </div>
</x-layouts.app>
BLADE;

        $this->writeFile($path, $stub);
    }

    protected function appendRoutes(string $pluginPath): void
    {
        $n = $this->names;
        $file = $pluginPath.'/routes/web.php';
        if (! File::exists($file)) {
            File::put($file, "<?php\n\nuse Illuminate\\Support\\Facades\\Route;\n");
        }

        $controller = "Plugins\\{$n['pluginStudly']}\\Http\\Controllers\\{$n['studly']}Controller";
        $routeName = "{$n['pluginId']}.{$n['pluralSnake']}";
        $prefix = "dashboard/{$n['pluginId']}";
        $seg = $n['pluralKebab'];
        $param = $n['camel'];
        $permBase = "{$n['pluginId']}.{$n['pluralSnake']}";

        $block = <<<PHP


// ---- {$n['pluralStudly']} (scaffolded by frnkln:make:crud) ----
Route::middleware(['web', 'auth', 'verified'])->prefix(\Frnkln\Support\Helpers::adminPrefix() . '/{$n['pluginId']}')->name('{$n['pluginId']}.')->group(function () {
    Route::delete('{$seg}/bulk-destroy', [\\{$controller}::class, 'bulkDestroy'])->middleware(['can:{$permBase}.delete', 'throttle:frnkln.destructive'])->name('{$n['pluralSnake']}.bulk_destroy');

    Route::get('{$seg}', [\\{$controller}::class, 'index'])->middleware('can:{$permBase}.view')->name('{$n['pluralSnake']}.index');
    Route::get('{$seg}/create', [\\{$controller}::class, 'create'])->middleware('can:{$permBase}.create')->name('{$n['pluralSnake']}.create');
    Route::post('{$seg}', [\\{$controller}::class, 'store'])->middleware('can:{$permBase}.create')->name('{$n['pluralSnake']}.store');
    Route::get('{$seg}/{{$param}}/edit', [\\{$controller}::class, 'edit'])->middleware('can:{$permBase}.edit')->name('{$n['pluralSnake']}.edit');
    Route::put('{$seg}/{{$param}}', [\\{$controller}::class, 'update'])->middleware('can:{$permBase}.edit')->name('{$n['pluralSnake']}.update');
    Route::delete('{$seg}/{{$param}}', [\\{$controller}::class, 'destroy'])->middleware(['can:{$permBase}.delete', 'throttle:frnkln.destructive'])->name('{$n['pluralSnake']}.destroy');
});
PHP;

        File::append($file, $block);
        $this->line("  appended: {$file}");
    }

    protected function mergePermissions(string $pluginPath): void
    {
        $n = $this->names;
        $file = $pluginPath.'/config/permissions.php';
        $this->ensureDir(dirname($file));

        $existing = [];
        if (File::exists($file)) {
            $loaded = require $file;
            if (is_array($loaded)) {
                $existing = $loaded;
            }
        }

        $new = [
            "{$n['pluralSnake']}.view",
            "{$n['pluralSnake']}.create",
            "{$n['pluralSnake']}.edit",
            "{$n['pluralSnake']}.delete",
        ];

        $merged = array_values(array_unique(array_merge($existing, $new)));
        $body = "<?php\n\nreturn ".var_export($merged, true).";\n";
        File::put($file, $body);

        $this->line("  merged permissions: {$file}");
    }

    protected function ensureDir(string $path): void
    {
        if (! File::isDirectory($path)) {
            File::makeDirectory($path, 0755, true);
        }
    }

    protected function writeFile(string $path, string $contents): void
    {
        if (File::exists($path)) {
            $this->warn("  skipped (exists): {$path}");

            return;
        }

        File::put($path, $contents);
        $this->line("  created: {$path}");
    }
}
