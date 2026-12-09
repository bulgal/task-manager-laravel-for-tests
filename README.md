# Task Manager

A Laravel 13 and MySQL task manager with separate Personal and Work lists. Create and delete tasks, rename them inline, and drag to change their priority.

- **Laravel MVC.** Blade renders the task lists, route model binding resolves projects by name, and Eloquent relationships scope task queries to the selected project.
- **Repositories.** I use a DDD-inspired repository pattern to group Eloquent queries behind named methods so their call sites are easy to find. PHPDoc annotations give the IDE autocomplete for model attributes and relationships.
- **Task ordering.** Transactions lock the project row to coordinate task writes. Reordering checks that the browser's original order still matches the database and shifts only the affected priorities. If the list has changed, the browser reloads the saved order.
- **Frontend.** Inline edits show the name confirmed by the server. Bootstrap styles and icons are served locally.

## Setup

The project comes preconfigured for a quick start. The included `.env` already contains the Laravel application key and MySQL credentials. With Docker and Compose installed and Docker running, run these two commands from the project directory.

```sh
docker compose up -d --build --wait
docker compose exec app php artisan migrate --force --seed
```

Open [localhost:8088](http://localhost:8088).

## Local development

Compose mounts the Laravel source and public assets from your checkout. Save a
PHP, Blade, CSS, or JavaScript change and refresh the page in your browser.

If the app container was created before the mounts were added, apply them once
with `docker compose up -d --no-deps app`. Rebuild the app image with
`docker compose up -d --build app` when Composer dependencies or the Dockerfile
change. Run migrations separately after adding one.
