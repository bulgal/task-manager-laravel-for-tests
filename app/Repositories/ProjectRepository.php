<?php

namespace App\Repositories;

use App\Models\Project;
use Illuminate\Database\Eloquent\Collection;

class ProjectRepository
{
    public function default(): Project
    {
        return Project::query()->where('name', 'General')->firstOrFail();
    }

    public function find(int $id): Project
    {
        return Project::query()->findOrFail($id);
    }

    public function all(): Collection
    {
        return Project::query()->orderBy('name')->get();
    }

    public function ensureExists(string $name): void
    {
        Project::query()->firstOrCreate(['name' => $name]);
    }
}
