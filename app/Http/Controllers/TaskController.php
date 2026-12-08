<?php

namespace App\Http\Controllers;

use App\Repositories\ProjectRepository;
use App\Repositories\TaskRepository;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class TaskController extends Controller
{
    public function __construct(
        private readonly ProjectRepository $projects,
        private readonly TaskRepository $tasks,
    ) {}

    public function home(): RedirectResponse
    {
        return to_route('projects.show', $this->projects->default()->id);
    }

    public function index(int $project): View
    {
        $active = $this->projects->find($project);

        return view('tasks', [
            'active' => $active,
            'projects' => $this->projects->all(),
            'tasks' => $this->tasks->ordered($active),
        ]);
    }

    public function store(Request $request, int $project): RedirectResponse
    {
        $active = $this->projects->find($project);
        $this->tasks->create($active, $this->validatedName($request));

        return to_route('projects.show', $project);
    }

    public function edit(int $project, int $task): View
    {
        $active = $this->projects->find($project);

        return view('edit-task', ['active' => $active, 'task' => $this->tasks->find($active, $task)]);
    }

    public function update(Request $request, int $project, int $task): RedirectResponse|JsonResponse
    {
        $active = $this->projects->find($project);
        $name = $this->validatedName($request);
        $this->tasks->rename($active, $task, $name);

        if ($request->expectsJson()) {
            return response()->json(['name' => $name]);
        }

        return to_route('projects.show', $project);
    }

    public function destroy(int $project, int $task): RedirectResponse
    {
        $this->tasks->delete($this->projects->find($project), $task);

        return to_route('projects.show', $project);
    }

    public function reorder(Request $request, int $project): Response
    {
        $active = $this->projects->find($project);
        $order = $request->validate([
            'ids' => ['required', 'array', 'list'],
            'ids.*' => ['required', 'integer', 'min:1', 'distinct'],
        ]);

        $this->tasks->reorder($active, $order['ids']);

        return response()->noContent();
    }

    private function validatedName(Request $request): string
    {
        return $request->validate(['name' => ['required', 'string', 'max:255']])['name'];
    }
}
