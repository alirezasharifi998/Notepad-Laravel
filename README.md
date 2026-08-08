# Notepad API

A simple note management REST API built with Laravel, using Sanctum for authentication, plus a lightweight Blade UI for managing notes in the browser.

> This is my first project in PHP and Laravel — coming from a Python/Django background. Built as part of a backend developer assessment task.

## Features

- User registration, login, and logout (Laravel Sanctum — token-based)
- Create, view, edit, and delete personal notes
- Notes are private — each user can only access their own (enforced via Policy)
- Note status: `pending` or `completed`
- Form Request validation on all write operations
- API Resources for consistent JSON responses
- Feature tests covering auth and notes (including ownership/403 cases)
- Simple dark-themed Blade UI (login, register, notes list, create/edit/delete)
- API versioning (`/api/v1/...`) — controllers, Form Requests, and API Resources are namespaced under `V1`, keeping the API contract layer separate from domain logic (models, policies)
- Sanctum SPA (cookie/session) authentication implemented and tested alongside the primary token-based flow, demonstrating both auth modes

## Tech stack

- Laravel 13
- Laravel Sanctum
- MySQL or SQLite
- Feature tests
- Docker (nginx + php-fpm)

---

## Installation — Local (without Docker)

### Requirements

- PHP 8.4+
- Composer
- MySQL or SQLite

### Steps

```bash
git clone https://github.com/alirezasharifi998/Notepad-Laravel.git
cd notepad-api-laravel

composer install
cp .env.example .env
php artisan key:generate
```

Edit `.env` and set your database connection. For MySQL:
```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=notepad
DB_USERNAME=root
DB_PASSWORD=
```

Or for SQLite (simplest for local dev):
```env
DB_CONNECTION=sqlite
DB_DATABASE=/absolute/path/to/database/database.sqlite
```
```bash
touch database/database.sqlite
```

Then run migrations and start the server:
```bash
php artisan migrate
php artisan serve
```

App available at: **http://localhost:8000**

---

## Installation — Docker

Two Docker Compose setups are provided, depending on which database you want to run. Both build the same `Dockerfile` and serve the app through **nginx + php-fpm** as separate containers.

The app image is self-contained (the `Dockerfile` copies the full codebase in at build time) — there are no bind mounts on the `app` container, which avoids permission/SELinux issues between host and container users. The `webserver` (nginx) container only mounts `public/` (read-only) and the nginx config, since nginx needs direct filesystem access to serve static assets and resolve the PHP entry point.

> Note: because the app image isn't bind-mounted, code changes require a rebuild (`--build`) to take effect — this trades live-reload convenience for a much more reliable build across different hosts/networks.

### Option A — SQLite (simplest, no separate DB container)

```bash
touch database/database.sqlite
docker compose -f docker-compose.sqlite.yml up -d --build
docker compose -f docker-compose.sqlite.yml exec app php artisan key:generate
docker compose -f docker-compose.sqlite.yml exec app php artisan migrate
```

### Option B — MySQL

```bash
docker compose -f docker-compose.mysql.yml up -d --build
docker compose -f docker-compose.mysql.yml exec app php artisan key:generate
docker compose -f docker-compose.mysql.yml exec app php artisan migrate
```

Optional `.env` overrides for MySQL credentials (defaults shown, edit before first `up`):
```env
DB_DATABASE=notepad
DB_USERNAME=notepad
DB_PASSWORD=secret
DB_ROOT_PASSWORD=root_secret
```

The `db` service has a healthcheck — the `app` container won't start until MySQL is actually ready to accept connections, avoiding the common race condition of migrating before the DB is up.

App available at (both options): **http://localhost:8000**

To stop either setup:
```bash
docker compose -f docker-compose.sqlite.yml down
# or
docker compose -f docker-compose.mysql.yml down
```

### Notes on the Dockerfile

- `apt` sources are rewritten to a regional Debian mirror, and Composer is configured to use a Packagist mirror, both to avoid connection timeouts building from certain networks. If you're building from an unrestricted network, these mirror lines are harmless no-ops.
- Run tests inside the container:
  ```bash
  docker compose -f docker-compose.sqlite.yml exec app php artisan test
  ```

---

## Running tests

Tests run against an in-memory SQLite database (configured in `phpunit.xml`), so they don't touch your dev/production database regardless of which environment you're using.

**Local:**
```bash
php artisan test
```

**Docker:**
```bash
docker compose -f docker-compose.sqlite.yml exec app php artisan test
```

Run a specific suite:
```bash
php artisan test --filter=AuthTest
php artisan test --filter=NoteTest
php artisan test --filter=SpaAuthTest
```

---

## API overview

All endpoints are prefixed with `/api/v1`.

| Method | Endpoint         | Auth required | Description           |
|--------|-------------------|:---:|------------------------|
| POST   | `/auth/register`  | No  | Register a new user    |
| POST   | `/auth/login`     | No  | Log in, receive a token|
| POST   | `/auth/logout`    | Yes | Revoke current token   |
| GET    | `/auth/me`        | Yes | authenticated user data|
| GET    | `/notes`          | Yes | List your notes        |
| POST   | `/notes`          | Yes | Create a note          |
| GET    | `/notes/{id}`     | Yes | View a note            |
| PUT    | `/notes/{id}`     | Yes | Update a note          |
| DELETE | `/notes/{id}`     | Yes | Delete a note          |

Authenticated requests require a header:
```
Authorization: Bearer <token>
```

## Testing with Postman

A Postman collection is included at [`Laravel-Notepad.postman_collection.json`](./Laravel-Notepad.postman_collection.json), covering the full auth + notes flow.

Import it into Postman, set the `base_url` collection variable (e.g. `http://localhost:8000`), and run requests top to bottom — `register`/`login` automatically capture the auth token, and `store` automatically captures the created note's ID, so `show`/`update`/`destroy` chain off it without manual editing.

---

## Author

Alireza Sharifi Sadr — [LinkedIn](https://linkedin.com/in/alireza-sharifi-sadr)
