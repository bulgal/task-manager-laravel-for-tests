<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\Task;
use App\Repositories\PersistenceException;
use App\Repositories\ProjectRepository;
use App\Repositories\TaskRepository;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use PDOException;

class TaskController extends Controller
{
    public function __construct(
        private readonly ProjectRepository $projectsRepository,
        private readonly TaskRepository $tasksRepository,
    ) {}

    public function home(Request $request): RedirectResponse|Response
    {
        $project = $this->projectsRepository->default();

        if ($project === null) {
            abort_if($request->expectsJson(), 404, 'No projects are available.');

            return response()->view('tasks', [
                'active' => null,
                'notification' => 'No projects are available.',
            ], 404);
        }

        return to_route('projects.show', $project->routeSegment());
    }

    public function index(string $project): View
    {
        $active = $this->requireProject($project);

        return view('tasks', [
            'active' => $active,
            'projects' => $this->projectsRepository->all(),
            'tasks' => $this->tasksRepository->ordered($active),
        ]);
    }

    public function store(Request $request, string $project): RedirectResponse|JsonResponse
    {
        $active = $this->requireProject($project);
        $name = $this->validatedName($request);

        try {
            $this->tasksRepository->create($active, $name);
        } catch (PersistenceException|PDOException $exception) {
            $response = $this->taskWriteErrorResponse($request, $active, $exception, 'The task could not be created.');

            return $response instanceof RedirectResponse ? $response->withInput(['name' => $name]) : $response;
        }

        return to_route('projects.show', $active->routeSegment());
    }

    public function edit(string $project, int $task): View
    {
        $active = $this->requireProject($project);

        return view('edit-task', ['active' => $active, 'task' => $this->requireTask($active, $task)]);
    }

    public function update(Request $request, string $project, int $task): RedirectResponse|JsonResponse
    {
        $active = $this->requireProject($project);
        $this->requireTask($active, $task);
        $name = $this->validatedName($request);

        try {
            $savedName = $this->tasksRepository->rename($active, $task, $name);
        } catch (PersistenceException|PDOException $exception) {
            return $this->taskWriteErrorResponse($request, $active, $exception, 'The task could not be renamed.');
        }

        if ($request->expectsJson()) {
            return response()->json(['name' => $savedName]);
        }

        return to_route('projects.show', $active->routeSegment());
    }

    public function destroy(Request $request, string $project, int $task): RedirectResponse|JsonResponse
    {
        $active = $this->requireProject($project);

        try {
            $this->tasksRepository->delete($active, $task);
        } catch (PersistenceException|PDOException $exception) {
            return $this->taskWriteErrorResponse($request, $active, $exception, 'The task could not be deleted.');
        }

        return to_route('projects.show', $active->routeSegment());
    }

    public function reorder(Request $request, string $project): RedirectResponse|JsonResponse|Response
    {
        $active = $this->requireProject($project);
        $order = $request->validate([
            'ids' => ['required', 'array', 'list'],
            'ids.*' => ['required', 'integer', 'min:1', 'distinct'],
        ]);


        try {
            $this->tasksRepository->reorder($active, $order['ids']);
        } catch (PersistenceException|PDOException $exception) {
            return $this->taskWriteErrorResponse($request, $active, $exception, 'The task order could not be saved.');
        }

        return response()->noContent();
    }

    private function requireProject(string $name): Project
    {
        $project = $this->projectsRepository->find($name);
        abort_if($project === null, 404, 'Project not found.');

        return $project;
    }

    private function requireTask(Project $project, int $id): Task
    {
        $task = $this->tasksRepository->find($project, $id);
        abort_if($task === null, 404, 'Task not found in this project.');

        return $task;
    }

    private function taskWriteErrorResponse(
        Request $request,
        Project $project,
        PersistenceException|PDOException $exception,
        string $message,
    ): RedirectResponse|JsonResponse {
        report($exception);

        return $request->expectsJson()
            ? response()->json(['message' => $message], 500)
            : to_route('projects.show', $project->routeSegment(), 303)->with('notification', $message);
    }

    private function validatedName(Request $request): string
    {
        return $request->validate(['name' => ['required', 'string', 'max:255']])['name'];
    }
}
