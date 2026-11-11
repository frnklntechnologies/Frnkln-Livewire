<?php

namespace App\Services;

use Frnkln\Plugins\PluginManager;
use Throwable;

class EmailTemplateRegistry
{
    /**
     * Get all registered email template definitions including core and plugins.
     *
     * @return array<string, array<string, mixed>>
     */
    public static function all(): array
    {
        $templates = self::getCoreTemplates();

        if (app()->bound(PluginManager::class)) {
            try {
                $pluginTemplates = app(PluginManager::class)->getEmailTemplates();
                if (is_array($pluginTemplates)) {
                    foreach ($pluginTemplates as $slug => $def) {
                        if (! isset($def['default_content']) && isset($def['content'])) {
                            $def['default_content'] = $def['content'];
                        }
                        $templates[$slug] = $def;
                    }
                }
            } catch (Throwable) {
                // Ignore during early boot or when DB/PluginManager is not ready
            }
        }

        return $templates;
    }

    /**
     * Get built-in core email templates.
     *
     * @return array<string, array<string, mixed>>
     */
    public static function getCoreTemplates(): array
    {
        return [
            'global-header' => [
                'name' => 'Global Header',
                'slug' => 'global-header',
                'description' => 'Global email header template.',
                'category' => 'Base',
                'default_content' => self::getDefaultHeaderContent(),
                'variables' => [
                    ['key' => '{{ site_name }}', 'label' => 'Site Name', 'description' => 'Application name from settings or configuration'],
                    ['key' => '{{ logo }}', 'label' => 'Logo URL', 'description' => 'URL of the system logo'],
                    ['key' => '{{ logo_height }}', 'label' => 'Logo Height', 'description' => 'Configured height of the logo with px'],
                    ['key' => '{{ site_url }}', 'label' => 'Site URL', 'description' => 'Base URL of the application'],
                ],
                'sample_data' => [],
            ],

            'global-footer' => [
                'name' => 'Global Footer',
                'slug' => 'global-footer',
                'description' => 'Global email footer template.',
                'category' => 'Base',
                'default_content' => self::getDefaultFooterContent(),
                'variables' => [
                    ['key' => '{{ site_name }}', 'label' => 'Site Name', 'description' => 'Application name from settings or configuration'],
                    ['key' => '{{ site_url }}', 'label' => 'Site URL', 'description' => 'Base URL of the application'],
                    ['key' => '{{ year }}', 'label' => 'Current Year', 'description' => 'Current 4-digit calendar year (e.g. '.date('Y').')'],
                    ['key' => '{{ social_links }}', 'label' => 'Social Links', 'description' => 'HTML links configured in mail settings'],
                ],
                'sample_data' => [],
            ],

            'forgot-password' => [
                'name' => 'Forgot Password',
                'slug' => 'forgot-password',
                'description' => 'Email sent when a user requests a password reset link.',
                'category' => 'System',
                'default_content' => self::getDefaultForgotPasswordContent(),
                'variables' => [
                    ['key' => '{{ action_url }}', 'label' => 'Action URL', 'description' => 'Password reset confirmation link'],
                    ['key' => '{{ name }}', 'label' => 'User Name', 'description' => 'Full name of the user'],
                    ['key' => '{{ site_name }}', 'label' => 'Site Name', 'description' => 'Application name'],
                ],
                'sample_data' => [
                    'action_url' => url('/reset-password/sample-token-12345'),
                    'name' => 'João Silva',
                ],
            ],

            'reset-password' => [
                'name' => 'Reset Password',
                'slug' => 'reset-password',
                'description' => 'Email sent when an admin resets a user password.',
                'category' => 'System',
                'default_content' => self::getDefaultResetPasswordContent(),
                'variables' => [
                    ['key' => '{{ name }}', 'label' => 'User Name', 'description' => 'Full name of the user'],
                    ['key' => '{{ temp_password }}', 'label' => 'Temporary Password', 'description' => 'Generated temporary password for the user'],
                    ['key' => '{{ site_name }}', 'label' => 'Site Name', 'description' => 'Application name'],
                ],
                'sample_data' => [
                    'name' => 'Maria Oliveira',
                    'temp_password' => 'nXv.A57qDrQ7QoU7',
                ],
            ],

            'audit-log-report' => [
                'name' => 'Audit Log Report',
                'slug' => 'audit-log-report',
                'description' => 'Report containing the latest audit logs.',
                'category' => 'System',
                'default_content' => self::getDefaultAuditLogReportContent(),
                'variables' => [
                    ['key' => '{{ audit_logs_table }}', 'label' => 'Audit Logs Table', 'description' => 'HTML table with audit log records'],
                    ['key' => '{{ action_url }}', 'label' => 'Action URL', 'description' => 'Link to the full audit logs panel'],
                    ['key' => '{{ site_name }}', 'label' => 'Site Name', 'description' => 'Application name'],
                ],
                'sample_data' => [
                    'action_url' => url('/admin/platform/audit-logs'),
                    'audit_logs_table' => '<div style="border: 1px solid #e5e7eb; border-radius: 8px; overflow: hidden; background-color: #ffffff; box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);">
                        <table cellpadding="0" cellspacing="0" style="width: 100%; border-collapse: collapse; text-align: left; font-family: -apple-system, BlinkMacSystemFont, \'Segoe UI\', Roboto, sans-serif;">
                            <thead>
                                <tr style="background-color: #f9fafb; border-bottom: 1px solid #e5e7eb;">
                                    <th style="padding: 12px 14px; font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em; color: #4b5563;">Data / Hora</th>
                                    <th style="padding: 12px 14px; font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em; color: #4b5563;">Usuário</th>
                                    <th style="padding: 12px 14px; font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em; color: #4b5563;">Ação</th>
                                    <th style="padding: 12px 14px; font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em; color: #4b5563;">Objeto / Registro</th>
                                    <th style="padding: 12px 14px; font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em; color: #4b5563;">Endereço IP</th>
                                </tr>
                            </thead>
                            <tbody style="background-color: #ffffff;">
                                <tr>
                                    <td style="padding: 12px 14px; border-bottom: 1px solid #f3f4f6; font-size: 12px; color: #111827; white-space: nowrap; font-weight: 600;">2026-09-08 10:00:15</td>
                                    <td style="padding: 12px 14px; border-bottom: 1px solid #f3f4f6; font-size: 13px; color: #111827;"><div style="font-weight: 600;">Carlos Silva</div><div style="font-size: 11px; color: #6b7280;">admin@example.com</div></td>
                                    <td style="padding: 12px 14px; border-bottom: 1px solid #f3f4f6;"><span style="display: inline-block; padding: 3px 10px; font-size: 11px; font-weight: 600; border-radius: 9999px; background-color: #eff6ff; color: #2563eb; border: 1px solid #bfdbfe; text-transform: uppercase;">Updated</span></td>
                                    <td style="padding: 12px 14px; border-bottom: 1px solid #f3f4f6; font-size: 12px;"><span style="font-family: monospace; background-color: #f3f4f6; color: #1f2937; padding: 3px 7px; border-radius: 4px; font-weight: 500;">MailSettings #1</span></td>
                                    <td style="padding: 12px 14px; border-bottom: 1px solid #f3f4f6; font-size: 12px; font-family: monospace; color: #6b7280;">192.168.1.100</td>
                                </tr>
                                <tr>
                                    <td style="padding: 12px 14px; border-bottom: 1px solid #f3f4f6; font-size: 12px; color: #111827; white-space: nowrap; font-weight: 600;">2026-09-08 09:30:42</td>
                                    <td style="padding: 12px 14px; border-bottom: 1px solid #f3f4f6; font-size: 13px; color: #111827;"><div style="font-weight: 600;">Mariana Souza</div><div style="font-size: 11px; color: #6b7280;">mariana@example.com</div></td>
                                    <td style="padding: 12px 14px; border-bottom: 1px solid #f3f4f6;"><span style="display: inline-block; padding: 3px 10px; font-size: 11px; font-weight: 600; border-radius: 9999px; background-color: #ecfdf5; color: #059669; border: 1px solid #a7f3d0; text-transform: uppercase;">Created</span></td>
                                    <td style="padding: 12px 14px; border-bottom: 1px solid #f3f4f6; font-size: 12px;"><span style="font-family: monospace; background-color: #f3f4f6; color: #1f2937; padding: 3px 7px; border-radius: 4px; font-weight: 500;">User #42</span></td>
                                    <td style="padding: 12px 14px; border-bottom: 1px solid #f3f4f6; font-size: 12px; font-family: monospace; color: #6b7280;">177.18.92.5</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>',
                ],
            ],

            'audit-log-table' => [
                'name' => 'Audit Log Table',
                'slug' => 'audit-log-table',
                'description' => 'HTML table structure used inside the Audit Log Report email.',
                'category' => 'System',
                'default_content' => self::getDefaultAuditLogTableContent(),
                'variables' => [
                    ['key' => '{{ rows }}', 'label' => 'Table Rows', 'description' => 'Generated <tr> rows for the audit logs'],
                ],
                'sample_data' => [
                    'rows' => '<tr>
                        <td style="padding: 12px 14px; border-bottom: 1px solid #f3f4f6; font-size: 12px; color: #111827; white-space: nowrap; font-weight: 600;">2026-09-08 10:00:15</td>
                        <td style="padding: 12px 14px; border-bottom: 1px solid #f3f4f6; font-size: 13px; color: #111827;"><div style="font-weight: 600;">Carlos Silva</div><div style="font-size: 11px; color: #6b7280;">admin@example.com</div></td>
                        <td style="padding: 12px 14px; border-bottom: 1px solid #f3f4f6;"><span style="display: inline-block; padding: 3px 10px; font-size: 11px; font-weight: 600; border-radius: 9999px; background-color: #eff6ff; color: #2563eb; border: 1px solid #bfdbfe; text-transform: uppercase;">Updated</span></td>
                        <td style="padding: 12px 14px; border-bottom: 1px solid #f3f4f6; font-size: 12px;"><span style="font-family: monospace; background-color: #f3f4f6; color: #1f2937; padding: 3px 7px; border-radius: 4px; font-weight: 500;">MailSettings #1</span></td>
                        <td style="padding: 12px 14px; border-bottom: 1px solid #f3f4f6; font-size: 12px; font-family: monospace; color: #6b7280;">192.168.1.100</td>
                    </tr>',
                ],
            ],

            'notification-security-login' => [
                'name' => 'Notificação: Novo Acesso à Conta',
                'slug' => 'notification-security-login',
                'description' => 'E-mail de alerta de segurança enviado quando um novo login é realizado na conta.',
                'category' => 'Notificações',
                'default_content' => self::getDefaultSecurityLoginContent(),
                'variables' => [
                    ['key' => '{{ name }}', 'label' => 'Nome do Usuário', 'description' => 'Nome completo do usuário'],
                    ['key' => '{{ title }}', 'label' => 'Título do Alerta', 'description' => 'Título da notificação'],
                    ['key' => '{{ message }}', 'label' => 'Mensagem', 'description' => 'Texto detalhado da notificação'],
                    ['key' => '{{ time }}', 'label' => 'Data e Hora', 'description' => 'Momento em que o login foi detectado'],
                    ['key' => '{{ ip }}', 'label' => 'Endereço IP', 'description' => 'IP de origem do acesso'],
                    ['key' => '{{ action_url }}', 'label' => 'Link de Ação', 'description' => 'Endereço para gerenciamento do perfil e segurança'],
                    ['key' => '{{ site_name }}', 'label' => 'Nome do Site', 'description' => 'Nome da plataforma'],
                ],
                'sample_data' => [
                    'name' => 'Carlos Silva',
                    'title' => 'Novo Acesso à Conta',
                    'message' => 'Um novo login foi realizado na sua conta.',
                    'time' => '10/09/2026 19:30',
                    'ip' => '192.168.1.100',
                    'action_url' => url('/admin/account/profile'),
                ],
            ],

            'notification-security-password-changed' => [
                'name' => 'Notificação: Senha Alterada',
                'slug' => 'notification-security-password-changed',
                'description' => 'Alerta de segurança enviado quando a senha da conta é alterada com sucesso.',
                'category' => 'Notificações',
                'default_content' => self::getDefaultSecurityPasswordChangedContent(),
                'variables' => [
                    ['key' => '{{ name }}', 'label' => 'Nome do Usuário', 'description' => 'Nome completo do usuário'],
                    ['key' => '{{ title }}', 'label' => 'Título do Alerta', 'description' => 'Título da notificação'],
                    ['key' => '{{ message }}', 'label' => 'Mensagem', 'description' => 'Texto detalhado da notificação'],
                    ['key' => '{{ time }}', 'label' => 'Data e Hora', 'description' => 'Momento em que a senha foi alterada'],
                    ['key' => '{{ ip }}', 'label' => 'Endereço IP', 'description' => 'IP de origem da alteração'],
                    ['key' => '{{ action_url }}', 'label' => 'Link de Ação', 'description' => 'Endereço para alteração ou recuperação de senha'],
                    ['key' => '{{ site_name }}', 'label' => 'Nome do Site', 'description' => 'Nome da plataforma'],
                ],
                'sample_data' => [
                    'name' => 'Carlos Silva',
                    'title' => 'Senha Alterada',
                    'message' => 'A senha da sua conta foi alterada com sucesso.',
                    'time' => '10/09/2026 19:30',
                    'ip' => '192.168.1.100',
                    'action_url' => url('/admin/account/password'),
                ],
            ],

            'notification-security-password-reset' => [
                'name' => 'Notificação: Senha Redefinida',
                'slug' => 'notification-security-password-reset',
                'description' => 'E-mail de confirmação enviado quando uma senha é redefinida.',
                'category' => 'Notificações',
                'default_content' => self::getDefaultSecurityPasswordResetContent(),
                'variables' => [
                    ['key' => '{{ name }}', 'label' => 'Nome do Usuário', 'description' => 'Nome completo do usuário'],
                    ['key' => '{{ title }}', 'label' => 'Título do Alerta', 'description' => 'Título da notificação'],
                    ['key' => '{{ message }}', 'label' => 'Mensagem', 'description' => 'Texto detalhado da notificação'],
                    ['key' => '{{ action_url }}', 'label' => 'Link de Ação', 'description' => 'Endereço para acessar o painel'],
                    ['key' => '{{ site_name }}', 'label' => 'Nome do Site', 'description' => 'Nome da plataforma'],
                ],
                'sample_data' => [
                    'name' => 'Carlos Silva',
                    'title' => 'Senha Redefinida',
                    'message' => 'A senha da sua conta foi redefinida com sucesso.',
                    'action_url' => url('/admin/account/profile'),
                ],
            ],

            'notification-security-2fa-enabled' => [
                'name' => 'Notificação: 2FA Ativado',
                'slug' => 'notification-security-2fa-enabled',
                'description' => 'Confirmação enviada quando a autenticação em dois fatores é ativada.',
                'category' => 'Notificações',
                'default_content' => self::getDefaultSecurity2FAEnabledContent(),
                'variables' => [
                    ['key' => '{{ name }}', 'label' => 'Nome do Usuário', 'description' => 'Nome completo do usuário'],
                    ['key' => '{{ title }}', 'label' => 'Título do Alerta', 'description' => 'Título da notificação'],
                    ['key' => '{{ message }}', 'label' => 'Mensagem', 'description' => 'Texto detalhado da notificação'],
                    ['key' => '{{ action_url }}', 'label' => 'Link de Ação', 'description' => 'Endereço para gerenciar o 2FA'],
                    ['key' => '{{ site_name }}', 'label' => 'Nome do Site', 'description' => 'Nome da plataforma'],
                ],
                'sample_data' => [
                    'name' => 'Carlos Silva',
                    'title' => 'Autenticação 2FA Ativada',
                    'message' => 'A autenticação em dois fatores (2FA) foi ativada com sucesso.',
                    'action_url' => url('/admin/account/two-factor'),
                ],
            ],

            'notification-security-2fa-disabled' => [
                'name' => 'Notificação: 2FA Desativado',
                'slug' => 'notification-security-2fa-disabled',
                'description' => 'Alerta crítico de segurança enviado quando o 2FA é desativado.',
                'category' => 'Notificações',
                'default_content' => self::getDefaultSecurity2FADisabledContent(),
                'variables' => [
                    ['key' => '{{ name }}', 'label' => 'Nome do Usuário', 'description' => 'Nome completo do usuário'],
                    ['key' => '{{ title }}', 'label' => 'Título do Alerta', 'description' => 'Título da notificação'],
                    ['key' => '{{ message }}', 'label' => 'Mensagem', 'description' => 'Texto detalhado da notificação'],
                    ['key' => '{{ action_url }}', 'label' => 'Link de Ação', 'description' => 'Endereço para reativar o 2FA'],
                    ['key' => '{{ site_name }}', 'label' => 'Nome do Site', 'description' => 'Nome da plataforma'],
                ],
                'sample_data' => [
                    'name' => 'Carlos Silva',
                    'title' => 'Autenticação 2FA Desativada',
                    'message' => 'A autenticação em dois fatores (2FA) foi desativada da sua conta.',
                    'action_url' => url('/admin/account/two-factor'),
                ],
            ],

            'notification-general' => [
                'name' => 'Notificação Geral do Sistema',
                'slug' => 'notification-general',
                'description' => 'Modelo padrão para alertas, avisos de sistema e notificações de módulos/plugins.',
                'category' => 'Notificações',
                'default_content' => self::getDefaultGeneralNotificationContent(),
                'variables' => [
                    ['key' => '{{ name }}', 'label' => 'Nome do Usuário', 'description' => 'Nome completo do destinatário'],
                    ['key' => '{{ title }}', 'label' => 'Título da Notificação', 'description' => 'Assunto/título da notificação'],
                    ['key' => '{{ message }}', 'label' => 'Mensagem', 'description' => 'Corpo da mensagem ou alerta'],
                    ['key' => '{{ action_url }}', 'label' => 'Link de Ação', 'description' => 'Endereço opcional para acessar o item relacionado'],
                    ['key' => '{{ site_name }}', 'label' => 'Nome do Site', 'description' => 'Nome da plataforma'],
                ],
                'sample_data' => [
                    'name' => 'Carlos Silva',
                    'title' => 'Atualização Importante',
                    'message' => 'Um novo relatório foi gerado e está pronto para visualização.',
                    'action_url' => url('/admin'),
                ],
            ],
        ];
    }

