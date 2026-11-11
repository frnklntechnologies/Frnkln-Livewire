---
name: frnkln-feature-development
description: 'Guidelines and architecture for developing new features or modifying existing ones in the Frnkln platform (Laravel 13, Blade, Alpine.js, Livewire 4 navigation, Tailwind CSS v4). Covers end-to-end flows, database schema standards (UUID, Auditable, SoftDeletes), TableAbstract & SmartTable, FormAbstract & SmartForm, strict security rules, layout and UI standards, concurrency locks, audit logging, and bilingual localization.'
license: MIT
metadata:
  author: frnkln
---

# Frnkln Feature Development

This skill governs how new features must be designed, implemented, and modified across the entire Frnkln platform (both Core and Plugins). Always adhere to these standards when creating or updating migrations, models, tables, forms, controllers, policies, routes, Blade views, or Livewire components.

---

## 1. End-to-End Architectural Flow

Every feature in Frnkln follows a decoupled, schema-driven architecture:

```
Database Migration (id + uuid + status + timestamps + softDeletes)
       │
       ▼
Eloquent Model (HasUuid + Auditable + SoftDeletes + casts) & Factory
       │
       ▼
Spatie Permissions & Authorization Policy
       │
       ├─────────────────────────────────┐
       ▼                                 ▼
TableAbstract (SmartTable payload)   FormAbstract (SmartForm payload)
       │                                 │
       └────────────────┬────────────────┘
                        ▼
Controller or Livewire Component (Gate::authorize + throttle:frnkln.destructive)
                        │
                        ▼
Blade View (<x-layouts.app> + container py-6 px-4 mx-auto + <x-smart-table> / <x-smart-form>)
                        │
                        ▼
Named Routes (route('...')) & Alpine.js Interactivity
```

---

## 2. Database Schema, Migrations & Eloquent Model Standards

All database tables and Eloquent models MUST conform to the unified platform standards.

### 2.1 Migration Standards

Every CRUD table migration must declare:
1. **Primary Key**: `$table->id();` (Standard auto-incrementing bigint for high-performance internal joins).
2. **UUID Column**: `$table->uuid('uuid')->nullable()->unique();` (Exposed to the frontend, URLs, and external APIs to avoid sequential ID enumeration).
3. **Status Column**: `$table->string('status', 20)->default('draft')->index();` (Where applicable, indexed for quick state filtering).
4. **Timestamps**: `$table->timestamps();`
5. **Soft Deletes**: `$table->softDeletes();` (Mandatory for user-generated or recoverable entities).
6. **Foreign Keys**: Always use `$table->foreignId('user_id')->constrained('users')->cascadeOnDelete();` or `nullOnDelete();`.
7. **Slugs**: When resources are addressable by slug, use `$table->string('slug')->unique();`.
8. **Compound Indexes**: Add compound indexes for frequent multi-column queries, such as `['status', 'created_at']` or `['status', 'published_at']`.

#### Migration Template:
```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('entity_items', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->nullable()->unique();
            $table->foreignId('author_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('title');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->string('status', 20)->default('draft')->index();
            $table->json('metadata')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('entity_items');
    }
};
```

### 2.2 Eloquent Model Standards

Every Eloquent model must implement:
1. **`HasUuid` trait**: Automatically generates and scopes by UUID (`App\Models\Traits\HasUuid` or `Frnkln\Support\Traits\HasUuid`).
2. **`Auditable` trait**: Automatically logs changes to the platform's audit trail (`App\Models\Traits\Auditable`).
3. **`SoftDeletes` trait**: Supports safe trash and recovery (`Illuminate\Database\Eloquent\SoftDeletes`).
4. **`HasFactory` trait**: Enables automated testing and seeding (`Illuminate\Database\Eloquent\Factories\HasFactory`).
5. **Typed `$casts`**: Explicit casting for datetimes, booleans, arrays, enums, and JSON.
6. **Strict `$fillable`**: Protect attributes from mass-assignment vulnerabilities.

