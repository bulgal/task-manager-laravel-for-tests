<?php

namespace Tests\Unit;

use App\Http\Controllers\TaskController;
use App\Models\Project;
use App\Models\Task;
use App\Repositories\ProjectRepository;
use App\Repositories\TaskRepository;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\MockObject\MockObject;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

final class TaskControllerTest extends TestCase
{
    private TaskRepository&MockObject $tasks;

    private Project $project;

    private TaskController $controller;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tasks = $this->createMock(TaskRepository::class);
        $this->project = new Project(['name' => 'Work']);
        $this->controller = new TaskController($this->createStub(ProjectRepository::class), $this->tasks);
    }

    public function test_index_passes_the_selected_project_and_its_ordered_tasks_to_the_view(): void
    {
        $projects = new Collection([$this->project]);
        $tasks = new Collection([new Task(['name' => 'Write tests'])]);
        $projectsRepository = $this->createMock(ProjectRepository::class);
        $projectsRepository->expects($this->once())->method('all')->willReturn($projects);
        $this->tasks->expects($this->once())->method('ordered')->with($this->project)->willReturn($tasks);
        $controller = new TaskController($projectsRepository, $this->tasks);

        $view = $controller->index($this->project);

        $this->assertSame('tasks', $view->name());
        $this->assertSame($this->project, $view->getData()['active']);
        $this->assertSame($projects, $view->getData()['projects']);
        $this->assertSame($tasks, $view->getData()['tasks']);
    }

    public function test_store_creates_a_task_and_redirects_to_its_project(): void
    {
        $request = Request::create('/projects/Work/tasks', 'POST', ['name' => 'Write tests']);
        $this->tasks->expects($this->once())->method('create')->with($this->project, 'Write tests');

        $response = $this->controller->store($request, $this->project);

        $this->assertSame(Response::HTTP_FOUND, $response->getStatusCode());
        $this->assertSame('/projects/Work', parse_url($response->getTargetUrl(), PHP_URL_PATH));
    }

    public function test_store_rejects_a_missing_name_without_creating_a_task(): void
    {
        $request = Request::create('/projects/Work/tasks', 'POST');
        $this->tasks->expects($this->never())->method('create');

        $this->expectException(ValidationException::class);

        $this->controller->store($request, $this->project);
    }

    public function test_update_returns_the_saved_name_in_json(): void
    {
        $request = Request::create('/projects/Work/tasks/7', 'PATCH', ['name' => 'New name']);
        $request->headers->set('Accept', 'application/json');
        $this->tasks->expects($this->once())->method('find')->with($this->project, 7)->willReturn(new Task());
        $this->tasks->expects($this->once())->method('rename')->with($this->project, 7, 'New name')->willReturn('Saved name');

        $response = $this->controller->update($request, $this->project, 7);

        $this->assertSame(Response::HTTP_OK, $response->getStatusCode());
        $this->assertSame(['name' => 'Saved name'], $response->getData(true));
    }

    public function test_update_returns_not_found_when_the_project_has_no_such_task(): void
    {
        $request = Request::create('/projects/Work/tasks/7', 'PATCH', ['name' => 'New name']);
        $this->tasks->expects($this->once())->method('find')->with($this->project, 7)->willReturn(null);
        $this->tasks->expects($this->never())->method('rename');

        $this->expectException(NotFoundHttpException::class);

        $this->controller->update($request, $this->project, 7);
    }

    public function test_destroy_deletes_the_task_and_redirects_to_its_project(): void
    {
        $request = Request::create('/projects/Work/tasks/7', 'DELETE');
        $this->tasks->expects($this->once())->method('delete')->with($this->project, 7);

        $response = $this->controller->destroy($request, $this->project, 7);

        $this->assertSame(Response::HTTP_FOUND, $response->getStatusCode());
        $this->assertSame('/projects/Work', parse_url($response->getTargetUrl(), PHP_URL_PATH));
    }

    public function test_reorder_passes_integer_values_to_the_repository_and_returns_no_content(): void
    {
        $request = Request::create('/projects/Work/tasks/order', 'PUT', [
            'task_id' => '7',
            'position' => '2',
            'previous_order' => ['7', '8'],
        ]);
        $this->tasks->expects($this->once())
            ->method('reorder')
            ->with($this->project, $this->identicalTo(7), $this->identicalTo(2), $this->identicalTo([7, 8]));

        $response = $this->controller->reorder($request, $this->project);

        $this->assertSame(Response::HTTP_NO_CONTENT, $response->getStatusCode());
    }
}
