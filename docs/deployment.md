# Deployment

## Images

The `Dockerfile` produces two targets:

| Target    | Base image             | Purpose                                             |
| --------- | ---------------------- | --------------------------------------------------- |
| `runtime` | `php:8.4-fpm-bookworm` | PHP-FPM, queue worker, and scheduler.               |
| `web`     | `nginx:1.27-alpine`    | Serves static assets and proxies PHP to `app:9000`. |

Both images are built from the same context. The `runtime` image contains the
Composer dependencies and the application; the `web` image contains only the
built `public/` directory and the nginx configuration.

Build them locally:

```bash
docker build --target runtime -t seed-app:local .
docker build --target web -t seed-web:local .
```

## Docker Compose

```bash
cp .env.example .env
php artisan key:generate

docker compose up --build -d
```

Services:

| Service     | Description                                                |
| ----------- | ---------------------------------------------------------- |
| `app`       | PHP-FPM. Runs migrations on start (`RUN_MIGRATIONS=true`). |
| `web`       | nginx on <http://localhost:8080>.                          |
| `queue`     | `php artisan queue:work` (Redis queue).                    |
| `scheduler` | `php artisan schedule:work`.                               |
| `mysql`     | MySQL 8.4 with a persistent volume.                        |
| `redis`     | Redis 7 for cache, sessions, and queues.                   |

Useful commands:

```bash
docker compose logs -f app queue scheduler
docker compose exec app php artisan migrate --force
docker compose exec app php artisan tinker
docker compose down            # keep volumes
docker compose down -v         # remove database, Redis, and storage volumes
```

Scale queue workers horizontally:

```bash
docker compose up -d --scale queue=3
```

The Laravel health endpoint is available at `/up` and can be used by an
external load balancer or uptime monitor.

## First-run installer

After the stack is healthy, open <http://localhost:8080/install> and complete
the wizard. The database and service fields are prefilled from the Compose
environment; accept them, create the administrator, and finish. The installer
writes `storage/app/installed.lock` and sets `APP_INSTALLED=true`, which
redirects `/install` to the home page on later requests.

The database connection is read-only after installation. See
[docs/installer.md](installer.md) for the full flow, the recommendations shown
by the database step, and the deliberate reinstall procedure.

## Environment variables

`docker-compose.yml` sets production-safe defaults and reads secrets from `.env`.
The most important values:

| Variable           | Default                 | Notes                                                             |
| ------------------ | ----------------------- | ----------------------------------------------------------------- |
| `APP_KEY`          | —                       | Required. Generate with `php artisan key:generate`.               |
| `APP_ENV`          | `production`            | Set by Compose.                                                   |
| `APP_DEBUG`        | `false`                 | Set by Compose. Never enable in production.                       |
| `APP_INSTALLED`    | `false`                 | Set to `true` by the installer. Leave unset until then.           |
| `APP_TIMEZONE`     | `UTC`                   | PHP timezone identifier used by the application.                  |
| `DOCKER_APP_URL`   | `http://localhost:8080` | Public URL, for example `https://seed.example.com`.               |
| `APP_PORT`         | `8080`                  | Host port mapped to nginx. Set `DOCKER_APP_URL` when changing it. |
| `DB_DATABASE`      | `seed`                  | MySQL database name.                                              |
| `DB_USERNAME`      | `seed`                  | MySQL user.                                                       |
| `DB_PASSWORD`      | `secret`                | Change this in production.                                        |
| `DB_ROOT_PASSWORD` | `root`                  | Change this in production.                                        |
| `MAIL_MAILER`      | `log`                   | Use `smtp` and set the `MAIL_*` variables to send real mail.      |
| `LOG_CHANNEL`      | `stderr`                | Container-friendly logging.                                       |
| `LOG_LEVEL`        | `info`                  |                                                                   |

`APP_URL` is overridden inside the containers so the Docker port mapping does not
affect generated URLs. Set `DOCKER_APP_URL` to the public address instead.

## Entrypoint behaviour

On start, `docker/php/entrypoint.sh`:

1. Creates the writable `storage/` and `bootstrap/cache/` directories and fixes
   ownership when running as root.
2. In production, caches config, routes, views, and events.
3. Runs `php artisan migrate --force` when `RUN_MIGRATIONS=true`.
4. Drops privileges to `www-data` and executes the container command.

Because `opcache.validate_timestamps` is disabled in production, restart the
containers after deploying new code:

```bash
docker compose up -d --build
```

## Scheduler

The Compose stack runs a dedicated `scheduler` service, so no host cron entry is
needed for Docker deployments. On a traditional server, install the Laravel
scheduler entry once:

```bash
php artisan app:cron --install
```

`php artisan app:cron` prints the exact line, and `--remove` deletes it again.
The entry is marked with `# seed-scheduler`, so installing it repeatedly does not
create duplicates.

## CI/CD

`.github/workflows/ci.yml` runs on every push and pull request:

- PHP formatting (Pint), PHPStan, front-end linting, and TypeScript checks.
- The Pest suite on PHP 8.3, 8.4, and 8.5.
- A Docker build of both targets.

`.github/workflows/docker-publish.yml` publishes versioned images to GitHub
Container Registry when a semantic version tag is pushed:

```bash
git tag v1.0.0
git push origin v1.0.0
```

Images are published as:

```text
ghcr.io/<owner>/<repository>-app:<version>
ghcr.io/<owner>/<repository>-web:<version>
```

Pull them on a server:

```bash
echo "$GITHUB_TOKEN" | docker login ghcr.io -u <owner> --password-stdin
docker pull ghcr.io/<owner>/<repository>-app:1.0.0
docker pull ghcr.io/<owner>/<repository>-web:1.0.0
```

## Production checklist

- [ ] `APP_KEY` is set and backed up.
- [ ] `APP_ENV=production` and `APP_DEBUG=false`.
- [ ] The installer has been completed and `storage/app/installed.lock` exists.
- [ ] The database connection has been verified and will not be changed in place.
- [ ] `DOCKER_APP_URL` points at the public HTTPS URL.
- [ ] Database and Redis passwords are unique and stored as secrets.
- [ ] A reverse proxy or load balancer terminates TLS in front of `web`.
- [ ] `MAIL_*` variables are configured and a test message has been sent.
- [ ] The `storage` volume is included in backups.
- [ ] The queue and scheduler containers are running and restart automatically.
- [ ] `docker compose exec app php artisan about` reports the expected
      environment.
- [ ] `/up` returns a successful response.
- [ ] The MySQL and Redis volumes are backed up before upgrades.
