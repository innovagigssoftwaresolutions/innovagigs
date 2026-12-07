# Scaling Roadmap — Innovagigs Dashboard

Do NOT implement below now. Each stage lists the trigger for considering it.

## Stage 1 — Current MVP (implemented, stop here)

- Database cache + database queue (Cloud-compatible, zero infra)
- Production indexes (`2026_09_26_000001_add_production_indexes`)
- Homepage/browse/dashboard caching (see `PRODUCTION_READINESS.md`)
- 60-course browse cap (no pagination yet — protects Livewire memory)
- Current Livewire architecture, `LIKE` search, public-disk uploads
- Policies/Gates + `learn-course` entitlement boundary (payment-ready)

## Stage 2 — Growing traffic

Consider when: response times degrade, queue backlog forms, or catalog
approaches the 60-course cap.

- Redis for cache; Redis queues (+ monitoring of `failed_jobs`/backlog)
- Real course pagination (replacing the `take(60)` cap)
- Optimized search: DB full-text index or Laravel Scout
- CDN for built assets; object storage (S3-compatible) for uploads
- Image optimization (resize thumbs/avatars on upload)
- Slow-query monitoring; more aggressive dashboard caching

## Stage 3 — Significant traffic

Consider when: single DB is the bottleneck or workers can't keep up.

- Redis primary for cache/queue; dedicated queue workers (Horizon optional)
- Read replicas for reporting/dashboard aggregates
- Background rollups for creator/admin statistics (instead of live counts)
- Centralized logging + APM (query traces, Livewire update profiling)
- Rate-limit review on auth/checkout/review endpoints

## Stage 4 — Large platform

Consider only with data justifying it:

- Dedicated media infrastructure; advanced search engine
- Event-driven processing where a queue no longer fits
- Analytics pipeline; DB partitioning only with proven volume
- Separate services only where a bounded context demands it

## Future security roadmap (not now)

- Audit/activity log for suspend/approve/publish/moderate actions
- More granular admin permissions (beyond admin/creator/user roles)
- Payment webhook signature verification + idempotency store + amount
  reconciliation + fraud flags (required WITH the payment provider)
- Private/signed URLs for enrollment-gated course files
- Backup verification + disaster-recovery runbook
- Security-header review (CSP for embeds/video) and dependency auditing
