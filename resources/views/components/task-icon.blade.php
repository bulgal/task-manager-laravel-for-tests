@props(['name'])

<span class="task-icon d-inline-block align-text-bottom" style="--task-icon: url('{{ asset('vendor/bootstrap-icons-1.13.2/' . $name . '.svg') }}')"
    aria-hidden="true"></span>
