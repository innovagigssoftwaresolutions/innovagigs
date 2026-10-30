# Production Readiness Report — Innovagigs Dashboard (Laravel Cloud)

Date: 2026-09-26. Target: deploy tomorrow to Laravel Cloud, MVP, no functionality/UI changes.

## Executive Summary

**Before:** correct MVP, but homepage ran 6+ uncached query groups with `SELECT *` eager loads; header nav ran 2 unscoped `Course::limit()->get()` queries on every learner page (including drafts/suspended); `Creators::getNameAttribute` issued a `User::find()` query per row when `user` wasn't eager-loaded; `LessonPlayer` ran a duplicate full-lesson query for prev/next plus `User::findOrFail()->enrollments()` hydration and an unbounded `LessonProgress::pluck()`; creator/admin dashboards re-ran 7–9 count/aggregate queries on every Livewire render with no cache; all 4 notification emails were synchronous `Mail::send()` (SMTP latency/failure blocked HTTP); two migrations had wrong `down()` table names; `env()/ENV()` in Blade breaks under `config:cache`; legacy lesson video rendered raw `{!! $video_source !!}`.

**After:** all of the above fixed with Laravel-native, low-complexity changes. `config:cache`, `route:cache`, `view:cache` all pass; new index migration migrates cleanly; full test suite passes (63 tests, 3 mail assertions updated from `assertSent` → `assertQueued` to match the intentional queue change).

## Critical Issues (were must-fix before deploy — all fixed)

1. **Header nav exposed drafts/suspended courses + ran on every page** — `header.blade.php:33,102` `Course::limit()->get()` with no `visible()` scope. Fixed: `visible()`, column-limited, `Cache::remember('nav:courses', 3600)`.
2. **LessonPlayer IDOR** — `learn/{course:slug}/{lesson:slug}` never verified the lesson belongs to the course; any enrolled user could open any lesson by slug. Fixed: `authorizeAccess()` now aborts 404 unless `lesson.module.course_id === course.id`.
3. **Raw video HTML XSS** — `{!! $lesson->video_source !!}` for legacy youtube/vimeo lessons bypassed the sanitizer. Fixed: parse through `VideoUrl::parse()` and render only the extracted `embed_url` in an iframe; `file` type keeps escaped `{{ }}` `<video>`.
4. **Synchronous mail could 500 admin/educator flows** — approve/reject/application/admin-invite used `Mail::send()`. Fixed: mailables implement `ShouldQueue`, call sites use `Mail::queue()` with try/catch+report so DB commits never roll back or 500 on SMTP failure. **Requires a queue worker on Cloud.**
5. **Migration `down()` bugs** — `create_courses_tables_table` dropped `courses_tables` (should be `courses`); `create_mentor_courses_table` dropped `mentor_courses` (should be `mentor_course`). Fixed.
6. **`env()` in Blade breaks `config:cache`** — `ENV('APP_NAME')`/`env('APP_NAME')`/`env('APP_EMAIL')` in header. Fixed to `config('app.name')` / `config('mail.from.address')`.

## Performance Improvements

