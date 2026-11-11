<?php

namespace Plugins\Slider\Models;

use App\Support\Traits\Auditable;
use App\Support\Traits\HasUuid;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Cache;

class Slider extends Model
{
    use Auditable, HasFactory, HasUuid;

    protected $fillable = [
        'name',
        'key',
        'description',
        'status',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'name' => 'string',
            'key' => 'string',
            'status' => 'string',
        ];
    }

    protected static function booted(): void
    {
        $clearCache = function (Slider $slider) {
            Cache::forget('theme_slider');
            Cache::forget("theme_slider_{$slider->key}");
        };

        static::saved($clearCache);
        static::deleted($clearCache);
    }

    public function items(): HasMany
    {
        return $this->hasMany(SliderItem::class)->orderBy('order');
    }
}
