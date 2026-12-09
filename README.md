# Resolv

Resolv is a modern support ticket and help desk platform built with Laravel, Inertia, and Vue. It supports public ticket intake, authenticated customer portals, agent workflows, SLA-aware priorities, and admin management tools for teams and support operations.

## Features

- Public guest ticket submission from the landing page
- Authenticated dashboard for customers, agents, and admins
- Ticket lifecycle management: open, pending, resolved, and closed
- Replies, internal notes, and attachment uploads
- Categories, tags, and application-based ticket organization
- Priority levels with configurable SLA targets, plus per-customer SLA overrides
- Each ticket links to a single customer, with linked systems ("applications") per customer
- Agent assignment and team-aware support workflows
- Admin modules for users, teams, categories, priorities, applications, customers, and automations
- Seeded demo data for local development and testing

## Tech Stack

- PHP 8.3+
- Laravel 13
- Inertia.js + Vue 3
- Tailwind CSS + Vite
- SQLite by default for local development
- Spatie Laravel Permission for role-based access control

## Roles

Resolv supports three main roles:

- **Admin** – full access to tickets, users, teams, and system configuration
- **Agent** – handles assigned tickets and customer communication
- **Customer** – creates and tracks their own tickets

## Local Setup

### 1. Install dependencies

```bash
composer install
npm install
```

### 2. Configure the environment

```bash
cp .env.example .env
php artisan key:generate
```

The default environment uses SQLite and the repository already includes a local database file at `database/database.sqlite`.

### 3. Run migrations and seed demo data

```bash
php artisan migrate --seed
```

### 4. Start the development environment

```bash
composer run-script dev
```

This starts:

- the Laravel development server
- the queue listener
- the log viewer
- the Vite frontend dev server

## Quick Start Option

You can also use the built-in setup script:

```bash
composer run-script setup
php artisan db:seed
```

## Demo Accounts

After seeding the database, you can sign in with:

- **Admin:** admin@resolv.app / password
- **Agent:** sarah@resolv.app / password
- **Agent:** marcus@resolv.app / password

## Common Commands

```bash
# Start local development services
composer run-script dev

# Run the test suite
composer run-script test

# Build frontend assets for production
npm run build

# Reset and reseed the database
php artisan migrate:fresh --seed
```

## Ticket Workflow

1. Guests or registered users submit a support request
2. Tickets receive a generated reference such as `TKT-00001`
3. Staff can assign agents, update status, and classify the issue
4. Replies and attachments are stored against the ticket thread
5. Admins can manage teams, priorities, applications, and automation rules

## Admin Areas

Admins can manage the following sections from the application:

- Users
- Teams
- Categories
- Priorities
- Applications
- Customers (contacts, linked systems, and per-priority SLA overrides)
- Automations

## Notes

- The public home route serves as a guest support portal.
- Authenticated users are redirected to the dashboard.
- Queue, cache, and session drivers are database-backed by default for local development.
- Mail is configured to the `log` driver out of the box, so no SMTP setup is required for a local environment.

## Outgoing Email and Replies

Resolv sends email but never reads it: a reply to a system email does not reach the ticket. Every email says so in its footer and points people to the ticket link, where they reply instead (a reply there reopens a resolved or closed ticket).

| Variable | Purpose |
|---|---|
| `MAIL_FROM_ADDRESS` | Sender of every email. Use an unmonitored address such as `noreply@yourdomain`, ideally with an auto-reply telling people to use their ticket link. |
| `MAIL_REPLY_TO_ADDRESS` | Optional. When set, replies go to this address (e.g. a monitored support inbox) instead of the sender. Leave empty for no Reply-To header. |
| `MAIL_REPLY_TO_NAME` | Optional display name for the Reply-To address. Defaults to `MAIL_FROM_NAME`. |

After changing these on a server, run `php artisan config:cache` if the config is cached, and restart the queue worker, because emails are sent from the queue.

## Testing

Run the automated checks with:

```bash
composer run-script test
```

## Help Page Screenshots

The screenshots on the help page live in `public/images/help/` and are captured with Playwright from fictional demo data. To regenerate them after a UI change:

```bash
npm run build
node scripts/help-screenshots.mjs
```

The script never uses your normal database. It rebuilds a separate MySQL database (`resolv_demo` by default) from `HelpDemoSeeder`, serves the app from it on port 8123 with mail logged, signs in as a guest, customer, agent and admin, and saves one PNG per screen. Override the database or port with `HELP_DB` (the name must contain `demo`) and `HELP_PORT`.

## User Manual

`Resolv_User_Manual.docx` is generated from the help page, so the two always match. After changing the help content (`resources/js/Pages/Help/sections/`) or its screenshots, regenerate it:

```bash
node scripts/user-manual.mjs
```

The manual includes every help section, each marked with who it is for, plus a notifications reference and a roles and permissions table that live in the script. Keep those two tables in step with `app/Notifications` and `database/seeders/PermissionSeeder.php`.

## Versioning and Releases

The current release is set by `version` in `config/app.php` (currently `1.0.0.0`). It is shown on the login page and in the footer of every layout as "Resolv v1.0.0.0".

To release:

1. Bump `version` in `config/app.php` in a pull request and merge it.
2. Tag the merge commit on `main` with the same version, prefixed with `v`, and push the tag: `git tag -a v1.0.0.1 -m "Resolv v1.0.0.1"` then `git push origin v1.0.0.1`.
3. Deploy, then run `php artisan config:cache` if the config is cached.

`APP_VERSION` in `.env` overrides the configured version. Leave it unset so the deployed code decides which version is shown.

## License

This project is open-sourced under the MIT license.
