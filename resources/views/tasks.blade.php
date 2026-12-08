@extends('layout')

@section('title', $active->name)

@push('scripts')
    <script src="{{ asset('tasks.js') . '?v=' . filemtime(public_path('tasks.js')) }}" defer></script>
@endpush

@section('content')
    <header class="heading">
        <details class="dropdown project-picker" id="project-picker">
            <summary class="dropdown-toggle project-toggle rounded">
                <h1>{{ $active->name }}<span class="visually-hidden">, switch project</span></h1>
            </summary>
            <ul class="dropdown-menu shadow-sm" aria-label="Projects">
                @foreach ($projects as $project)
                    <li>
                        <a @class(['dropdown-item', 'active' => $project->id === $active->id])
                            href="{{ route('projects.show', $project->id) }}"
                            @if ($project->id === $active->id) aria-current="page" @endif>{{ $project->name }}</a>
                    </li>
                @endforeach
            </ul>
        </details>
    </header>

    <form class="task-form border rounded p-3" method="post" action="{{ route('tasks.store', $active->id) }}">
        @csrf
        <label class="form-label" for="name">New task</label>
        <div class="form-row">
            <input class="form-control" id="name" name="name" value="{{ old('name') }}" placeholder="Enter a task name" required maxlength="255"
                @error('name') aria-invalid="true" aria-describedby="name-error" @enderror>
            <button class="btn btn-primary add-task" type="submit"><x-task-icon name="plus-lg" /> Add task</button>
        </div>
        @error('name') <p class="text-danger small mt-2 mb-0" id="name-error" role="alert">{{ $message }}</p> @enderror
    </form>

    <div class="list-heading">
        <h2>Tasks</h2>
        @if ($tasks->count() > 1)
            <p>Drag a handle to reorder</p>
        @endif
    </div>
    <div id="order-error" class="alert alert-danger" hidden>
        <p role="alert">The order could not be saved.</p>
        <a href="{{ route('projects.show', $active->id) }}">Reload saved list</a>
    </div>
    <p id="order-status" class="visually-hidden" role="status"></p>

    <ol class="tasks list-group" id="task-list" data-order-url="{{ route('tasks.order', $active->id) }}">
        @forelse ($tasks as $task)
            <li class="task list-group-item" data-id="{{ $task->id }}">
                @if ($tasks->count() > 1)
                    <span class="handle" draggable="true" title="Drag to reorder" aria-hidden="true"><x-task-icon name="grip-vertical" /></span>
                @endif
                <span class="priority badge" aria-label="Priority {{ $task->priority }}">{{ $task->priority }}</span>
                <span class="task-name">{{ $task->name }}</span>
                <a class="btn btn-sm btn-outline-secondary" data-edit-task href="{{ route('tasks.edit', [$active->id, $task->id]) }}"><x-task-icon name="pencil" /> Edit</a>
                <form data-delete-task method="post" action="{{ route('tasks.destroy', [$active->id, $task->id]) }}">
                    @csrf
                    @method('DELETE')
                    <button class="btn btn-sm btn-outline-danger" type="submit"><x-task-icon name="trash" /> Delete</button>
                </form>
                <form class="inline-task-form" action="{{ route('tasks.update', [$active->id, $task->id]) }}" method="post" hidden>
                    @csrf
                    @method('PATCH')
                    <label class="visually-hidden" for="task-name-{{ $task->id }}">Task name</label>
                    <div class="form-row">
                        <input class="form-control form-control-sm" id="task-name-{{ $task->id }}" name="name" required maxlength="255"
                            aria-describedby="task-error-{{ $task->id }}">
                        <button class="btn btn-sm btn-primary" type="submit"><x-task-icon name="check-lg" /> Save changes</button>
                        <button class="btn btn-sm btn-outline-secondary" type="button"><x-task-icon name="arrow-left" /> Cancel</button>
                    </div>
                    <p class="text-danger small mt-2 mb-0" id="task-error-{{ $task->id }}" role="alert"></p>
                </form>
            </li>
        @empty
            <li class="list-group-item text-body-secondary">No tasks yet.</li>
        @endforelse
    </ol>
@endsection
