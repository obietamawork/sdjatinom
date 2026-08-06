# Architecture

## System Style

Use a Laravel monolith with server-rendered Blade views.

```text
Browser
  -> Apache / public_html
  -> Laravel routes
  -> Controllers
  -> Form Requests
  -> Actions or Services
  -> Eloquent / Filesystem / OpenRouter
  -> MySQL or private/public storage
```

## Application Layers

### HTTP

- Routes.
- Middleware.
- Controllers.
- Form Requests.
- Responses and redirects.

### Application

- Actions for explicit business operations.
- Services for external integrations or multi-step workflows.
- DTOs for validated structured data.
- Enums for finite statuses.

### Domain and Persistence

- Eloquent models.
- Relationships.
- Query scopes.
- Transactions.
- Filesystem disks.

### Presentation

- Blade templates.
- Blade components.
- Bootstrap.
- Alpine.js for small interactions.
- Vite-built assets.

## Suggested App Structure

```text
app/
├── Actions/
│   ├── AI/
│   ├── Complaints/
│   ├── Content/
│   ├── Media/
│   └── Ppdb/
├── Data/
│   ├── AI/
│   ├── Complaints/
│   ├── Media/
│   └── Ppdb/
├── Enums/
├── Http/
│   ├── Controllers/
│   │   ├── Admin/
│   │   ├── AI/
│   │   └── Public/
│   └── Requests/
├── Models/
├── Rules/
├── Services/
│   ├── AI/
│   ├── Complaints/
│   ├── Media/
│   ├── Ppdb/
│   └── Search/
└── Support/
```

Create folders only when real classes exist.

## Routes

Suggested files:

```text
routes/
├── web.php
├── admin.php
├── ai.php
└── console.php
```

Route names should be predictable:

```text
home
news.index
news.show
gallery.photos.index
gallery.videos.index
ppdb.index
ppdb.create
ppdb.store
complaints.create
complaints.store

admin.dashboard
admin.posts.index
admin.gallery.photos.index
admin.gallery.videos.index
admin.ppdb.applicants.index
admin.ppdb.applicants.print
admin.ppdb.recap.print
admin.complaints.index
```

## Public Path

`bootstrap/app.php` must set:

```php
$app->usePublicPath(dirname(__DIR__).'/public_html');
```

Vite must use:

```javascript
publicDirectory: 'public_html'
```

Apache document root:

```text
/var/www/html/public_html
```

## Authentication

Use Laravel session authentication with one active admin account.

No role checks are needed. Authentication only answers:

```text
Is this user the authenticated administrator?
```

## External Services

OpenRouter is the only required AI integration.

YouTube is referenced through links and embed IDs. A YouTube Data API key is not required for the initial scope.

## Queue Policy

Default:

```env
QUEUE_CONNECTION=sync
```

Scheduled maintenance may use shared-hosting cron and `php artisan schedule:run`.

No feature may depend on a permanent worker.

## Caching

Use Laravel-supported cache stores available on shared hosting.

Prefer database or file cache.

Redis must not be required.

## Transactions

Use transactions for:

- PPDB final submission.
- Complaint ticket creation with related records.
- Media record creation when database and file operations must remain consistent.
- Status changes with history records.

File cleanup must still be handled because filesystem operations are not rolled back by a database transaction.
