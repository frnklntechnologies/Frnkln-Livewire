<?php

namespace Frnkln\Support\PanelSections;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Support\Facades\Gate;

class PanelSection implements Arrayable
{
    protected string $id;

    protected string $title = '';

    protected ?string $description = null;

    protected ?string $icon = null;

    protected ?string $permission = null;

    protected int $priority = 20;

    /** @var array<string, PanelSectionItem> */
    protected array $items = [];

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

    public function registerItem(PanelSectionItem $item): static
    {
        $this->items[$item->getId()] = $item;

        return $this;
    }

    public function removeItem(string $itemId): static
    {
        unset($this->items[$itemId]);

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
        $authorizedItems = array_filter(
            $this->items,
            fn (PanelSectionItem $item) => $item->isAuthorized()
        );

        usort($authorizedItems, fn (PanelSectionItem $a, PanelSectionItem $b) => $a->getPriority() <=> $b->getPriority());

        return [
            'id' => $this->id,
            'title' => is_string($this->title) ? __($this->title) : $this->title,
            'description' => $this->description ? __($this->description) : null,
            'icon' => $this->icon,
            'permission' => $this->permission,
            'priority' => $this->priority,
            'items' => array_map(fn (PanelSectionItem $item) => $item->toArray(), $authorizedItems),
        ];
    }
}
