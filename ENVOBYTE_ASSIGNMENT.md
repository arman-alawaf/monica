# Envobyte Backend Assignment — Tag System

This document describes the implementation of the **Tag System with Filtering & Analytics** assignment on top of [Monica CRM](https://github.com/monicahq/monica).

## Approach

Monica already has a `tags` table scoped to vaults, used primarily for journal posts via a `post_tag` pivot. Contact organization uses a separate **labels** system (`labels` / `contact_label`). The assignment requires extending tags to contacts with filtering, analytics, and a REST API.

Rather than repurposing labels (which have different semantics and UI), this implementation:

1. **Extends the existing `tags` table** with `tag_category` and `color` columns.
2. **Adds a polymorphic `taggables` pivot** so contacts (and future models like activities) can be tagged through one schema.
3. **Keeps `post_tag` unchanged** to avoid breaking journal functionality — journal posts continue using their existing pivot.

New code follows Monica's domain-driven layout (`app/Domains/Contact/ManageTags/`) and reuses existing patterns: service classes extending `BaseService`, Sanctum API auth with `read`/`write` abilities, and Laravel API Resources for JSON responses.

## API Endpoints

All endpoints require Sanctum authentication (`Authorization: Bearer {token}`).

| Method | Path | Description |
|--------|------|-------------|
| GET | `/api/tags` | List tags with usage counts (cached) |
| POST | `/api/tags` | Create tag (`name`, optional `tag_category`, `color`, `vault_id`) |
| PUT | `/api/tags/{id}` | Update tag |
| DELETE | `/api/tags/{id}` | Delete tag (optional `reassign_tag_id` body param) |
| GET | `/api/contacts` | List contacts; filter with `?tags[]=1&tags[]=2` (AND logic) |
| GET | `/api/contacts/{id}` | Show contact |
| POST | `/api/contacts/{id}/tags` | Attach tags (`tag_ids` array) |
| DELETE | `/api/contacts/{id}/tags/{tagId}` | Detach tag |

Responses use Laravel's standard JSON envelope (`data`, `links`, `meta` for collections).

## Contact Filtering (AND Logic)

Filtering uses a single SQL subquery — no application-level loops:

```sql
SELECT contacts.*
FROM contacts
WHERE contacts.id IN (
    SELECT taggable_id
    FROM taggables
    WHERE taggable_type = 'App\\Models\\Contact'
      AND tag_id IN (1, 2)
    GROUP BY taggable_id
    HAVING COUNT(DISTINCT tag_id) = 2
)
```

This ensures a contact must have **all** specified tags. Pagination and sorting (`?sort=name`) work alongside tag filters.

## Caching

| Setting | Value |
|---------|-------|
| Store | Redis (`TAGS_CACHE_STORE=redis`) |
| TTL | 10 minutes (600 seconds) |
| Key format | `tags:account:{account_id}:list` |

**Invalidation points** (cache is cleared on every mutation):

- `CreateContactTag` — tag created
- `UpdateContactTag` — tag updated
- `DestroyContactTag` — tag deleted
- `AttachTagsToContact` — tags attached to contact
- `DetachTagFromContact` — tag detached from contact

## Database Changes

Migration: `2026_06_07_100000_extend_tags_system.php`

- `tags.tag_category` (nullable string) — group tags into categories
- `tags.color` (nullable string) — display color
- `tags` index on `(vault_id, name)` — fast lookup by vault
- `taggables` table — polymorphic pivot with indexes on `(taggable_id, taggable_type)` and `tag_id`

## Assumptions

- Tags remain **vault-scoped** (consistent with Monica's multi-vault architecture). The API aggregates tags across all vaults in the authenticated user's account.
- `vault_id` on tag creation defaults to the account's first vault if omitted.
- Usage count counts **contact** attachments only (via `taggables`), not journal post tags.
- The assignment's "account" scope maps to Monica's `account_id` on the authenticated user.

## Trade-offs

| Decision | Rationale |
|----------|-----------|
| Polymorphic `taggables` instead of `contact_tag` | Future-proofs for activities; assignment explicitly requested polymorphic design |
| Keep `post_tag` pivot | Avoids breaking existing journal tag UI and services |
| Separate from labels | Labels have colors, descriptions, and existing UI; tags serve the assignment's API requirements |
| Account-level cache key | Tag list spans all vaults; single key simplifies invalidation |
| Service layer for mutations | Matches Monica conventions; centralizes cache invalidation and permission checks |

## Setup (Docker)

```bash
# Copy environment file and configure
cp .env.example .env
# Set DB_CONNECTION=mysql, DB_HOST=mariadb, REDIS_HOST=redis, CACHE_STORE=redis

# Start containers
docker compose up -d

# Install dependencies and migrate
docker compose exec laravel.test composer install
docker compose exec laravel.test php artisan key:generate
docker compose exec laravel.test php artisan migrate
docker compose exec laravel.test php artisan db:seed

# Run assignment tests
docker compose exec laravel.test php artisan test --filter=TagApiTest
```

## Tests

Feature tests in `tests/Feature/Domains/Contact/ManageTags/TagApiTest.php`:

1. Create tag and verify it appears in list
2. Attach two tags to a contact and filter by both (AND logic)
3. Delete tag attached to contacts (verify detach)
4. Cache invalidation on tag creation

## Files Added / Modified

**New:**
- `database/migrations/2026_06_07_100000_extend_tags_system.php`
- `app/Domains/Contact/ManageTags/` (API controllers + services)
- `app/Http/Resources/TagResource.php`, `ContactResource.php`
- `app/Services/TagCacheService.php`
- `config/monica-tags.php`
- `tests/Feature/Domains/Contact/ManageTags/TagApiTest.php`

**Modified:**
- `app/Models/Tag.php` — `tag_category`, `color`, `contacts()` morph relation
- `app/Models/Contact.php` — `tags()` morph relation
- `routes/api.php` — tag and contact API routes
