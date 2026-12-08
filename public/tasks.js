const popup = document.querySelector('#error-popup');
const popupMessage = document.querySelector('#error-popup-message');
const reloadSavedList = document.querySelector('#reload-saved-list');
const orderErrorKey = 'order-error:' + location.pathname;
const taskList = document.querySelector('#task-list');

const HTTP_NO_CONTENT = 204;
const HTTP_NOT_FOUND = 404;
const HTTP_UNPROCESSABLE_ENTITY = 422;

const RENAME_ERROR = 'The name could not be confirmed. Try saving again.';
const ORDER_SAVE_ERROR = 'The task order could not be saved.';
const SAVING_ORDER = 'Saving order';
const ORDER_SAVED = 'Order saved';
const LIST_RELOADED = 'The task list changed. The saved list has been reloaded.';

setupErrorPopup();
setupProjectPicker();
taskList.querySelectorAll('.inline-task-form').forEach(setupTaskEditor);
setupTaskOrdering(taskList);

function sendJson(url, method, data) {
    return fetch(url, {
        method,
        headers: {
            Accept: 'application/json',
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
        },
        body: JSON.stringify(data),
    });
}

function responseMessage(result, fallback) {
    return typeof result?.message === 'string' && result.message.trim() ? result.message : fallback;
}

function setupErrorPopup() {
    const dismissPopup = document.querySelector('#dismiss-error-popup');
    dismissPopup.hidden = false;
    dismissPopup.addEventListener('click', hideErrorPopup);

    const savedError = sessionStorage.getItem(orderErrorKey);
    if (savedError) {
        sessionStorage.removeItem(orderErrorKey);
        showErrorPopup(savedError);
    }
}

function hideErrorPopup() {
    popup.hidden = true;
    popupMessage.textContent = '';
    reloadSavedList.hidden = true;
}

function showErrorPopup(message, offerReload = false) {
    popup.hidden = false;
    reloadSavedList.hidden = !offerReload;
    popupMessage.textContent = message;
}

function setupProjectPicker() {
    const projectPicker = document.querySelector('#project-picker');

    document.addEventListener('click', (event) => {
        if (!projectPicker.contains(event.target)) projectPicker.open = false;
    });

    projectPicker.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape' || !projectPicker.open) return;

        projectPicker.open = false;
        projectPicker.querySelector('summary').focus();
    });
}

function setupTaskEditor(form) {
    const row = form.closest('.task');
    const name = row.querySelector('.task-name');
    const edit = row.querySelector('[data-edit-task]');
    const deleteForm = row.querySelector('[data-delete-task]');
    const input = form.elements.namedItem('name');
    const cancel = form.querySelector('[type="button"]');
    const submit = form.querySelector('[type="submit"]');
    const feedback = form.querySelector('[data-name-error]');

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

    edit.hidden = false;
    edit.addEventListener('click', () => setEditing(true));
    cancel.addEventListener('click', () => setEditing(false));

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (submit.disabled || form.hidden) return;

        input.readOnly = submit.disabled = cancel.disabled = true;
        feedback.textContent = '';
        input.removeAttribute('aria-invalid');
        hideErrorPopup();

        try {
            const response = await sendJson(form.action, 'PATCH', { name: input.value });
            const result = await response.json();

            if (!response.ok) {
                const nameError = response.status === HTTP_UNPROCESSABLE_ENTITY && result?.errors?.name?.[0];
                if (nameError) {
                    feedback.textContent = nameError;
                    input.setAttribute('aria-invalid', 'true');
                }
                showErrorPopup(nameError || responseMessage(result, RENAME_ERROR));
                return;
            }

            if (typeof result?.name !== 'string') {
                showErrorPopup(RENAME_ERROR);
                return;
            }
            name.textContent = result.name;
            setEditing(false);
        } catch {
            showErrorPopup(RENAME_ERROR);
        } finally {
            input.readOnly = submit.disabled = cancel.disabled = false;
            if (!form.hidden) input.focus();
        }
    });
}

function setupTaskOrdering(list) {
    const status = document.querySelector('#order-status');
    let dragged = null;
    let saving = false;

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
        const movedTask = dragged;
        const movingDown = previous.indexOf(dragged) < previous.indexOf(target);

        if (movingDown) {
            target.after(dragged);
        } else {
            target.before(dragged);
        }
        dragged.classList.remove('dragging');
        dragged = null;
        await saveOrder(movedTask, previous);
    });

    async function saveOrder(movedTask, previous) {
        saving = true;
        hideErrorPopup();
        status.textContent = SAVING_ORDER;
        list.setAttribute('aria-busy', 'true');

        try {
            const position = [...list.children].indexOf(movedTask) + 1;
            const response = await sendJson(list.dataset.orderUrl, 'PUT', {
                task_id: movedTask.dataset.id,
                position,
                previous_order: previous.map((task) => task.dataset.id),
            });

            if (response.status === HTTP_NO_CONTENT) {
                status.textContent = ORDER_SAVED;
                return;
            }

            if (response.status === HTTP_NOT_FOUND || response.status === HTTP_UNPROCESSABLE_ENTITY) {
                sessionStorage.setItem(orderErrorKey, LIST_RELOADED);
                window.location.reload();
                return;
            }

            const result = await response.json().catch(() => null);
            restoreOrder(previous, responseMessage(result, ORDER_SAVE_ERROR));
        } catch {
            restoreOrder(previous, ORDER_SAVE_ERROR);
        } finally {
            saving = false;
            list.removeAttribute('aria-busy');
        }
    }

    function restoreOrder(previous, message) {
        list.append(...previous);
        status.textContent = '';
        showErrorPopup(message, true);
    }
}
