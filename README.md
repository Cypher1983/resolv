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

## License

This project is open-sourced under the MIT license.
