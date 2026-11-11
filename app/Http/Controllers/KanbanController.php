<?php

namespace App\Http\Controllers;

use App\Http\Requests\Kanban\ReorderKanbanColumnsRequest;
use App\Http\Requests\Kanban\ReorderKanbanTasksRequest;
use App\Http\Requests\Kanban\StoreKanbanAttachmentRequest;
use App\Http\Requests\Kanban\StoreKanbanChecklistRequest;
use App\Http\Requests\Kanban\StoreKanbanColumnRequest;
use App\Http\Requests\Kanban\StoreKanbanCommentRequest;
use App\Http\Requests\Kanban\StoreKanbanTaskRequest;
use App\Http\Requests\Kanban\UpdateKanbanColumnRequest;
use App\Http\Requests\Kanban\UpdateKanbanTaskRequest;
use App\Models\KanbanColumn;
use App\Models\KanbanTask;
use App\Models\KanbanTaskAttachment;
use App\Models\KanbanTaskChecklist;
use App\Models\KanbanTaskComment;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class KanbanController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('kanban.view');

        $search = is_string($request->query('search')) ? trim($request->query('search')) : null;
        $priority = $request->query('priority');
        $assigneeId = $request->query('assignee_id');
        $tab = $request->query('tab') ?? $request->query('view');
        $view = in_array($tab, ['board', 'list', 'table'], true)
            ? $tab
            : 'board';

        $columns = KanbanColumn::query()
            ->orderBy('order', 'asc')
            ->with(['tasks' => function ($query) use ($search, $priority, $assigneeId) {
                $query->orderBy('order', 'asc')
                    ->with([
                        'assignees:id,uuid,name,email,avatar',
                        'comments.user:id,uuid,name,email,avatar',
                        'attachments.user:id,uuid,name,email,avatar',
                        'checklists',
                    ])
                    ->withCount(['comments', 'attachments', 'checklists']);

                if (! empty($search)) {
                    $query->where(function ($q) use ($search) {
                        $q->where('title', 'like', "%{$search}%")
                            ->orWhere('description', 'like', "%{$search}%");
                    });
                }

                if ($priority && in_array($priority, ['low', 'medium', 'high', 'urgent'], true)) {
                    $query->where('priority', $priority);
                }

                if (! empty($assigneeId) && $assigneeId !== 'all') {
                    $query->whereHas('assignees', function ($q) use ($assigneeId) {
                        $q->where('users.uuid', $assigneeId)
                            ->orWhere('users.id', is_numeric($assigneeId) ? (int) $assigneeId : 0);
                    });
                }
            }])
            ->get();

        $users = User::query()->where('is_active', true)
            ->select(['id', 'uuid', 'name', 'email', 'avatar'])
            ->orderBy('name', 'asc')
            ->get();

        return view('dashboard::pages.kanban.index', [
            'columns' => $columns,
            'users' => $users,
            'filters' => [
                'search' => $search ?? '',
                'priority' => $priority ?? 'all',
                'assignee_id' => $assigneeId ?? 'all',
                'tab' => $view,
                'view' => $view,
            ],
        ]);
    }

    public function storeTask(StoreKanbanTaskRequest $request): RedirectResponse
    {
        $this->authorize('kanban.create');

        $validated = $request->validated();

        $column = is_numeric($validated['column_id'])
            ? KanbanColumn::findOrFail((int) $validated['column_id'])
            : KanbanColumn::where('uuid', $validated['column_id'])->firstOrFail();

        $maxOrder = KanbanTask::where('column_id', $column->id)->max('order') ?? 0;

        $task = KanbanTask::create([
            'column_id' => $column->id,
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'priority' => $validated['priority'],
            'progress' => 0,
            'due_date' => $validated['due_date'] ?? null,
            'order' => $maxOrder + 1,
            'created_by' => $request->user()->id,
        ]);

        if (! empty($validated['assignee_ids'])) {
            $userIds = User::whereIn('uuid', $validated['assignee_ids'])->pluck('id');
            $task->assignees()->sync($userIds);
        }

        return redirect()->back()->with('success', __('kanban.task_created_success'));
    }

    public function updateTask(UpdateKanbanTaskRequest $request, KanbanTask $task): RedirectResponse
    {
        $this->authorize('kanban.edit');

        $validated = $request->validated();

        if (! empty($validated['column_id'])) {
            $column = is_numeric($validated['column_id'])
                ? KanbanColumn::findOrFail((int) $validated['column_id'])
                : KanbanColumn::where('uuid', $validated['column_id'])->firstOrFail();
            $task->column_id = $column->id;
        }

        $task->title = $validated['title'];
        $task->description = $validated['description'] ?? null;
        $task->priority = $validated['priority'];

        $totalChecklists = $task->checklists()->count();
        if ($totalChecklists > 0) {
            $completed = $task->checklists()->where('is_completed', true)->count();
            $task->progress = (int) round(($completed / $totalChecklists) * 100);
        } else {
            $task->progress = $task->progress ?? 0;
        }

        $task->due_date = $validated['due_date'] ?? null;
        $task->save();

        if (isset($validated['assignee_ids'])) {
            $userIds = User::whereIn('uuid', $validated['assignee_ids'])->pluck('id');
            $task->assignees()->sync($userIds);
        }

        return redirect()->back()->with('success', __('kanban.task_updated_success'));
    }

    public function destroyTask(KanbanTask $task): RedirectResponse
    {
        $this->authorize('kanban.delete');

        // Delete all associated attachment files from physical disk
        foreach ($task->attachments as $attachment) {
            $this->deleteAttachmentFile($attachment);
        }

        $task->delete();

        return redirect()->back()->with('success', __('kanban.task_deleted_success'));
    }

    public function reorderTasks(ReorderKanbanTasksRequest $request): RedirectResponse|JsonResponse
    {
        $this->authorize('kanban.edit');

        $validated = $request->validated();

        DB::transaction(function () use ($validated) {
            foreach ($validated['tasks'] as $item) {
                $task = is_numeric($item['id'])
                    ? KanbanTask::find($item['id'])
                    : (Str::isUuid($item['id']) ? KanbanTask::where('uuid', $item['id'])->first() : null);

                if (! $task) {
                    continue;
                }

                $columnId = $item['column_id'];
                if (! is_numeric($columnId)) {
                    $column = Str::isUuid($columnId) ? KanbanColumn::where('uuid', $columnId)->first() : null;
                    $columnId = $column?->id;
                }

                if ($columnId) {
                    $task->column_id = (int) $columnId;
                    $task->order = (int) $item['order'];
                    $task->save();
                }
            }
        });

        if ($request->wantsJson()) {
            return response()->json(['success' => true]);
        }

        return redirect()->back()->with('success', __('kanban.tasks_reordered_success'));
    }

    public function storeColumn(StoreKanbanColumnRequest $request): RedirectResponse
    {
        $this->authorize('kanban.create');

        $validated = $request->validated();

        $maxOrder = KanbanColumn::max('order') ?? 0;

        KanbanColumn::create([
            'name' => $validated['name'],
            'color' => $validated['color'] ?? '#64748b',
            'order' => $maxOrder + 1,
            'created_by' => $request->user()->id,
        ]);

        return redirect()->back()->with('success', __('kanban.column_created_success'));
    }

    public function updateColumn(UpdateKanbanColumnRequest $request, KanbanColumn $column): RedirectResponse
    {
        $this->authorize('kanban.edit');

        $validated = $request->validated();

        $column->update([
            'name' => $validated['name'],
            'color' => $validated['color'] ?? $column->color,
        ]);

        return redirect()->back()->with('success', __('kanban.column_updated_success'));
    }

    public function destroyColumn(KanbanColumn $column): RedirectResponse
    {
        $this->authorize('kanban.delete');

        // Delete attachments for tasks inside the column
        foreach ($column->tasks as $task) {
            foreach ($task->attachments as $attachment) {
                $this->deleteAttachmentFile($attachment);
            }
        }

        $column->delete();

        return redirect()->back()->with('success', __('kanban.column_deleted_success'));
    }

    public function reorderColumns(ReorderKanbanColumnsRequest $request): RedirectResponse|JsonResponse
    {
        $this->authorize('kanban.edit');

        $validated = $request->validated();

        DB::transaction(function () use ($validated) {
            foreach ($validated['columns'] as $item) {
                $column = is_numeric($item['id'])
                    ? KanbanColumn::find($item['id'])
                    : (Str::isUuid($item['id']) ? KanbanColumn::where('uuid', $item['id'])->first() : null);

                if ($column) {
                    $column->order = (int) $item['order'];
                    $column->save();
                }
            }
        });

        if ($request->wantsJson()) {
            return response()->json(['success' => true]);
        }

        return redirect()->back()->with('success', __('kanban.columns_reordered_success'));
    }

    public function storeComment(StoreKanbanCommentRequest $request, KanbanTask $task): RedirectResponse
    {
        $this->authorize('kanban.create');

        $validated = $request->validated();

        $task->comments()->create([
            'user_id' => $request->user()->id,
            'content' => $validated['content'],
        ]);

        return redirect()->back()->with('success', __('kanban.comment_added_success'));
    }

    public function destroyComment(Request $request, KanbanTaskComment $comment): RedirectResponse
    {
        $user = $request->user();
        $task = $comment->task;

        $isAuthor = $comment->user_id === $user->id;
        $isTaskCreator = $task && $task->created_by === $user->id;
        $canDelete = $user->can('kanban.delete') || $user->hasRole(['Admin', 'Super Admin', 'admin', 'super-admin']);

        if (! $isAuthor && ! $isTaskCreator && ! $canDelete) {
            abort(403, 'Ação não autorizada para este comentário.');
        }

        $comment->delete();

        return redirect()->back()->with('success', __('kanban.comment_deleted_success'));
    }

    public function storeAttachment(StoreKanbanAttachmentRequest $request, KanbanTask $task): RedirectResponse
    {
        $this->authorize('kanban.create');

        $file = $request->file('file');
        $path = $file->store('kanban-attachments', 'public');

        $task->attachments()->create([
            'user_id' => $request->user()->id,
            'file_name' => strip_tags($file->getClientOriginalName()),
            'file_path' => Storage::url($path),
            'file_size' => $file->getSize(),
            'file_type' => $file->getClientMimeType(),
        ]);

        return redirect()->back()->with('success', __('kanban.attachment_uploaded_success'));
    }

    public function destroyAttachment(Request $request, KanbanTaskAttachment $attachment): RedirectResponse
    {
        $user = $request->user();
        $task = $attachment->task;

        $isUploader = $attachment->user_id === $user->id;
        $isTaskCreator = $task && $task->created_by === $user->id;
        $canDelete = $user->can('kanban.delete') || $user->hasRole(['Admin', 'Super Admin', 'admin', 'super-admin']);

        if (! $isUploader && ! $isTaskCreator && ! $canDelete) {
            abort(403, 'Ação não autorizada para este anexo.');
        }

        $this->deleteAttachmentFile($attachment);
        $attachment->delete();

        return redirect()->back()->with('success', __('kanban.attachment_deleted_success'));
    }

    public function storeChecklist(StoreKanbanChecklistRequest $request, KanbanTask $task): RedirectResponse
    {
        $this->authorize('kanban.create');

        $validated = $request->validated();

        $maxOrder = $task->checklists()->max('order') ?? 0;

        $task->checklists()->create([
            'title' => $validated['title'],
            'order' => $maxOrder + 1,
            'is_completed' => false,
        ]);

        $this->recalculateTaskProgress($task);

        return redirect()->back()->with('success', __('kanban.checklist_added_success'));
    }

    public function toggleChecklist(KanbanTaskChecklist $checklist): RedirectResponse
    {
        $this->authorize('kanban.edit');

        $checklist->update([
            'is_completed' => ! $checklist->is_completed,
        ]);

        $task = $checklist->task;
        if ($task) {
            $this->recalculateTaskProgress($task);
        }

        return redirect()->back();
    }

    public function destroyChecklist(KanbanTaskChecklist $checklist): RedirectResponse
    {
        $this->authorize('kanban.delete');

        $task = $checklist->task;
        $checklist->delete();

        if ($task) {
            $this->recalculateTaskProgress($task);
        }

        return redirect()->back()->with('success', __('kanban.checklist_deleted_success'));
    }

    protected function recalculateTaskProgress(KanbanTask $task): void
    {
        $total = $task->checklists()->count();
        $completed = $task->checklists()->where('is_completed', true)->count();
        $progress = $total > 0 ? (int) round(($completed / $total) * 100) : 0;
        $task->update(['progress' => $progress]);
    }

    protected function deleteAttachmentFile(KanbanTaskAttachment $attachment): void
    {
        if ($attachment->file_path) {
            $relativePath = str_replace('/storage/', '', parse_url($attachment->file_path, PHP_URL_PATH) ?? '');
            if ($relativePath && Storage::disk('public')->exists($relativePath)) {
                Storage::disk('public')->delete($relativePath);
            }
        }
    }
}
