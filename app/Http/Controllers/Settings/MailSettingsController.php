<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\UpdateMailSettingsRequest;
use App\Mail\TestConnectionMail;
use App\Models\EmailTemplate;
use App\Services\EmailService;
use App\Services\EmailTemplateRegistry;
use App\Services\MailConfiguratorService;
use Frnkln\Plugins\PluginManager;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Mail;
use Throwable;

class MailSettingsController extends Controller
{
    public const DEFAULT_LOGO = MailConfiguratorService::DEFAULT_LOGO;

    public function __construct(
        protected PluginManager $pluginManager,
        protected MailConfiguratorService $mailConfigurator,
        protected EmailService $emailService,
    ) {}

    public function edit(Request $request): View
    {
        Gate::authorize('settings.mail');

        $this->mailConfigurator->ensureRegisteredTemplatesExist();

        $templates = EmailTemplate::all(['id', 'name', 'slug', 'description', 'category', 'updated_at']);

        return view('dashboard::pages.settings.mail', [
            'config' => $this->mailConfigurator->buildViewConfig(),
            'templates' => $templates,
            'isMediaManagerEnabled' => $this->pluginManager->isEnabled('media-manager'),
            'initialTab' => $request->query('tab', 'configuration'),
        ]);
    }

    public function updateConfig(UpdateMailSettingsRequest $request): RedirectResponse
    {
        $driver = (string) $request->input('driver', 'smtp');
        $validated = $request->validated();

        $secrets = $request->only([
            'smtp_password',
            'mailgun_secret',
            'resend_api_key',
            'brevo_key',
            'sendgrid_api_key',
            'ses_secret',
        ]);

        $this->mailConfigurator->saveConfiguration($driver, $validated, $secrets);

        return back()->with('success', __('settings.flash_mail_updated'));
    }

    public function sendTestEmail(Request $request): RedirectResponse
    {
        Gate::authorize('settings.mail');

        $validated = $request->validate([
            'test_email' => 'required|email',
        ]);

        $settings = $this->mailConfigurator->getMailSettings();
        $get = fn (string $key, mixed $default = null) => $settings["mail.{$key}"] ?? $default;

        $driver = (string) $get('driver', $get('resend_api_key') ? 'resend' : 'smtp');
        $senderEmail = $get('sender_email');
        $senderName = $get('sender_name') ?? config('app.name', 'OficinaMotor');
        $replyToEmail = $get('reply_to_email');

        if (! $senderEmail) {
            return back()->withErrors(['test_email' => __('settings.sender_email_required_for_test')]);
        }

        $credentialError = $this->mailConfigurator->validateDriverCredentials($driver, $get);
        if ($credentialError) {
            return back()->withErrors(['test_email' => $credentialError]);
        }

        try {
            $this->mailConfigurator->configureRuntimeMailer($driver, $senderEmail, $senderName, $get);

            if (! app()->runningUnitTests()) {
                Mail::purge($driver);
            }

            $htmlContent = $this->emailService->interpolateVariables(
                '<h1>It Works!</h1><p>This is a test email to verify your <strong>'.strtoupper($driver).'</strong> configuration.</p><p>Site Name: {{ site_name }}</p><p>Year: {{ year }}</p>'
            );

            Mail::to($validated['test_email'])->send(
                new TestConnectionMail(
                    htmlContent: $htmlContent,
                    driver: $driver,
                    replyToEmail: $replyToEmail,
                    senderEmail: $senderEmail,
                    senderName: $senderName,
                )
            );

            return back()->with('success', __('settings.flash_test_email_sent'));
        } catch (Throwable $e) {
            return back()->with('error', __('settings.flash_test_email_failed', ['error' => $e->getMessage()]));
        }
    }

    public function editTemplate(string|int $id): View
    {
        Gate::authorize('settings.mail');

        $template = EmailTemplate::findOrFail($id);
        $registryDef = EmailTemplateRegistry::find($template->slug);

        $templateVariables = $registryDef['variables'] ?? [];
        $globalVariables = EmailTemplateRegistry::getGlobalVariables();
        $snippets = EmailTemplateRegistry::getSnippets();
        $initialPreviewHtml = $this->emailService->renderPreview($template->slug, $template->content);

        return view('dashboard::pages.settings.mail.edit-template', [
            'template' => $template,
            'templateVariables' => $templateVariables,
            'globalVariables' => $globalVariables,
            'snippets' => $snippets,
            'initialPreviewHtml' => $initialPreviewHtml,
        ]);
    }

    public function updateTemplate(Request $request, string|int $id): RedirectResponse
    {
        Gate::authorize('settings.mail');

        $template = EmailTemplate::findOrFail($id);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'content' => 'required|string',
        ]);

        $template->update([
            'name' => $validated['name'],
            'content' => $validated['content'],
        ]);

        return back()->with('success', __('settings.flash_template_updated'));
    }

    public function previewTemplate(Request $request, string|int $id): Response|JsonResponse
    {
        Gate::authorize('settings.mail');

        $template = EmailTemplate::findOrFail($id);
        $content = $request->isMethod('post')
            ? (string) $request->input('content', $template->content)
            : (string) $template->content;
        $html = $this->emailService->renderPreview($template->slug, $content);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'html' => $html,
            ]);
        }

        return response($html)
            ->header('Content-Type', 'text/html; charset=utf-8')
            ->header('Content-Security-Policy', "sandbox; default-src 'none'; img-src * data: blob:; style-src 'unsafe-inline' https: http:; font-src * data:;");
    }

    public function resetTemplate(string|int $id): RedirectResponse
    {
        Gate::authorize('settings.mail');

        $template = EmailTemplate::findOrFail($id);
        $this->emailService->resetToDefault($template);

        return back()->with('success', __('settings.flash_template_reset'));
    }
}
