<?php

namespace App\Models;

use App\Support\Traits\Auditable;
use App\Support\Traits\HasUuid;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class KanbanTask extends Model
{
    use Auditable, HasFactory, HasUuid, SoftDeletes;

    protected $fillable = [
        'uuid',
        'column_id',
        'title',
        'description',
        'priority',
        'progress',
        'due_date',
        'order',
        'created_by',
        'taskable_type',
        'taskable_id',
        'metadata',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'column_id' => 'integer',
            'created_by' => 'integer',
            'progress' => 'integer',
            'order' => 'integer',
            'due_date' => 'date:Y-m-d',
            'metadata' => 'array',
        ];
    }

    public function taskable(): MorphTo
    {
        return $this->morphTo();
    }

    public function column(): BelongsTo
    {
        return $this->belongsTo(KanbanColumn::class, 'column_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function assignees(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'kanban_task_assignees', 'task_id', 'user_id')
            ->withTimestamps();
    }

    public function comments(): HasMany
    {
        return $this->hasMany(KanbanTaskComment::class, 'task_id')->orderBy('created_at', 'asc');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(KanbanTaskAttachment::class, 'task_id')->orderBy('created_at', 'desc');
    }

    public function checklists(): HasMany
    {
        return $this->hasMany(KanbanTaskChecklist::class, 'task_id')->orderBy('order', 'asc');
    }
}
