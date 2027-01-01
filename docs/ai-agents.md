# Working with AI agents

How AI was used to build this project, how agents are set up in it, and prompts to start the next session with.

## What an agent finds in the project

| File | Purpose |
|---|---|
| [`AGENTS.md`](../AGENTS.md) | The structure, rules and checks of this project. Many agents read it on their own |
| [`CLAUDE.md`](../CLAUDE.md) | Loaded by Claude Code. Points to `AGENTS.md` and adds general Laravel guidelines from Laravel Boost |
| [`frontend/AGENTS.md`](../frontend/AGENTS.md) | Written by Next.js. Tells agents to read the documentation of the installed version |
| [`.mcp.json`](../.mcp.json) | Starts the Laravel Boost MCP server, which gives the agent the database structure, logs and Laravel documentation |
| [`.claude/skills`](../.claude/skills) | Instructions for Laravel, tests, Tailwind CSS and deployment, which Claude Code loads when it needs them |
| [`boost.json`](../boost.json) | Which Boost guidelines and skills are installed |

`php artisan boost:update` rewrites the Boost part of `CLAUDE.md`. Write your own rules in `AGENTS.md`, where they are safe.

## Starting an agent

1. Start the project as described in the [README](../README.md#setup).
2. For Laravel Boost, the computer itself also needs PHP 8.5, and the packages in `vendor`, which the first start installs.
3. Open a terminal in the project folder, not in `frontend`, and run `claude`.
4. Claude Code asks whether to trust the `laravel-boost` server. Allow it, then check with `/mcp` that it is connected.
5. Paste the first prompt below.

Another agent works too, if it can read `AGENTS.md` and run commands.

## Starter prompts

Replace the parts in `<angle brackets>`.

### First message of a session

```text
Read AGENTS.md, README.md and the last 5 commits. Then check that the containers
are running and that the backend tests pass. Don't change anything yet.
Tell me in a few sentences what the project does, what state it is in,
and anything that looks broken.
```

### A new feature

```text
I want <people to be able to save tools as favourites>.

Look at how recommendations and ratings work and follow the same structure:
migration, model, factory, policy, Form Request, controller, resource, route,
tests, then the frontend.

First give me a short plan: which files change, who is allowed to do what,
and what you are unsure about. Wait for my approval before writing code.
When you finish, run every check in AGENTS.md and show me the results.
```

### A bug

```text
This goes wrong: <what you did, what you expected, what happened>.

Find the cause before you change anything, and explain it to me.
Then write a test that fails because of the bug, fix the bug, and show that
the test now passes. Don't change unrelated code.
```

### A change in the interface

```text
Change <the tool page> so that <what should be different>.

Reuse the components in frontend/components and the styles in globals.css.
Check the result in a real browser at desktop width and at 390 px,
with the keyboard only, and as both a member and an owner.
```

### A new role

```text
Add the role <DevOps>. Find every place that lists the roles, in Laravel,
in the database and in the frontend, and tell me which ones you found before you
change them. Existing people and tools must keep their roles.
```

### A review before committing

```text
Review my uncommitted changes as a strict colleague. Look for bugs, missing
permission checks, missing tests, and code that isn't needed. List what you
find by importance, with the file and line. Don't fix anything until I choose.
```

### Cleanup

```text
Look for unused code, duplicated code and outdated documentation. For each
item, show how you know that it isn't needed. Remove only what I approve,
and run all tests afterwards.
```

### End of a session

```text
Update README.md, AGENTS.md and the files in docs/ if today's changes made them outdated.
Summarise what was done, what is unfinished, and what to do next.
Suggest a commit message, but don't commit.
```

## What worked well

- **Ask for a plan first.** Correcting a plan is cheaper than correcting code.
- **Point to an example.** "Like recommendations" says more than a long description.
- **Ask for proof.** Passing tests and a check in a real browser, not "it should work".
- **One task at a time,** with a commit after each.
- **Read what changed** before committing. The person is responsible for the result.
- **Keep secrets out.** Don't paste passwords or tokens, such as the Telegram bot token, into a prompt.

## How AI was used here

The project was built with [Claude Code](https://claude.com/claude-code).

**The person** set the goal, chose the direction and approved each stage: Next.js instead of the starter's Vue pages, PostgreSQL instead of SQLite, the order of work, and what to commit.

**The AI** compared the starter project with the task, proposed a plan, wrote the code and tests, and checked the result.

Running and testing the work, not just generating it, caught problems such as these:

- Search ignored letter case only for Latin letters on SQLite, and would have become case-sensitive on PostgreSQL. It now works for Cyrillic too, and a test covers it.
- PostgreSQL rejects a tool address with a non-numeric ID, which could have caused a server error. It now returns "not found".
- The limit on sign-ups and password resets was shared by the whole company, because Laravel sees every visitor through Next.js. It now applies to each email address.
- Connecting Telegram needed the Telegram app on the same computer. The page now also shows a QR code for the phone, and a message to send from Telegram Web.
