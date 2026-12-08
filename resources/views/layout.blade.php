@use('App\Support\UiText')
<!doctype html>
<html lang="en" data-bs-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title') · {{ UiText::APP_TITLE }}</title>
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap-5.3.9/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('tasks.css') . '?v=' . filemtime(public_path('tasks.css')) }}">
    @stack('scripts')
</head>
<body class="bg-body-tertiary px-3 py-3 py-sm-5">
    @php($popupMessage = $notification ?? session('notification') ?? $errors->first())
    <div id="error-popup" class="alert alert-danger fixed-top mx-auto mt-3 shadow text-break error-popup" @if ($popupMessage === '') hidden @endif>
        <span id="error-popup-message" role="alert">{{ $popupMessage }}</span>
        <a id="reload-saved-list" class="alert-link ms-2" href="{{ url()->current() }}" hidden>{{ UiText::RELOAD_SAVED_LIST }}</a>
        <button id="dismiss-error-popup" class="btn-close ms-2 align-middle" type="button" aria-label="{{ UiText::DISMISS_ERROR }}" hidden></button>
    </div>
    <main class="container workspace bg-body border rounded p-3 p-sm-4">
        @yield('content')
    </main>
</body>
</html>
