<?php

namespace App\Repositories;

use App\Models\Project;
use App\Models\Task;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TaskRepository
{
    public function ordered(Project $project): Collection
    {
        return $project->tasks()->orderBy('priority')->orderBy('id')->get();
    }

    public function find(Project $project, int $id): Task
    {
        return $project->tasks()->findOrFail($id);
    }

    public function create(Project $project, string $name): void
    {
        DB::transaction(function () use ($project, $name): void {
            $locked = $this->lockProject($project);
            $locked->tasks()->create([
                'name' => $name,
                'priority' => (int) $locked->tasks()->max('priority') + 1,
            ]);
        });
    }

    public function rename(Project $project, int $id, string $name): void
    {
        $this->find($project, $id)->update(['name' => $name]);
    }

    public function delete(Project $project, int $id): void
    {
        DB::transaction(function () use ($project, $id): void {
            $locked = $this->lockProject($project);
            $this->find($locked, $id)->delete();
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
        return Project::query()->lockForUpdate()->findOrFail($project->id);
    }

    private function savePositions(iterable $tasks): void
    {
        $priority = 1;

        foreach ($tasks as $task) {
            if ($task->priority !== $priority) {
                $task->update(['priority' => $priority]);
            }

            $priority++;
        }
    }
}
