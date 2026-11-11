<?php

namespace App\Services;

use Illuminate\Support\Facades\File;

class IconService
{
    /**
     * Resolve the kebab-cased HugeIcon name for blade components.
     */
    public static function toHugeIcon(?string $name, string $fallback = 'folder-01'): string
    {
        if (empty($name)) {
            return $fallback;
        }

        $raw = trim($name);

        // Strip leading Icon or trailing Icon (e.g. IconHelpCircle -> HelpCircle, Folder01Icon -> Folder01)
        if (str_starts_with($raw, 'Icon') && strlen($raw) > 4) {
            $raw = substr($raw, 4);
        } elseif (str_ends_with($raw, 'Icon') && strlen($raw) > 4) {
            $raw = substr($raw, 0, -4);
        }

        // Convert PascalCase or snake_case to kebab-case
        $kebab = strtolower(preg_replace('/(?<!^)[A-Z]/', '-$0', $raw));
        $kebab = str_replace(['_', ' '], '-', $kebab);
        $kebab = preg_replace('/-+/', '-', $kebab);
        $kebab = trim($kebab, '-');

        // Review and replace bare 'circle'
        if ($kebab === 'circle') {
            return $fallback;
        }

        static $map = [
            'folder' => 'folder-01',
            'folder01' => 'folder-01',
            'folder-01' => 'folder-01',
            'folder-02' => 'folder-02',
            'folder-plus' => 'folder-add',
            'folder-add' => 'folder-add',
            'cloud-upload' => 'cloud-upload',
            'upload' => 'upload-01',
            'upload01' => 'upload-01',
            'upload-01' => 'upload-01',
            'layout-grid' => 'dashboard-square-01',
            'grid' => 'dashboard-square-01',
            'layout-list' => 'list-view',
            'list' => 'list-view',
            'file' => 'file-01',
            'file01' => 'file-01',
            'file-01' => 'file-01',
            'file-text' => 'file-02',
            'file-description' => 'file-02',
            'copy' => 'copy-01',
            'copy01' => 'copy-01',
            'copy-01' => 'copy-01',
            'download' => 'download-01',
            'download01' => 'download-01',
            'download-01' => 'download-01',
            'star' => 'star',
            'view' => 'view',
            'eye' => 'view',
            'view-off' => 'view-off',
            'eye-off' => 'view-off',
            'filter' => 'filter',
            'refresh' => 'refresh',
            'reload' => 'refresh',
            'search' => 'search-01',
            'search01' => 'search-01',
            'search-01' => 'search-01',
            'plus' => 'add-01',
            'plus-sign' => 'add-01',
            'add' => 'add-01',
            'add01' => 'add-01',
            'add-01' => 'add-01',
            'trash' => 'delete-02',
            'delete' => 'delete-02',
            'delete02' => 'delete-02',
            'delete-02' => 'delete-02',
            'edit' => 'pencil-edit-01',
            'pencil' => 'pencil-edit-01',
            'pencil-edit' => 'pencil-edit-01',
            'check' => 'tick-02',
            'tick' => 'tick-02',
            'tick-02' => 'tick-02',
            'tick02' => 'tick-02',
            'checkmark-badge-01' => 'checkmark-badge-01',
            'checkmark-circle' => 'checkmark-circle-01',
            'checkmark-circle-01' => 'checkmark-circle-01',
            'checkmark-circle-02' => 'checkmark-circle-02',
            'check-circle' => 'checkmark-circle-01',
            'close' => 'cancel-01',
            'cancel' => 'cancel-01',
            'cancel01' => 'cancel-01',
            'cancel-01' => 'cancel-01',
            'cancel-circle' => 'cancel-circle',
            'x' => 'cancel-01',
            'x-circle' => 'cancel-circle',
            'lock' => 'square-lock-01',
            'lock-key' => 'lock-key',
            'lock-keyhole' => 'lock-key',
            'unlock' => 'square-unlock-02',
            'news' => 'news-01',
            'newspaper' => 'news-01',
            'icon-news' => 'news-01',
            'article' => 'news-01',
            'sparkles' => 'sparkles',
            'arrow-left' => 'arrow-left-01',
            'arrow-right' => 'arrow-right-01',
            'arrow-up' => 'arrow-up-01',
            'arrow-down' => 'arrow-down-01',
            'chevron-left' => 'chevron-left',
            'chevron-right' => 'chevron-right',
            'chevron-down' => 'chevron-down',
            'chevron-up' => 'chevron-up',
            'arrow-left-right' => 'arrow-left-right',
            'arrow-up-down' => 'arrow-up-down',
            'chevron-double-left' => 'arrow-left-double',
            'chevron-double-right' => 'arrow-right-double',
            'clock' => 'clock-01',
            'clock01' => 'clock-01',
            'clock-01' => 'clock-01',
            'settings' => 'settings-01',
            'settings01' => 'settings-01',
            'settings-01' => 'settings-01',
            'floppy-disk' => 'floppy-disk',
            'save' => 'floppy-disk',
            'zoom-in' => 'zoom-in-area',
            'zoom-out' => 'zoom-out-area',
            'image' => 'image-01',
            'image01' => 'image-01',
            'send' => 'sent',
            'mail' => 'mail-01',
            'mail01' => 'mail-01',
            'mail-at-sign-01' => 'mail-at-sign-01',
            'mailatsign01' => 'mail-at-sign-01',
            'mailatsign01icon' => 'mail-at-sign-01',
            'mail-at-sign-01-icon' => 'mail-at-sign-01',
            'mail-at-sign' => 'mail-at-sign-01',
            'mail-settings' => 'mail-at-sign-01',
            'mailsettings' => 'mail-at-sign-01',
            'bot' => 'bot',
            'boticon' => 'bot',
            'bot-icon' => 'bot',
            'user' => 'user',
            'user-plus' => 'user-add-01',
            'userplus' => 'user-add-01',
            'user-add' => 'user-add-01',
            'user-add-01' => 'user-add-01',
            'user-edit' => 'user-edit-01',
            'user-edit-01' => 'user-edit-01',
            'user-remove' => 'user-remove-01',
            'user-remove-01' => 'user-remove-01',
            'user-shield' => 'user-shield-01',
            'user-shield-01' => 'user-shield-01',
            'users' => 'user-multiple-03',
            'usersicon' => 'user-multiple-03',
            'users-icon' => 'user-multiple-03',
            'user-multiple-03' => 'user-multiple-03',
            'user-group' => 'user-group',
            'user-check' => 'user-check-01',
            'shield' => 'shield-01',
            'shield-01' => 'shield-01',
            'shield-check' => 'security-check',
            'shieldcheck' => 'security-check',
            'security-check' => 'security-check',
            'shield-lock' => 'security-lock',
            'shieldlock' => 'security-lock',
            'security-lock' => 'security-lock',
            'shield-off' => 'shield-ban',
            'shieldoff' => 'shield-ban',
            'shield-ban' => 'shield-ban',
            'security-block' => 'security-block',
            'shield-plus' => 'shield-plus',
            'shieldplus' => 'shield-plus',
            'shield-minus' => 'shield-minus',
            'shieldminus' => 'shield-minus',
            'shield-key' => 'shield-key',
            'login' => 'login-01',
            'login-01' => 'login-01',
            'login01' => 'login-01',
            'bell' => 'notification-01',
            'notification' => 'notification-01',
            'notification01' => 'notification-01',
            'notification-01' => 'notification-01',
            'key' => 'key-01',
            'key01' => 'key-01',
            'key-01' => 'key-01',
            'database' => 'database-01',
            'database01' => 'database-01',
            'server' => 'server-stack-01',
            'server-01' => 'server-stack-01',
            'server01' => 'server-stack-01',
            'server-stack-01' => 'server-stack-01',
            'wrench' => 'wrench-01',
            'wrench-01' => 'wrench-01',
            'wrench01' => 'wrench-01',
            'help-circle' => 'help-circle',
            'question' => 'help-circle',
            'info' => 'information-circle',
            'info-circle' => 'information-circle',
            'infocircle' => 'information-circle',
            'information-circle' => 'information-circle',
            'alert-circle' => 'alert-circle',
            'alert' => 'alert-01',
            'alert-02' => 'alert-02',
            'alert-triangle' => 'alert-02',
            'link' => 'link-01',
            'external-link' => 'link-square-01',
            'link-square-01' => 'link-square-01',
            'tag' => 'tag-01',
            'tag01' => 'tag-01',
            'tags' => 'tag-01',
            'logout' => 'logout-01',
            'log-out' => 'logout-01',
            'logout-01' => 'logout-01',
            'sun' => 'sun-01',
            'sun01' => 'sun-01',
            'sun-01' => 'sun-01',
            'moon' => 'moon-02',
            'moon02' => 'moon-02',
            'moon-02' => 'moon-02',
            'layers' => 'layers-01',
            'terminal' => 'terminal',
            'globe' => 'globe-02',
            'code' => 'code',
            'credit-card' => 'credit-card',
            'phone' => 'call-02',
            'calendar' => 'calendar-03',
            'calendar01' => 'calendar-01',
            'calendar03' => 'calendar-03',
            'palette' => 'paint-board',
            'paint-board' => 'paint-board',
            'paintboard' => 'paint-board',
            'sliders' => 'sliders-horizontal',
            'slider' => 'sliders-horizontal',
            'share' => 'share-01',
            'more-vertical' => 'more-vertical',
            'more-horizontal' => 'more-horizontal',
            'archive' => 'archive-01',
            'package' => 'package',
            'unfold-more' => 'unfold-more',
            'chevrons-up-down' => 'unfold-more',
            'loading-03' => 'loading-03',
            'sort-by-up-01' => 'sort-by-up-01',
            'sort-by-down-01' => 'sort-by-down-01',
            'layout-2-column' => 'layout-2-column',
            'arrow-left-double' => 'arrow-left-double',
            'arrow-right-double' => 'arrow-right-double',
            'circle-lock-minus-01' => 'circle-lock-minus-01',
            'message-circle' => 'message-01',
            'circle-dot' => 'circle-dot',
            'helpcircle' => 'help-circle',
            'home' => 'home-04',
            'home04' => 'home-04',
            'home-04' => 'home-04',
            'analytics' => 'analytics-01',
            'analytics01' => 'analytics-01',
            'analytics-01' => 'analytics-01',
            'bookopen' => 'book-open-01',
            'bookopen01' => 'book-open-01',
            'book-open' => 'book-open-01',
            'menu' => 'menu-01',
            'menu01' => 'menu-01',
            'menu-01' => 'menu-01',
            'menu2' => 'menu-01',
            'menu-2' => 'menu-01',
            'menu-02' => 'menu-02',
            'folder-edit' => 'folder-edit',
            'folder-minus' => 'folder-minus',
            'folder-check' => 'folder-check',
            'folder-x' => 'folder-remove',
            'folder-remove' => 'folder-remove',
            'folder-share' => 'folder-transfer',
            'folder-transfer' => 'folder-transfer',
            'file-add' => 'file-add',
            'file-edit' => 'file-edit',
            'file-sync' => 'file-sync',
            'file-remove' => 'file-remove',
            'photo' => 'image-01',
            'photo-edit' => 'image-crop',
            'image-upload' => 'image-upload',
            'image-crop' => 'image-crop',
            'image-delete' => 'image-delete-01',
            'image-delete-01' => 'image-delete-01',
            'trash-x' => 'delete-02',
            'rotate-clockwise' => 'rotate-clockwise',
            'aperture' => 'folder-edit',
            'mail-receive' => 'mail-receive-01',
            'mail-receive-01' => 'mail-receive-01',
            'camera-lens' => 'camera-lens',
            'cameralens' => 'camera-lens',
            'cameralensicon' => 'camera-lens',
            'custom-field' => 'custom-field',
            'customfield' => 'custom-field',
            'customfieldicon' => 'custom-field',
            'gallery-thumbnails' => 'gallery-thumbnails',
            'gallerythumbnails' => 'gallery-thumbnails',
            'gallerythumbnailsicon' => 'gallery-thumbnails',
            'block-game' => 'block-game',
            'blockgame' => 'block-game',
            'blockgameicon' => 'block-game',
            'plugin' => 'block-game',
            'plugins' => 'block-game',
            'puzzle' => 'block-game',
            'monitor' => 'monitor',
            'monitoricon' => 'monitor',
            'monitor-icon' => 'monitor',
            'computer' => 'computer',
            'password' => 'square-lock-02',
            'passwordicon' => 'square-lock-02',
            'password-icon' => 'square-lock-02',
            'lock-password' => 'lock-password',
            'lockpassword' => 'lock-password',
            'square-lock-password' => 'square-lock-password',
            'square-lock-02' => 'square-lock-02',
            'squarelock02' => 'square-lock-02',
            'lockkeyhole' => 'square-lock-02',
            'lock-keyhole' => 'square-lock-02',
            'senha' => 'square-lock-02',
            'alterar-senha' => 'square-lock-02',
            'two-factor' => 'finger-access',
            'twofactor' => 'finger-access',
            'two-factor-icon' => 'finger-access',
            'twofactoricon' => 'finger-access',
            'two-factor-access' => 'finger-access',
            'twofactoraccess' => 'finger-access',
            '2fa' => 'finger-access',
            'shield-key' => 'shield-key',
            'shieldkey' => 'shield-key',
            'finger-access' => 'finger-access',
            'fingeraccess' => 'finger-access',
            'autenticacao' => 'finger-access',
            'autenticacao-em-dois-fatores' => 'finger-access',
        ];

        if (isset($map[$kebab])) {
            return $map[$kebab];
        }

        // Add dash before trailing digits, e.g. home04 -> home-04
        $withDashes = preg_replace('/([a-z])(\d+)/', '$1-$2', $kebab);
        if (isset($map[$withDashes])) {
            return $map[$withDashes];
        }

        $svgBase = base_path('vendor/afatmustafa/blade-hugeicons/resources/svg');
        if (File::exists("{$svgBase}/{$withDashes}.svg")) {
            return $withDashes;
        }
        if (File::exists("{$svgBase}/{$kebab}.svg")) {
            return $kebab;
        }
        if (File::exists("{$svgBase}/{$withDashes}-01.svg")) {
            return "{$withDashes}-01";
        }
        if (File::exists("{$svgBase}/{$kebab}-01.svg")) {
            return "{$kebab}-01";
        }

        return $fallback;
    }

