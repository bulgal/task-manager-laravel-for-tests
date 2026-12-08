<?php

namespace App\Http\Controllers;

use App\Exceptions\PersistenceException;
use App\Models\Project;
use App\Models\Task;
use App\Repositories\ProjectRepository;
use App\Repositories\TaskRepository;
use App\Support\UiText;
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
    ) {
    }

    public function home(): RedirectResponse|Response
    {
        $project = $this->projectsRepository->default();

        if ($project === null) {
            return response()->view('tasks', [
                'active' => null,
                'notification' => UiText::NO_PROJECTS,
            ], Response::HTTP_NOT_FOUND);
        }

        return to_route('projects.show', $project->getNameForRoute());
    }

    public function index(Project $project): View
    {
        return view('tasks', [
            'active' => $project,
            'projects' => $this->projectsRepository->all(),
            'tasks' => $this->tasksRepository->ordered($project),
        ]);
    }

    public function store(Request $request, Project $project): RedirectResponse|JsonResponse
    {
        $name = $this->validatedName($request);

        try {
            $this->tasksRepository->create($project, $name);
        } catch (PersistenceException|PDOException $exception) {
            $response = $this->taskWriteErrorResponse($request, $project, $exception, UiText::TASK_CREATE_FAILED);

            return $response instanceof RedirectResponse ? $response->withInput(['name' => $name]) : $response;
        }

        return to_route('projects.show', $project->getNameForRoute());
    }

    public function update(Request $request, Project $project, int $task): RedirectResponse|JsonResponse
    {
        $this->requireTask($project, $task);
        $name = $this->validatedName($request);

        try {
            $savedName = $this->tasksRepository->rename($project, $task, $name);
        } catch (PersistenceException|PDOException $exception) {
            return $this->taskWriteErrorResponse($request, $project, $exception, UiText::TASK_RENAME_FAILED);
        }

        if ($request->expectsJson()) {
            return response()->json(['name' => $savedName]);
        }

        return to_route('projects.show', $project->getNameForRoute());
    }

    public function destroy(Request $request, Project $project, int $task): RedirectResponse|JsonResponse
    {

        try {
            $this->tasksRepository->delete($project, $task);
        } catch (PersistenceException|PDOException $exception) {
            return $this->taskWriteErrorResponse($request, $project, $exception, UiText::TASK_DELETE_FAILED);
        }

        return to_route('projects.show', $project->getNameForRoute());
    }

    public function reorder(Request $request, Project $project): RedirectResponse|JsonResponse|Response
    {
        $order = $request->validate([
            'task_id' => ['required', 'integer', 'min:1'],
            'position' => ['required', 'integer', 'min:1'],
            'previous_order' => ['required', 'array', 'list'],
            'previous_order.*' => ['required', 'integer', 'min:1'],
        ]);

        try {
            $this->tasksRepository->reorder(
                $project,
                (int) $order['task_id'],
                (int) $order['position'],
                array_map('intval', $order['previous_order']),
            );
        } catch (PersistenceException|PDOException $exception) {
            return $this->taskWriteErrorResponse($request, $project, $exception, UiText::TASK_ORDER_SAVE_FAILED);
        }

        return response()->noContent();
    }

    private function requireTask(Project $project, int $id): Task
    {
        $task = $this->tasksRepository->find($project, $id);
        abort_if($task === null, Response::HTTP_NOT_FOUND, UiText::TASK_NOT_FOUND);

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
            ? response()->json(['message' => $message], Response::HTTP_INTERNAL_SERVER_ERROR)
            : to_route('projects.show', $project->getNameForRoute(), Response::HTTP_SEE_OTHER)->with('notification', $message);
    }

    private function validatedName(Request $request): string
    {
        return $request->validate(['name' => ['required', 'string', 'max:255']])['name'];
    }
}
