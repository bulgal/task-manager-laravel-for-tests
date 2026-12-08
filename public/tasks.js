const projectPicker = document.querySelector('#project-picker');
const list = document.querySelector('#task-list');
const error = document.querySelector('#order-error');
const status = document.querySelector('#order-status');
let dragged = null;
let saving = false;

for (const form of list.querySelectorAll('.inline-task-form')) {
    const row = form.closest('.task');
    const name = row.querySelector('.task-name');
    const edit = row.querySelector('[data-edit-task]');
    const deleteForm = row.querySelector('[data-delete-task]');
    const input = form.elements.namedItem('name');
    const cancel = form.querySelector('[type="button"]');
    const submit = form.querySelector('[type="submit"]');
    const feedback = form.querySelector('[role="alert"]');

    function setEditing(editing) {
        form.hidden = !editing;
        name.hidden = edit.hidden = deleteForm.hidden = editing;
        feedback.textContent = '';
        input.removeAttribute('aria-invalid');

        if (editing) {
            input.value = name.textContent;
            input.focus();
        } else {
            edit.focus();
        }
    }

    edit.addEventListener('click', (event) => {
        if (event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
        event.preventDefault();
        setEditing(true);
    });
    cancel.addEventListener('click', () => setEditing(false));

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (submit.disabled || form.hidden) return;

        input.readOnly = submit.disabled = cancel.disabled = true;
        feedback.textContent = '';
        input.removeAttribute('aria-invalid');

        try {
            const response = await fetch(form.action, {
                method: 'PATCH',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': form.elements.namedItem('_token').value,
                },
                body: JSON.stringify({ name: input.value }),
            });

            if (response.status === 422) {
                const result = await response.json();
                const message = result.errors?.name?.[0];
                if (message) {
                    feedback.textContent = message;
                    input.setAttribute('aria-invalid', 'true');
                    return;
                }
            }

            if (!response.ok) throw new Error('Rename failed');

            const result = await response.json();
            if (typeof result.name !== 'string') throw new Error('Missing saved name');

            name.textContent = result.name;
            setEditing(false);
        } catch {
            feedback.textContent = 'The name could not be confirmed. Try saving again.';
        } finally {
            input.readOnly = submit.disabled = cancel.disabled = false;
            if (!form.hidden) input.focus();
        }
    });
}

document.addEventListener('click', (event) => {
    if (!projectPicker.contains(event.target)) projectPicker.open = false;
});

projectPicker.addEventListener('keydown', (event) => {
    if (event.key !== 'Escape' || !projectPicker.open) return;

    projectPicker.open = false;
    projectPicker.querySelector('summary').focus();
});

function clearDropMarker() {
    list.querySelector('.drop-target')?.classList.remove('drop-target');
}

list.addEventListener('dragstart', (event) => {
    if (saving || !event.target.matches('.handle')) {
        event.preventDefault();
        return;
    }

    dragged = event.target.closest('.task');
    event.dataTransfer.effectAllowed = 'move';
    event.dataTransfer.setData('text/plain', dragged.dataset.id);
    dragged.classList.add('dragging');
});

list.addEventListener('dragover', (event) => {
    const target = event.target.closest('.task');
    clearDropMarker();
    if (!dragged || !target || target === dragged) return;

    event.preventDefault();
    event.dataTransfer.dropEffect = 'move';
    target.classList.add('drop-target');
});

list.addEventListener('dragend', () => {
    dragged?.classList.remove('dragging');
    dragged = null;
    clearDropMarker();
});

list.addEventListener('drop', async (event) => {
    const target = event.target.closest('.task');
    if (!dragged || !target || target === dragged) return;

    event.preventDefault();
    clearDropMarker();
    const previous = [...list.children];
    const movingDown = previous.indexOf(dragged) < previous.indexOf(target);

    if (movingDown) {
        target.after(dragged);
    } else {
        target.before(dragged);
    }
    dragged.classList.remove('dragging');
    dragged = null;
    saving = true;
    error.hidden = true;
    status.textContent = 'Saving order';
    list.setAttribute('aria-busy', 'true');

    try {
        const rows = [...list.children];
        const response = await fetch(list.dataset.orderUrl, {
            method: 'PUT',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            },
            body: JSON.stringify({ ids: rows.map((row) => row.dataset.id) }),
        });

        if (response.status !== 204) throw new Error('Order save failed');

        rows.forEach((row, index) => {
            const priority = row.querySelector('.priority');
            priority.textContent = index + 1;
            priority.setAttribute('aria-label', 'Priority ' + (index + 1));
        });
        status.textContent = 'Order saved';
    } catch {
        list.append(...previous);
        status.textContent = '';
        error.hidden = false;
    } finally {
        saving = false;
        list.removeAttribute('aria-busy');
    }
});
