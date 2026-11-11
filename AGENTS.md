<laravel-boost-guidelines>
=== foundation rules ===

# Laravel Boost Guidelines

The Laravel Boost guidelines are specifically curated by Laravel maintainers for this application. These guidelines should be followed closely to ensure the best experience when building Laravel applications.

## Foundational Context

This application is a Laravel application running on PHP 8.5. You are an expert with the Laravel ecosystem. Always use the APIs that match the installed major version of each package — do not assume a version.

Before relying on a package's API, confirm its installed version:
- PHP packages: run `composer show --direct` to list direct dependencies with versions, or `composer show <vendor/package>` for a single package.
- JS packages: check `package.json` for the installed versions.

## Skills Activation

This project has domain-specific skills available in `.agents/skills/**` (and `**/skills/**`). You MUST activate the relevant skill whenever you work in that domain—don't wait until you're stuck:

- **New Features (Novas Funcionalidades)**: Whenever planning, designing, or implementing a new feature or modifying an existing one, you MUST read and follow:
  1. `frnkln-feature-development`: Mandatory security patterns (role checks with `Super Admin` and `Admin`, policy authorization, path confinement, XSS prevention, destructive rate limiting, audit logging).
  2. `frontend-design` and `tailwindcss-development`: Visual excellence, typography, layout standards (`container py-6 px-4 mx-auto`), harmonic color palettes, micro-animations, and avoiding templated defaults.
  3. **Blade + Alpine.js**: UI is built with Blade `x-ui.*` components and Alpine.js; Livewire is used only for `wire:navigate` (no Livewire components, no Flux).
  4. `notification-system`: Centralized notifications across core and plugins when applicable.

- **Plugin Development (Criação e Manutenção de Plugins)**: Whenever creating, configuring, refactoring, or extending a plugin in `resources/plugins/{plugin-id}`, you MUST read and comprehend:
  1. `frnkln-plugin-development`: Modular plugin architecture, `plugin.json` manifest, `{StudlyName}Plugin` class implementing `PluginInterface` and `PermissionProviderInterface`, Artisan generators (`frnkln:plugin:create`, `frnkln:make:crud`, `frnkln:plugin:validate`), Blade hooks (`Hook::addAction`, `Hook::addFilter`), `PluginSlot` extensions, and declarative vs custom settings pages.
  2. **Settings Page Format & Styling**: Follow either Form A (`config/settings_schema.json` with automatic `<x-smart-form>`) or Form B (Custom Blade page strictly using `<x-layouts.system-settings>`, `<x-ui.card>`, `<x-card-head icon="...">`, `rounded-xl border bg-card/60 p-3.5` row containers, and `<x-ui.button type="submit"><x-hugeicons-floppy-disk class="mr-2 h-4 w-4" />{{ __('common.save') }}</x-ui.button>`).
  3. `frnkln-builder-element-development`: Read this if the plugin provides blocks or elements for the Visual Page Builder.

## Conventions

