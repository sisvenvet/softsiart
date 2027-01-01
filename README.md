# AI toolbox

An internal platform where teams share the AI tools, libraries and applications they discover, and recommend them to colleagues by role.

![The dashboard for QA, with Kiwi among the tools recommended for that role](docs/for-you.png)

**Contents:** [What it does](#what-it-does) · [Setup](#setup) · [Adding a tool](#adding-a-tool) · [Roles and permissions](#roles-and-permissions) · [Tests](#tests) · [Documentation](#documentation) · [Known limitations](#known-limitations)

## What it does

- **Share tools** with a link, type, description and instructions for use, plus optional real examples, documentation (a link or Markdown), screenshots, a video link and difficulty. The same link can't be shared twice.
- **Categorise** each tool in one to five categories. Owners can add a new category without leaving the form.
- **Choose who a tool is for** by linking it to one or more roles.
- **Recommend** a tool for one or more roles, with a note explaining why.
- **Rate** a tool from 1 to 5 stars, and change or remove your rating at any time.
- **Comment** on a tool. People can delete their own comments, and owners any comment.
- **Tag** a tool with your own words, such as `chat` or `code review`.
- **Find tools** by searching, filtering by type, category, role or tag, and sorting by most recommended or highest rated.
- **Approve new tools** before colleagues see them. Until then, only the person who shared a tool and owners see it. Owners' own tools are approved at once, and a rejected tool is reviewed again after its creator edits it.
- **Manage everything in an admin panel** for owners: tools with filters by status, category and role, categories, people, and a log of who did what.
- **Start from a dashboard for your role**, with a greeting, buttons for your kind of work and the tools most recommended to you. The buttons for each role are listed in `frontend/lib/role-home.ts`.

![All tools with search and filters, with Kiwi first](docs/all-tools.png)

![The page of the tool Kiwi, with its rating, comments and recommendations](docs/tool.png)

## Technology

- **Backend:** Laravel 13, PHP 8.5, Breeze, Sanctum
- **Frontend:** Next.js 16 (started with `create-next-app`), React 19, TypeScript, Tailwind CSS
- **Database:** PostgreSQL 18
- **Cache:** Redis
- **Containers:** PHP, Nginx, Node.js, a queue worker, Mailpit, Redis and PostgreSQL with Docker Compose

The browser only talks to Next.js, which passes `/api` requests on to Laravel. This keeps Laravel's login cookie on one site.

## Setup

You only need Git and Docker with Compose.

```sh
git clone https://github.com/sisvenvet/softsiart.git
cd softsiart
cp .env.example .env
```

Set your own `DB_PASSWORD` in `.env` now, because the database keeps the password from its first start. Then:

```sh
docker compose up -d --wait --build
docker compose exec app php artisan db:seed
```

The first start takes a few minutes, because it also installs the PHP and Node packages, creates the app key and runs the migrations. The last command adds the categories and the [demo accounts](#demo-accounts).

To try it, open <http://localhost:3000>, sign in as `owner@example.com` with the password `password`, and take the code from the email in Mailpit at <http://localhost:8025>.

| Address | What it is |
|---|---|
| <http://localhost:3000> | The app |
| <http://localhost:8025> | Mailpit, which catches every email the app sends |
| <http://localhost:8000> | Laravel, which sends you to the app |

Use `localhost` rather than `127.0.0.1`, otherwise login won't work.

### Everyday commands

| Command | What it does |
|---|---|
| `docker compose up -d --wait` | Start the project |
| `docker compose stop` | Stop it and keep the data |
| `docker compose ps` | Show whether each container is healthy |
| `docker compose logs -f app frontend` | Follow the logs |
| `docker compose exec app php artisan migrate` | Update the database after pulling new code |
| `docker compose restart queue` | Load new code or settings into the queue worker |
| `docker compose down -v` | Remove the containers **and delete the database** |

### Containers

| Container | Purpose |
|---|---|
| `frontend` | Node.js with Next.js |
| `nginx` | Web server in front of Laravel |
| `app` | PHP-FPM with Laravel |
| `queue` | Sends emails in the background |
| `mailpit` | Shows sent emails in the browser |
| `postgres` | Database |
| `redis` | Cache |

### If something doesn't work

- **"Set DB_PASSWORD in .env":** the `.env` file or the password in it is missing.
- **"password authentication failed":** `DB_PASSWORD` changed after the first start. Put the old one back, or delete the database with `docker compose down -v` and start again.
- **Signing in returns you to the login page:** open `localhost`, not `127.0.0.1`.
- **A code doesn't arrive:** check Mailpit, then `docker compose logs queue`.
- **"Undefined table":** run the migrations with the command above.
- **A container isn't healthy:** read its logs, for example `docker compose logs app`.

If a port is taken, set `APP_PORT`, `MAILPIT_PORT`, `MAILPIT_SMTP_PORT`, `REDIS_PORT` or `DB_PORT` in `.env`. If you change `FRONTEND_PORT`, also set `FRONTEND_URL=http://localhost:PORT` and `SANCTUM_STATEFUL_DOMAINS=localhost:PORT`. If your Linux user id isn't 1000, set `HOST_UID` and `HOST_GID`.

### Without containers for PHP and Node

With PHP 8.5 (`pdo_pgsql`, `redis`), Composer and Node.js 24 installed, you can run Laravel and Next.js directly:

```sh
composer install
cp .env.example .env
php artisan key:generate
docker compose up -d --wait postgres redis mailpit
php artisan migrate --seed
php artisan serve
```

Then run `php artisan queue:work` in a second terminal, and `npm ci` and `npm run dev` in `frontend/` in a third.

### Demo accounts

The password for all of them is `password`. They are never created in production. Signing in also takes a code from an email, which you find in Mailpit at <http://localhost:8025>.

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

## Adding a tool

Anyone with a role can share a tool:

1. Sign in and press **Share a tool** on the dashboard or under **All tools**.
2. Fill in the **name**, **type**, **link** and **what it does**, and choose one to five **categories**.
3. Add what helps colleagues, if you like: how to use it, real examples, documentation, screenshots, a video link, difficulty, tags, and the roles it is for. Examples and documentation can use Markdown.
4. Save. The tool is now **pending**, and only you and owners see it.
5. An owner opens **Admin**, filters by **Pending**, and approves or rejects it. Once approved, everyone with a role sees it and can rate it, comment on it and recommend it.

Owners' own tools are approved at once. If a tool is rejected, its creator can edit it, which sends it for review again. Sharing a link that is already in the list shows an error.

To add tools to the demo data, use `database/seeders/DemoSeeder.php`. To add them from a program, use `POST /tools` in the [API](docs/api.md).

## Roles and permissions

Every account has one role or none. New accounts have none and see only a "Waiting for access" page, until an owner gives them a role under **Admin → People**.

The roles are Backend, Frontend, QA, Designer, Project manager, Product manager, Data scientist and Owner. All except Owner have the same permissions. They differ in the dashboard and in which recommendations come first.

| Action | No role | Member | Owner |
|---|:-:|:-:|:-:|
| Edit their name, password and sign-in method | ✓ | ✓ | ✓ |
| See approved tools | – | ✓ | ✓ |
| Share a tool | – | ✓, after approval | ✓, at once |
| Rate, comment on and recommend approved tools | – | ✓ | ✓ |
| Edit and delete a tool | – | Their own | Any |
| Delete a comment | – | Their own | Any |
| See pending and rejected tools | – | Their own | Any |
| Approve and reject tools | – | – | ✓ |
| Manage categories | – | – | ✓ |
| Give people roles | – | – | ✓, except to themselves |
| Change email addresses | – | – | ✓, also their own |
| See email addresses, deleted accounts and the activity log | – | – | ✓ |

Laravel checks these permissions on every request. The frontend only hides what a person can't do.

**The first owner** is created from the command line, after that person has registered:

```sh
docker compose exec app php artisan users:assign-role user@example.com owner
```

To add a new role, see [docs/backend.md](docs/backend.md#adding-a-role).

## Tests

```sh
docker compose exec app php artisan test
docker compose exec frontend npm run lint
```

GitHub runs these checks for every pull request and every push to `main`, as described in `.github/workflows/ci.yml`. They also fail if an API address is missing from [docs/api.md](docs/api.md).

There are also browser tests, which run on your computer instead of in Docker. See [docs/frontend.md](docs/frontend.md#checks-and-tests).

## Documentation

| Document | What it covers |
|---|---|
| [docs/api.md](docs/api.md) | Every address, with fields, examples, errors and limits |
| [docs/backend.md](docs/backend.md) | Laravel: components, database, signing in, permissions, security and caching |
| [docs/frontend.md](docs/frontend.md) | Next.js: pages, components, loading data and browser tests |
| [docs/telegram.md](docs/telegram.md) | Sign-in codes in Telegram (optional) |
| [docs/ai-agents.md](docs/ai-agents.md) | How AI was used, and prompts to start an agent with |
| [AGENTS.md](AGENTS.md) | Rules for AI agents that work on the code |

## Known limitations

- Emails go to Mailpit, not to real inboxes, until a mail service is set up.
- The containers are for development. Hosting the app publicly needs a production setup with HTTPS.
- New email addresses aren't checked with a code. If someone can't sign in because theirs is mistyped, an owner can correct it under **Admin → People**.
- Comments can be deleted but not edited.
- The activity log covers tools, categories and roles changed in the app, and deleted accounts, not ratings, comments or commands such as `users:assign-role`.
- Anyone who can reach the site can register, although they see nothing until they get a role.