| File | Problem | Change | Reason |
|---|---|---|---|
| `routes/home.php` | 6 uncached query groups, `with(['creator','modules.lessons'])` = SELECT * incl. JSON blobs | `Cache::remember` 1h per section + column-limited eager loads (`creator:id,name,avatar`, `modules:id,course_id,published`, `lessons:id,module_id,published`) | Homepage is highest-traffic page; was ~6 query groups + fat hydration on every hit |
| `resources/views/.../header.blade.php` | 2 unscoped queries per learner page | `visible()` + `select(id,name,slug)` + `Cache::remember('nav:courses',3600)` | Ran on every page using the layout |
| `app/Livewire/Marketplace/Browse.php` | `mount()` loaded full courses table for levels; `getCoursesProperty()` unbounded `get()` with SELECT * | Cached `browse:levels`/`browse:educators` (1h), column-limited eager loads, `take(60)` cap | Bounds memory per Livewire update; levels previously hydrated every column of every course |
| `app/Livewire/Marketplace/CoursePage.php` | SELECT * eager loads; unbounded completed-IDs pluck | Column-limited eager loads; `LessonProgress::pluck` scoped `whereIn(courseLessonIds)` | Power users could have thousands of rows plucked for one course page |
| `app/Livewire/Users/Courses/CourseDetails.php` | Missing `creator` eager load; unbounded pluck | Added `creator:id,name,avatar,bio` + `quiz:id,...` limit; scoped pluck to course lessons | View shows creator; previously N+1 or extra query |
| `app/Livewire/Users/Courses/Show.php` | Full `with(course.creator, modules.lessons)` + lifetime pluck | Column-limited eager loads; pluck scoped to the 10 visible courses | Same unbounded-history issue |
| `app/Livewire/Learn/LessonPlayer.php` | `User::findOrFail()->enrollments()` hydration; duplicate `Lesson::whereHas()->get()` for prev/next; `get()` all attempts then PHP-count; `distinct('lesson_id')` no-op arg | `Enrollment::exists()` check; reuse loaded `$modules` for prev/next (deletes 1 query); `count()`/`first()` queries for attempts; `distinct()->count('lesson_id')` | Learning page must stay fast with many modules/lessons/students; was 2 full lesson-table loads per visit |
| `app/Livewire/Creator/Dashboard.php` | 8–9 queries per render (counts, sums, avgs, pluck, list) | Stats cached `creator:dashboard:{id}` 300s; `avg` guarded by `exists()` instead of reused count | Dashboard re-renders on every Livewire update |
| `app/Livewire/Admin/Dashboard.php` | 9 counts per render | Cached `admin:dashboard` 300s | Same |
| `app/Livewire/Admin/Settings.php` | 7 counts per render | Cached `admin:settings_stats` 600s | Same |
| `app/Livewire/Creator/ResolvesCreator.php` | 1–2 queries per `creatorProfile()` call, called in mount+render | Per-request memoization (`$resolvedCreator`) | Livewire can render multiple times per update |
| `app/Models/Creators.php` | `getNameAttribute()` ran `User::find()` when `user` not loaded — query inside loops | Accessor never queries; returns stored name/meta/`Instructor` | Course cards/review lists loop this accessor |
| `app/Livewire/Creator/Courses/CourseBuilder.php` | Replaced thumbnail orphaned old file in `public/` | Delete old `course-thumbnails/*` on replace | Prevents storage bloat on Cloud disk |
| `resources/views/.../create.blade.php` | `wire:model.live="name"` fired `updatedName` per keystroke | `wire:model.live.debounce.300ms="name"` | Trivial server round-trips per keystroke |
| `app/Livewire/Creator/Purchases.php`, `Admin/Users/Show.php` | `paginate()` without `WithPagination` trait | Added `WithPagination` | Livewire pagination state broken without it |
| `bootstrap/app.php` | No trusted proxies — Cloud TLS terminates at LB | `trustProxies(at: '*')` | Correct https URLs, secure cookies, validation |

Deliberately NOT changed: no Redis introduction (DB cache/queue is fine for MVP on Cloud), no full pagination of Browse grid (would change UI), no Livewire `defer` rewrites of forms, no service-layer refactor.

## Cache Strategy

| Key | What | TTL | Invalidation |
|---|---|---|---|
| `home:top_rated` | 3 top-rated course cards | 3600 | `CourseObserver`, `CourseReviewsObserver` (`saved`/`deleted` → forget) |
| `home:latest` | 6 latest course cards | 3600 | `CourseObserver` |
| `home:educators` | 3 educators | 3600 | `CourseObserver`, `CreatorsObserver` |
| `home:counts` | course/educator counts | 3600 | `CourseObserver`, `CreatorsObserver` |
| `nav:courses` | header dropdown (5, `visible()`) | 3600 | `CourseObserver` |
| `browse:levels` | level filter values | 3600 | `CourseObserver` |
| `browse:educators` | educator filter list | 3600 | `CourseObserver`, `CreatorsObserver` |
| `creator:dashboard:{id}` | creator stats (counts/sums/avg) | 300 | TTL only (writes fan out across too many models; 5-min staleness acceptable) |
| `admin:dashboard` | 9 admin counts | 300 | TTL only (same reason) |
| `admin:settings_stats` | 7 settings counts | 600 | TTL only |