- You must follow all existing code conventions used in this application. When creating or editing a file, check sibling files for the correct structure, approach, and naming.
- Use descriptive names for variables and methods. For example, `isRegisteredForDiscounts`, not `discount()`.
- Check for existing components to reuse before writing a new one.
- **Layout Standards**: Always follow established layout and container patterns (`container py-6 px-4 mx-auto`). Never apply arbitrary custom restrictive `max-w-*` on main page containers.
- **Database & Model Standards**: All CRUD tables MUST have `$table->id()` and `$table->uuid('uuid')->nullable()->unique()`, `$table->timestamps()`, and `$table->softDeletes()`. Eloquent models MUST use `HasUuid`, `Auditable`, `SoftDeletes`, and `HasFactory`.
- **Table Standards**: List views MUST use `TableAbstract` (subclass in `App\Tables` or `Plugins\{Plugin}\Tables`) and `<x-smart-table :table="$table" wrap-in-card />`. Row action URLs MUST use `self::routeWithIdPlaceholder('route.name')`. Concurrency locking must use `HasEditLock`.
- **Form Standards**: Entity forms should extend `FormAbstract` and use `<x-smart-form :form="$form" />` for automatic Blueprints support and layout consistency.
- **Destructive Endpoint Rate Limiting**: All delete and bulk-destroy routes MUST include `throttle:frnkln.destructive` middleware.
- **Modals vs Alerts**: NEVER use browser native `alert()`, `confirm()`, or `prompt()`. ALWAYS use UI Modal Dialogs (`<x-ui.alert-dialog>` or `<x-ui.dialog>`) for confirmations and event handling.
- **Alert Component Standard**: NEVER use ad-hoc manual alert boxes (`<div class="bg-emerald-50 ...">`). ALWAYS use `<x-ui.alert>`, `<x-ui.alert-title>`, and `<x-ui.alert-description>` from `components/ui/alert` with semantic variants (`variant="default" | "info" | "warning" | "success" | "error" | "destructive" | "danger" | "muted"`). The `<x-hugeicons-...>` icon MUST be a direct child of `<x-ui.alert>`.
- **Button Icon Margins**: When a `<x-ui.button>` contains a leading icon with text, ALWAYS include `mr-2` on the icon (`<x-hugeicons-... class="h-4 w-4 mr-2" />`). NEVER include `mr-2` on icon-only buttons (`size="icon"` or standalone icons).
- **Card Standards**: ALWAYS use `<x-ui.card>` with `<x-card-head icon="..." title="..." description="..." />` and `<x-ui.card-content class="space-y-4">`. Simple option rows and toggles must use `class="flex items-center justify-between gap-4 p-3.5 rounded-xl border bg-card/60 transition-colors"`; detailed section blocks must use `class="rounded-xl border border-border/80 p-4 space-y-4 bg-card/60"`. NEVER create ad-hoc unstyled divs for cards or card headers.
- **Settings Page Standards**: All settings pages (core, plugins, themes, features) MUST follow either Form A (`config/settings_schema.json` with automatic `<x-smart-form>`) or Form B (Custom Blade page strictly using `<x-layouts.system-settings>`, `<x-ui.card>`, `<x-card-head icon="...">`, `rounded-xl border bg-card/60 p-3.5` row containers, and `<x-ui.button type="submit"><x-hugeicons-floppy-disk class="mr-2 h-4 w-4" />{{ __('common.save') }}</x-ui.button>`).
- **Select Standards**: All `<x-ui.select>`, `<x-ui.native-select>`, `<x-ui.combobox>`, and dropdown controls MUST have `w-full` class across all forms and cards.
- **Component Semantic Variants**: NEVER apply ad-hoc inline color classes (such as `border-amber-500 bg-amber-50 text-amber-900`) on UI components (`Alert`, `Button`, `Badge`). ALWAYS use standard component variants (`variant="info" | "warning" | "success" | "destructive" | "outline-warning"` etc.).

## Verification Scripts

- Do not create verification scripts or tinker when tests cover that functionality and prove they work. Unit and feature tests are more important.

## Application Structure & Architecture

- Stick to existing directory structure; don't create new base folders without approval.
- Do not change the application's dependencies without approval.

## Dashboard Stack Reality & Performance

- O dashboard é **Blade + Alpine.js** (`resources/dashboard`); Livewire serve apenas para `wire:navigate`. Não há Inertia, React, Wayfinder nem Flux no projeto.
- Bibliotecas pesadas (Tiptap, CodeMirror, ApexCharts, flatpickr, QRCode, DOMPurify) DEVEM ser carregadas com `import()` dinâmico, nunca importadas estaticamente em `resources/dashboard/js/app.js`.
- Chamadas HTTP em views Alpine devem usar `window.http` (`resources/dashboard/js/lib/http.js`), que já envia CSRF/JSON e trata 419/429.
- Conteúdo pesado e raramente usado (modais, pickers) deve ser envolvido por `<x-lazy-mount :events="[...]">`.
- Dados repetidos no mesmo request devem ser memorizados (ver `Setting::getAllSettingsMap()` e `DashboardNavigationService::buildNavigation()`); evite `Cache::has()` seguido de `Cache::get()`.
- Polling deve pausar com `document.hidden` e limpar o intervalo em `destroy()`.
- Após mudar ícones ou deploy, rode `php artisan icons:cache`.
- Fragmentos pesados e raramente usados (modais, pickers) devem ser servidos por `DashboardPartialsController` e carregados por `<x-lazy-mount :src="...">`, nunca embutidos no HTML de todas as páginas; dados de navegação da command palette vêm de `dashboard.navigation`.
- Em ambiente local, o header `Server-Timing` (middleware `ServerTimingMiddleware`) mostra tempo, queries e memória de cada página no painel Network.

