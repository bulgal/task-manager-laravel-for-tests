<?php

namespace App\Repositories;

use App\Exceptions\PersistenceException;
use App\Models\Project;
use Illuminate\Database\Eloquent\Collection;

class ProjectRepository
{
    private const PROJECT_INSERT_UNCONFIRMED = 'The project insert was not confirmed.';

    public function default(): ?Project
    {
        return Project::query()->orderBy('id')->first();
    }

    public function find(string $name): ?Project
    {
        return Project::query()->where('name', $name)->first();
    }

    public function all(): Collection
    {
        return Project::query()->orderBy('name')->get();
    }

    public function ensureExists(string $name): void
    {
        $project = Project::query()->firstOrCreate(['name' => $name]);

        if (!$project->exists) {
            throw new PersistenceException(self::PROJECT_INSERT_UNCONFIRMED);
        }
    }
}
