<?php

namespace Frnkln\Tables\Actions;

/**
 * Unified action value-object for row actions (edit/delete/view per row)
 * and bulk actions (delete selected, change status, etc). The `context`
 * discriminates the two on the frontend.
 *
 * URL templates may contain `{id}` for row actions; the frontend replaces
 * it at click time.
 */
class Action
{
    public const CONTEXT_ROW = 'row';

    public const CONTEXT_BULK = 'bulk';

    public const METHOD_GET = 'get';

    public const METHOD_POST = 'post';

    public const METHOD_PUT = 'put';

    public const METHOD_PATCH = 'patch';

    public const METHOD_DELETE = 'delete';

    protected string $name;

    protected ?string $label = null;

    protected string $context = self::CONTEXT_ROW;

    protected ?string $url = null;

    protected string $method = self::METHOD_GET;

    protected ?string $icon = null;

    protected ?string $variant = null;

    protected ?string $confirm = null;

    protected ?string $permission = null;

    protected ?string $group = null;

    protected array $payload = [];

    protected ?string $target = null;

    protected ?string $visibleWhen = null;

    public function __construct(string $name)
    {
        $this->name = $name;
    }

    public static function make(string $name): static
    {
        return new static($name);
    }

    public static function row(string $name): static
    {
        return (new static($name))->context(self::CONTEXT_ROW);
    }

    public static function bulk(string $name): static
    {
        return (new static($name))->context(self::CONTEXT_BULK);
    }

    public function context(string $context): static
    {
        $this->context = $context;

        return $this;
    }

    public function label(string $label): static
    {
        $this->label = $label;

        return $this;
    }

    public function url(string $url): static
    {
        $this->url = $url;

        return $this;
    }

    public function method(string $method): static
    {
        $this->method = strtolower($method);

        return $this;
    }

    public function icon(string $icon): static
    {
        $this->icon = $icon;

        return $this;
    }

    public function variant(string $variant): static
    {
        $this->variant = $variant;

        return $this;
    }

    public function confirm(string $message): static
    {
        $this->confirm = $message;

        return $this;
    }

    public function permission(string $permission): static
    {
        $this->permission = $permission;

        return $this;
    }

    /** Group label for submenu grouping in bulk actions dropdown. */
    public function group(string $group): static
    {
        $this->group = $group;

        return $this;
    }

    /** Extra payload merged into the request body (bulk actions). */
    public function payload(array $payload): static
    {
        $this->payload = $payload;

        return $this;
    }

    public function target(string $target): static
    {
        $this->target = $target;

        return $this;
    }

    public function openInNewTab(): static
    {
        return $this->target('_blank');
    }

    public function visibleWhen(string $key): static
    {
        $this->visibleWhen = $key;

        return $this;
    }

    public function getPermission(): ?string
    {
        return $this->permission;
    }

    public function getContext(): string
    {
        return $this->context;
    }

    public function isAuthorized(): bool
    {
        if (! $this->permission) {
            return true;
        }
        $user = auth()->user();

        return $user ? $user->can($this->permission) : false;
    }

    public function toArray(): array
    {
        return [
            'name' => $this->name,
            'label' => $this->label ?? ucfirst($this->name),
            'context' => $this->context,
            'url' => $this->url,
            'target' => $this->target,
            'visible_when' => $this->visibleWhen,
            'method' => $this->method,
            'icon' => $this->icon,
            'variant' => $this->variant,
            'confirm' => $this->confirm,
            'group' => $this->group,
            'payload' => (object) $this->payload,
        ];
    }
}
