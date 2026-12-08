<?php

use App\Models\Project;
use App\Repositories\ProjectRepository;
use App\Support\UiText;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        //
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->map(fn (ModelNotFoundException $exception) => $exception->getModel() === Project::class
            ? new NotFoundHttpException(UiText::PROJECT_NOT_FOUND, $exception)
            : $exception);

        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api', 'api/*') || $request->expectsJson(),
        );

        $exceptions->render(function (NotFoundHttpException $exception, Request $request) {
            if ($request->expectsJson() || $request->is('api', 'api/*') || !$request->hasSession()) {
                return null;
            }

            $project = $request->route('project');
            if (!$project instanceof Project || $request->routeIs('projects.show')) {
                $project = app(ProjectRepository::class)->default();
            }
            $response = $project !== null
                ? to_route('projects.show', $project->getNameForRoute(), Response::HTTP_SEE_OTHER)
                : to_route('home', [], Response::HTTP_SEE_OTHER);

            return $response->with('notification', $exception->getMessage() ?: UiText::PAGE_NOT_FOUND);
        });
    })->create();
