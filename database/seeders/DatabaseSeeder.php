<?php

namespace Database\Seeders;

use App\Repositories\ProjectRepository;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(ProjectRepository $projectsRepository): void
    {
        $projectsRepository->ensureExists('Personal');
        $projectsRepository->ensureExists('Work');
    }
}