#### Model Template:
```php
<?php

namespace App\Models;

use App\Models\Traits\Auditable;
use App\Models\Traits\HasUuid;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class EntityItem extends Model
{
    use Auditable, HasFactory, HasUuid, SoftDeletes;

    protected $fillable = [
        'uuid',
        'author_id',
        'title',
        'slug',
        'description',
        'status',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'metadata' => 'array',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
            'deleted_at' => 'datetime',
        ];
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function scopePublished($query)
    {
        return $query->where('status', 'published');
    }
}
```

---

## 3. Schema-Driven Tables Architecture (`TableAbstract` & `<x-smart-table>`)

Frnkln provides a centralized, schema-driven table system located in `Frnkln\Tables\TableAbstract`. Concrete tables define columns, filters, and actions in PHP, which serialize into a typed schema consumed by the Blade `<x-smart-table>` component.

### 3.1 Rules for `TableAbstract` Subclasses
1. **Extend `TableAbstract`**: Reside in `App\Tables\` (core) or `Plugins\{Plugin}\Tables\` (plugins).
2. **Concurrency Control**: Use `HasEditLock` trait and define `protected string $lockResourceType = 'resource.name';`.
3. **Sorting & Pagination**: Define `protected string $defaultSort = '-created_at';` and `protected int $perPage = 15;`.
4. **Prevent N+1 Queries**: Always eager-load relations in `query()` with `with(['relation'])` or `withCount(['items'])`.
5. **Row Action URLs with Placeholder**: ALWAYS use `self::routeWithIdPlaceholder('route.name')` when configuring row actions. This safely produces a route template containing `{id}` that the table replaces per-row.
6. **Row Transformation**: Override `transformRows(array $rows)` to ensure `$out['id'] = $identifier; $out['uuid'] = data_get($row, 'uuid'); $out['_id'] = data_get($row, 'id');`.

### 3.2 Concrete Table Example:
```php
<?php

namespace App\Tables;

use App\Models\EntityItem;
use Frnkln\Tables\Actions\Action;
use Frnkln\Tables\Columns\Column;
use Frnkln\Tables\Filters\Filter;
use Frnkln\Tables\TableAbstract;
use Frnkln\Tables\Traits\HasEditLock;
use Illuminate\Database\Eloquent\Builder;

class EntityItemsTable extends TableAbstract
{
    use HasEditLock;

    protected string $lockResourceType = 'entity_items';
    protected string $defaultSort = '-created_at';
    protected int $perPage = 15;

    public function query(): Builder
    {
        return EntityItem::query()->with('author');
    }

    public function columns(): array
    {
        return [
            Column::make('title')
                ->label(__('entity.fields.title'))
                ->searchable()
                ->sortable(),

            Column::make('author.name')
                ->label(__('entity.fields.author'))
                ->sortable(),

            Column::status('status')
                ->label(__('common.status'))
                ->options([
                    'draft' => ['label' => __('common.statuses.draft'), 'variant' => 'muted'],
                    'published' => ['label' => __('common.statuses.published'), 'variant' => 'success'],
                    'archived' => ['label' => __('common.statuses.archived'), 'variant' => 'warning'],
                ]),

            Column::datetime('created_at')
                ->label(__('common.created_at'))
                ->sortable(),
        ];
    }

    public function filters(): array
    {
        return [
            Filter::select('status')
                ->label(__('common.status'))
                ->options([
                    'draft' => __('common.statuses.draft'),
                    'published' => __('common.statuses.published'),
                    'archived' => __('common.statuses.archived'),
                ]),
        ];
    }

