# Testing mode

Testing mode lets you test Resolv on a live system without emailing or
notifying real users or customers.

## Turning it on

Only users with the **admin** role can use it. The Roles & Permissions page
cannot grant it to anyone else.

1. Open **Admin → Testing**.
2. Add one or more test email addresses.
3. Tick **Testing mode is on** and save.

Testing mode can't be turned on without at least one test address. Each time
it is turned on or off, an entry is written to the activity log (log name
`testing-mode`).

## What changes while it is on

- **Every email** goes only to the test addresses. This covers ticket
  notifications, reminders, escalations, monthly customer reports, guest
  ticket emails, and password-reset and verification emails.
  - The subject starts with `[TEST]`.
  - Cc and Bcc are removed.
  - The `X-Original-To` header lists who would have received it.
- **In-app (bell) notifications** are not created.
- Emails that were already queued when testing mode was turned on are
  redirected too, because the check happens at the moment of sending.
- If the test address list is somehow empty, emails are dropped. They never
  fall back to the real recipients.
- Staff see an amber banner at the top of every page. Admins see the test
  addresses in it, with a link to the Testing page.

Password resets also go to the test addresses, so a real user can't reset
their password while testing mode is on.

## Where it lives

- Settings: `testing.enabled` and `testing.recipients` in the `settings`
  table (no migration needed).
- Code: `App\Services\TestingMode`,
  `App\Listeners\RedirectMailInTestingMode`,
  `App\Listeners\SuppressDatabaseNotificationsInTestingMode`.