Works with `CACHE_STORE=database` (default, Cloud-compatible). No cache tags used. Observers registered in `AppServiceProvider::boot`. User-specific/progress data is never cached.

## Queue Strategy

| Mailable (all `ShouldQueue`) | Trigger | Why queued | Retry/backoff |
|---|---|---|---|
| `EducatorApplicationReceived` | `Educator\ApplicationForm::submit` via `Mail::queue()` | Don't block form submit on SMTP | Cloud worker: `--tries=3 --backoff=60`; failed jobs → `failed_jobs` table + logs |
| `EducatorApplicationApproved` | `EducatorApplicationController::approve` via `Mail::queue()` in try/catch+report | Approval must not 500 after DB commit if SMTP down | Same |
| `EducatorApplicationRejected` | `EducatorApplicationController::reject` via `Mail::queue()` in try/catch+report | Same | Same |
| `AdminInvitation` | `Admin\Administrators\Create::save` via `Mail::queue()` in existing try/catch | Admin creation must not block on SMTP | Same |

Queue driver stays `database` (no new infra). Mail failures are reported (`report($e)`) and visible via `failed_jobs`/`laravel.log`, never silent.

## Database Optimization

**Migration `2026_09_26_000001_add_production_indexes`** (migrated OK): `courses(visibility, creator+published, created_at)`, `modules(course+order, course+published)`, `lessons(module+order, module+published)`, `enrollments(course+active, user+active, created_at)`, `lesson_progress(user+completed, lesson)`, `user_progress(user+course+type+status, course+type+status)`, `course_reviews(course+hidden, hidden+rating)`, `educator_applications(status+created)`, `users(role+suspended)`, `creators(user_id)`. All map to real query patterns (scopes, dashboard aggregates, sidebar ordering, review aggregates). No duplicate/unique changes.

**Queries optimized:** N+1 eliminated via column-limited `with()` on home/browse/course/related/learner lists (were SELECT * or missing creator); `Creators::name` loop-query removed; LessonPlayer duplicate lesson-table load removed; unbounded `pluck()`s scoped to visible courses; `distinct('lesson_id')` misuse fixed; creator dashboard `avg` no longer reuses stale count.

## Security

Fixed: IDOR on `learn/{course}/{lesson}` (lesson now must belong to course); raw video HTML XSS → allowlisted embed; header draft/suspended leak → `visible()`; `env()` in views → `config()`; `LessonHtml` now also strips `style=` attributes. Verified good and left alone: Fortify 5/min login+2FA rate limits, suspension middleware on all learner routes + creator/admin aliases, ownership checks in `LessonBuilder`/`CourseBuilder`, `isPrimaryAdmin`/self-suspend guards, strict upload validation (`image|max`, lesson files `mimes:pdf,zip,doc,...`, `startsWith('lesson-cells/')` delete guard), `strip_tags` allowlist + `javascript:/data:/vbscript:` href neutralizing. No policies/Gates exist — access control is middleware + inline ownership; acceptable for MVP, noted below.

## Laravel Cloud Deployment

