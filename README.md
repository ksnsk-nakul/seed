# Seed

A Laravel 13 application with an Inertia + React front end, Fortify authentication
(including two-factor authentication and passkeys), domain events for the user
lifecycle, a first-run installer, and a production-ready Docker and CI/CD setup.

## Requirements

- PHP 8.3+ with the usual Laravel extensions
- Composer 2
- Node.js 22+ and npm
- [Laravel Herd](https://herd.laravel.com) (recommended) or Docker

## Quick start (Herd)

```bash
composer setup
composer dev
```

`composer setup` installs PHP and JavaScript dependencies, creates `.env` and the
SQLite database, generates an application key, and builds the front end.
`composer dev` starts the HTTP server, queue listener, and Vite dev server
together.

The site is served by Herd at <https://seed.test>. On the first visit, open
<https://seed.test/install> and complete the installer. It verifies the server,
tests the database connection, creates the administrator account, stores the
branding, and writes the cache, queue, session, and mail drivers to `.env`. See
[docs/installer.md](docs/installer.md) for the full flow, the installation lock,
and the reinstall procedure.

### Manual setup

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
npm install
npm run build
```

Then open `/install`. The installer runs migrations itself, so a separate
`php artisan migrate` is not required for a first install.

## Quick start (Docker)

```bash
cp .env.example .env
php artisan key:generate

docker compose up --build -d
```

The application is available at <http://localhost:8080>. On the first visit,
complete `/install` to create the administrator and store branding. See
[docs/installer.md](docs/installer.md) for the installer flow and
[docs/deployment.md](docs/deployment.md) for environment variables, queue and
scheduler services, and the production checklist.

## Quality gates

```bash
composer lint          # format PHP with Pint
composer lint:check    # verify PHP formatting
composer types:check   # PHPStan (Larastan) level 7
npm run check          # front-end lint + formatting
npm run types:check    # TypeScript
php artisan test       # Pest test suite
composer test          # config clear + all of the above
```

## Architecture

The application follows a thin-controller, action-oriented structure:

```text
HTTP request
    └── Controller / Fortify action     validate input, return a response
        └── Action (app/Actions)        one use case, one transaction
            └── Domain event            a fact that already happened
                └── Listener            side effects (mail, audit log, ...)
                    └── Notification    presentation of an outgoing message
```

Controllers never contain business rules or side effects. Actions own a single
use case and announce what happened. Listeners react to events and are
auto-discovered from `app/Listeners` by their type-hinted `handle()` method.

### Domain events

| Event                 | Dispatched by                                      | Listeners                                                 | Side effects                                   |
| --------------------- | -------------------------------------------------- | --------------------------------------------------------- | ---------------------------------------------- |
| `UserRegistered`      | `CreateNewUser`                                    | `SendWelcomeNotification`, `LogUserActivity`              | Welcome email (queued), audit log              |
| `UserPasswordChanged` | `UpdateUserPassword` (password reset and settings) | `SendPasswordChangedNotification`, `LogUserActivity`      | Security email (queued), audit log             |
| `UserProfileUpdated`  | `UpdateUserProfile`                                | `RevokeEmailVerificationOnEmailChange`, `LogUserActivity` | Re-verifies a changed email address, audit log |
| `UserDeleted`         | `DeleteUserAccount`                                | `LogUserActivity`                                         | Audit log                                      |

`UserProfileUpdated` carries the attributes that actually changed, so listeners
can react to a changed email address without re-querying the database.

See [docs/architecture.md](docs/architecture.md) for the full layering rules and
a guide to adding new events, and [docs/events.md](docs/events.md) for the event
catalogue.

## Testing

Tests live in `tests/Feature` and use Pest with an in-memory SQLite database.
The event and listener tests fake the event bus and notification channel, so no
mail is sent and no queue worker is required:

```bash
php artisan test --compact
php artisan test tests/Feature/Events
php artisan test tests/Feature/Listeners
```

## CI/CD

- `.github/workflows/ci.yml` runs formatting, PHPStan, front-end checks, the test
  matrix (PHP 8.3, 8.4, 8.5), and a Docker build on every push and pull request.
- `.github/workflows/docker-publish.yml` publishes the `app` and `web` images to
  GitHub Container Registry when a `v*.*.*` tag is pushed.

## Project layout

```text
app/Actions/          Use cases (Fortify and user account actions)
app/Events/           Domain events
app/Listeners/        Event handlers (auto-discovered)
app/Notifications/    Outgoing mail
app/Http/Controllers/ Thin HTTP layer
docker/               PHP-FPM, nginx, and entrypoint configuration
docs/                 Architecture, events, and deployment documentation
tests/Feature/        End-to-end feature tests
```

## Documentation

- [Architecture and separation of concerns](docs/architecture.md)
- [Installer and first-run setup](docs/installer.md)
- [Event catalogue](docs/events.md)
- [Deployment](docs/deployment.md)
- [Contributing](CONTRIBUTING.md)
