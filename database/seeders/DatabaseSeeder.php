<?php

namespace Database\Seeders;

use App\Repositories\ProjectRepository;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(ProjectRepository $projects): void
    {
        $projects->ensureExists('General');
        $projects->ensureExists('Work');
    }
}