    public function actions(): array
    {
        return [
            Action::row('edit')
                ->label(__('common.edit'))
                ->icon('edit-02')
                ->url(self::routeWithIdPlaceholder('entity_items.edit'))
                ->permission('entity_items.edit'),

            Action::row('delete')
                ->label(__('common.delete'))
                ->icon('delete-02')
                ->url(self::routeWithIdPlaceholder('entity_items.destroy'))
                ->method('DELETE')
                ->confirm(__('entity.confirmations.delete'))
                ->destructive()
                ->permission('entity_items.delete'),

            Action::bulk('bulk_destroy')
                ->label(__('common.delete_selected'))
                ->icon('delete-02')
                ->url(route('entity_items.bulk_destroy'))
                ->destructive()
                ->confirm(__('entity.confirmations.bulk_delete'))
                ->permission('entity_items.delete'),
        ];
    }
}
```

---

## 4. Schema-Driven Forms Architecture (`FormAbstract` & `<x-smart-form>`)

Forms in Frnkln can be schema-driven via `Frnkln\Forms\FormAbstract`. This decouples form section layouts from Blade and automatically integrates with Blueprints (dynamic custom fields) and validation.

### 4.1 Concrete Form Example:
```php
<?php

namespace App\Forms;

use App\Models\EntityItem;
use Frnkln\Forms\Fields\SelectField;
use Frnkln\Forms\Fields\SlugField;
use Frnkln\Forms\Fields\TextareaField;
use Frnkln\Forms\Fields\TextField;
use Frnkln\Forms\FormAbstract;
use Frnkln\Forms\Sections\Section;

class EntityItemForm extends FormAbstract
{
    protected ?string $modelClass = EntityItem::class;

    public function sections(): array
    {
        return [
            Section::make('general')
                ->title(__('entity.sections.general'))
                ->description(__('entity.sections.general_desc'))
                ->fields([
                    TextField::make('title')
                        ->label(__('entity.fields.title'))
                        ->required()
                        ->placeholder(__('entity.placeholders.title')),

                    SlugField::make('slug')
                        ->label(__('entity.fields.slug'))
                        ->fromTarget('title')
                        ->required(),

                    TextareaField::make('description')
                        ->label(__('entity.fields.description'))
                        ->rows(4),
                ]),

            Section::make('publishing')
                ->title(__('entity.sections.publishing'))
                ->placement('sidebar')
                ->fields([
                    SelectField::make('status')
                        ->label(__('common.status'))
                        ->required()
                        ->options([
                            'draft' => __('common.statuses.draft'),
                            'published' => __('common.statuses.published'),
                            'archived' => __('common.statuses.archived'),
                        ])
                        ->default('draft'),
                ]),
        ];
    }
}
```

---

## 5. Controller Implementation Standards

Controllers in Frnkln return Blade views with standard layout contracts and redirect responses.

```php
<?php

namespace App\Http\Controllers;

