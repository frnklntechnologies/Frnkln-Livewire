<?php

namespace App\Models;

use App\Support\Traits\Auditable;
use App\Support\Traits\HasUuid;
use Database\Factories\ThemeWidgetFactory;
use Frnkln\Themes\Widgets\WidgetManager;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * A widget placed in a theme widget area (see Frnkln\Themes\Widgets).
 *
 * @property int $id
 * @property string $uuid
 * @property string $theme
 * @property string $sidebar
 * @property string $widget
 * @property int $position
 * @property array<string, mixed>|null $settings
 */
class ThemeWidget extends Model
{
    /** @use HasFactory<ThemeWidgetFactory> */
    use Auditable, HasFactory, HasUuid, SoftDeletes;

    protected $fillable = ['theme', 'sidebar', 'widget', 'position', 'settings'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'position' => 'integer',
            'settings' => 'array',
        ];
    }

    protected static function booted(): void
    {
        $flush = fn () => app(WidgetManager::class)->flush();

        static::saved($flush);
        static::deleted($flush);
    }
}
