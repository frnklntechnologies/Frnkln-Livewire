<?php

namespace Plugins\Faq\Models;

use App\Support\Traits\Auditable;
use App\Support\Traits\HasUuid;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class FaqCategory extends Model
{
    use Auditable, HasFactory, HasUuid, SoftDeletes;

    protected $table = 'faq_categories';

    protected $fillable = [
        'name',
        'slug',
        'description',
        'order',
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
            'order' => 'integer',
        ];
    }

    public function faqs(): HasMany
    {
        return $this->hasMany(FaqItem::class, 'category_id')->orderBy('order');
    }
}
