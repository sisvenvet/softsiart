# AI toolbox: guide for coding agents

An internal platform where teams share, rate and recommend AI tools. Laravel is an API only, and Next.js is the whole interface. There is no Blade, Vite, Inertia or Vue.

Read `README.md` for setup and roles, and the document for the part you change: `docs/api.md`, `docs/backend.md`, `docs/frontend.md` or `docs/telegram.md`. People find starter prompts in `docs/ai-agents.md`.

## Where things are

| Path | Contents |
|---|---|
| `routes/api.php` | API for signed-in people, grouped by who may use it |
| `routes/web.php` | Signing in and out, registration and password reset, which need the session |
| `app/Http/Controllers/Api/V1` | Thin controllers, one per resource |
| `app/Http/Requests/Api/V1` | Validation and authorization of writes |
| `app/Http/Resources` | The JSON shape of every answer |
| `app/Policies` | Who may do what |
| `app/Services` | Sign-in codes, Telegram, QR codes and the catalog cache |
| `database/seeders/DemoSeeder.php` | Demo accounts and tools, also used by the browser tests |
| `frontend/app` | Pages. They only set the title and render a component |
| `frontend/components` | The interface |
| `frontend/lib/types.ts` | TypeScript types that mirror the API resources |
| `frontend/e2e` | Browser tests |

Also read `frontend/AGENTS.md` before changing the frontend: this Next.js version differs from older ones.

## Rules

- Laravel decides every permission, through the `role` middleware and policies. The frontend only hides what a person can't do.
- Never let a person choose their own role, or the status of a tool, through a general form.
- A new action on a tool needs a policy method, a Form Request, a route inside the right group in `routes/api.php`, and a feature test that covers 401, 403 and 422.
- Add numeric route parameters to `Route::patterns()` in `AppServiceProvider`. PostgreSQL fails on ids that aren't numbers.
- Call `CatalogCache::forget()` after anything that changes categories, or the number or status of tools.
- Write to the activity log with `Activity::record()` when tools, categories or roles change.
- Loading relations lazily throws an error outside production, so load them in the controller.
- When a route, a validation rule or a resource changes, change `frontend/lib/types.ts` and `docs/api.md` too. `ApiDocumentationTest` fails if an address is missing from the first column of the tables there.
- After a change in the frontend, refresh the data with a matcher from `frontend/lib/keys.ts`, and confirm with `toast()`. Ask with `confirm()` before deleting.
- Write interface text in plain English. Every control needs a label that screen readers can read.
- Migrations that were already pushed are never edited. Add a new one.

## Checks before finishing

```sh
vendor/bin/pint --dirty
docker compose exec app php artisan test
docker compose exec frontend npm run lint
docker compose exec frontend npx tsc --noEmit
cd frontend && npm run test:e2e
```

The backend tests use the `softsiart_testing` database and the browser tests a temporary one, so neither touches real data.

## Ask the person first

- Before adding a dependency, a container or a top-level folder.
- Before committing, pushing, or rewriting history.
- Before `migrate:fresh`, `db:wipe` or `docker compose down -v`. They delete the person's data.

Never read secrets from `.env` into the conversation, and never commit that file.
