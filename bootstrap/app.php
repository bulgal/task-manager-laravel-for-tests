<?php

use App\Repositories\ProjectRepository;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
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
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api', 'api/*') || $request->expectsJson(),
        );

        $exceptions->render(function (NotFoundHttpException $exception, Request $request) {
            if ($request->expectsJson() || $request->is('api', 'api/*') || ! $request->hasSession()) {
                return null;
            }

            $name = $request->route('project');
            $projects = app(ProjectRepository::class);
            $project = is_string($name) && ! $request->routeIs('projects.show') ? $projects->find($name) : null;
            $project ??= $projects->default();
            $response = $project !== null
                ? to_route('projects.show', $project->routeSegment(), 303)
                : to_route('home', [], 303);

            return $response->with('notification', $exception->getMessage() ?: 'Page not found.');
        });
    })->create();
