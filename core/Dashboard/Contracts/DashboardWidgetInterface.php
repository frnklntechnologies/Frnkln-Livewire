<?php

namespace Frnkln\Dashboard\Contracts;

use Illuminate\Contracts\Support\Arrayable;

interface DashboardWidgetInterface extends Arrayable
{
    public function getId(): string;

    public function getTitle(): string;

    public function getDescription(): ?string;

    public function getIcon(): ?string;

    /**
     * Width definition in standard grid columns or fraction (e.g. '1/3', '1/2', 'full').
     */
    public function getWidth(): string;

    public function getPriority(): int;

    public function getPermission(): ?string;

    /**
     * The Blade component identifier rendered in the dashboard widgets slot.
     */
    public function getComponent(): string;

    /**
     * Fetch the data payload needed by the widget.
     *
     * @return array<string, mixed>
     */
    public function getData(): array;

    public function isAuthorized(): bool;
}