    /**
     * Resolve the HugeIcon name most appropriate for a notification based on its type, explicit icon, level, and plugin.
     */
    public static function resolveNotificationIcon(
        ?string $type = null,
        ?string $icon = null,
        string $level = 'info',
        ?string $plugin = null,
    ): string {
        $normalizedType = strtolower(trim((string) $type));
        $normalizedPlugin = strtolower(trim((string) $plugin));

        $byType = match ($normalizedType) {
            // Security & Authentication
            'system.security.login' => 'login-01',
            'system.security.logout' => 'logout-01',
            'system.security.password_changed' => 'lock-password',
            'system.security.password_reset' => 'key-01',
            'system.security.2fa_enabled' => 'finger-access',
            'system.security.2fa_disabled' => 'shield-ban',

            // Pages
            'content.page.created' => 'file-add',
            'content.page.updated' => 'file-edit',
            'content.page.bulk_updated' => 'file-sync',
            'content.page.deleted', 'content.page.bulk_deleted' => 'delete-02',

            // Menus
            'system.menu.created', 'system.menu.updated' => 'menu-01',
            'system.menu.deleted' => 'delete-02',

            // Users
            'system.user.created' => 'user-add-01',
            'system.user.updated' => 'user-edit-01',
            'system.user.deleted', 'system.user.bulk_deleted' => 'user-remove-01',

            // Roles & Permissions
            'system.role.created' => 'shield-plus',
            'system.role.updated' => 'security-check',
            'system.role.deleted' => 'shield-minus',

            // System & Maintenance
            'system.maintenance.activated' => 'wrench-01',
            'system.maintenance.deactivated' => 'checkmark-circle-02',
            'system.broadcast' => 'notification-01',

            // Blueprints
            'content.blueprints.created', 'content.blueprints.updated' => 'custom-field',
            'content.blueprints.status_updated', 'content.blueprints.bulk_status' => 'checkmark-circle-02',
            'content.blueprints.deleted', 'content.blueprints.bulk_deleted' => 'delete-02',

            // Blog (Posts & Categories)
            'content.post.created', 'content.post.published', 'content.post.updated', 'content.post.bulk_status_updated', 'blog.post.published' => 'news-01',
            'content.post.deleted', 'content.post.bulk_deleted' => 'delete-02',
            'content.blog.category_created' => 'folder-add',
            'content.blog.category_updated' => 'folder-edit',
            'content.blog.category_deleted' => 'folder-remove',

            // Media Manager (Files & Folders)
            'content.media.uploaded' => 'image-upload',
            'content.media.updated' => 'image-01',
            'content.media.image_edited' => 'image-crop',
            'content.media.trashed', 'content.media.bulk_trashed' => 'delete-02',
            'content.media.restored', 'content.media.bulk_restored' => 'rotate-clockwise',
            'content.media.deleted', 'content.media.bulk_deleted', 'content.media.trash_emptied' => 'image-delete-01',
            'content.media.bulk_updated' => 'folder-transfer',
            'content.media.folder_created' => 'folder-add',
            'content.media.folder_updated' => 'folder-edit',
            'content.media.folder_trashed' => 'folder-minus',
            'content.media.folder_restored' => 'folder-check',
            'content.media.folder_deleted' => 'folder-remove',

            // Slider
            'content.slider.created', 'content.slider.updated' => 'gallery-thumbnails',
            'content.slider.deleted' => 'delete-02',

            // Contacts
            'content.contact.created', 'contacts.submitted' => 'mail-receive-01',

            // Members
            'content.member.created' => 'user-add-01',
            'content.member.updated' => 'user-edit-01',
            'content.member.deleted' => 'user-remove-01',

            default => null,
        };

        if ($byType !== null) {
            return $byType;
        }

        $levelFallback = match ($level) {
            'success' => 'tick-02',
            'warning' => 'alert-02',
            'error', 'danger' => 'alert-circle',
            default => 'information-circle',
        };

        $trimmedIcon = trim((string) $icon);
        if ($trimmedIcon !== '' && ! in_array($trimmedIcon, ['IconBell', 'IconInfo'], true)) {
            $resolved = self::toHugeIcon($trimmedIcon, '');
            if ($resolved !== '') {
                return $resolved;
            }
        }

        $byPattern = match (true) {
            str_ends_with($normalizedType, '.deleted') || str_ends_with($normalizedType, '.bulk_deleted') || str_ends_with($normalizedType, '.trashed') => 'delete-02',
            str_contains($normalizedType, 'login') => 'login-01',
            str_contains($normalizedType, 'password') => 'lock-password',
            str_contains($normalizedType, '2fa') => 'finger-access',
            $normalizedPlugin === 'contacts' || str_contains($normalizedType, 'contact') => 'mail-receive-01',
            $normalizedPlugin === 'blog' || str_contains($normalizedType, 'post') || str_contains($normalizedType, 'blog') => 'news-01',
            $normalizedPlugin === 'blueprints' || str_contains($normalizedType, 'blueprint') => 'custom-field',
            $normalizedPlugin === 'media-manager' || $normalizedPlugin === 'media' || str_contains($normalizedType, 'media') => 'image-01',
            $normalizedPlugin === 'slider' || str_contains($normalizedType, 'slider') => 'gallery-thumbnails',
            $normalizedPlugin === 'members' || str_contains($normalizedType, 'member') => 'user-multiple-03',
            str_contains($normalizedType, 'page') => 'file-02',
            str_contains($normalizedType, 'menu') => 'menu-01',
            str_contains($normalizedType, 'role') => 'security-check',
            str_contains($normalizedType, 'user') => 'user',
            str_contains($normalizedType, 'security') => 'shield-01',
            default => null,
        };

        if ($byPattern !== null) {
            return $byPattern;
        }

        if ($trimmedIcon !== '') {
            return self::toHugeIcon($trimmedIcon, $levelFallback);
        }

        return $levelFallback;
    }

    /**
     * Render the complete SVG tag.
     */
    public static function render(string $name, int|string $size = 16, int|float|string $strokeWidth = 2, mixed $attributes = null): string
    {
        $hugeName = self::toHugeIcon($name, 'folder-01');
        $svgFile = base_path("vendor/afatmustafa/blade-hugeicons/resources/svg/{$hugeName}.svg");

        $style = is_numeric($size) ? "width: {$size}px; height: {$size}px;" : '';
        $attrString = $attributes ? (string) $attributes : '';

        if (File::exists($svgFile)) {
            $svg = File::get($svgFile);
            if ($style || $attrString) {
                $svg = preg_replace('/<svg\b/', '<svg style="'.$style.'" '.$attrString, $svg, 1);
            }

            return $svg;
        }

        // Contextual fallback: folder icon
        $folderSvg = base_path('vendor/afatmustafa/blade-hugeicons/resources/svg/folder-01.svg');
        if (File::exists($folderSvg)) {
            $svg = File::get($folderSvg);
            if ($style || $attrString) {
                $svg = preg_replace('/<svg\b/', '<svg style="'.$style.'" '.$attrString, $svg, 1);
            }

            return $svg;
        }

        return '';
    }
}
