@extends('layout')
@use('App\Support\UiText')

@section('title', $active?->name ?? UiText::TASKS)

@if ($active === null)
    @section('content')
        <h1>{{ UiText::TASKS }}</h1>
    @endsection
@else
@push('scripts')
    <script src="{{ asset('tasks.js') . '?v=' . filemtime(public_path('tasks.js')) }}" defer></script>
@endpush

@section('content')
    <header class="mb-4">
        <details class="dropdown project-picker" id="project-picker">
            <summary class="dropdown-toggle btn btn-light mw-100 text-start text-wrap text-break">
                <h1 class="d-inline h3">{{ $active->name }}<span class="visually-hidden">{{ UiText::SWITCH_PROJECT }}</span></h1>
            </summary>
            <ul class="dropdown-menu start-0 mw-100 mt-1 shadow-sm" aria-label="{{ UiText::PROJECTS }}">
                @foreach ($projects as $project)
                    <li>
                        <a @class(['dropdown-item text-wrap text-break', 'active' => $project->id === $active->id])
                            href="{{ route('projects.show', $project->getNameForRoute()) }}"
                            @if ($project->id === $active->id) aria-current="page" @endif>{{ $project->name }}</a>
                    </li>
                @endforeach
            </ul>
        </details>
    </header>

    <form class="bg-body-tertiary border rounded p-3" method="post" action="{{ route('tasks.store', $active->getNameForRoute()) }}">
        @csrf
        <label class="form-label" for="name">{{ UiText::NEW_TASK }}</label>
        <div class="d-grid d-sm-flex gap-2">
            <input class="form-control" id="name" name="name" value="{{ old('name') }}" placeholder="{{ UiText::ENTER_TASK_NAME }}" required maxlength="255"
                @error('name') aria-invalid="true" aria-describedby="name-error" @enderror>
            <button class="btn task-action add-task flex-shrink-0" type="submit"><x-task-icon name="plus-lg" /> {{ UiText::ADD_TASK }}</button>
        </div>
        @error('name') <p class="visually-hidden" id="name-error">{{ $message }}</p> @enderror
    </form>

    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mt-4 mb-2">
        <h2 class="h5 mb-0">{{ UiText::TASKS }}</h2>
        @if ($tasks->count() > 1)
            <p class="small text-body-secondary mb-0">{{ UiText::REORDER_HINT }}</p>
        @endif
    </div>
    <p id="order-status" class="visually-hidden" role="status"></p>

    <ol @class(['list-group', 'list-group-numbered' => $tasks->isNotEmpty()]) id="task-list"
        data-order-url="{{ route('tasks.order', $active->getNameForRoute()) }}">
        @forelse ($tasks as $task)
            <li class="task list-group-item d-flex flex-wrap align-items-center gap-2" data-id="{{ $task->id }}">
                @if ($tasks->count() > 1)
                    <span class="handle d-inline-flex p-1 user-select-none" draggable="true" title="{{ UiText::DRAG_TO_REORDER }}" aria-hidden="true"><x-task-icon name="grip-vertical" /></span>
                @endif
                <span class="task-name text-break">{{ $task->name }}</span>
                <button class="btn btn-sm btn-outline-secondary" type="button" data-edit-task hidden><x-task-icon name="pencil" /> {{ UiText::EDIT }}</button>
                <form data-delete-task method="post" action="{{ route('tasks.destroy', [$active->getNameForRoute(), $task->id]) }}">
                    @csrf
                    @method('DELETE')
                    <button class="btn btn-sm btn-outline-danger" type="submit"><x-task-icon name="trash" /> {{ UiText::DELETE }}</button>
                </form>
                <form class="inline-task-form" action="{{ route('tasks.update', [$active->getNameForRoute(), $task->id]) }}" method="post" hidden>
                    @csrf
                    @method('PATCH')
                    <label class="visually-hidden" for="task-name-{{ $task->id }}">{{ UiText::TASK_NAME }}</label>
                    <div class="d-grid d-sm-flex gap-2">
                        <input class="form-control form-control-sm" id="task-name-{{ $task->id }}" name="name" required maxlength="255"
                            aria-describedby="task-error-{{ $task->id }}">
                        <button class="btn btn-sm task-action save-task flex-shrink-0" type="submit"><x-task-icon name="check-lg" /> {{ UiText::SAVE_CHANGES }}</button>
                        <button class="btn btn-sm btn-outline-secondary flex-shrink-0" type="button"><x-task-icon name="arrow-left" /> {{ UiText::CANCEL }}</button>
                    </div>
                    <p class="visually-hidden" id="task-error-{{ $task->id }}" data-name-error></p>
                </form>
            </li>
        @empty
            <li class="list-group-item text-body-secondary">{{ UiText::NO_TASKS }}</li>
        @endforelse
    </ol>
@endsection
@endif
