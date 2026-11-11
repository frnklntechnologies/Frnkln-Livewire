<?php

namespace App\Support\Notifications;

class NotificationData
{
    /**
     * Create a new NotificationData instance.
     *
     * @param  array<string, mixed>  $data
     */
    public function __construct(
        public int|string $userId,
        public string $type,
        public string $title,
        public string $message,
        public ?string $icon = 'IconBell',
        public string $level = 'info',
        public ?string $actionUrl = null,
        public ?string $plugin = null,
        public ?string $entityType = null,
        public int|string|null $entityId = null,
        public array $data = [],
    ) {}

    /**
     * Fluent factory method.
     *
     * @param  array<string, mixed>  $data
     */
    public static function make(
        int|string $userId,
        string $type,
        string $title,
        string $message,
        ?string $icon = 'IconBell',
        string $level = 'info',
        ?string $actionUrl = null,
        ?string $plugin = null,
        ?string $entityType = null,
        int|string|null $entityId = null,
        array $data = [],
    ): self {
        return new self(
            userId: $userId,
            type: $type,
            title: $title,
            message: $message,
            icon: $icon,
            level: $level,
            actionUrl: $actionUrl,
            plugin: $plugin,
            entityType: $entityType,
            entityId: $entityId,
            data: $data,
        );
    }

    /**
     * Convert to array for database insertion.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'user_id' => (int) $this->userId,
            'type' => $this->type,
            'title' => $this->title,
            'message' => $this->message,
            'icon' => $this->icon,
            'level' => $this->level,
            'data' => $this->data,
            'action_url' => $this->actionUrl,
            'plugin' => $this->plugin,
            'entity_type' => $this->entityType,
            'entity_id' => $this->entityId !== null ? (int) $this->entityId : null,
        ];
    }
}
