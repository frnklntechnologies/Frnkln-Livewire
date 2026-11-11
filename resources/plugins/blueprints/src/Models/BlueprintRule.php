<?php

namespace Plugins\Blueprints\Models;

use App\Support\Traits\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BlueprintRule extends Model
{
    use Auditable, HasFactory;

    protected $table = 'blueprint_rules';

    protected $fillable = [
        'blueprint_id',
        'rule_group',
        'subject',
        'operator',
        'value',
    ];

    protected function casts(): array
    {
        return [
            'rule_group' => 'integer',
        ];
    }

    public function blueprint(): BelongsTo
    {
        return $this->belongsTo(Blueprint::class, 'blueprint_id');
    }
}
