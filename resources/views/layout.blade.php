<!doctype html>
<html lang="en" data-bs-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title') · Task Manager</title>
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap-5.3.9/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('tasks.css') . '?v=' . filemtime(public_path('tasks.css')) }}">
    @stack('scripts')
</head>
<body>
    <main class="container workspace">
        <p class="brand">Task Manager</p>
        @yield('content')
    </main>
</body>
</html>
