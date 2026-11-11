<?php

namespace App\Models;

use App\Services\ThemeContextService;
use App\Support\Traits\Auditable;
use App\Support\Traits\HasUuid;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Menu extends Model
{
    use Auditable, HasFactory, HasUuid;

    protected $fillable = ['name', 'slug', 'location', 'is_active'];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function items(): HasMany
    {
        return $this->hasMany(MenuItem::class)->orderBy('order');
    }

    public function rootItems(): HasMany
    {
        return $this->hasMany(MenuItem::class)->whereNull('parent_id')->orderBy('order');
    }

    protected static function booted(): void
    {
        $clearCache = static fn () => ThemeContextService::clearMenuCaches();

        static::saved($clearCache);
        static::deleted($clearCache);
    }
}
