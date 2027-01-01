# Backend

Laravel 13 on PHP 8.5, used only as a JSON API. See [api.md](api.md) for the addresses and answers.

**Contents:** [How a request is handled](#how-a-request-is-handled) · [Components](#components) · [Database](#database) · [Signing in](#signing-in) · [Permissions](#permissions) · [Security](#security) · [Caching](#caching) · [Queue and email](#queue-and-email) · [Adding a feature](#adding-a-feature) · [Tests](#tests)

## How a request is handled

Rating a tool, `PUT /api/v1/tools/1/rating`, goes through these steps:

1. **Route** in `routes/api.php`. Its group says who may use it at all.
2. **Middleware:** `auth:sanctum` checks the session, `two-factor` that a code was entered, and `role` that the person has a role.
3. **Form Request** `RatingRequest` asks `ToolPolicy` whether this person may rate this tool, and then checks the data.
4. **Controller** `RatingController` saves the rating.
5. **Resource**, when there is something to return, turns the model into JSON.

## Components

| Folder in `app/` | What it does |
|---|---|
| `Http/Controllers/Api/V1` | One short controller for each resource |
| `Http/Requests` | Validation and permission checks for requests that send data |
| `Http/Resources` | Decide exactly which fields are returned |
| `Http/Middleware` | `EnsureTwoFactorPassed` (`two-factor`) and `EnsureUserHasRole` (`role`) |
| `Policies` | Who may do what with a tool, category, comment, person, role, tag or the activity log |
| `Models` | Tables, relations and reusable queries, such as `Tool::filter()`, `mostRecommended()` and `highestRated()` |
| `Enums` | Fixed lists: roles, tool types, statuses, difficulties, sign-in methods and logged actions |
| `Notifications` | The sign-in code and the password reset email |
| `Console/Commands` | `users:assign-role` |

### Services

| Class in `app/Services` | What it does |
|---|---|
| `TwoFactorCode` | Creates, sends and checks sign-in codes |
| `TwoFactorSetup` | Changes a person's method, after they show that it works |
| `AuthenticatorApp` | Codes from Google Authenticator and similar apps |
| `TelegramBot` | Connects a chat and sends messages. See [telegram.md](telegram.md) |
| `QrCode` | Draws QR codes |
| `CatalogCache` | Remembers categories and tool counts |

## Database

PostgreSQL 18. The structure is in `database/migrations`.

| Table | Contents | When a person is deleted | When a tool is deleted |
|---|---|---|---|
| `users` | People, their role and sign-in method | – | – |
| `tools` | Shared tools and their status | Kept, without a creator | – |
| `recommendations` | Roles and a note. One for each person and tool | Deleted | Deleted |
| `ratings` | A score from 1 to 5. One for each person and tool | Deleted | Deleted |
| `comments` | Text | Deleted | Deleted |
| `tool_images` | Where each screenshot is stored | – | Deleted, with the files |
| `categories`, `tags`, `roles` | Lists, linked to tools through `category_tool`, `tag_tool` and `role_tool` | – | Only the link is deleted |
| `activities` | Who did what. Copies the name of the tool, category or person, and the old address when an email changes | Kept, without the person | Kept, without the link |

A person's own role is in `users.role`, from the `UserRole` enum. The `roles` table is only for the roles a tool is meant for.

Sessions and queued jobs are in PostgreSQL too. The cache is in Redis.

## Signing in

1. `POST /session` checks the password. The person isn't signed in yet: the session only remembers who is waiting for a code.
2. `TwoFactorCode` sends a code by email or Telegram, or waits for one from the authenticator app.
3. `POST /two-factor-challenge` checks the code, and only then starts the signed-in session.

If Telegram is no longer set up, the code goes by email.

### What came from Laravel Breeze

Login started from [Laravel Breeze](https://github.com/laravel/breeze), which generates ready-made authentication code inside the project. That code was then adapted for a separate Next.js frontend:

- **Kept:** the login check in `app/Http/Requests/Auth/LoginRequest.php`, which also blocks further attempts for a short time after five wrong passwords.
- **Rewritten as an API, following Breeze's logic:** registration, sign-out, password reset, profile and account deletion.
- **Replaced:** Breeze's Vue pages, with pages in Next.js.
- **Added:** Laravel Sanctum, which recognises the signed-in person through a session cookie, sign-in codes, and roles assigned by an owner.

Breeze is a development dependency, because it only generates code. Don't run `php artisan breeze:install` again: it can overwrite the adapted files.

## Permissions

The [table in the README](../README.md#roles-and-permissions) says what each role may do. Two layers enforce it:

- **Middleware on groups of routes.** `role` lets in anyone with a role, and `role:owner` only owners.
- **Policies for each item.** For example, `ToolPolicy::update()` allows owners and the tool's creator.

The frontend hides what a person can't do, but Laravel checks every request.

### Adding a role

1. Add it to `app/Enums/UserRole.php`, with its label.
2. Add a migration that inserts it into the `roles` table, so that tools can be for it.
3. Add it to `ROLES` in `frontend/lib/types.ts`, and its dashboard buttons to `frontend/lib/role-home.ts`.

## Security

- **Access:** a new account sees nothing until an owner gives it a role. A role can't be set through registration or the profile.
- **Codes:** those sent by email and Telegram work for 10 minutes, only in the browser that asked for them, and are stored hashed. Codes from an app work once, and the app's secret is stored encrypted. After five wrong codes the person has to wait.
- **Lost phone:** the person can ask for the code by email instead. Changing the method takes the password.
- **Email addresses:** only owners can change one, with their own password, because it decides who can sign in to an account. The change is in the activity log.
- **Requests:** changes need a CSRF token, and login attempts, registrations and API requests are limited.
- **Passwords** are hashed. Changing one signs out the person's other devices.
- **Screenshots** are checked by content, stored privately, and shown only to people who can see the tool.
- **Text:** raw HTML and script links are removed from Markdown. Tool links must start with `http` or `https`, so a link can't run a script.
- **Privacy:** colleagues see each other's names and roles. Only owners see email addresses. After someone deletes their account, only their name, email address, last role and the date stay in the activity log, for owners.
- **A deliberate choice:** registration and password reset reveal whether an email has an account, so that people notice a mistyped address.

## Caching

`CatalogCache` keeps the categories, with their numbers of tools, and the tool counts by status in Redis. Call `forget()` after anything that changes them. They expire after 10 minutes in any case. Request limits are counted in Redis too.

## Queue and email

Emails and Telegram messages are sent by the `queue` container, so a page doesn't wait for them. Jobs with a sign-in code are encrypted. The worker keeps old code in memory, so restart it after a change: `docker compose restart queue`.

In development every email goes to Mailpit, at <http://localhost:8025>.

## Adding a feature

Ratings are a small, complete example to copy:

1. **Migration, model and factory:** `php artisan make:model Rating -mf`
2. **Permission:** a method in the policy, such as `ToolPolicy::rate()`
3. **Form Request:** `RatingRequest`
4. **Controller:** `RatingController`
5. **Route:** in the right group of `routes/api.php`. Add a new numeric parameter to `Route::patterns()` in `AppServiceProvider`
6. **Answer:** a resource, or new fields in `ToolResource`
7. **Tests:** `RatingControllerTest`
8. **Documentation:** the address in [api.md](api.md)
9. **Frontend:** see [frontend.md](frontend.md#adding-a-page-or-feature)

Loading a relation lazily throws an error outside production, so load it in the controller with `with()` or `load()`.

## Tests

```sh
docker compose exec app php artisan test
docker compose exec app php artisan test --filter=RatingControllerTest
```

`ApiDocumentationTest` compares the routes with [api.md](api.md). It fails if an address is missing there, or no longer exists. It can't tell whether the description is right.

The tests use the `softsiart_testing` database, which Docker creates the first time PostgreSQL starts. Format the code with `vendor/bin/pint --dirty`.
