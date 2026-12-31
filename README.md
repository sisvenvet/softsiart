# AI toolbox

An internal platform where teams share the AI tools, libraries and applications they discover, and recommend them to colleagues by role.

![Tools recommended for the signed-in user's role](docs/for-you.png)

## What it does

- **Share tools** with a link, type, description and instructions for use, plus optional real examples, documentation (a link or Markdown), screenshots, a video link and difficulty. The same link can't be shared twice.
- **Categorise** each tool in one to five categories. Owners can add a new category without leaving the form.
- **Choose who a tool is for** by linking it to one or more roles.
- **Recommend** a tool for one or more roles, with a note explaining why.
- **Tag** a tool with your own words, such as `chat` or `code review`.
- **Find tools** by searching, filtering by type, category, role or tag, and sorting by most recommended.
- **Start from a dashboard for your role**, with a greeting, buttons for your kind of work and the tools most recommended to you. The buttons for each role are listed in `frontend/lib/role-home.ts`.

![All tools with search and filters](docs/all-tools.png)

### Roles

| Role | Access |
|---|---|
| No role yet | Only a "Waiting for access" page |
| Backend, Frontend, QA, Designer, Project manager, Product manager, Data scientist | See, share and recommend tools; edit and delete their own |
| Owner | All of the above for any tool, plus categories and people's roles |

## Technology

- **Backend:** Laravel 13, PHP 8.5, Breeze, Sanctum
- **Frontend:** Next.js 16 (started with `create-next-app`), React 19, TypeScript, Tailwind CSS
- **Database:** PostgreSQL 18
- **Containers:** PHP, Nginx, Node.js, a queue worker, Mailpit and PostgreSQL with Docker Compose

The browser only talks to Next.js, which passes `/api` requests on to Laravel. This keeps Laravel's login cookie on one site.

## Setup

You only need Docker with Compose.

```sh
cp .env.example .env
docker compose up -d --wait --build
docker compose exec app php artisan db:seed
```

Set your own `DB_PASSWORD` in `.env` before the second step. The first start takes longer, because it also installs the PHP and Node packages, creates the app key and runs the migrations.

| Address | What it is |
|---|---|
| <http://localhost:3000> | The app |
| <http://localhost:8025> | Mailpit, which catches every email the app sends |
| <http://localhost:8000> | Laravel, which sends you to the app |

Use `localhost` rather than `127.0.0.1`, otherwise login won't work.

### Containers

| Container | Purpose |
|---|---|
| `frontend` | Node.js with Next.js |
| `nginx` | Web server in front of Laravel |
| `app` | PHP-FPM with Laravel |
| `queue` | Sends emails in the background |
| `mailpit` | Shows sent emails in the browser |
| `postgres` | Database |

If a port is taken, set `APP_PORT`, `MAILPIT_PORT`, `MAILPIT_SMTP_PORT` or `DB_PORT` in `.env`. If you change `FRONTEND_PORT`, also set `FRONTEND_URL=http://localhost:PORT` and `SANCTUM_STATEFUL_DOMAINS=localhost:PORT`. If your Linux user id isn't 1000, set `HOST_UID` and `HOST_GID`.

### Without containers for PHP and Node

With PHP 8.5 (`pdo_pgsql`), Composer and Node.js 24 installed, you can run Laravel and Next.js directly:

```sh
composer install
cp .env.example .env
php artisan key:generate
docker compose up -d --wait postgres mailpit
php artisan migrate --seed
php artisan serve
```

Then run `php artisan queue:work` in a second terminal, and `npm ci` and `npm run dev` in `frontend/` in a third.

### Demo accounts

The password for all of them is `password`. They are never created in production.

| Email | Role |
|---|---|
| `owner@example.com` | Owner |
| `backend@example.com` | Backend |
| `frontend@example.com` | Frontend |
| `qa@example.com` | QA |
| `designer@example.com` | Designer |
| `project-manager@example.com` | Project manager |
| `product-manager@example.com` | Product manager |
| `data-scientist@example.com` | Data scientist |

To make a registered user an owner without the demo accounts:

```sh
php artisan users:assign-role user@example.com owner
```

## Tests

```sh
docker compose exec app php artisan test
docker compose exec frontend npm run lint
```

The backend tests use a separate `softsiart_testing` database, which Docker creates the first time it starts.

## API

All paths start with `/api/v1`.

| Method and path | Purpose |
|---|---|
| `POST /registration` | Create an account |
| `POST /session`, `DELETE /session` | Sign in, sign out |
| `POST /password-reset-link`, `POST /password-reset` | Email a reset link, set a new password |
| `GET`, `PATCH`, `DELETE /user` | View, edit or delete your account |
| `PUT /user/password` | Change your password |
| `GET /tools` | List tools: `search`, `type`, `category`, `role`, `tag`, `recommended_for`, `sort`, `per_page`, `page` |
| `POST /tools` | Share a tool |
| `GET`, `PUT`, `PATCH`, `DELETE /tools/{id}` | View, edit or delete a tool |
| `GET /tools/{id}/recommendations` | Who recommends it, and why |
| `PUT`, `DELETE /tools/{id}/recommendation` | Save or withdraw your recommendation |
| `POST /tools/{id}/images`, `GET`, `DELETE /tools/{id}/images/{image}` | Add, open or delete a screenshot |
| `GET /tags` | List the tags in use |
| `GET /roles` | List the roles a tool can be for |
| `GET /categories` | List categories |
| `POST /categories`, `PUT`, `DELETE /categories/{id}` | Manage categories (owners) |
| `GET /users`, `PUT /users/{id}/role` | Manage people's roles (owners) |

## Login with Laravel Breeze

Login started from [Laravel Breeze](https://github.com/laravel/breeze), which generates ready-made authentication code inside the project. That code was then adapted for a separate Next.js frontend:

- **Kept from Breeze:** the login check in `app/Http/Requests/Auth/LoginRequest.php`, which also blocks further attempts for a short time after five wrong passwords.
- **Rewritten as an API, following Breeze's logic:** registration, sign-out, password reset, profile and account deletion.
- **Replaced:** Breeze's Vue pages, with pages in Next.js.
- **Added:** Laravel Sanctum, which recognises the signed-in person through a secure session cookie, and roles assigned by an owner.

Breeze is a development dependency, because it only generates code and isn't needed while the app runs. Don't run `php artisan breeze:install` again: it can overwrite the adapted files.

## Security

- New accounts have no access until an owner gives them a role, and a role can't be set through registration or the profile.
- Laravel checks permissions on every request. The frontend only hides what a user can't do.
- Changes need a CSRF token, passwords are hashed, and login attempts, registrations and API requests are limited.
- Screenshots are checked by content, stored privately and shown only to signed-in people with a role. Raw HTML and script links are removed from Markdown.
- Tool links must start with `http` or `https`, so a link can't run a script.
- Changing a password signs out the person's other devices. The registration and password reset pages do reveal whether an email has an account, so that people notice a mistyped address.
- Colleagues see each other's names and roles. Only owners see email addresses.

## How AI was used

The project was built with [Claude Code](https://claude.com/claude-code) as an assistant. Laravel Boost gave it guidelines for this Laravel version.

**The person** set the goal, chose the direction and approved each stage: Next.js instead of the starter's Vue pages, PostgreSQL instead of SQLite, the order of work, and what to commit.

**The AI** compared the starter project with the task, proposed a plan, wrote the code and tests, and checked the result in a real browser.

Running and testing the work, not just generating it, caught problems such as these:

- Search ignored letter case only for Latin letters on SQLite, and would have become case-sensitive on PostgreSQL. It now works for Cyrillic too, and a test covers it.
- PostgreSQL rejects a tool address with a non-numeric ID, which could have caused a server error. It now returns "not found".
- The limit on sign-ups and password resets was shared by the whole company, because Laravel sees every visitor through Next.js. It now applies to each email address.

## Known limitations

- Emails go to Mailpit, not to real inboxes, until a mail service is set up.
- The containers are for development. Hosting the app publicly needs a production setup with HTTPS.
- Anyone who can reach the site can register, although they see nothing until they get a role.
