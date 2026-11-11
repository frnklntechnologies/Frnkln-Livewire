<?php

namespace Plugins\Contacts\Providers;

use App\Services\UiBlocksRegistry;
use Frnkln\Plugins\Facades\Hook;
use Frnkln\Shortcode\ShortcodeManager;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Plugins\Blueprints\Registries\EntityRegistry;
use Plugins\Contacts\ContactsPlugin;
use Plugins\Contacts\Events\ContactSubmitted;
use Plugins\Contacts\Listeners\SendContactNotificationListener;
use Plugins\Contacts\Models\Contact;
use Plugins\Contacts\Services\ContactService;

class ContactsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(ContactsPlugin::class);
        $this->app->singleton(ContactService::class);
    }

    public function boot(): void
    {
        $pluginPath = __DIR__.'/../..';

        $this->loadRoutesFrom($pluginPath.'/routes/web.php');
        $this->loadMigrationsFrom($pluginPath.'/database/migrations');
        $this->loadViewsFrom($pluginPath.'/resources/views', 'contacts');
        $this->loadTranslationsFrom($pluginPath.'/resources/lang', 'contacts');

        // Register event listener for notifications
        Event::listen(ContactSubmitted::class, SendContactNotificationListener::class);

        // Register shortcode [contacts]
        if ($this->app->bound(ShortcodeManager::class)) {
            $this->app->make(ShortcodeManager::class)->register('contacts', function (array $attrs): string {
                $title = (string) ($attrs['title'] ?? '');
                $subtitle = (string) ($attrs['subtitle'] ?? '');
                $submitText = (string) ($attrs['submit_text'] ?? __('contacts::contacts.actions.submit'));

                return view('contacts::shortcodes.contact-form', compact('title', 'subtitle', 'submitText'))->render();
            });
        }

        // Register Visual Builder element & UI blocks
        if ($this->app->bound(UiBlocksRegistry::class)) {
            $registry = $this->app->make(UiBlocksRegistry::class);

            $registry->register(fn () => [
                'hasContacts' => true,
            ]);

            $registry->registerBlock([
                'type' => 'plugin/contacts',
                'name' => 'Formulário de Contato',
                'category' => 'plugins',
                'icon' => 'Mail01Icon',
                'description' => 'Exibe o formulário de contato completo para envio de mensagens.',
                'defaultProps' => [
                    'title' => 'Fale Conosco',
                    'subtitle' => 'Envie sua mensagem e retornaremos em breve',
                    'submitText' => 'Enviar Mensagem',
                ],
            ]);
        }

        // Register in Blueprints EntityRegistry
        if ($this->app->bound(EntityRegistry::class)) {
            $this->app->make(EntityRegistry::class)->register('contact', Contact::class, 'Contatos', 'Comunicação');
        }

        // Register header action for contacts popover
        Hook::addAction('header.actions', function ($context = []) {
            $class = is_array($context) ? ($context['className'] ?? null) : null;
            echo view('contacts::components.contacts-popover', ['class' => $class])->render();
        }, 15);
    }
}
