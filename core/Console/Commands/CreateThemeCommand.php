<?php

namespace Frnkln\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class CreateThemeCommand extends Command
{
    protected $signature = 'frnkln:theme:create {name}';

    protected $aliases = ['theme:create', 'cms:theme:create'];

    protected $description = 'Create a new CMS theme';

    public function handle()
    {
        $name = $this->argument('name');
        $kebabName = Str::kebab($name);

        if (! preg_match('/^[a-z0-9][a-z0-9\-]*$/', $kebabName)) {
            $this->error("Invalid theme name [{$name}]. Only alphanumeric characters and hyphens are allowed.");

            return 1;
        }

        $themePath = resource_path('themes/'.$kebabName);

        if (File::exists($themePath)) {
            $this->error("Theme [{$name}] already exists.");

            return 1;
        }

        File::makeDirectory($themePath, 0755, true);
        File::makeDirectory($themePath.'/resources/css', 0755, true);
        File::makeDirectory($themePath.'/resources/views', 0755, true);
        File::makeDirectory($themePath.'/public', 0755, true);
        File::makeDirectory($themePath.'/routes', 0755, true);

        // theme.json
        $manifest = [
            'id' => $kebabName,
            'name' => Str::title(str_replace('-', ' ', $kebabName)),
            'version' => '1.0.0',
            'author' => 'Frnkln Technologies',
            'description' => "Tema {$name} desenvolvido para a plataforma.",
        ];
        File::put($themePath.'/theme.json', json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

        // Stub CSS
        File::put($themePath.'/resources/css/app.css', "/* {$manifest['name']} Theme CSS */\n");

        // Theme settings tabs (Settings → Theme): each section is a tab, each field is stored as theme.{name}.
        File::ensureDirectoryExists($themePath.'/config');
        File::put($themePath.'/config/settings_schema.json', json_encode([
            'sections' => [[
                'name' => 'general',
                'title' => 'Opções do tema',
                'description' => 'Configurações exclusivas deste tema.',
                'icon' => 'paint-board',
                'fields' => [[
                    'name' => 'header_cta_text',
                    'label' => 'Texto do botão do cabeçalho',
                    'type' => 'text',
                    'default' => 'Fale conosco',
                ]],
            ]],
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)."\n");

        // routes/web.php with turnkey CMS route declarations
        $routesContent = <<<PHP
<?php

use App\Http\Controllers\WelcomeController;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| {$manifest['name']} Routes
|--------------------------------------------------------------------------
*/

Route::get('/', [WelcomeController::class, 'index'])->name('home');
Route::post('/api/posts/{id}/view', [WelcomeController::class, 'trackView'])
    ->middleware('throttle:60,1')
    ->name('post.view');

Route::post('locale', function (Request $request) {
    $request->validate(['locale' => ['required', 'string', 'in:en,pt_BR']]);
    session()->put('locale', $request->input('locale'));

    return redirect()->back();
})->name('locale.update');

Route::get('robots.txt', function () {
    $content = Setting::getValue('robots_txt', "User-agent: *\\nDisallow:");

    return response($content)->header('Content-Type', 'text/plain');
});

Route::get('/{slug}', [WelcomeController::class, 'show'])
    ->where('slug', '[a-zA-Z0-9\-_]+')
    ->name('public.slug');
PHP;
        File::put($themePath.'/routes/web.php', $routesContent);

        $this->info("Theme [{$name}] created successfully at {$themePath}");

        return 0;
    }
}
