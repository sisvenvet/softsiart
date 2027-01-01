# Frontend

Next.js 16 with React 19, TypeScript and Tailwind CSS, in the `frontend` folder. It shows the whole interface and gets its data from the [API](api.md).

**Contents:** [Structure](#structure) · [Pages](#pages) · [Components](#components) · [Loading and saving data](#loading-and-saving-data) · [Styles](#styles) · [Adding a page or feature](#adding-a-page-or-feature) · [Checks and tests](#checks-and-tests)

## Structure

| Folder | Contents |
|---|---|
| `app` | Pages. Each only sets the title and renders a component |
| `components` | The interface |
| `lib` | The API client, types and shared logic |
| `e2e` | Browser tests |

The browser only talks to Next.js. `next.config.ts` passes `/api` and `/sanctum/csrf-cookie` on to Laravel, at the address in `BACKEND_URL`. This keeps the login cookie on one site.

## Pages

| Address | Component | Who |
|---|---|---|
| `/` | `Dashboard`, or `Landing` for visitors | Everyone |
| `/tools` | `ToolList` | Anyone with a role |
| `/tools/new` | `ToolForm` | Anyone with a role |
| `/tools/[id]` | `ToolDetails` | Anyone with a role |
| `/tools/[id]/edit` | `EditTool` | The tool's creator and owners |
| `/profile` | `Profile` | Anyone signed in |
| `/admin` | `AdminTools` | Owners |
| `/admin/categories` | `CategoryManager` | Owners |
| `/admin/users` | `People` | Owners |
| `/admin/activity` | `ActivityLog` | Owners |
| `/login`, `/register` | `AuthForm` | Visitors |
| `/forgot-password`, `/reset-password/[token]` | `ForgotPassword`, `ResetPassword` | Visitors |

Pages in `app/(app)` are wrapped in `AppShell`, which finds out who is signed in, sends visitors to the login page, and shows "Waiting for access" to people without a role. Pages in `app/(auth)` don't need an account. The names in brackets aren't part of the address.

## Components

| File in `components/` | What it does |
|---|---|
| `app-shell.tsx` | Menu, signed-in person and access. Offers `useUser()` and `useMember()` |
| `site-layout.tsx`, `auth-page.tsx` | Layout of the pages without a menu |
| `feedback.tsx` | `Dialog`, short messages with `toast()` and questions with `confirm()` |
| `ui.tsx` | Small shared parts: `Field`, `CheckboxGroup`, `Pager`, `PageTitle`, `Loading`, `ErrorMessage`, `Avatar` |
| `filter-selects.tsx` | The filters above a list of tools |
| `tool-list.tsx`, `tool-card.tsx` | The list of tools and its cards |
| `tool-views.tsx` | The page of one tool |
| `tool-form.tsx`, `tool-dialog.tsx`, `tool-images.tsx` | Sharing and editing a tool, on a page or in a dialog |
| `tool-status.tsx` | The status, and the buttons to approve and reject |
| `rating.tsx`, `comments.tsx`, `recommendations.tsx` | What colleagues think of a tool |
| `dashboard.tsx`, `landing.tsx` | The first page, with and without an account |
| `admin-*.tsx`, `people.tsx`, `email-dialog.tsx`, `deleted-accounts.tsx`, `category-manager.tsx`, `activity-log.tsx` | The admin panel |
| `two-factor*.tsx`, `auth-form.tsx`, `password-*.tsx` | Signing in, codes and passwords |

## Loading and saving data

**Loading** uses [SWR](https://swr.vercel.app). The key is the API path, and every component that asks for the same path shares one answer:

```tsx
const { data, error } = useSWR<Page<Comment>, Error>(`/tools/${tool.id}/comments?page=${page}`);
```

**Saving** uses `api()` inside `useSubmit()`, which tracks whether the request is running and what went wrong:

```tsx
const { busy, submit, fieldError, message } = useSubmit();

submit(async () => {
  await api(`/tools/${tool.id}/rating`, { method: "PUT", body: { score } });
  await mutate(isToolKey);
  toast("Saved.");
});
```

- `api()` in `lib/api.ts` adds the CSRF token, and throws an `ApiError` when Laravel refuses.
- `mutate(isToolKey)` loads everything about tools again. The matchers are in `lib/keys.ts`.
- `fieldError("score")` is the message for one field, and `message` is any other error.

**Types** in `lib/types.ts` mirror the resources in Laravel. Change both together.

**Filters** are kept in the page address by `useUrlFilters()`, so they survive a reload and can be shared as a link.

**Permissions** come from Laravel, for example `tool.can.update`. Use them to hide buttons, never as the only protection.

## Styles

Colours and shared classes, such as `btn`, `input`, `panel` and `chip`, are in `app/globals.css`. Use these before writing new ones.

Every field and button needs a label that screen readers can read. `Field` connects a label, hint and error to its input.

## Adding a page or feature

1. Read the guide for this version in `frontend/node_modules/next/dist/docs`. It differs from older versions of Next.js.
2. Add the types to `lib/types.ts`.
3. Write the component in `components`. `rating.tsx` is a small example.
4. For a new page, add `app/(app)/<address>/page.tsx` that sets the title and renders the component. Copy an existing one.
5. Add a link in `app-shell.tsx` or `admin-nav.tsx`, if it needs one.
6. Add a browser test in `e2e`.

The dashboard buttons for each role are in `lib/role-home.ts`.

## Checks and tests

```sh
docker compose exec frontend npm run lint
docker compose exec frontend npx tsc --noEmit
```

The browser tests click through the app with [Playwright](https://playwright.dev). They run on your computer, not in Docker, and need Node.js 24, and PHP 8.5 with `pdo_sqlite`:

```sh
composer install
cd frontend
npm ci
npx playwright install chromium
npm run test:e2e
```

They use the frontend on port 3000, or start it if it isn't running. Laravel runs separately with a temporary database, so your data, Redis and Mailpit are left alone. Answers from Telegram are simulated.