## Frontend Without Build (no Node)

- There is no Node, npm or Vite in this project. Layouts load assets with `@frnklnAssets([...])` (`App\Services\FrontendAssetService`), never `@vite`; frontend changes show up on reload, with no build step.
- JS is native ES modules served from `resources/` by the session-less `/_assets/{path}` route; relative imports MUST include the `.js` extension and there is no TypeScript. Third-party libraries are vendored ESM files in `public/vendor/libs/js`, mapped by bare specifier in `FrontendAssetService::VENDOR_MODULES` (import map). A new library means adding a pre-bundled ESM file there and a map entry.
- CSS is Tailwind v4 compiled in the browser by `public/vendor/libs/js/tailwindcss-browser.js`: it only sees classes present in the DOM. JS plugins (`@plugin`) and package `@import`s are not supported; relative `@import`s are inlined server-side, and typography/scrollbar-hide/tw-animate live as native CSS in `resources/dashboard/css/vendor`. Theme variables are `static` so `var(--color-*)` works in inline styles.
- Lazy Alpine components (`data-alpine-lazy`) are discovered from `resources/dashboard/js/components` and `resources/plugins/*/resources/js/components`.
- CSS: static component CSS goes in `resources/dashboard/css/components/*.css` (imported by `css/app.css`), never in `<style>` blocks inside views. Only per-instance/dynamic values (PHP-generated vars, unique ids) may stay inline. Pre-Tailwind critical CSS (`[x-cloak]`, page background) comes only from `<x-critical-css />`. Hide `x-show` elements with `x-cloak`, never `style="display: none;"`.
- `composer run dev` runs `php artisan frnkln:dev` (server + queue).

## Documentation Files

- You must only create documentation files if explicitly requested by the user.

## Replies

- Be concise in your explanations - focus on what's important rather than explaining obvious details.

=== boost rules ===

# Laravel Boost

## Tools

- Laravel Boost is an MCP server with tools designed specifically for this application. Prefer Boost tools over manual alternatives like shell commands or file reads.
- Use `database-query` to run read-only queries against the database instead of writing raw SQL in tinker.
- Use `database-schema` to inspect table structure before writing migrations or models.
- Use `get-absolute-url` to resolve the correct scheme, domain, and port for project URLs. Always use this before sharing a URL with the user.
- Use `browser-logs` to read browser logs, errors, and exceptions. Only recent logs are useful, ignore old entries.

## Searching Documentation (IMPORTANT)

- Always use `search-docs` before making code changes. Do not skip this step. It returns version-specific docs based on installed packages automatically.
- Pass a `packages` array to scope results when you know which packages are relevant.
- Use multiple broad, topic-based queries: `['rate limiting', 'routing rate limiting', 'routing']`. Expect the most relevant results first.
- Do not add package names to queries because package info is already shared. Use `test resource table`, not `filament 4 test resource table`.

### Search Syntax

1. Use words for auto-stemmed AND logic: `rate limit` matches both "rate" AND "limit".
2. Use `"quoted phrases"` for exact position matching: `"infinite scroll"` requires adjacent words in order.
3. Combine words and phrases for mixed queries: `middleware "rate limit"`.
4. Use multiple queries for OR logic: `queries=["authentication", "middleware"]`.

## Project Rules

- This project contains committed, area-grouped rules in `.ai/rules` when that directory exists (settled decisions, non-obvious traps, standing constraints). Framework and package guidelines that only apply to specific paths (testing, frontend, components) also live there, under `.ai/rules/boost` — this is not just recorded decisions, it is load-bearing guidance you have not seen inline. Before you enter plan mode or create/edit any file, you MUST first: open @.ai/rules/index.md (it maps file globs to rule files), read every rule file whose globs cover the path(s) in scope, and run `grep -rin 'keyword' .ai/rules` to catch what a path match alone misses. Do not write code until you have read and are following every matching rule. If `.ai/rules` does not exist, continue without it.
- Record durable rules with `record-rule` so the next agent or teammate inherits them instead of working them out again. Pass a `glob` (e.g. `app/Http/Controllers/**`), a short `title`, and a few-line `note`. Always use `record-rule`, never your native memory or notes tool — native memory is personal and session-scoped; only `.ai/rules` is shared with the team and persists in the repo.

## Artisan