    /**
     * Get global variables available across all templates.
     *
     * @return array<int, array<string, string>>
     */
    public static function getGlobalVariables(): array
    {
        return [
            ['key' => '{{ site_name }}', 'label' => 'Nome do Site', 'description' => 'Nome configurado do sistema'],
            ['key' => '{{ site_url }}', 'label' => 'URL do Site', 'description' => 'Endereço principal da plataforma'],
            ['key' => '{{ year }}', 'label' => 'Ano Atual', 'description' => 'Ano corrente (ex: '.date('Y').')'],
            ['key' => '{{ logo }}', 'label' => 'URL do Logo', 'description' => 'Imagem do logo do sistema'],
            ['key' => '{{ logo_height }}', 'label' => 'Altura do Logo', 'description' => 'Altura definida para o logo'],
            ['key' => '{{ social_links }}', 'label' => 'Links Sociais', 'description' => 'Ícones e links para redes sociais configuradas'],
        ];
    }

    /**
     * Get pre-built HTML snippets / functions to insert into the editor.
     *
     * @return array<int, array<string, string>>
     */
    public static function getSnippets(): array
    {
        return [
            [
                'name' => 'Botão CTA',
                'description' => 'Botão estilizado com link de ação',
                'code' => '<div style="margin: 28px 0; text-align: center;">
    <a href="{{ action_url }}" class="cta-button" style="display: inline-block; padding: 14px 32px; background: #1a1a1a; color: #ffffff; text-decoration: none; border-radius: 6px; font-size: 15px; font-weight: 600;">Clique Aqui</a>
</div>',
            ],
            [
                'name' => 'Caixa de Informação (Info)',
                'description' => 'Bloco de destaque informativo com borda azul',
                'code' => '<div style="background-color: #eff6ff; border: 1px solid #3b82f6; padding: 16px; margin: 20px 0; border-radius: 4px;">
    <p style="margin: 0; color: #1e3a8a; font-size: 14px; line-height: 1.5;">
        <strong>Informação:</strong> Insira seu texto informativo aqui.
    </p>
</div>',
            ],
            [
                'name' => 'Caixa de Alerta (Warning)',
                'description' => 'Bloco de alerta com borda amarela/laranja',
                'code' => '<div style="background-color: #fffbeb; border: 1px solid #f59e0b; padding: 16px; margin: 20px 0; border-radius: 4px;">
    <p style="margin: 0; color: #92400e; font-size: 14px; line-height: 1.5;">
        <strong>Atenção:</strong> Este é um aviso importante para o destinatário.
    </p>
</div>',
            ],
            [
                'name' => 'Código / Senha em Destaque',
                'description' => 'Bloco monoespaçado para senhas ou códigos temporários',
                'code' => '<div style="background-color: #f3f4f6; padding: 15px; border-radius: 6px; font-family: monospace; font-size: 18px; text-align: center; margin: 20px 0; letter-spacing: 2px; color: #111827;">
    {{ temp_password }}
</div>',
            ],
            [
                'name' => 'Linha Divisória',
                'description' => 'Separador horizontal sutil',
                'code' => '<hr style="border: 0; height: 1px; background-color: #e5e7eb; margin: 24px 0;" />',
            ],
            [
                'name' => 'Tabela de Detalhes (2 colunas)',
                'description' => 'Tabela com chave e valor para exibir detalhes',
                'code' => '<table cellpadding="0" cellspacing="0" style="width: 100%; border-collapse: collapse; margin: 20px 0; font-size: 14px;">
    <tr style="border-bottom: 1px solid #e5e7eb;">
        <td style="padding: 10px 0; color: #6b7280; font-weight: 500; width: 35%;">Item:</td>
        <td style="padding: 10px 0; color: #111827; font-weight: 600;">Detalhe do Item</td>
    </tr>
    <tr style="border-bottom: 1px solid #e5e7eb;">
        <td style="padding: 10px 0; color: #6b7280; font-weight: 500;">Status:</td>
        <td style="padding: 10px 0; color: #10b981; font-weight: 600;">Concluído</td>
    </tr>
</table>',
            ],
        ];
    }

