@extends('layout')

@section('title', 'Edit task')

@section('content')
    <header class="heading">
        <h1>Edit task</h1>
        <a class="back-link" href="{{ route('projects.show', $active->id) }}"><x-task-icon name="arrow-left" /> Back to {{ $active->name }}</a>
    </header>
    <form class="task-form border rounded p-3" method="post" action="{{ route('tasks.update', [$active->id, $task->id]) }}">
        @csrf
        @method('PATCH')
        <label class="form-label" for="name">Task name</label>
        <div class="form-row">
            <input class="form-control" id="name" name="name" value="{{ old('name', $task->name) }}" required maxlength="255"
                @error('name') aria-invalid="true" aria-describedby="name-error" @enderror>
            <button class="btn btn-primary" type="submit"><x-task-icon name="check-lg" /> Save changes</button>
        </div>
        @error('name') <p class="text-danger small mt-2 mb-0" id="name-error" role="alert">{{ $message }}</p> @enderror
    </form>
@endsection
