<?php

namespace Frnkln\Dashboard;

use Frnkln\Dashboard\Contracts\DashboardWidgetInterface;
use Illuminate\Support\Facades\Gate;

abstract class WidgetAbstract implements DashboardWidgetInterface
{
    protected string $id;

    protected string $title;

    protected ?string $description = null;

    protected ?string $icon = 'IconChartBar';

    protected string $width = '1/2';

    protected int $priority = 20;

    protected ?string $permission = null;

    protected string $component;

    public function getId(): string
    {
        return $this->id;
    }

    public function getTitle(): string
    {
        return __($this->title);
    }

    public function getDescription(): ?string
    {
        return $this->description ? __($this->description) : null;
    }

    public function getIcon(): ?string
    {
        return $this->icon;
    }

    public function getWidth(): string
    {
        return $this->width;
    }

    public function getPriority(): int
    {
        return $this->priority;
    }

    public function getPermission(): ?string
    {
        return $this->permission;
    }

    public function getComponent(): string
    {
        return $this->component;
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
            'id' => $this->getId(),
            'title' => $this->getTitle(),
            'description' => $this->getDescription(),
            'icon' => $this->getIcon(),
            'width' => $this->getWidth(),
            'priority' => $this->getPriority(),
            'component' => $this->getComponent(),
            'data' => $this->getData(),
        ];
    }
}
