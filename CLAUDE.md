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

- Auth: `/inchecken` (login page, password-only, no notification mail), `/inchecken/reset-password/*`, `POST /login`, `POST /logout`
- Everything else requires login; guests are redirected to `/inchecken`.
- `/`, `/calendar`, `/account`, `/scheme/{id}`: the GymLog page (Vue decides the section from the path)
- `/api/gym-logs`, `/api/training-schemes`, `/api/exercises`: JSON API for the page

## Data

Own MySQL database. Models: `GymLog`, `Exercise` (`current_weight`), `TrainingScheme` (pivot `exercise_training_scheme` with `order`), `User`. Mail (password reset only) comes from `.env`.
`php artisan app:import-legacy` is the one-time, read-only copy from the original snev.dev database (`legacy` connection, `LEGACY_DB_*`).

## Notes

- Session cookie `gym_session`, `SESSION_DOMAIN` must stay empty (host-only) so login is separate from the other snev.dev apps.
- Look: "bumper plates", mobile first. Colours, font and the `.btn` / `.field` classes are in `resources/css/app.css`. Layout (`resources/js/Layouts/AppLayout.vue`) is a bottom tab bar on phones and a top bar from `md` up. No links to the portfolio.
- `resources/js/Composables/useGym.js` is the one shared store for training days, gym days and weights. Dates are local `YYYY-MM-DD` strings, never `toISOString()`.
- Bilingual UI strings live in `resources/js/locales/en.json` and `nl.json`.
