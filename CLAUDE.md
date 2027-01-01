# CLAUDE.md

Private gym app for https://gym.snev.dev. **Laravel 12 + Vue 3 hybrid SPA**: Laravel handles routing, auth and data; Vue renders every page. `resources/views/app.blade.php` is a thin shell that mounts `resources/js/Pages/<page>.vue` via `data-page` / `data-props`.

## Commands

```bash
composer run dev    # server + queue + logs + vite
npm run build
composer test       # in-memory SQLite
./vendor/bin/pint
```

## Routes (`routes/web.php`)

- Auth: `/inchecken` (login page, email + password, no notification mail), `/inchecken/reset-password/*`, `POST /login`, `POST /logout`
- Everything else requires login; guests are redirected to `/inchecken`.
- `/`, `/exercises`, `/exercises/{id}`, `/calendar`, `/account`, `/account/weight`, `/scheme/{id}`: the GymLog page (Vue decides the section from the path)
- `POST /api/invites`: owner only (`can:invite`), creates an account and mails a link to choose a password
- `/api/gym-logs`, `/api/training-schemes`, `/api/exercises`, `/api/body-weights`, `/api/progress-photos`: JSON API for the page

## Data

Own MySQL database. Models: `GymLog`, `Exercise` (`current_weight`, `per_hand`: the weight is for one hand), `ExerciseWeight` (one weight per exercise per day, written by a model event whenever `current_weight` changes; the graph shows it per month), `BodyWeight` (one body weight per user per day, on the weight tracker page; the goal is `users.goal_weight`), `ProgressPhoto` (one body photo per user per month; the file is in `storage/app/private/progress-photos`, outside git and the database, and only its owner can fetch it through `/api/progress-photos/{id}`, never a public link), `TrainingScheme` (pivot `exercise_training_scheme` with `order`), `User`. Every training day, exercise and gym day has a `user_id`; always scope queries with `forUser(Auth::id())` or a policy.
The owner is the user whose email is `ADMIN_EMAIL`; while there is only one account, it follows a changed `ADMIN_EMAIL` (`User::syncOwnerEmail`). A user without `email_verified_at` is invited but has no password yet; their link works 7 days, a reset link 60 minutes (`config/auth.php` brokers).
Mail (invites and password resets) comes from `.env`.
`php artisan app:import-legacy` is the one-time, read-only copy from the original snev.dev database (`legacy` connection, `LEGACY_DB_*`).

## Notes

- Installable on phones (`public/manifest.json`, icons in `public/images/plate-icon-*`; give a changed icon a new file name, phones cache the old one). No service worker on purpose, so a deploy is never hidden behind an old cached copy. Logins are remembered; `resources/js/bootstrap.js` renews an expired CSRF token.
- Rate limits for guests are named limiters in `AppServiceProvider`; plain `throttle:x,y` routes share one counter.
- Session cookie `gym_session`, `SESSION_DOMAIN` must stay empty (host-only) so login is separate from the other snev.dev apps.
- Look: "bumper plates", mobile first. Colours, font and the `.btn` / `.field` classes are in `resources/css/app.css`. Layout (`resources/js/Layouts/AppLayout.vue`) is a bottom tab bar on phones and a top bar from `md` up. No links to the portfolio.
- `resources/js/Composables/useGym.js` is the one shared store for training days, gym days and weights. Dates are local `YYYY-MM-DD` strings, never `toISOString()`.
- Bilingual UI strings live in `resources/js/locales/en.json` and `nl.json`.
