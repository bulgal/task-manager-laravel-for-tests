<?php

namespace App\Repositories;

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
        throw new PersistenceException('The task insert was not confirmed.');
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

            if ($task->name !== $name && ! $task->update(['name' => $name])) {
                throw new PersistenceException('The task rename was not confirmed.');
            }

            return $task->name;
        });
    }

    public function delete(Project $project, int $id): void
    {
        DB::transaction(function () use ($project, $id): void {
            $locked = $this->lockProject($project);
            if (! $this->requireTask($locked, $id)->delete()) {
                throw new PersistenceException('The task deletion was not confirmed.');
            }

            $this->savePositions($this->ordered($locked));
        });
    }

    public function reorder(Project $project, array $ids): void
    {
        DB::transaction(function () use ($project, $ids): void {
            $locked = $this->lockProject($project);
            $tasks = $this->ordered($locked)->keyBy('id');

            if (count($ids) !== $tasks->count() || count(array_unique($ids)) !== count($ids)
                || array_diff($ids, $tasks->modelKeys())) {
                throw ValidationException::withMessages([
                    'ids' => 'The task list changed. Reload the saved list and try again.',
                ]);
            }

            $this->savePositions(array_map(fn (int $id): Task => $tasks->get($id), $ids));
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

    private function savePositions(iterable $tasks): void
    {
        $priority = 1;

        foreach ($tasks as $task) {
            if ($task->priority !== $priority && ! $task->update(['priority' => $priority])) {
                throw new PersistenceException('The task priority save was not confirmed.');
            }

            $priority++;
        }
    }
}
