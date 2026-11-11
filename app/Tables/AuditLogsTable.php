<?php

namespace App\Tables;

use App\Models\AuditLog;
use App\Models\User;
use Frnkln\Tables\Columns\Column;
use Frnkln\Tables\Filters\Filter;
use Frnkln\Tables\TableAbstract;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Facades\Storage;

class AuditLogsTable extends TableAbstract
{
    protected string $defaultSort = '-created_at';

    protected int $perPage = 12;

    public function query(): Builder
    {
        return AuditLog::query()->with('user');
    }

    public function columns(): array
    {
        return [
            Column::make('user_name')->label(__('platform.audit.user') ?: 'Usuário')
                ->searchable()
                ->type('html')
                ->format(function ($v, $row) {
                    if ($row->user) {
                        $initial = strtoupper(substr($row->user->name, 0, 1));
                        $avatarUrl = $row->user->avatar ?? $row->user->profile_photo_url ?? null;
                        if (! empty($avatarUrl) && ! str_starts_with($avatarUrl, 'http://') && ! str_starts_with($avatarUrl, 'https://') && ! str_starts_with($avatarUrl, '/')) {
                            $avatarUrl = Storage::url($avatarUrl);
                        }
                        $avatarHtml = ! empty($avatarUrl)
                            ? '<img src="'.e($avatarUrl).'" alt="'.e($row->user->name).'" class="h-full w-full object-cover" />'
                            : '<span>'.e($initial).'</span>';

                        return '<div class="flex items-center gap-3">'
                            .'<div class="h-9 w-9 rounded-full bg-muted border shadow-xs overflow-hidden flex items-center justify-center font-semibold text-xs text-foreground shrink-0">'.$avatarHtml.'</div>'
                            .'<div class="flex flex-col">'
                            .'<span class="font-medium text-sm text-foreground">'.e($row->user->name).'</span>'
                            .'<span class="text-xs text-muted-foreground">'.e($row->user->email).'</span>'
                            .'</div></div>';
                    }

                    return '<span class="font-medium text-sm text-muted-foreground">'.e(__('platform.audit.system') ?: 'Sistema').'</span>';
                }),
            Column::make('event')->label(__('platform.audit.event') ?: 'Evento')->type(Column::TYPE_BADGE)
                ->format(function ($v) {
                    $val = (string) $v;

                    return str_starts_with($val, 'platform.audit.') ? substr($val, 15) : $val;
                })
                ->options([
                    'login' => ['label' => $this->translateEvent('login', 'Login'), 'color' => 'text-blue-600'],
                    'logout' => ['label' => $this->translateEvent('logout', 'Logout'), 'color' => 'text-gray-500'],
                    'created' => ['label' => $this->translateEvent('created', 'Criado'), 'color' => 'text-green-600'],
                    'updated' => ['label' => $this->translateEvent('updated', 'Atualizado'), 'color' => 'text-yellow-600'],
                    'deleted' => ['label' => $this->translateEvent('deleted', 'Excluído'), 'color' => 'text-red-600'],
                    'restored' => ['label' => $this->translateEvent('restored', 'Restaurado'), 'color' => 'text-purple-600'],
                    'plugin_enabled' => ['label' => $this->translateEvent('plugin_enabled', 'Plugin ativado'), 'color' => 'text-green-600'],
                    'plugin_disabled' => ['label' => $this->translateEvent('plugin_disabled', 'Plugin desativado'), 'color' => 'text-yellow-600'],
                    'plugin_uninstalled' => ['label' => $this->translateEvent('plugin_uninstalled', 'Plugin desinstalado'), 'color' => 'text-red-600'],
                    'maintenance_mode_activated' => ['label' => $this->translateEvent('maintenance_mode_activated', 'Modo de manutenção ativado'), 'color' => 'text-red-600'],
                    'maintenance_mode_deactivated' => ['label' => $this->translateEvent('maintenance_mode_deactivated', 'Modo de manutenção desativado'), 'color' => 'text-green-600'],
                    'audit_logs_cleared' => ['label' => $this->translateEvent('audit_logs_cleared', 'Logs de auditoria limpos'), 'color' => 'text-gray-500'],
                    'system_cleanup_executed' => ['label' => $this->translateEvent('system_cleanup_executed', 'Limpeza do sistema executada'), 'color' => 'text-blue-600'],
                    'system_cleanup_all_executed' => ['label' => $this->translateEvent('system_cleanup_all_executed', 'Limpeza completa executada'), 'color' => 'text-blue-600'],
                    'platform.audit.created' => ['label' => $this->translateEvent('created', 'Criado'), 'color' => 'text-green-600'],
                    'platform.audit.updated' => ['label' => $this->translateEvent('updated', 'Atualizado'), 'color' => 'text-yellow-600'],
                    'platform.audit.deleted' => ['label' => $this->translateEvent('deleted', 'Excluído'), 'color' => 'text-red-600'],
                    'platform.audit.restored' => ['label' => $this->translateEvent('restored', 'Restaurado'), 'color' => 'text-purple-600'],
                    'platform.audit.login' => ['label' => $this->translateEvent('login', 'Login'), 'color' => 'text-blue-600'],
                    'platform.audit.logout' => ['label' => $this->translateEvent('logout', 'Logout'), 'color' => 'text-gray-500'],
                ]),
            Column::make('auditable_type')->label(__('platform.audit.subject') ?: __('platform.audit.model') ?: 'Modelo')
                ->type('html')
                ->format(function ($v, $row) {
                    $type = $v ? class_basename((string) $v) : 'N/A';

                    return '<div class="flex flex-col">'
                        .'<span class="text-sm font-medium text-foreground">'.e($type).'</span>'
                        .'<span class="text-xs text-muted-foreground">Id: '.e((string) $row->auditable_id).'</span>'
                        .'</div>';
                }),
            Column::make('ip_address')->label(__('platform.audit.ip_address') ?: 'Endereço IP')
                ->type('html')
                ->format(fn ($v) => '<span class="text-xs font-mono text-muted-foreground">'.e($v ?? '—').'</span>'),
            Column::make('created_at')->label(__('platform.audit.date') ?: 'Data')->sortable()
                ->type('html')
                ->format(fn ($v, $row) => '<span class="text-muted-foreground text-sm font-mono">'.($row->created_at ? e($row->created_at->toIso8601String()) : '—').'</span>'),
            Column::make('actions')->label('')->align('right')->type('html')
                ->format(function ($v, $row) {
                    $data = [
                        'id' => $row->id,
                        'user' => $row->user ? [
                            'name' => $row->user->name,
                            'email' => $row->user->email,
                            'avatar' => $row->user->avatar ?? $row->user->profile_photo_url ?? null,
                        ] : null,
                        'user_name' => $row->user?->name,
                        'event' => $row->event,
                        'auditable_type' => $row->auditable_type,
                        'auditable_id' => $row->auditable_id,
                        'ip_address' => $row->ip_address,
                        'url' => $row->url,
                        'user_agent' => $row->user_agent,
                        'old_values' => $row->old_values,
                        'new_values' => $row->new_values,
                        'created_at' => $row->created_at ? $row->created_at->format('d/m/Y H:i:s') : '',
                    ];
                    $json = htmlspecialchars(json_encode($data), ENT_QUOTES, 'UTF-8');

                    return '<button type="button" @click="$dispatch(\'open-audit-detail\', '.$json.')" class="inline-flex items-center justify-center h-8 w-8 rounded-md text-muted-foreground hover:text-foreground hover:bg-muted transition-colors cursor-pointer" title="'.e(__('platform.audit.view_details') ?: 'Visualizar detalhes').'"><svg class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0"/><circle cx="12" cy="12" r="3"/></svg><span class="sr-only">'.e(__('platform.audit.view_details') ?: 'Visualizar detalhes').'</span></button>';
                }),
        ];
    }

