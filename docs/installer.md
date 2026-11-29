# Installer

Seed ships with a browser installer at `/install`. It runs before the database
is guaranteed to exist, so every request outside the installer is redirected
there until installation finishes.

## First run

1. Copy `.env.example` to `.env` and generate an application key. On Herd,
   `composer setup` does this for you.
2. Open `/install`.
3. Work through the six steps:

| Step          | What it does                                                                                                                                                                       |
| ------------- | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Requirements  | Checks PHP, required and recommended extensions, Composer dependencies, the front-end build, writable paths, and PHP limits. Errors block the installer; warnings can be accepted. |
| Database      | Tests the connection, reports the server type and version, and warns when the version is below the recommended release or the database already contains tables.                    |
| Administrator | Creates the first account with the `is_admin` flag and a verified email address.                                                                                                   |
| Application   | Sets the application name, URL, timezone, environment, logo, and favicon.                                                                                                          |
| Services      | Chooses the cache, queue, session, and mail drivers, plus SMTP and Redis connection details. Acknowledges the scheduler cron entry.                                                |
| Review        | Summarises the answers and runs the installation.                                                                                                                                  |

The installer writes the environment file, runs migrations, creates the
administrator, stores settings and branding, runs `storage:link`, and writes the
installation lock.

## Database recommendations

The installer tests the live server version and warns when it is supported but
older than the recommended release.

| Connection | Minimum | Recommended |
| ---------- | ------- | ----------- |
| MySQL      | 8.0     | 8.4         |
| MariaDB    | 10.6    | 11.4        |
| PostgreSQL | 13      | 16          |
| SQLite     | 3.35    | 3.40        |
| SQL Server | 15      | 16          |

Selecting MySQL against a MariaDB server, or the reverse, produces a warning so
the driver can be corrected before installation.

## Installation lock

Installation is complete when both of these are true:

- `APP_INSTALLED=true` is present in the environment file.
- `storage/app/installed.lock` exists and records the installation metadata.

The lock makes the installer unavailable (`/install` redirects to the home page)
and tells the settings screens that the database connection is read-only.

### Changing the database after installation

The database connection is intentionally immutable from the UI. To change it,
you must deliberately reinstall:

```bash
# 1. Back up the existing database and storage directory.
# 2. Remove the lock and mark the application uninstalled.
rm storage/app/installed.lock
# Set APP_INSTALLED=false in .env.
php artisan config:clear
# 3. Open /install and run the wizard again.
```

This is destructive: migrations run against the new database and the previous
data is not copied automatically. Restore a backup into the new database before
reinstalling if you need to keep it.

Application-level settings (name, URL, timezone, mail identity, logo, and
favicon) remain editable at **Settings → Application** after installation.

## Services and cron

The installer writes the selected cache, queue, session, mail, and Redis values
to `.env`. Before installation the framework forces file-backed sessions, file
cache, and a synchronous queue so the wizard works without those services.

Add the scheduler to the server crontab:

```bash
php artisan app:cron              # print the entry
php artisan app:cron --install    # add it to the current crontab
php artisan app:cron --remove     # remove it again
```

The entry is also shown in **Settings → System** and on the final installer
step, and is marked with `# seed-scheduler` so it can be replaced safely.

## Docker

`docker compose` already provides the database, Redis, and service drivers
through environment variables. Complete `/install` once after the stack starts
to create the administrator, store branding, and write the lock. The compose
file mounts the shared `storage` volume into nginx so uploaded branding is
served from `/storage/...`.

## Troubleshooting

| Symptom                              | Fix                                                                                                           |
| ------------------------------------ | ------------------------------------------------------------------------------------------------------------- |
| The installer redirects to `/`       | `storage/app/installed.lock` exists or `APP_INSTALLED=true`. Remove both to reinstall.                        |
| The environment file is not writable | Make `.env` writable by the web server user, or set `APP_ENV_FILE` to a writable path.                        |
| The lock is not writable             | Make `storage/app` writable, or set `APP_INSTALL_LOCK_PATH` to a writable path.                               |
| Branding images return 404           | Run `php artisan storage:link` and check that the `public` disk URL is reachable.                             |
| The installer cannot connect         | Check the host, port, database name, and credentials. SQLite paths are resolved relative to the project root. |