- **PHP:** vendors require **>= 8.4** (CLI default here was 8.3; use Herd php84 / Cloud PHP 8.4). Set Cloud PHP to 8.4.
- **Env vars:** `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://<domain>`, `APP_KEY` (generate), `DB_CONNECTION=mysql` + `DB_HOST/PORT/DATABASE/USERNAME/PASSWORD` (Cloud-provided), `CACHE_STORE=database`, `QUEUE_CONNECTION=database`, `SESSION_DRIVER=database`, `SESSION_SECURE_COOKIE=true`, `MAIL_MAILER=smtp` + `MAIL_HOST/PORT/USERNAME/PASSWORD/MAIL_FROM_ADDRESS/MAIL_FROM_NAME`, `LOG_LEVEL=error`, `FILESYSTEM_DISK=local` (or Cloud volume; uploads are `public` disk → ensure `storage:link` persists or use a volume). See `.env.example` (updated with prod notes).
- **Build:** `composer install --no-dev --optimize-autoloader`, `npm ci && npm run build`.
- **Migrate:** `php artisan migrate --force` (includes the new index migration; fixes two `down()` bugs).
- **Optimize:** `php artisan config:cache && php artisan route:cache && php artisan view:cache` — all verified working.
- **Workers:** run a queue worker: `php artisan queue:work --tries=3 --backoff=60` (required — 4 mails are queued). Monitor `failed_jobs`.
- **Scheduler:** no scheduled commands exist (`routes/console.php` has only `inspire`); no scheduler needed unless you add cleanup later.
- **Storage:** thumbnails/avatars/lesson cells on `public` disk; Cloud needs persistent storage or `php artisan storage:link` re-run per deploy + orphan cleanup now in `CourseBuilder`.

## Manual Testing Checklist

- [ ] Register → verify email → login → logout → password reset → 2FA (if enabled)
- [ ] Browse courses, search (debounced), filter by level/price/educator, reset
- [ ] Course detail: related courses, reviews (enrolled-only), submit/edit review
- [ ] Buy intent → login redirect → checkout; enrollment gating of `learn/{course}/{lesson}`
- [ ] Learning: sidebar, prev/next, mark complete, progress %, quiz submit/pass/fail ×3 (answers reveal), resume lesson
- [ ] Certificates page (100% courses), dashboard stats, my-courses list
- [ ] Educator application submit → dedupe → admin approve (creator login + force password change) → reject with note; check queued mails received
- [ ] Creator: dashboard stats, create course (slug debounce, thumbnail preview), builder (modules/lessons/cells/quiz), profile avatar, security password change, income/purchases/reviews
- [ ] Admin: dashboard, users (suspend/unsuspend incl. primary-admin guard), creators (suspend incl. content), courses (suspend/restore), purchases, reviews (hide/unhide), educator applications, administrators create (invitation mail), profile/settings
- [ ] File uploads: thumbnail/avatar/image/file cells (size/mime rejects), old thumbnail deleted on replace
- [ ] Suspended user: login blocked, active session kicked to login on next request
- [ ] Homepage sections + header dropdown show only published/non-suspended; verify cache invalidation (publish a course → homepage updates ≤1h/immediately via observer)
- [ ] Mobile responsiveness of browse/course/learn/dashboards

## Remaining Risks (non-blocking for MVP)

1. **Browse has no pagination** (`take(60)` cap). Fine for MVP catalog; add real pagination when catalog grows.
2. **Dashboard stats are TTL-cached (5–10 min)** — acceptable staleness, documented in UI-adjacent code comments.
3. **No Redis** — DB cache/queue is correct for MVP load; move to Redis when queue latency or cache contention appears.
4. **No authorization policies** — middleware + inline ownership works but scatters rules; centralize into policies as the team grows.
5. **`LIKE %term%` search** can't use indexes — fine at MVP scale; move to fulltext/Scout if search traffic grows.
6. **Public-disk uploads are world-readable by URL** — acceptable for course thumbnails; use signed/private URLs if content must be enrollment-gated.
7. **LessonPlayer stores `$modules` collection in Livewire state** — hydration cost grows with course size; consider lazy sidebar pagination for 100+ lesson courses.
8. **`concurrently` sits in `dependencies`** — harmless but bloats prod `npm ci`; move to devDependencies later.
9. **No audit logging** for suspend/approve/publish actions — only admin-invite mail failure is reported; add activity log when compliance needs it.