    protected function translateEvent(string $key, string $fallback): string
    {
        $transKey = "platform.audit.{$key}";

        return Lang::has($transKey) ? __($transKey) : $fallback;
    }

    public function filters(): array
    {
        $users = User::orderBy('name')
            ->get()
            ->map(fn ($u) => [
                'value' => (string) $u->id,
                'label' => $u->name,
            ])
            ->toArray();

        return [
            Filter::make('event')
                ->label(__('platform.audit.event') ?: 'Evento')
                ->icon('Activity01Icon')
                ->type(Filter::TYPE_SELECT)
                ->options([
                    ['value' => 'login', 'label' => $this->translateEvent('login', 'Login'), 'icon' => 'Login01Icon'],
                    ['value' => 'logout', 'label' => $this->translateEvent('logout', 'Logout'), 'icon' => 'Logout01Icon'],
                    ['value' => 'created', 'label' => $this->translateEvent('created', 'Criado'), 'icon' => 'PlusSignIcon'],
                    ['value' => 'updated', 'label' => $this->translateEvent('updated', 'Atualizado'), 'icon' => 'PencilEdit01Icon'],
                    ['value' => 'deleted', 'label' => $this->translateEvent('deleted', 'Excluído'), 'icon' => 'Delete02Icon'],
                    ['value' => 'restored', 'label' => $this->translateEvent('restored', 'Restaurado'), 'icon' => 'Clock01Icon'],
                ]),
            Filter::make('user_id')
                ->label(__('platform.audit.user') ?: 'Usuário')
                ->icon('UserIcon')
                ->type(Filter::TYPE_SELECT)
                ->options($users),
        ];
    }

    /**
     * Override search to include user name/email and auditable type.
     */
    protected function applySearch(Builder $query): void
    {
        $term = trim((string) $this->request->input('search', ''));
        if ($term === '') {
            return;
        }

        $driver = $query->getConnection()->getDriverName();
        $operator = $driver === 'pgsql' ? 'ilike' : 'like';

        $query->where(function (Builder $q) use ($term, $operator) {
            $q->where('event', $operator, "%{$term}%")
                ->orWhere('auditable_type', $operator, "%{$term}%")
                ->orWhere('ip_address', $operator, "%{$term}%")
                ->orWhereHas('user', function ($q) use ($term, $operator) {
                    $q->where('name', $operator, "%{$term}%")
                        ->orWhere('email', $operator, "%{$term}%");
                });
        });
    }

    protected function transformRows(array $rows): array
    {
        $columns = $this->getColumns();

        return array_map(function (object $row) use ($columns) {
            $identifier = $row->uuid ?: $row->id;
            $out = [];
            foreach ($columns as $column) {
                $out[$column->getName()] = $column->resolveValue($row);
            }
            $out['id'] = $identifier;
            $out['uuid'] = $row->uuid ?? null;
            $out['_id'] = $row->id;
            $out['user'] = $row->user ? [
                'name' => $row->user->name,
                'email' => $row->user->email,
                'avatar' => $row->user->avatar ?? $row->user->profile_photo_url ?? null,
            ] : null;
            $out['auditable_id'] = $row->auditable_id;
            $out['old_values'] = $row->old_values;
            $out['new_values'] = $row->new_values;
            $out['url'] = $row->url;
            $out['user_agent'] = $row->user_agent;

            return $out;
        }, $rows);
    }
}
