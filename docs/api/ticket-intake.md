# Ticket Intake API

Lets an external website (for example a "Contact support" form) create tickets in Resolv.

- **Endpoint:** `POST /api/v1/tickets`
- **Auth:** application API key (`Authorization: Bearer rsv_…`)
- **Formats:** `application/json`, or `multipart/form-data` when sending attachments
- **Result:** a guest ticket filed under the system the key belongs to, routed and notified exactly like a ticket from the Resolv guest form

Other systems, such as WatchTowerX, read tickets across all systems with an **integration key**. See [section 8](#8-integration-api).

**Contents:** [Quick start](#quick-start) · [1. How it works](#1-how-it-works) · [2. Setup](#2-setup-resolv-administrators) · [3. API reference](#3-api-reference) · [4. Examples](#4-examples) · [5. Security checklist](#5-security-checklist-for-website-developers) · [6. Troubleshooting](#6-troubleshooting) · [7. Implementation notes](#7-implementation-notes-resolv-developers) · [8. Integration API](#8-integration-api)

---

## Quick start

1. **Get a key.** Ask a Resolv administrator for an application key for your website ([section 2](#2-setup-resolv-administrators)). It starts with `rsv_`. Keep it on your server.
2. **Send a ticket** from your server:

   ```bash
   curl -X POST "https://<your-resolv-host>/api/v1/tickets" \
     -H "Authorization: Bearer $RESOLV_API_KEY" \
     -H "Accept: application/json" \
     -H "Content-Type: application/json" \
     -d '{"name": "Jane Visitor", "email": "jane@example.com", "subject": "Cannot log in", "description": "The login page keeps refreshing."}'
   ```

3. **Read the result.** A `201 Created` response contains `data.reference_id` (e.g. `TKT-00042`) and `data.track_url`. Show both to the visitor. A `422` response lists `errors` per field.

For the full field list see [section 3](#3-api-reference). For code examples in other languages see [section 4](#4-examples).

---

## 1. How it works

```
Visitor ──form──▶ Your website backend ──POST /api/v1/tickets + API key──▶ Resolv
                         ▲                                                  │
                         └───────── 201 { reference_id, track_url } ◀───────┘
```

1. The visitor submits the form on your website.
2. **Your website's server** forwards the fields to Resolv with the API key.
3. Resolv creates the ticket, then:
   - files it under the key's **System / Application**, which decides the owning team;
   - links it to a customer when the email matches a known customer or contact;
   - routes and auto-assigns it, and notifies admins and the team or assignee;
   - emails the requester a "ticket submitted" confirmation with a tracking link.
4. Resolv returns the ticket reference and a tracking URL you can show the visitor.

> **Call the API from your server, never from browser JavaScript.** Anyone who can see the key can create tickets with it.

---

## 2. Setup (Resolv administrators)

### One-time, per environment

```bash
php artisan migrate                                  # creates the api_keys table
php artisan db:seed --class=PermissionSeeder         # adds api-keys.* permissions to the admin role
```

Optional `.env` setting:

| Variable | Default | Meaning |
|---|---|---|
| `TICKET_API_RATE_LIMIT` | `30` | Intake requests allowed per minute, per application key and client IP |
| `TICKET_INTEGRATION_API_RATE_LIMIT` | `120` | Requests allowed per minute, per integration key |

### Issuing a key

1. Make sure the website has a **System / Application** under **Admin → Systems**. Set its **Team** so tickets are routed to the right team, and keep it **Active**.
2. Go to **Admin → API Keys → Create API Key**.
3. Give the key a descriptive name (e.g. `acme.com contact form`), keep the type **Application key**, and choose the system. For an integration key, see [section 8](#8-integration-api).
4. **Copy the key from the yellow panel straight away.** It is shown only once. Resolv stores only a hash of it.
5. Hand the key to the website team over a secure channel (password manager, not email or chat).

### Managing keys

| Action | Effect |
|---|---|
| **Rename** | Changes the label only. The key keeps working. |
| **Revoke** | The key stops working immediately (`401`). It stays listed for auditing. |
| **Delete** | Removes the key entirely. |
| Deactivate the system | Every key for that system returns `403` until the system is reactivated. |

The **Last used** column shows when each key last made a successful request. To **rotate** a key, create a new one, deploy it on the website, then revoke the old one.

Managing keys requires the `api-keys.view/create/update/delete` permissions, which are granted to admins by default.

---

## 3. API reference

### Request

```
POST https://<your-resolv-host>/api/v1/tickets
Authorization: Bearer rsv_xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx
Accept: application/json
Content-Type: application/json
```

You can send the key in an `X-Api-Key: rsv_…` header instead of `Authorization`.

| Field | Type | Required | Rules |
|---|---|---|---|
| `name` | string | yes | max 255 |
| `email` | string | yes | valid email, max 255. Used for the confirmation email and customer matching. |
| `subject` | string | yes | max 255 |
| `description` | string | yes | max 20,000 characters |
| `category_id` | integer | no | ID of an existing Resolv category, shown in the **ID** column under **Admin → Categories**. Ask a Resolv administrator for the ID you need. If you're unsure, leave the field out: agents set the category during triage. |
| `attachments[]` | file[] | no | up to 5 files, 10 MB each; `pdf, doc, docx, xls, xlsx, csv, txt, jpg, jpeg, png, webp` (multipart only) |

With an application key, these are fixed by Resolv and **cannot** be set by the caller (integration keys can set the system and priority; see [section 8](#8-integration-api)):

- **System / Application:** always the key's system.
- **Priority:** always `medium`. Agents can change it after triage.
- **Status:** always `open`.

Any other fields are ignored.

### Success: `201 Created`

```json
{
  "data": {
    "reference_id": "TKT-00042",
    "status": "open",
    "subject": "Cannot log in",
    "track_url": "https://<your-resolv-host>/tickets/42/track?expires=…&signature=…",
    "created_at": "2026-11-18T09:15:02+02:00"
  }
}
```

`track_url` is a signed link, valid for 90 days, where the requester can follow the ticket without logging in. It is the same link Resolv emails them. Show it on your thank-you page or keep it with your own record of the submission.

### Errors

All errors are JSON, with or without an `Accept` header.

| Status | When | Body |
|---|---|---|
| `401` | Key missing, unknown, revoked, or its system was deleted | `{"message": "Invalid or missing API key."}` |
| `403` | The key's system is inactive | `{"message": "This system is not accepting tickets."}` |
| `422` | Validation failed | `{"message": "…", "errors": {"email": ["The email field must be a valid email address."]}}` |
| `429` | Rate limit exceeded | `{"message": "Too Many Attempts."}` and a `Retry-After` header (seconds) |
| `5xx` | Server error | Retry later with backoff |

Show `422` field errors next to your form fields. Treat `401` and `403` as configuration problems: log them and alert your team, because the visitor can't fix them.

---

## 4. Examples

Each example reads the key from an environment variable such as `RESOLV_API_KEY`. Never hard-code it or commit it.

### cURL

```bash
curl -X POST "https://resolv.example.com/api/v1/tickets" \
  -H "Authorization: Bearer $RESOLV_API_KEY" \
  -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -d '{
        "name": "Jane Visitor",
        "email": "jane@example.com",
        "subject": "Cannot log in",
        "description": "The login page keeps refreshing."
      }'
```

With attachments (multipart):

```bash
curl -X POST "https://resolv.example.com/api/v1/tickets" \
  -H "Authorization: Bearer $RESOLV_API_KEY" \
  -H "Accept: application/json" \
  --form-string "name=Jane Visitor" \
  --form-string "email=jane@example.com" \
  --form-string "subject=Invoice query" \
  --form-string "description=See the attached invoice." \
  -F "attachments[]=@invoice.pdf" \
  -F "attachments[]=@screenshot.png"
```

### PHP (Laravel website)

```php
use Illuminate\Support\Facades\Http;

$response = Http::withToken(config('services.resolv.key'))
    ->acceptJson()
    ->timeout(15)
    ->post(config('services.resolv.url').'/api/v1/tickets', [
        'name'        => $request->input('name'),
        'email'       => $request->input('email'),
        'subject'     => $request->input('subject'),
        'description' => $request->input('message'),
    ]);

if ($response->created()) {
    $reference = $response->json('data.reference_id');
    $trackUrl  = $response->json('data.track_url');
} elseif ($response->status() === 422) {
    $errors = $response->json('errors');      // show these next to the form fields
} else {
    report(new \RuntimeException('Resolv ticket API failed: '.$response->status()));
}
```

With attachments, call `->attach('attachments[]', $contents, $filename)` once per file before `->post(...)`.

### PHP (plain, no framework)

```php
$ch = curl_init('https://resolv.example.com/api/v1/tickets');
curl_setopt_array($ch, [
    CURLOPT_POST           => true,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT        => 15,
    CURLOPT_HTTPHEADER     => [
        'Authorization: Bearer '.getenv('RESOLV_API_KEY'),
        'Accept: application/json',
        'Content-Type: application/json',
    ],
    CURLOPT_POSTFIELDS => json_encode([
        'name'        => $_POST['name'] ?? '',
        'email'       => $_POST['email'] ?? '',
        'subject'     => $_POST['subject'] ?? '',
        'description' => $_POST['message'] ?? '',
    ]),
]);

$body   = json_decode(curl_exec($ch), true);
$status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($status === 201) {
    echo 'Thanks! Your reference is '.htmlspecialchars($body['data']['reference_id']);
}
```

### Node.js (Express backend)

```js
app.post('/support', express.json(), async (req, res) => {
  const response = await fetch(`${process.env.RESOLV_URL}/api/v1/tickets`, {
    method: 'POST',
    headers: {
      Authorization: `Bearer ${process.env.RESOLV_API_KEY}`,
      Accept: 'application/json',
      'Content-Type': 'application/json',
    },
    body: JSON.stringify({
      name: req.body.name,
      email: req.body.email,
      subject: req.body.subject,
      description: req.body.message,
    }),
  });

  const body = await response.json();

  if (response.status === 201) return res.json({ reference: body.data.reference_id, trackUrl: body.data.track_url });
  if (response.status === 422) return res.status(422).json({ errors: body.errors });

  console.error('Resolv ticket API failed', response.status, body);
  return res.status(502).json({ message: 'Support is unavailable, please try again later.' });
});
```

### Python (requests)

```python
import os
import requests

RESOLV_URL = os.environ["RESOLV_URL"]
HEADERS = {
    "Authorization": f"Bearer {os.environ['RESOLV_API_KEY']}",
    "Accept": "application/json",
}

def create_ticket(name, email, subject, description, files=()):
    fields = {"name": name, "email": email, "subject": subject, "description": description}

    if files:
        # Multipart: one ("attachments[]", (filename, bytes)) pair per file.
        attachments = []
        for path in files:
            with open(path, "rb") as f:
                attachments.append(("attachments[]", (os.path.basename(path), f.read())))

        response = requests.post(
            f"{RESOLV_URL}/api/v1/tickets",
            headers=HEADERS,
            data=fields,
            files=attachments,
            timeout=15,
        )
    else:
        response = requests.post(f"{RESOLV_URL}/api/v1/tickets", headers=HEADERS, json=fields, timeout=15)

    if response.status_code == 201:
        return response.json()["data"]          # reference_id, track_url, ...
    if response.status_code == 422:
        raise ValueError(response.json()["errors"])  # show these next to the form fields

    response.raise_for_status()                 # 401, 403, 429, 5xx: log and alert
```

Don't set `Content-Type` yourself: `requests` sets it for both `json=` and `files=`.

### HTML form posting to your own backend

The browser only talks to **your** site. Your backend route (above) adds the key and calls Resolv.

```html
<form method="POST" action="/support">
  <input name="name" required maxlength="255" placeholder="Your name">
  <input name="email" type="email" required maxlength="255" placeholder="Email">
  <input name="subject" required maxlength="255" placeholder="Subject">
  <textarea name="message" required maxlength="20000" placeholder="How can we help?"></textarea>

  <!-- Honeypot: hidden from people, often filled in by bots. Drop the submission on your server if it has a value. -->
  <input name="website" tabindex="-1" autocomplete="off" style="position:absolute;left:-9999px">

  <button type="submit">Send</button>
</form>
```

---

## 5. Security checklist for website developers

- [ ] The API key lives in server-side config or a secrets store, never in front-end code, a repository, or logs.
- [ ] Calls go over **HTTPS** only.
- [ ] Your form has its own spam protection (honeypot and/or captcha, and per-visitor rate limiting). Resolv's rate limit protects Resolv, not your form.
- [ ] Validate on your side as well, so visitors get fast feedback.
- [ ] Don't retry automatically after a `422`. Retry `429` and `5xx` only, with backoff (respect `Retry-After`), so you don't create duplicate tickets.
- [ ] Use a separate key per website or environment (production, staging) so each can be revoked on its own.

### Testing before go-live

Test against a staging Resolv with a staging key where you can. Every successful test creates a real ticket and sends a real email, so on production, tell the support team first and use an inbox you control.

- [ ] A valid submission returns `201` with a `reference_id` and `track_url`.
- [ ] The ticket appears in Resolv under the right **System / Application** and team.
- [ ] The requester receives "We've received your ticket: TKT-…", and its link opens the ticket's tracking page.
- [ ] An invalid email returns `422`, and your form shows the error next to the email field.
- [ ] A submission with an attachment arrives with the file attached (if your form allows attachments).
- [ ] A wrong key returns `401`, and your site shows the visitor a friendly message and alerts your team.
- [ ] The key does not appear in your page source, browser network tab, repository or logs.

---

## 6. Troubleshooting

| Symptom | Check |
|---|---|
| `401` on every call | Key copied completely, including the `rsv_` prefix? Not revoked under **Admin → API Keys**? Header spelled `Authorization: Bearer <key>`? |
| `403` | The key's system is inactive. Activate it under **Admin → Systems**. |
| `422` on `category_id` | No category has that ID, or the category was deleted. Ask a Resolv administrator for a current ID, or leave the field out. |
| `422` on attachments | Send as `multipart/form-data` with the field name `attachments[]`; check the file types and the 10 MB limit. |
| `429` | You hit `TICKET_API_RATE_LIMIT`. Slow down or ask an admin to raise the limit. |
| Ticket not reaching the expected team | The system's **Team** decides routing. Set it under **Admin → Systems**. |
| Requester got no confirmation email | Check that the queue worker is running. Notifications are queued. |

---

## 7. Implementation notes (Resolv developers)

| Concern | Location |
|---|---|
| Route | `routes/api.php`, in the `v1` group with middleware `api.key` then `throttle:ticket-api` |
| Integration routes | `routes/api.php`, in a second `v1` group with `api.key` then `throttle:integration-api`; each route adds `api.scope:<scope>` |
| Key authentication | `app/Http/Middleware/AuthenticateApiKey.php`, registered as the alias `api.key` in `bootstrap/app.php`, and placed before `ThrottleRequests` in the middleware priority list so limiters can key on the API key |
| Scope check | `app/Http/Middleware/RequireApiKeyScope.php`, alias `api.scope`: lets through integration keys holding the scope |
| Key model | `app/Models/ApiKey.php`: `issue()`, `issueIntegration()`, `findActive()`, `revoke()`, `markUsed()`, `isIntegration()`, `hasScope()`; scopes in `ApiKey::SCOPES`. Keys are `rsv_` + 40 random characters, stored as a SHA-256 hash plus a 12-character display prefix. Integration keys have no `application_id`. |
| Validation | `app/Http/Requests/Api/StoreExternalTicketRequest.php`; list filters in `app/Http/Requests/Api/ListTicketsRequest.php` |
| Controllers | `app/Http/Controllers/Api/TicketController.php` (`store` for intake and integration tickets, with repeat handling on `source` + `external_ref`; `index` and `show` for integrations), `app/Http/Controllers/Api/TicketEventController.php`, `app/Http/Controllers/Api/ApplicationSummaryController.php` |
| Ticket source | `tickets.source` and `tickets.external_ref`, unique together; `Ticket::SOURCE_WATCHTOWERX` skips the confirmation email |
| Integration events | Stored as `ticket_replies` with no `user_id` and `is_internal` true, a combination nothing else produces; validated by `app/Http/Requests/Api/StoreTicketEventRequest.php` |
| Integration responses | `app/Http/Resources/IntegrationTicketResource.php`, `IntegrationTicketDetailResource.php`, `IntegrationReplyResource.php`; the at-risk rule is `Ticket::slaAtRisk()` |
| Shared intake steps | `app/Services/TicketIntake.php`, also used by the web and guest forms |
| Rate limiters | `ticket-api` and `integration-api` in `app/Providers/AppServiceProvider.php`; config `tickets.api.rate_limit_per_minute` and `tickets.api.integration_rate_limit_per_minute` |
| JSON errors for `/api/*` | `shouldRenderJsonWhen` in `bootstrap/app.php` |
| Admin CRUD | `app/Http/Controllers/Admin/ApiKeyController.php` and `resources/js/Pages/Admin/ApiKeys/Index.vue` |
| Tests | `tests/Feature/Api/TicketIntakeApiTest.php`, `tests/Feature/Api/IntegrationApiTest.php`, `tests/Feature/Api/IntegrationTicketWriteTest.php`, `tests/Feature/AdminApiKeyManagementTest.php` |

Add new endpoints under the `/api/v1` group so they inherit key authentication and rate limiting. Read the key from `$request->attributes->get('api_key')`. For an application key, read its system from `$request->attributes->get('application')`. For an integration key that attribute is not set: intake takes the system from the `application` slug instead, and only for keys with `tickets:write`. Put integration endpoints in the integration group behind `api.scope`.

---

## 8. Integration API

An **integration key** lets another system, such as WatchTowerX, work with tickets across **all** systems. Unlike an application key it is not tied to one system, and it can only do what its scopes allow.

| Scope | Allows |
|---|---|
| `tickets:read` | `GET /api/v1/tickets`, `GET /api/v1/tickets/{reference}` and `GET /api/v1/ticket-activity` |
| `tickets:read-internal` | With `tickets:read`: internal notes appear in a ticket's thread |
| `summary:read` | `GET /api/v1/applications/summary` |
| `feedback:read` | `GET /api/v1/feedback` |
| `tickets:write` | `POST /api/v1/tickets` on any system, and `POST /api/v1/tickets/{reference}/events` |
| `tickets:manage` | `PATCH /api/v1/tickets/{reference}`: assign, status and priority on behalf of a staff member |

An application key can't call these endpoints (`403`). An integration key can open tickets only with `tickets:write`.

### Issuing an integration key

1. Go to **Admin → API Keys → Create API Key**.
2. Name it after the system that will use it (e.g. `WatchTowerX production`).
3. Choose **Integration key** and tick only the scopes it needs.
4. Copy the key from the yellow panel straight away. It is shown only once.

The list shows **Integration** and the key's scopes in the System column. Rename, revoke and delete work as for application keys, under the same `api-keys.*` permissions.

### Limits

120 requests a minute per integration key (`TICKET_INTEGRATION_API_RATE_LIMIT`), counted separately from intake. Over the limit, Resolv returns `429` with a `Retry-After` header.

### `GET /api/v1/tickets`

Scope `tickets:read`. Tickets on **active** systems, the SLA due soonest first; tickets without an SLA come last, newest first.

| Parameter | Values |
|---|---|
| `status` | One or more of `open`, `pending`, `resolved`, `closed`, comma-separated. Default `open,pending` |
| `priority` | One or more priority slugs that exist in Resolv, comma-separated, e.g. `urgent,high` |
| `application` | One or more systems' slugs, comma-separated, e.g. `company-website` |
| `sla` | `at-risk`: not resolved or closed, not breached or paused, and due within 2 hours. `breached`: not resolved or closed, and the SLA was breached |
| `per_page` | 1 to 100, default 50 |
| `page` | Page number, default 1 |

```json
{
  "data": [
    {
      "reference_id": "TKT-00042",
      "subject": "Checkout is broken",
      "status": "open",
      "priority": "urgent",
      "application": { "slug": "company-website", "name": "Company Website" },
      "customer": { "id": 7, "name": "Acme Ltd" },
      "assignee": { "name": "Alex Agent" },
      "team": { "name": "Web" },
      "source": "watchtowerx",
      "created_at": "2026-12-03T09:15:02+02:00",
      "first_replied_at": "2026-12-03T09:31:10+02:00",
      "sla_due_at": "2026-12-03T14:00:00+02:00",
      "sla_breached_at": null,
      "url": "https://resolv.example.com/tickets/42"
    }
  ],
  "meta": { "page": 1, "per_page": 50, "total": 61, "last_page": 2 }
}
```

`customer`, `assignee` and `team` are `null` when not set. `source` is `null` for tickets that did not come from an integration. `url` is the ticket's page in Resolv, for staff. Requester emails and the description are never included in the list.

### `GET /api/v1/tickets/{reference}`

Scope `tickets:read`. One ticket by its reference: the list fields plus `description`, `requester` and `thread`, oldest message first.

```json
{
  "data": {
    "reference_id": "TKT-00042",
    "subject": "Checkout is broken",
    "description": "The pay button does nothing.",
    "requester": { "name": "Jane Guest", "email": "jane@example.com" },
    "thread": [
      { "author": "Jane Guest", "author_type": "guest", "is_internal": false, "body": "Any news?", "created_at": "2026-12-03T09:40:00+02:00", "attachments": [] },
      { "author": "Alex Agent", "author_type": "agent", "is_internal": false, "body": "Looking into it.", "created_at": "2026-12-03T10:02:44+02:00", "attachments": [{ "name": "trace.txt", "size": 2048 }] }
    ]
  }
}
```

The other list fields are left out of this example for brevity. `author_type` is `agent` (Resolv staff), `customer` (a signed-in customer), `guest`, or `integration` (an event an integration added; see below). Internal notes are left out unless the key also has `tickets:read-internal`. Authors' emails are never included, and attachments give name and size only.

### `GET /api/v1/applications/summary`

Scope `summary:read`. Ticket counts for every **active** system, ordered by name, with the customers who use each system.

```json
{
  "data": [
    {
      "slug": "company-website",
      "name": "Company Website",
      "open": 12,
      "pending": 3,
      "urgent": 2,
      "sla_at_risk": 3,
      "sla_breached": 1,
      "oldest_open_at": "2026-11-28T08:12:00+02:00",
      "customers": [
        {
          "name": "Acme Ltd",
          "contacts": [
            { "name": "Ben Boss", "role": "Director" },
            { "name": "Zara Ops", "role": "IT manager" }
          ]
        }
      ]
    }
  ],
  "generated_at": "2026-12-03T10:05:00+02:00"
}
```

`open` and `pending` count tickets with that status. `urgent` counts the open and pending ones with priority `urgent`. `sla_at_risk` and `sla_breached` use the same rules as the `sla` filter above. `oldest_open_at` is when the oldest open or pending ticket was created, or `null` when there is none.

`customers` lists the customers linked to the system under **Admin → Customers**, by name. Each customer's `contacts` give **name and role only**, never email or phone, with the default contact first and the rest by name. `role` can be `null`. A system with no linked customers has an empty list.

### `GET /api/v1/feedback`

Scope `feedback:read`. The satisfaction ratings clients left on tickets on **active** systems, newest first. Tickets without a rating are left out.

| Parameter | Values |
|---|---|
| `application` | One or more systems' slugs, comma-separated, e.g. `company-website` |
| `per_page` | 1 to 50, default 10 |
| `page` | Page number, default 1 |

```json
{
  "data": [
    {
      "reference_id": "TKT-00042",
      "subject": "Checkout is broken",
      "status": "closed",
      "rating": 4,
      "comment": "Fixed quickly, thanks.",
      "submitted_at": "2026-12-04T16:20:11+02:00",
      "application": { "slug": "company-website", "name": "Company Website" },
      "customer": { "id": 7, "name": "Acme Ltd" },
      "url": "https://resolv.example.com/tickets/42"
    }
  ],
  "meta": { "page": 1, "per_page": 10, "total": 37, "last_page": 4 }
}
```

`rating` is 1 to 5 stars, 5 being best. `comment` and `customer` are `null` when not given. As in the ticket list, requester contact details are never included.

### `GET /api/v1/ticket-activity`

Scope `tickets:read`. What happened to tickets on **active** systems recently, newest first, read from the tickets' activity log. WatchTowerX shows it on its Ops Board timeline.

| Parameter | Values |
|---|---|
| `since` | ISO 8601 time, at most 24 hours ago. Default: 24 hours ago |
| `application` | One or more systems' slugs, comma-separated |
| `limit` | 1 to 100 events, default 50 |

```json
{
  "data": [
    {
      "type": "assigned",
      "at": "2026-12-05T09:31:02+02:00",
      "reference_id": "TKT-00412",
      "subject": "Payments API not responding",
      "application": { "slug": "payments-api", "name": "Payments API" },
      "actor": "Thandi M.",
      "from": null,
      "to": "Thandi M.",
      "url": "https://resolv.example.com/tickets/412"
    }
  ],
  "meta": { "since": "2026-12-04T09:42:00+02:00" }
}
```

| `type` | `from` → `to` |
|---|---|
| `opened` | `null` → the ticket's priority |
| `assigned` | previous agent or `null` → new agent. Also when routing assigns a ticket |
| `unassigned` | previous agent → `null` |
| `status` | old → new status: `open`, `pending`, `resolved` or `closed`. Resolved or closed → open is a reopen |
| `priority` | old → new priority slug |

`actor` is the person who made the change, or `null` when Resolv itself or an integration did (a guest opening a ticket, routing, automatic closing). Changes to subject, category, team, customer or tags are not events. A `since` further back than 24 hours gets `422`.

### Opening tickets: `POST /api/v1/tickets`

Scope `tickets:write`. The same endpoint and fields as intake ([section 3](#3-api-reference)), plus:

| Field | Required | Rules |
|---|---|---|
| `application` | yes | Slug of the system to file the ticket under. An unknown slug returns `422`; an inactive system returns `403` |
| `priority` | no | A priority slug that exists in Resolv; default `medium` |
| `source` | with `external_ref` | Your system's name, e.g. `watchtowerx`: letters, numbers, `-` and `_`, max 50 |
| `external_ref` | with `source` | Your own ID for what the ticket is about, e.g. the outage ID; max 100 |

Unlike intake, `name` and `email` are optional: leave both out when nobody asked for the ticket. `name` is required when `email` is given. Without a requester nobody gets a confirmation email.

`source` and `external_ref` make the request **safe to retry**. The first request with a pair opens the ticket and returns `201`. Any later request with the same pair returns `200` with that same ticket and does nothing else: no new ticket, routing or emails. This holds even if the ticket was since deleted, and for two identical requests arriving together.

Tickets with `source` `watchtowerx` get no "ticket submitted" confirmation email at all. Resolv's staff are still notified as for any new ticket. Status is always `open`. When no requester links the ticket to a customer and the system has **exactly one** customer, the ticket is filed under that customer.

```bash
curl -X POST "https://resolv.example.com/api/v1/tickets" \
  -H "Authorization: Bearer $RESOLV_INTEGRATION_KEY" \
  -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -d '{
        "application": "company-website",
        "priority": "urgent",
        "source": "watchtowerx",
        "external_ref": "outage-8812",
        "subject": "Company Website is down",
        "description": "No response since 09:46."
      }'
```

The response has the same shape as intake's, plus `url`, the ticket's page in Resolv for staff. The status is `201` for a new ticket or `200` for a repeat. `track_url` is always included, even for a ticket with no requester. Nobody is emailed it then, so pass it on yourself if anyone should follow the ticket.

### Ticket events: `POST /api/v1/tickets/{reference}/events`

Scope `tickets:write`. Adds a note to a ticket, e.g. when the system recovers.

| Field | Required | Rules |
|---|---|---|
| `type` | yes | `recovered` or `update` |
| `external_ref` | yes | The `external_ref` the ticket was opened with |
| `body` | yes | max 5,000 characters |
| `occurred_at` | yes | When it happened, as an ISO 8601 date and time |
| `internal` | no | `true` (default) for an internal note, `false` for a reply customers can see |

The event is added to the ticket's conversation, authored by the key's name. Its text is e.g. `Recovered: Back up after 14 min.` followed by `Happened at …`. Agents see it on the ticket page with a blue background. An internal event is never shown to customers, and reading it back through the API needs `tickets:read-internal`. Either way it shows `author_type: "integration"`.

An event never changes the ticket: status, SLA and reminders stay as they are, and nobody is emailed. To resolve the ticket, use `PATCH /api/v1/tickets/{reference}` (below) or Resolv itself.

If `external_ref` is not the one the ticket was opened with, nothing is added and Resolv returns `409`. Sending the same event again (same type, body and time) returns `200` with the note already added instead of adding another.

```json
{
  "data": { "reference_id": "TKT-00042", "type": "recovered", "ticket_status": "open", "created_at": "2026-12-03T10:00:12+00:00" }
}
```

### Changing a ticket: `PATCH /api/v1/tickets/{reference}`

Scope `tickets:manage`. Assigns a ticket or changes its status or priority on behalf of a Resolv staff member, e.g. when someone presses "Assign to me" in WatchTowerX.

| Field | Required | Rules |
|---|---|---|
| `acting_as` | yes | Email of the admin or agent making the change; they need permission to update tickets |
| `status` | one of these three | `open`, `pending` or `resolved`. Closing is done in Resolv, because it emails the requester |
| `priority` | one of these three | A priority slug set up in Resolv, e.g. `high` |
| `assignee` | one of these three | Email of an admin or agent, or `null` to unassign |

Send at least one of `status`, `priority` and `assignee`; fields left out stay as they are. The change works as it does in Resolv: resolving sets the resolved date and reopening clears it, the new assignee and the one replaced are emailed, and a priority change tells the assignee. The ticket's history shows the `acting_as` person as the one who made it, and so does `GET /api/v1/ticket-activity`.

```bash
curl -X PATCH "https://resolv.example.com/api/v1/tickets/TKT-00042" \
  -H "Authorization: Bearer $RESOLV_API_KEY" \
  -H "Content-Type: application/json" \
  -d '{ "acting_as": "jane@example.com", "assignee": "jane@example.com" }'
```

The response is the ticket as `GET /api/v1/tickets` lists it, with status `200`.

### Errors

| Status | When |
|---|---|
| `401` | Key missing, unknown or revoked |
| `403` | An application key, or an integration key without the endpoint's scope: `{"message": "This key does not have the tickets:read scope."}` (or `tickets:write`) |
| `403` | Opening a ticket on an inactive system: `{"message": "This system is not accepting tickets."}` |
| `403` | Changing a ticket when `acting_as` is not an admin or agent who may update tickets |
| `404` | No ticket with that reference |
| `409` | An event whose `external_ref` does not match the ticket's |
| `422` | Invalid input, with `errors` per field |
| `429` | Over 120 requests a minute; respect `Retry-After` |
