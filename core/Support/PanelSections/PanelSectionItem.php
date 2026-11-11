<?php

namespace Frnkln\Support\PanelSections;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Support\Facades\Gate;

class PanelSectionItem implements Arrayable
{
    protected string $id;

    protected string $title = '';

    protected ?string $description = null;

    protected ?string $icon = null;

    protected ?string $route = null;

    protected ?string $url = null;

    protected ?string $permission = null;

    protected int $priority = 20;

    protected ?string $badge = null;

    public function __construct(string $id)
    {
        $this->id = $id;
        $this->title = ucfirst(str_replace(['-', '_'], ' ', $id));
    }

    public static function make(string $id): static
    {
        return new static($id);
    }

    public function setTitle(string $title): static
    {
        $this->title = $title;

        return $this;
    }

    public function setDescription(?string $description): static
    {
        $this->description = $description;

        return $this;
    }

    public function setIcon(?string $icon): static
    {
        $this->icon = $icon;

        return $this;
    }

    public function setRoute(?string $route): static
    {
        $this->route = $route;

        return $this;
    }

    public function setUrl(?string $url): static
    {
        $this->url = $url;

        return $this;
    }

    public function setPermission(?string $permission): static
    {
        $this->permission = $permission;

        return $this;
    }

    public function setPriority(int $priority): static
    {
        $this->priority = $priority;

        return $this;
    }

    public function setBadge(?string $badge): static
    {
        $this->badge = $badge;

        return $this;
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getPriority(): int
    {
        return $this->priority;
    }

    public function isAuthorized(): bool
    {
        if ($this->permission === null) {
            return true;
        }

        $user = auth()->user();
        if (! $user) {
            return false;
        }

        if (method_exists($user, 'hasRole') && ($user->hasRole('Super Admin') || $user->hasRole('Admin'))) {
            return true;
        }

        return Gate::allows($this->permission);
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'title' => is_string($this->title) ? __($this->title) : $this->title,
            'description' => $this->description ? __($this->description) : null,
            'icon' => $this->icon,
            'route' => $this->route,
            'url' => $this->url ?: ($this->route && \Route::has($this->route) ? route($this->route) : null),
            'permission' => $this->permission,
            'priority' => $this->priority,
            'badge' => $this->badge,
        ];
    }
}
