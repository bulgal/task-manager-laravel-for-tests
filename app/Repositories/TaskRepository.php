<?php

namespace App\Repositories;

use App\Exceptions\PersistenceException;
use App\Models\Project;
use App\Models\Task;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TaskRepository
{
    public function ordered(Project $project): Collection
    {
        return $project->tasks()->orderBy('priority')->orderBy('id')->get();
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
                throw new PersistenceException('The task insert was not confirmed.');
            }
        });
    }

    public function rename(Project $project, int $id, string $name): string
    {
        return DB::transaction(function () use ($project, $id, $name): string {
            $locked = $this->lockProject($project);
            $task = $this->requireTask($locked, $id);

            if ($task->name !== $name && !$task->update(['name' => $name])) {
                throw new PersistenceException('The task rename was not confirmed.');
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
                throw new PersistenceException('The task deletion was not confirmed.');
            }

            $locked->tasks()->where('priority', '>', $task->priority)->decrement('priority');
        });
    }

    public function reorder(Project $project, int $id, int $position): void
    {
        DB::transaction(function () use ($project, $id, $position): void {
            $locked = $this->lockProject($project);
            $task = $this->requireTask($locked, $id);
            $from = $task->priority;

            if ($position < 1 || $position > $locked->tasks()->count()) {
                throw ValidationException::withMessages([
                    'position' => 'The task position is outside the current list.',
                ]);
            }

            if ($from === $position) {
                return;
            }

            if ($from < $position) {
                $locked->tasks()->whereBetween('priority', [$from + 1, $position])->decrement('priority');
            } else {
                $locked->tasks()->whereBetween('priority', [$position, $from - 1])->increment('priority');
            }

            if (!$task->update(['priority' => $position])) {
                throw new PersistenceException('The task priority save was not confirmed.');
            }
        });
    }

    private function lockProject(Project $project): Project
    {
        return Project::query()->lockForUpdate()->find($project->id)
            ?? throw new ModelNotFoundException('Project not found.');
    }

    private function requireTask(Project $project, int $id): Task
    {
        return $this->find($project, $id)
            ?? throw new ModelNotFoundException('Task not found in this project.');
    }
}