use App\Forms\EntityItemForm;
use App\Models\EntityItem;
use App\Tables\EntityItemsTable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class EntityItemController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('entity_items.view');

        return view('pages.entity-items.index', [
            'table' => new EntityItemsTable($request),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('entity_items.create');

        return view('pages.entity-items.form', [
            'form' => new EntityItemForm(),
            'action' => route('entity_items.store'),
            'method' => 'POST',
            'model' => null,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('entity_items.create');

        $data = (new EntityItemForm())->validate($request);
        $data['author_id'] = $request->user()->id;

        EntityItem::create($data);

        return redirect()
            ->route('entity_items.index')
            ->with('success', __('entity.messages.created'));
    }

    public function edit(EntityItem $entityItem): View
    {
        Gate::authorize('entity_items.edit');

        return view('pages.entity-items.form', [
            'form' => (new EntityItemForm())->fillFromModel($entityItem),
            'action' => route('entity_items.update', $entityItem),
            'method' => 'PUT',
            'model' => $entityItem,
        ]);
    }

    public function update(Request $request, EntityItem $entityItem): RedirectResponse
    {
        Gate::authorize('entity_items.edit');

        $data = (new EntityItemForm())->ignoreId($entityItem->id)->validate($request);
        $entityItem->update($data);

        return redirect()
            ->route('entity_items.index')
            ->with('success', __('entity.messages.updated'));
    }

    public function destroy(EntityItem $entityItem): RedirectResponse
    {
        Gate::authorize('entity_items.delete');

        $entityItem->delete();

        return redirect()->back()->with('success', __('entity.messages.deleted'));
    }

    public function bulkDestroy(Request $request): RedirectResponse
    {
        Gate::authorize('entity_items.delete');

        $validated = $request->validate([
            'ids' => 'required|array',
            'ids.*' => 'string',
        ]);

        EntityItem::byIdentifiers($validated['ids'])->delete();

        return redirect()->back()->with('success', __('entity.messages.bulk_deleted'));
    }
}
```

---

## 6. Frontend Standards (Blade, Alpine.js & Livewire navigation)

### 6.1 Layout Container Standard
- Always wrap pages in `<x-layouts.app :breadcrumbs="...">`.
- The main page container MUST ALWAYS follow:
  `class="container py-6 px-4 mx-auto"`
- **NEVER** apply arbitrary restrictive classes like `max-w-2xl`, `max-w-4xl`, or `max-w-5xl` to top-level page containers.

### 6.2 Index Page Template (`SmartTable`):
```blade
{{-- resources/views/pages/entity-items/index.blade.php --}}
@props([
    'table',
])

@php
    $canCreate = auth()->user()?->can('entity_items.create') ?? true;
@endphp

<x-layouts.app
    :breadcrumbs="[
        ['title' => __('common.dashboard'), 'href' => route('dashboard')],
        ['title' => __('entity.plural_title'), 'href' => route('entity_items.index')],
    ]"
>
    <div class="container py-6 px-4 mx-auto">
        <div class="flex items-center justify-between mb-6">
            <x-heading
                variant="small"
                :title="__('entity.plural_title')"
                :description="__('entity.description')"
                no-margin
            />

            @if($canCreate)
                <x-ui.button as-child>
                    <a href="{{ route('entity_items.create') }}">
                        <x-hugeicons-add-01 class="mr-2 h-4 w-4" />
                        <span>{{ __('entity.actions.create') }}</span>
                    </a>
                </x-ui.button>
            @endif
        </div>

        <x-smart-table
            :table="$table"
            wrap-in-card
        />
    </div>
</x-layouts.app>
```

### 6.3 Form Page Template (`SmartForm`):
```blade
{{-- resources/views/pages/entity-items/form.blade.php --}}
@props([
    'form',
    'action',
    'method' => 'POST',
    'model' => null,
])

@php
    $isEdit = !empty($model);
@endphp

<x-layouts.app
    :breadcrumbs="[
        ['title' => __('common.dashboard'), 'href' => route('dashboard')],
        ['title' => __('entity.plural_title'), 'href' => route('entity_items.index')],
        ['title' => $isEdit ? __('common.edit') : __('common.create'), 'href' => '#'],
    ]"
>
    <div class="container py-6 px-4 mx-auto space-y-6">
        <x-page-header
            :title="$isEdit ? __('entity.edit_title') : __('entity.create_title')"
            :description="$isEdit ? __('entity.edit_description') : __('entity.create_description')"
            :back-href="route('entity_items.index')"
        />

        <x-smart-form
            :form="$form"
            :action="$action"
            :method="$method"
            :submit-text="__('common.save')"
            :cancel-url="route('entity_items.index')"
        />
    </div>
</x-layouts.app>
```

---

## 7. Mandatory Security Rules

### 7.1 Role & Permission Checks
- **NEVER** check only `$user->hasRole('Admin')`.
- **ALWAYS** check `$user->hasAnyRole(['Super Admin', 'Admin'])` or check granular Spatie permissions (`$user->can('permission.name')`). The `Super Admin` role is the primary root administrative role.

### 7.2 Directory Traversal & Path Confinement
- When reading, writing, or deleting files/directories dynamically:
- **ALWAYS** use `realpath()` and verify the target path strictly starts with the base path:
```php
$baseDir = realpath(resource_path('plugins'));
$realPath = realpath($targetPath);

if (! $realPath || ! $baseDir || ! str_starts_with($realPath, $baseDir.DIRECTORY_SEPARATOR)) {
    abort(403, 'Path outside allowed directory.');
}
```

### 7.3 Destructive Operations & Rate Limiting
- Any endpoint that performs destructive operations (bulk delete, uninstall plugin, delete theme, wipe cache, reset system settings) MUST include destructive throttling:
```php
Route::delete('/{id}', [PluginController::class, 'destroy'])
    ->middleware('throttle:frnkln.destructive')
    ->name('destroy');
