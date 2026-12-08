<?php

namespace App\Repositories;

use App\Exceptions\PersistenceException;
use App\Models\Project;
use App\Models\Task;
use App\Support\UiText;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TaskRepository
{
    private const TASK_INSERT_UNCONFIRMED = 'The task insert was not confirmed.';
    private const TASK_RENAME_UNCONFIRMED = 'The task rename was not confirmed.';
    private const TASK_DELETE_UNCONFIRMED = 'The task deletion was not confirmed.';
    private const TASK_PRIORITY_SAVE_UNCONFIRMED = 'The task priority save was not confirmed.';

    public function ordered(Project $project): Collection
    {
        return $this->orderedTasks($project)->get();
    }

    public function find(Project $project, int $id): ?Task
    {
        return $project->tasks()->find($id);
    }

    public function create(Project $project, string $name): void
    {
        DB::transaction(function () use ($project, $name): void {
            $locked = $this->lockProject($project);
            $task = $locked->tasks()->create([
                'name' => $name,
                'priority' => (int) $locked->tasks()->max('priority') + 1,
            ]);

            if (!$task->exists) {
                throw new PersistenceException(self::TASK_INSERT_UNCONFIRMED);
            }
        });
    }

    public function rename(Project $project, int $id, string $name): string
    {
        return DB::transaction(function () use ($project, $id, $name): string {
            $locked = $this->lockProject($project);
            $task = $this->requireTask($locked, $id);

            if ($task->name !== $name && !$task->update(['name' => $name])) {
                throw new PersistenceException(self::TASK_RENAME_UNCONFIRMED);
            }

            return $task->name;
        });
    }

    public function delete(Project $project, int $id): void
    {
        DB::transaction(function () use ($project, $id): void {
            $locked = $this->lockProject($project);
            $task = $this->requireTask($locked, $id);
            if (!$task->delete()) {
                throw new PersistenceException(self::TASK_DELETE_UNCONFIRMED);
            }

            $locked->tasks()->where('priority', '>', $task->priority)->decrement('priority');
        });
    }

    /** @param list<int> $previousOrder */
    public function reorder(Project $project, int $id, int $position, array $previousOrder): void
    {
        DB::transaction(function () use ($project, $id, $position, $previousOrder): void {
            $locked = $this->lockProject($project);
            $task = $this->requireTask($locked, $id);
            $currentOrder = $this->orderedTasks($locked)->pluck('id')->all();

            if ($previousOrder !== $currentOrder) {
                throw ValidationException::withMessages([
                    'previous_order' => UiText::TASK_ORDER_CHANGED,
                ]);
            }

            if ($position < 1 || $position > count($currentOrder)) {
                throw ValidationException::withMessages([
                    'position' => UiText::TASK_POSITION_OUT_OF_RANGE,
                ]);
            }

            $from = $task->priority;
            if ($from === $position) {
                return;
            }

            if ($from < $position) {
                $locked->tasks()->whereBetween('priority', [$from + 1, $position])->decrement('priority');
            } else {
                $locked->tasks()->whereBetween('priority', [$position, $from - 1])->increment('priority');
            }

            if (!$task->update(['priority' => $position])) {
                throw new PersistenceException(self::TASK_PRIORITY_SAVE_UNCONFIRMED);
            }
        });
    }

    private function orderedTasks(Project $project): HasMany
    {
        return $project->tasks()->orderBy('priority')->orderBy('id');
    }

    private function lockProject(Project $project): Project
    {
        return Project::query()->lockForUpdate()->find($project->id)
            ?? throw new ModelNotFoundException(UiText::PROJECT_NOT_FOUND);
    }

    private function requireTask(Project $project, int $id): Task
    {
        return $this->find($project, $id)
            ?? throw new ModelNotFoundException(UiText::TASK_NOT_FOUND);
    }
}
