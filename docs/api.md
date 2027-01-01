# API

Laravel offers a JSON API under `/api/v1`, and the Next.js frontend is its only client. The routes are in `routes/api.php` and, for everything that signs people in or out, `routes/web.php`. A test checks that every address is listed here, in the first column of a table.

**Contents:** [Basics](#basics) · [Signing in](#signing-in) · [Your account](#your-account) · [Tools](#tools) · [Recommendations, ratings and comments](#recommendations-ratings-and-comments) · [Screenshots](#screenshots) · [Lists for forms and filters](#lists-for-forms-and-filters) · [Owners only](#owners-only) · [Try it with curl](#try-it-with-curl)

## Basics

- **Address:** `http://localhost:3000/api/v1`. Next.js passes the requests on to Laravel.
- **Format:** send and receive JSON, with the header `Accept: application/json`. Only screenshots are uploaded as form data.
- **Signing in:** a session cookie. There are no API tokens.
- **CSRF:** every request except `GET` needs the header `X-XSRF-TOKEN`, with the decoded value of the `XSRF-TOKEN` cookie. `GET /sanctum/csrf-cookie` sets that cookie.
- **Answers:** the result is in `data`. Times are in UTC, for example `2027-01-01T09:46:35.000000Z`.
- **Pages:** long lists also have `meta`, with `current_page`, `last_page` and `total`. Ask for another page with `?page=2`.

### Errors

| Status | Meaning |
|---|---|
| 401 | Not signed in, or the sign-in code is still missing |
| 403 | Signed in, but not allowed to do this |
| 404 | Doesn't exist |
| 419 | The CSRF token is missing or has expired |
| 422 | Something in the request is wrong. `errors` says what, for each field |
| 429 | Too many requests. Wait and try again |

```json
{
  "message": "The type field is required. (and 3 more errors)",
  "errors": {
    "type": ["The type field is required."],
    "category_ids": ["Choose at least one category."]
  }
}
```

### Limits

| What | Limit |
|---|---|
| Requests under `routes/api.php` | 60 a minute for each person |
| Wrong passwords when signing in | 5, then a short wait |
| Registration and password reset | 6 a minute for each email address |
| Requests that check the current password | 6 a minute |
| Sign-in codes | 5 sent and 5 attempts in 10 minutes |

## Signing in

| Method and path | Body | Answer |
|---|---|---|
| `POST /registration` | `name`, `email`, `password`, `password_confirmation` | 201 and `{"two_factor": "email"}` |
| `POST /session` | `email`, `password` | 202 and `{"two_factor": "email"}` |
| `POST /two-factor-challenge` | `code`, six digits | The signed-in person |
| `PUT /two-factor-challenge` | `email: true` to get it by email, or nothing | Sends a new code |
| `DELETE /session` | – | 204, signed out |
| `POST /password-reset-link` | `email` | 204, sends a link that works for 60 minutes |
| `POST /password-reset` | `token`, `email`, `password`, `password_confirmation` | 204 |

Signing in and registering both take two requests: the first checks the password, and the second the code. `two_factor` says where the code comes from: `email`, `app` or `telegram`.

## Your account

These also work for someone who doesn't have a role yet.

| Method and path | Body | Answer |
|---|---|---|
| `GET /user` | – | The signed-in person |
| `PATCH /user` | `name` | The changed person. Only owners can change an email |
| `DELETE /user` | `password` | 204. The tools they shared are kept, and owners still see the person's name, email address and role |
| `PUT /user/password` | `current_password`, `password`, `password_confirmation` | 204 |
| `GET /user/two-factor` | – | The methods to choose from, such as `["email", "app"]` |
| `POST /user/two-factor` | `method`, `password` | What is needed to finish, such as a QR code |
| `PUT /user/two-factor` | `code`, except for Telegram | The person, with the new method |

```json
{
  "data": {
    "id": 1,
    "name": "Demo Backend",
    "email": "backend@example.com",
    "role": "backend",
    "role_label": "Backend",
    "two_factor": "email"
  }
}
```

`role` is `null` until an owner assigns one.

## Tools

Everything from here on needs a role.

| Method and path | Purpose | Who |
|---|---|---|
| `GET /tools` | List tools | Everyone with a role |
| `POST /tools` | Share a tool | Everyone with a role |
| `GET /tools/{id}` | One tool | Everyone with a role. Until it is approved, its creator and owners |
| `PUT`, `PATCH /tools/{id}` | Edit it. `PATCH` takes only the fields that change | Its creator and owners |
| `DELETE /tools/{id}` | Delete it | Its creator and owners |

### Searching and sorting

`GET /tools` lists approved tools and the person's own. It takes these parameters, which can be combined:

| Parameter | Value |
|---|---|
| `search` | Text in the name or description |
| `type` | `tool`, `library` or `application` |
| `category` | The category's `slug`, such as `testing` |
| `role` | The `slug` of a role the tool is for, such as `qa` |
| `tag` | The tag's name |
| `recommended_for` | A role someone recommends it for, such as `qa` |
| `sort` | `newest` (the default), `name`, `recommended` or `rating` |
| `per_page` | 1 to 50, normally 12 |
| `page` | The page number |

### Fields

| Field | Rules |
|---|---|
| `name` | Required, up to 255 characters |
| `type` | Required: `tool`, `library` or `application` |
| `url` | Required, `http` or `https`. Each link can be shared once |
| `description` | Required, up to 5,000 characters |
| `category_ids` | Required, 1 to 5 category ids |
| `role_ids` | Ids from `GET /roles` |
| `tags` | Up to 10 names of up to 50 characters, without commas. Saved in lower case |
| `how_to_use` | Up to 10,000 characters |
| `examples` | Markdown, up to 10,000 characters |
| `documentation` | Markdown, up to 20,000 characters |
| `documentation_url`, `video_url` | `http` or `https` |
| `difficulty` | `beginner`, `intermediate` or `advanced` |

A member's new tool gets the status `pending`, and an owner's `approved`. A status sent in this request is ignored.

### Answer

```json
{
  "data": {
    "id": 1,
    "name": "Claude Code",
    "type": "application",
    "status": "approved",
    "url": "https://claude.com/claude-code",
    "description": "AI coding assistant that works in the terminal and can read, edit and test a project.",
    "how_to_use": "Open a terminal in the project folder, run \"claude\" and describe the task.",
    "documentation_url": null,
    "documentation": null,
    "examples": null,
    "documentation_html": null,
    "examples_html": null,
    "video_url": null,
    "difficulty": null,
    "categories": [{ "id": 1, "name": "Coding", "slug": "coding" }],
    "roles": [{ "id": 1, "name": "Backend", "slug": "backend" }],
    "tags": [],
    "images": [],
    "creator": { "id": 1, "name": "Demo Backend", "role": "backend" },
    "recommendations_count": 2,
    "recommended_for_my_role_count": 1,
    "my_recommendation": null,
    "ratings_count": 2,
    "average_rating": 4.5,
    "my_rating": 5,
    "can": { "update": true, "delete": true, "review": false },
    "created_at": "2027-01-01T09:46:32.000000Z",
    "updated_at": "2027-01-01T09:46:32.000000Z"
  }
}
```

- `documentation_html` and `examples_html` are safe HTML made from the Markdown. `GET /tools` leaves them out.
- `average_rating` is `null` until someone rates the tool.
- `creator` is `null` if that person deleted their account.
- `can` says what the signed-in person may do, so the frontend knows which buttons to show.

## Recommendations, ratings and comments

Everyone with a role can use these on approved tools.

| Method and path | Body | Answer |
|---|---|---|
| `GET /tools/{id}/recommendations` | – | Who recommends it and why, 20 a page |
| `PUT /tools/{id}/recommendation` | `roles`, at least one, and optionally `note`, up to 1,000 characters | Your recommendation. 201 the first time, then 200 |
| `DELETE /tools/{id}/recommendation` | – | 204 |
| `PUT /tools/{id}/rating` | `score`, a whole number from 1 to 5 | 204 |
| `DELETE /tools/{id}/rating` | – | 204 |
| `GET /tools/{id}/comments` | – | Comments, newest first, 20 a page |
| `POST /tools/{id}/comments` | `body`, up to 2,000 characters | 201 and the comment |
| `DELETE /tools/{id}/comments/{comment}` | – | 204. Only for its author and owners |

Each person has one recommendation and one rating for a tool, so sending another replaces the first.

```json
{
  "data": {
    "id": 2,
    "body": "Works well.",
    "user": { "id": 1, "name": "Demo Backend", "role": "backend" },
    "can": { "delete": true },
    "created_at": "2027-01-01T09:46:35.000000Z"
  }
}
```

## Screenshots

| Method and path | Purpose | Who |
|---|---|---|
| `POST /tools/{id}/images` | Add one, as form data with the field `image` | The tool's creator and owners |
| `GET /tools/{id}/images/{image}` | The image file itself | Everyone who can see the tool |
| `DELETE /tools/{id}/images/{image}` | Delete it | The tool's creator and owners |

A tool can have 6 images: JPG, PNG, WebP or GIF, up to 5 MB each.

## Lists for forms and filters

| Path | Answer |
|---|---|
| `GET /categories` | `id`, `name`, `slug` and `tools_count`, the number of approved tools |
| `GET /tags` | `id` and `name` of tags on approved tools |
| `GET /roles` | `id`, `name` and `slug` of the roles a tool can be for |

## Owners only

| Method and path | Body | Purpose |
|---|---|---|
| `GET /admin/tools` | – | Tools with any status, and `counts` for each status. Takes `status` and the filters of `GET /tools`, always newest first |
| `PUT /admin/tools/{id}/status` | `status`: `approved` or `rejected` | Review a tool |
| `POST /categories` | `name`, with Latin letters only. Numbers and symbols are allowed | Create a category |
| `PUT`, `PATCH /categories/{id}` | `name`, with the same rule | Rename it |
| `DELETE /categories/{id}` | – | Delete it. Its tools are kept |
| `GET /users` | – | People with their email addresses and roles, 25 a page |
| `PUT /users/{id}/role` | `role`, or `null` to remove access | Change someone's role, but not your own |
| `PUT /users/{id}/email` | `email`, and the owner's own `password` | Change someone's email address, or your own |
| `GET /admin/activities` | – | Who did what, 25 a page. `action` shows one kind, such as `account_deleted` |

## Try it with curl

With the project running and the [demo accounts](../README.md#demo-accounts) created:

```sh
SITE=http://localhost:3000
token() { awk '/XSRF-TOKEN/ {print $7}' cookies.txt | sed 's/%3D/=/g'; }
send() { curl -s -b cookies.txt -c cookies.txt -H "X-XSRF-TOKEN: $(token)" -H "Origin: $SITE" \
  -H 'Accept: application/json' -H 'Content-Type: application/json' "$@"; }

curl -s -c cookies.txt "$SITE/sanctum/csrf-cookie"
send -X POST "$SITE/api/v1/session" -d '{"email":"qa@example.com","password":"password"}'
```

Take the code from the email at <http://localhost:8025>, and then:

```sh
send -X POST "$SITE/api/v1/two-factor-challenge" -d '{"code":"123456"}'
send "$SITE/api/v1/tools?sort=rating"
send -X PUT "$SITE/api/v1/tools/1/rating" -d '{"score":5}'
```

`cookies.txt` signs in as you, so delete it afterwards.
