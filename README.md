# AI toolbox

[Български](README.bg.md)

An internal platform where teams share the AI tools, libraries and applications they discover, and recommend them to colleagues by role.

![Tools recommended for the signed-in user's role](docs/for-you.png)

## What it does

- **Share tools** with a link, type, description and instructions for use. The same link can't be shared twice.
- **Categorise** each tool in one to five categories.
- **Recommend** a tool for one or more roles, with a note explaining why.
- **Find tools** by searching, filtering by type, category or role, and sorting by most recommended.
- **Get suggestions for your role** on the "For you" page.

![All tools with search and filters](docs/all-tools.png)

### Roles

| Role | Access |
|---|---|
| No role yet | Only a "Waiting for access" page |
| Backend, Frontend, QA, Designer, Project manager | See, share and recommend tools; edit and delete their own |
| Owner | All of the above for any tool, plus categories and people's roles |

## Technology

- **Backend:** Laravel 13, PHP 8.5, Sanctum
- **Frontend:** Next.js 16, React 19, TypeScript, Tailwind CSS
- **Database:** PostgreSQL 18 in Docker

The browser only talks to Next.js, which passes `/api` requests on to Laravel. This keeps Laravel's login cookie on one site.

## Setup

You need PHP 8.5 with the `pdo_pgsql` extension, Composer, Node.js 24 and Docker with Compose. Port 5432 must be free, or set another `DB_PORT` in `.env`.

```sh
composer install
cp .env.example .env
php artisan key:generate
docker compose up -d --wait
php artisan migrate --seed
php artisan serve
```

Set your own `DB_PASSWORD` in `.env` before the `docker compose` step.

In a second terminal:

```sh
cd frontend
npm ci
npm run dev
```

Open <http://localhost:3000>. Use `localhost` rather than `127.0.0.1`, otherwise login won't work.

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

To make a registered user an owner without the demo accounts:

```sh
php artisan users:assign-role user@example.com owner
```

## Tests

```sh
php artisan test
cd frontend && npm run lint && npm run build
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
| `GET /tools` | List tools: `search`, `type`, `category`, `recommended_for`, `sort`, `per_page`, `page` |
| `POST /tools` | Share a tool |
| `GET`, `PUT`, `PATCH`, `DELETE /tools/{id}` | View, edit or delete a tool |
| `GET /tools/{id}/recommendations` | Who recommends it, and why |
| `PUT`, `DELETE /tools/{id}/recommendation` | Save or withdraw your recommendation |
| `GET /categories` | List categories |
| `POST /categories`, `PUT`, `DELETE /categories/{id}` | Manage categories (owners) |
| `GET /users`, `PUT /users/{id}/role` | Manage people's roles (owners) |

## Security

- New accounts have no access until an owner gives them a role, and a role can't be set through registration or the profile.
- Laravel checks permissions on every request. The frontend only hides what a user can't do.
- Changes need a CSRF token, passwords are hashed, and login attempts, registrations and API requests are limited.
- Tool links must start with `http` or `https`, so a link can't run a script.
- Changing a password signs out the person's other devices. A reset request never reveals whether an email has an account.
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

- Emails, including password reset links, are written to `storage/logs/laravel.log` until a mail service is set up.
- Anyone who can reach the site can register, although they see nothing until they get a role.
