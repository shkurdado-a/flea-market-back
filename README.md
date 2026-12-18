# Flea Market — Backend

A classifieds board API built with Laravel. The frontend is a separate Vue SPA that talks to this API and authenticates with a cookie session.

## Stack

- PHP 8.5, Laravel 13, FrankenPHP
- PostgreSQL 19, Redis 8 (sessions, cache, queues)
- Laravel Fortify (login and logout) and Sanctum in SPA mode
- Scramble — the OpenAPI specification is generated from code
- Pest for tests, Pint for code style

## Getting started

You only need Docker and Docker Compose: PHP and Composer run inside the container.

```bash
cp .env.example .env
docker compose up -d --build
docker compose exec app composer install
docker compose exec app php artisan key:generate
docker compose exec app php artisan migrate
```

Change `DB_PASSWORD` in `.env`. If your host user is not `1000:1000`, also set `UID` and `GID` there before building — they decide who owns the project files.

Once it is running:

| What | Address |
|---|---|
| API | http://localhost:8000/api/v1 |
| API documentation | http://localhost:8000/docs/api |
| OpenAPI specification (JSON) | http://localhost:8000/docs/api.json |
| PostgreSQL for an IDE | `localhost:5433` |

## Authentication

Sanctum runs in SPA mode: there are no tokens, the user is identified by a cookie session.

1. The frontend requests `GET /sanctum/csrf-cookie` and receives the `XSRF-TOKEN` cookie.
2. Every state-changing request carries the `X-XSRF-TOKEN` header with that cookie's value and is sent with `credentials: include`.
3. After login or registration the session lives in the cookie; there is no separate token to store.

The frontend address is set in `.env`: `FRONTEND_URL` (CORS) and `SANCTUM_STATEFUL_DOMAINS` (who may use the session).

| Method | Path | Purpose | Response |
|---|---|---|---|
| POST | `/api/v1/register` | Register and log in | 201, user |
| POST | `/api/v1/login` | Log in | 200, user |
| POST | `/api/v1/logout` | Log out | 204 |
| GET | `/api/v1/me` | Current user | 200, user |
| PUT | `/api/v1/profile` | Name and login email | 200, user |
| PUT | `/api/v1/profile/password` | Change password | 204 |

Fortify serves login and logout; application controllers serve the rest. The exact request and response schemas are in the API documentation.

## Development

```bash
# tests
docker compose exec app php artisan test --compact

# a single file
docker compose exec app php artisan test --compact --filter=RegisterTest

# code style in changed files
docker compose exec app vendor/bin/pint --dirty

# OpenAPI specification check
docker compose exec app php artisan scramble:analyze --fail-on-unknown
```

Tests run on in-memory SQLite and never touch the development database.

Everything in the repository is written in English, except translation files in `lang/`. A pre-commit hook enforces this; enable it once after cloning:

```bash
git config core.hooksPath .githooks
```

## Structure

```
app/
  Actions/       one operation per class: creating a user, changing a password
  Http/
    Controllers/ thin controllers: FormRequest → Action → Resource
    Requests/    validation rules
    Resources/   shape of API responses
    Responses/   responses for Fortify routes
  OpenApi/       what Scramble cannot infer from Fortify's code
routes/
  api.php        routes under /api/v1 that require authentication
  auth.php       registration: works with the session, like login and logout
tests/Feature/   one test per scenario of every route
```

## Roadmap

Done: registration, login, logout, profile, password change.

Next in the MVP:

- user contacts and their visibility;
- categories from a seeder;
- listings: create, edit, archive, mark as sold;
- photos: 1 to 5 per listing, type check by content, EXIF stripping;
- feed with pagination, category filter and search;
- access control through Policies.

After the MVP: moderation and roles, email verification and password reset, passkeys, notifications, favourites, S3 and CDN, a search engine, CI/CD.
