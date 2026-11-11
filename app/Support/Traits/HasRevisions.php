<?php

namespace App\Support\Traits;

use App\Models\Revision;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Facades\Auth;

/**
 * Snapshots a model's state to the `revisions` table whenever tracked
 * fields change. Restoring a revision is a normal update(), which itself
 * produces a new revision — so "undo of an undo" works naturally.
 *
 * Opt-in per model:
 *   use HasRevisions;
 *   protected array $revisionable = ['title', 'content', 'description'];
 *
 * If `$revisionable` is not defined, defaults to `$fillable` minus
 * common non-content columns (id, user/author/foreign keys, timestamps).
 *
 * Retention: the last `$revisionLimit` (default 20) are kept per model;
 * older revisions are pruned after each write.
 */
trait HasRevisions
{
    public static function bootHasRevisions(): void
    {
        // Capture on update: only when at least one tracked field actually changed.
        static::updated(function ($model) {
            $changed = array_keys($model->getChanges());
            $tracked = $model->revisionableFields();
            $intersect = array_intersect($changed, $tracked);

            if (empty($intersect)) {
                return;
            }

            $original = [];
            foreach ($tracked as $field) {
                $value = $model->getOriginal($field);
                if ($model->hasCast($field, ['array', 'json', 'object', 'collection']) && is_string($value)) {
                    $decoded = json_decode($value, true);
                    $value = json_last_error() === JSON_ERROR_NONE ? $decoded : $value;
                }
                $original[$field] = $value;
            }

            $model->writeRevision($original, 'auto:update');
        });
    }

    public function revisions(): MorphMany
    {
        return $this->morphMany(Revision::class, 'revisionable')->latest();
    }

    /**
     * Fields snapshotted into `revisions.data`. Override via `$revisionable`
     * property on the model.
     */
    public function revisionableFields(): array
    {
        if (property_exists($this, 'revisionable') && is_array($this->revisionable)) {
            return $this->revisionable;
        }

        $excluded = ['id', 'created_at', 'updated_at', 'deleted_at', 'user_id', 'author_id'];

        return array_values(array_diff($this->getFillable(), $excluded));
    }

    /**
     * Manually snapshot the current state of the model. Useful when you
     * want to mark a known-good version before a risky bulk edit.
     */
    public function createRevision(?string $summary = null): Revision
    {
        $data = [];
        foreach ($this->revisionableFields() as $field) {
            $data[$field] = $this->getAttribute($field);
        }

        return $this->writeRevision($data, $summary);
    }

    /**
     * Restore this model to the state captured in the given revision.
     * The restore itself triggers a normal `updated` event → a new
     * revision is created automatically.
     */
    public function revertToRevision(int $revisionId): bool
    {
        /** @var Revision|null $revision */
        $revision = $this->revisions()->whereKey($revisionId)->first();

        if (! $revision || ! is_array($revision->data)) {
            return false;
        }

        $fillable = array_flip($this->getFillable());
        $payload = array_intersect_key($revision->data, $fillable);

        return $this->update($payload);
    }

    protected function writeRevision(array $data, ?string $summary): Revision
    {
        $revision = $this->revisions()->create([
            'user_id' => Auth::id(),
            'data' => $data,
            'summary' => $summary,
        ]);

        $this->pruneRevisions();

        return $revision;
    }

    protected function pruneRevisions(): void
    {
        $limit = property_exists($this, 'revisionLimit') ? (int) $this->revisionLimit : 20;

        $ids = $this->revisions()
            ->orderByDesc('id')
            ->skip($limit)
            ->take(PHP_INT_MAX)
            ->pluck('id');

        if ($ids->isNotEmpty()) {
            Revision::whereIn('id', $ids)->delete();
        }
    }
}