```

---

## 8. Modals, Alerts, Cards & Component Standards

1. **Modals vs Native Alerts**:
   - **NEVER** use native browser methods: `alert()`, `confirm()`, or `prompt()`.
   - **ALWAYS** use Blade UI dialogs:
     - For destructive confirmations: `<x-ui.alert-dialog>`.
     - For interactive popups / modals: `<x-ui.dialog>`.

2. **Alert Component Standard (`<x-ui.alert>`)**:
   - **ALWAYS** use `<x-ui.alert>`, `<x-ui.alert-title>`, and `<x-ui.alert-description>`.
   - **NEVER** build ad-hoc manual alert boxes using raw `<div>` tags (e.g. `<div class="bg-amber-50 ...">`).
   - **ALWAYS** use semantic variants: `variant="default" | "info" | "warning" | "success" | "error" | "destructive" | "danger" | "muted"`.
   - The `<x-hugeicons-...>` icon MUST be a direct child of `<x-ui.alert>`:
     ```blade
     <x-ui.alert variant="warning">
         <x-hugeicons-alert-02 class="size-4" />
         <x-ui.alert-title>{{ __('common.warning') }}</x-ui.alert-title>
         <x-ui.alert-description>
             {{ __('settings.unsaved_changes_warning') }}
         </x-ui.alert-description>
     </x-ui.alert>
     ```

3. **Button Icon Margins (`mr-2`)**:
   - When a `<x-ui.button>` contains a leading icon with text, **ALWAYS** include `mr-2` on the icon:
     ```blade
     <x-ui.button type="submit">
         <x-hugeicons-floppy-disk class="mr-2 h-4 w-4" />
         <span>{{ __('common.save') }}</span>
     </x-ui.button>
     ```
   - **NEVER** add `mr-2` to icon-only buttons (`size="icon"`).

4. **Card Component Standards (`<x-ui.card>` & `<x-card-head>`)**:
   - ALWAYS use `<x-ui.card>`, `<x-card-head icon="..." title="..." description="..." />`, and `<x-ui.card-content class="space-y-4">`.
   - Option rows and toggles: `class="flex items-center justify-between gap-4 p-3.5 rounded-xl border bg-card/60 transition-colors"`.
   - Configuration section blocks: `class="rounded-xl border border-border/80 p-4 space-y-4 bg-card/60"`.

5. **Settings Pages Architecture (`<x-layouts.system-settings>`)**:
   - Custom settings pages MUST wrap inside `<x-layouts.system-settings>`, group sections in `<x-ui.card>`, and use the standard submit button with `<x-hugeicons-floppy-disk class="mr-2 h-4 w-4" />`.

---

## 9. Concurrency Control (Edit Locks)

For collaborative resources that can be edited by multiple administrators simultaneously:
1. In Table: Use `HasEditLock` trait and define `protected string $lockResourceType = 'resource.name';`. The table automatically batches and renders locks on rows.
2. In Form/Edit Views: Include `<x-edit-lock-banner :type="'resource.name'" :id="$model->id" />` to track active editor heartbeats and prompt for takeover on conflict.

---

## 10. Centralized Notifications Integration

Never create custom notification tables. Utilize the platform's centralized system:
- **Service**: `App\Services\NotificationService`
- **DTO**: `App\Support\Notifications\NotificationData`
- **Toast Feedback**: Flash a session message (`session()->flash('success', ...)`) or call `window.$toast.success('...')` from Alpine; both render in `<x-ui.toast-group>` (stacked, expands on hover).

---

## 11. Mandatory Bilingual Localization Standard

Every string visible to end-users (labels, placeholders, buttons, notifications, statuses, confirmation messages) MUST be translated in both:
1. `pt_BR` (Portuguese - Brazil)
2. `en` (English)

- In Blade templates and PHP: use `__('domain.key')` or `trans_fb('domain.key', 'Fallback')`.