- Run Artisan commands directly via the command line (e.g., `php artisan route:list`). Use `php artisan list` to discover available commands and `php artisan [command] --help` to check parameters.
- Inspect routes with `php artisan route:list`. Filter with: `--method=GET`, `--name=users`, `--path=api`, `--except-vendor`, `--only-vendor`.
- Read configuration values using dot notation: `php artisan config:show app.name`, `php artisan config:show database.default`. Or read config files directly from the `config/` directory.

## Tinker

- Execute PHP in app context for debugging and testing code. Do not create models without user approval, prefer tests with factories instead. Prefer existing Artisan commands over custom tinker code.
- Always use single quotes to prevent shell expansion: `php artisan tinker --execute 'Your::code();'`
  - Double quotes for PHP strings inside: `php artisan tinker --execute 'User::where("active", true)->count();'`

=== php rules ===

# PHP

- Always use curly braces for control structures, even for single-line bodies.
- Use PHP 8 constructor property promotion: `public function __construct(public GitHub $github) { }`. Do not leave empty zero-parameter `__construct()` methods unless the constructor is private.
- Use explicit return type declarations and type hints for all method parameters: `function isAccessible(User $user, ?string $path = null): bool`
- Use TitleCase for Enum keys: `FavoritePerson`, `BestLake`, `Monthly`.
- Prefer PHPDoc blocks over inline comments. Only add inline comments for exceptionally complex logic.
- Use array shape type definitions in PHPDoc blocks.

=== deployments rules ===

# Deployment

- Laravel can be deployed using [Laravel Cloud](https://cloud.laravel.com/), which is the fastest way to deploy and scale production Laravel applications.

=== tests rules ===

# Test Enforcement

- Every change must be programmatically tested. Write a new test or update an existing test, then run the affected tests to make sure they pass.
- Run the minimum number of tests needed to ensure code quality and speed. Use `php artisan test --compact` with a specific filename or filter.

=== livewire/core rules ===

# Livewire 4 (navigation only)

- The dashboard is Blade + Alpine.js 3. Livewire 4 (`livewire/livewire ^4.4`) is used only for SPA navigation (`<a href="..." wire:navigate>`) and to boot Alpine; there are no Livewire components and no Flux.
- Interactive UI is built with Alpine.js inside Blade components (`x-ui.*`). Toasts use `window.$toast.success('...')` / `window.showToast(message, type)`, rendered by `<x-ui.toast-group>`.
=== laravel/core rules ===

# Do Things the Laravel Way

- Use `php artisan make:` commands to create new files (i.e. migrations, controllers, models, etc.). You can list available Artisan commands using `php artisan list` and check their parameters with `php artisan [command] --help`.
- If you're creating a generic PHP class, use `php artisan make:class`.
- Pass `--no-interaction` to all Artisan commands to ensure they work without user input. You should also pass the correct `--options` to ensure correct behavior.

### Model Creation

- When creating new models, create useful factories and seeders for them too. Ask the user if they need any other things, using `php artisan make:model --help` to check the available options.

## APIs & Eloquent Resources

- For APIs, default to using Eloquent API Resources and API versioning unless existing API routes do not, then you should follow existing application convention.

## URL Generation

- When generating links to other pages, prefer named routes and the `route()` function.

## Testing

- When creating models for tests, use the factories for the models. Check if the factory has custom states that can be used before manually setting up the model.
- Faker: Use methods such as `$this->faker->word()` or `fake()->randomDigit()`. Follow existing conventions whether to use `$this->faker` or `fake()`.
- When creating tests, make use of `php artisan make:test [options] {name}` to create a feature test, and pass `--unit` to create a unit test. Most tests should be feature tests.

=== pint/core rules ===

# Laravel Pint Code Formatter

- If you have modified any PHP files, you must run `vendor/bin/pint --dirty --format agent` before finalizing changes to ensure your code matches the project's expected style.
- Do not run `vendor/bin/pint --test --format agent`, simply run `vendor/bin/pint --format agent` to fix any formatting issues.

=== pest/core rules ===

## Pest

- This project uses Pest for testing. Create tests: `php artisan make:test --pest {name}`.
- The `{name}` argument should not include the test suite directory. Use `php artisan make:test --pest SomeFeatureTest` instead of `php artisan make:test --pest Feature/SomeFeatureTest`.
- Run tests: `php artisan test --compact` or filter: `php artisan test --compact --filter=testName`.
- Do NOT delete tests without approval.

</laravel-boost-guidelines>
