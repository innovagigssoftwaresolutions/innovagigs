# Production Setup — Innovagigs Dashboard (Laravel Cloud)

## Initial deployment

```bash
composer install --no-dev --optimize-autoloader
npm ci
npm run build
php artisan migrate --force
php artisan db:seed --force
php artisan storage:link
php artisan optimize
```

Notes:

- `db:seed` runs the **production** seeder only (primary admin, idempotent).
  It never creates demo courses/students/purchases.
- `storage:link` exposes `public` disk uploads (thumbnails, avatars, lesson
  files). On Laravel Cloud use persistent storage or re-run per deploy.
- `optimize` = config + route + view cache (all verified working).

## Required environment variables

| Var | Production value |
|---|---|
| `APP_ENV` | `production` |
| `APP_DEBUG` | `false` |
| `APP_URL` | `https://<your-domain>` (https required) |
| `APP_KEY` | generate (`php artisan key:generate`) |
| `DB_CONNECTION` | `mysql` + Cloud `DB_HOST/PORT/DATABASE/USERNAME/PASSWORD` |
| `CACHE_STORE` | `database` |
| `QUEUE_CONNECTION` | `database` |
| `SESSION_DRIVER` / `SESSION_SECURE_COOKIE` | `database` / `true` |
| `MAIL_MAILER` + `MAIL_HOST/PORT/USERNAME/PASSWORD` | `smtp` + real provider |
| `MAIL_FROM_ADDRESS` / `MAIL_FROM_NAME` | real sender |
| `LOG_LEVEL` | `error` |
| `FILESYSTEM_DISK` | `local` (public disk for uploads; see Storage) |
| `ADMIN_NAME` / `ADMIN_EMAIL` / `ADMIN_PASSWORD` | primary admin (seed only, never commit) |

PHP on Cloud must be **8.4+** (vendors require `>= 8.4.0`).

## Admin creation

1. Set `ADMIN_NAME/ADMIN_EMAIL/ADMIN_PASSWORD` in the Cloud environment panel.
2. Run `php artisan db:seed --force` → `PrimaryAdminSeeder` creates the
   `is_primary_admin` account (verified email, `must_change_password=true`).
3. Sign in at `/admin/login` and change the password immediately.
4. Rerunning the seeder never duplicates/overwrites the primary admin.
   Further admins are created by admins at `/admin/administrators/create`
   (invitation mailed via queue). The primary account cannot be suspended,
   demoted, or deleted by anyone (policies + inline guards).

## Queue

Required worker (4 notification mails are queued):

```bash
php artisan queue:work --tries=3 --backoff=60
```

Monitor the `failed_jobs` table and `laravel.log`. Mail failures are
`report()`ed and never 500 the request that triggered them.

## Storage

Uploads (course thumbnails, creator avatars, lesson images/files) live on
the `public` disk. Replaced thumbnails/avatars are deleted automatically;
replaced lesson files are guarded to `lesson-cells/` paths. Ensure the
storage volume persists across Cloud deploys.

## Cache

`CACHE_STORE=database` works on Cloud with zero infra. Keys/TTLs are
documented in `PRODUCTION_READINESS.md` (homepage 1h + observer
invalidation, dashboards 5–10 min TTL). No tags, no Redis required for MVP.

## Payment preparation (authorization boundary)

```
User → (verified webhook creates) Enrollment[active] → Entitlement::canLearn → learning
```

- Learning access flows ONLY through `Entitlement::canLearn()` /
  `Gate::authorize('learn-course', $course)` (route middleware + Livewire
  mount/hydrate). Login alone grants nothing.
- `EnrollmentPolicy` denies end-user create/update: purchase rows are
  written exclusively by the future verified-webhook service.
- Server is source of truth for user (Auth), course (route binding),
  price (`Entitlement::priceFor()`), status (DB). Never trust client
  amounts, course IDs, user IDs, or "paid" flags.
- Required webhook properties when the provider lands: signature
  verification, idempotency key (provider event id stored unique),
  amount-vs-server-price check, single DB transaction creating
  `active` enrollment. See `PRODUCTION_READINESS.md` remaining risks.