    /**
     * Get a specific template definition by slug or name.
     *
     * @return array<string, mixed>|null
     */
    public static function find(string $slugOrName): ?array
    {
        $all = self::all();

        if (isset($all[$slugOrName])) {
            return $all[$slugOrName];
        }

        foreach ($all as $item) {
            if (($item['slug'] ?? null) === $slugOrName || ($item['name'] ?? null) === $slugOrName) {
                return $item;
            }
        }

        return null;
    }

    protected static array $contentCache = [];

    /**
     * Load default content from template view files with runtime caching.
     */
    public static function loadDefaultContent(string $slug): string
    {
        if (isset(self::$contentCache[$slug])) {
            return self::$contentCache[$slug];
        }

        $path = resource_path("views/emails/templates/core/{$slug}.html");
        if (! file_exists($path)) {
            $path = resource_path("views/emails/templates/core/{$slug}.blade.php");
        }

        if (file_exists($path)) {
            return self::$contentCache[$slug] = (string) file_get_contents($path);
        }

        return self::$contentCache[$slug] = '';
    }

    /**
     * Default content for Global Header.
     */
    public static function getDefaultHeaderContent(): string
    {
        return self::loadDefaultContent('global-header');
    }

    /**
     * Default content for Global Footer.
     */
    public static function getDefaultFooterContent(): string
    {
        return self::loadDefaultContent('global-footer');
    }

