<?php

namespace Plugins\Slider\Models;

use App\Support\Traits\Auditable;
use App\Support\Traits\HasUuid;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Cache;

class SliderItem extends Model
{
    use Auditable, HasFactory, HasUuid;

    protected $fillable = [
        'slider_id',
        'title',
        'description',
        'image',
        'url',
        'target',
        'order',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'slider_id' => 'integer',
            'order' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        $clearCache = function (SliderItem $item) {
            Cache::forget('theme_slider');
            if ($item->slider) {
                Cache::forget("theme_slider_{$item->slider->key}");
            }
        };

        static::saved($clearCache);
        static::deleted($clearCache);
    }

    public function slider(): BelongsTo
    {
        return $this->belongsTo(Slider::class);
    }
}
