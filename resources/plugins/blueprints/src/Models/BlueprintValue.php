<?php

namespace Plugins\Blueprints\Models;

use App\Support\Traits\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Plugins\Blueprints\Registries\FieldTypeRegistry;

class BlueprintValue extends Model
{
    use Auditable, HasFactory;

    protected $table = 'blueprint_values';

    protected $fillable = [
        'field_id',
        'field_name',
        'model_type',
        'model_id',
        'value',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'field_id' => 'integer',
            'model_id' => 'integer',
        ];
    }

    public function field(): BelongsTo
    {
        return $this->belongsTo(BlueprintField::class, 'field_id');
    }

    public function model(): MorphTo
    {
        return $this->morphTo('model', 'model_type', 'model_id');
    }

    /**
     * Get the parsed/deserialized value using the corresponding FieldType.
     */
    public function getParsedValue(): mixed
    {
        if ($this->relationLoaded('field') && $this->field) {
            $fieldType = app(FieldTypeRegistry::class)->get($this->field->type);

            return $fieldType->deserialize($this->value, $this->field);
        }

        if (is_string($this->value) && (str_starts_with($this->value, '{') || str_starts_with($this->value, '['))) {
            $decoded = json_decode($this->value, true);
            if (json_last_error() === JSON_ERROR_NONE) {
                return $decoded;
            }
        }

        return $this->value;
    }
}