    /**
     * Default content for Forgot Password.
     */
    public static function getDefaultForgotPasswordContent(): string
    {
        return self::loadDefaultContent('forgot-password');
    }

    /**
     * Default content for Reset Password.
     */
    public static function getDefaultResetPasswordContent(): string
    {
        return self::loadDefaultContent('reset-password');
    }

    /**
     * Default content for Audit Log Report.
     */
    public static function getDefaultAuditLogReportContent(): string
    {
        return self::loadDefaultContent('audit-log-report');
    }

    /**
     * Default content for Audit Log Table.
     */
    public static function getDefaultAuditLogTableContent(): string
    {
        return self::loadDefaultContent('audit-log-table');
    }

    /**
     * Default content for Security Login Notification.
     */
    public static function getDefaultSecurityLoginContent(): string
    {
        return self::loadDefaultContent('notification-security-login');
    }

    /**
     * Default content for Security Password Changed Notification.
     */
    public static function getDefaultSecurityPasswordChangedContent(): string
    {
        return self::loadDefaultContent('notification-security-password-changed');
    }

    /**
     * Default content for Security Password Reset Notification.
     */
    public static function getDefaultSecurityPasswordResetContent(): string
    {
        return self::loadDefaultContent('notification-security-password-reset');
    }

    /**
     * Default content for Security 2FA Enabled Notification.
     */
    public static function getDefaultSecurity2FAEnabledContent(): string
    {
        return self::loadDefaultContent('notification-security-2fa-enabled');
    }

    /**
     * Default content for Security 2FA Disabled Notification.
     */
    public static function getDefaultSecurity2FADisabledContent(): string
    {
        return self::loadDefaultContent('notification-security-2fa-disabled');
    }

    /**
     * Default content for General Notification.
     */
    public static function getDefaultGeneralNotificationContent(): string
    {
        return self::loadDefaultContent('notification-general');
    }
}
