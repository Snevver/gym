# gym

Private gym app on **https://gym.snev.dev**. Laravel 12 + Vue 3, its own database and its own login.

Split out of the snev.dev site (Snevver/website) in November 2026.

## Local setup

```bash
composer run setup   # install, .env, key, migrate, npm build
composer run dev     # server + queue + logs + vite
composer test
```

## Login

`/inchecken`, with email and password. Guests are redirected there. There is no public sign-up.
The user whose email is `ADMIN_EMAIL` is the owner and can create accounts with "Add someone" on the Account page.
The new person gets an email to choose a password, so sending mail has to work (`MAIL_*` in `.env`).
On a fresh install, create the owner with `php artisan db:seed --class=AdminUserSeeder`, then choose a password with the reset link on the login page.
The session cookie is `gym_session` and host-only, so logging in here does not log you into the other snev.dev apps.

## One-time data import from the original snev.dev database

The original database is only read. Use a MySQL user with SELECT-only rights on it.

```bash
# .env: LEGACY_DB_HOST / LEGACY_DB_DATABASE / LEGACY_DB_USERNAME / LEGACY_DB_PASSWORD
php artisan migrate --force
php artisan app:import-legacy --dry-run   # shows row counts, changes nothing
php artisan app:import-legacy             # copies + verifies (row count and content hash per table)
```

It refuses to run if any target table already has rows. Tables: users, exercises, training_schemes, exercise_training_scheme, gym_logs. A table missing from the old database is skipped with a warning.
