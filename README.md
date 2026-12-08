# Task Manager

A private Laravel 13 task manager with independent General and Work lists. Create, rename, and delete tasks, or drag a task by its handle to change its priority. Priorities start at 1 in each list.

## Run with Docker Compose

Install Docker with the Compose plugin and start the Docker Engine. The application image runs PHP 8.4 with Apache. Compose runs MySQL 8.4 in a separate container.

1. Open a terminal in the extracted application directory. Copy `.env.example` to `.env` (`cp .env.example .env` on Linux/macOS or `Copy-Item .env.example .env` in PowerShell). Set `DB_PASSWORD` and `MYSQL_ROOT_PASSWORD` to different randomly generated passwords. Keep `.env` private.
2. Build the image and generate the application key.

   ```sh
   docker compose build app
   docker compose run --rm --no-deps app php artisan key:generate --show
   ```

   Copy the full `base64:...` value into `APP_KEY` in `.env`. Keep this key stable across rebuilds and deployments.

3. Start the services and initialize the database.

   ```sh
   docker compose up -d --wait
   docker compose exec app php artisan migrate --force --seed
   ```

   The seeder ensures General and Work exist and is safe to rerun.

4. Open [http://localhost:8088](http://localhost:8088). For another port, set `APP_PORT` and update `APP_URL` in `.env`.

## Deploy and preserve data

Keep `APP_DEBUG=false`. The app binds to loopback and MySQL is reachable only on the Compose network. For remote access, use an authenticated HTTPS reverse proxy on the host and set `APP_URL` to the HTTPS address. The app has a shared task list and no built-in login, so restrict access at the proxy.

Compose stores the database in the named `mysql-data` volume. Use `docker compose down` and `docker compose up -d --wait` to recreate the services with their data. Keep the same Compose project name and avoid `docker compose down -v`, which deletes the volume.

Before deploying a new build, make a logical backup of the database stored in the volume. Run the following command and copy the resulting file to secure backup storage.

```sh
docker compose exec db sh -c 'MYSQL_PWD="$MYSQL_PASSWORD" mysqldump --no-tablespaces --single-transaction -u"$MYSQL_USER" "$MYSQL_DATABASE" > /tmp/task-manager.sql'
docker compose cp db:/tmp/task-manager.sql ./task-manager.sql
```

Then run `docker compose up -d --build --wait` and `docker compose exec app php artisan migrate --force --seed`. The MySQL image applies the credentials from `.env` when initializing a fresh volume. To rotate credentials on an existing volume, update the MySQL account and the application configuration together.
