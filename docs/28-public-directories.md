# Public Directories

> **Status:** Phase 4B — Complete
> Covers: public listing and detail pages for Teachers, Facilities, Achievements, and Downloads.

## Teachers

### Public Index

Route: `GET /guru-dan-staf` → `staff-members.index`
Controller: `PublicStaffMemberController@index`
View: `resources/views/staff-members/index.blade.php`

Only shows staff members with `is_active = true` and `is_public = true`.

**Filter:**

| Parameter | Values | Description |
|---|---|---|
| `type` | `teacher`, `staff` | Filter by personnel type |

**Display:**

- **Semua (default)**: shows both teachers and staff in separate sections. If both are empty, a single empty state is shown (no duplicated empty states).
- **Guru** (`type=teacher`): only teachers. Shows compact empty state if empty.
- **Tenaga Kependidikan** (`type=staff`): only staff. Shows compact empty state if empty.

**Card data:** name, type label, position, subject/duty, education, bio summary, detail link.

**No photos** — photo integration pending media service.

**Pagination:** 20 per page (all view), 20 per page (filtered). Query string preserved.

### Public Detail

Route: `GET /guru-dan-staf/{staffMember:slug}` → `staff-members.show`
Controller: `PublicStaffMemberController@show`
View: `resources/views/staff-members/show.blade.php`

Inactive and private members return 404.

**Data displayed:** name, type, position, subject/duty, education, bio, breadcrumb, back link.

**Safe rendering:** `{!! nl2br(e($staffMember->bio)) !!}`

**SEO:** page title, meta description, canonical URL, Open Graph.

### Test Command

```bash
docker compose exec -T app php artisan test --filter=PublicTeachersTest
```

## Facilities

### Public Index

Route: `GET /fasilitas` → `facilities.index`
Controller: `PublicFacilityController@index`
View: `resources/views/facilities/index.blade.php`

Only shows facilities with `is_active = true` and `is_public = true`.

**Filter:**

| Parameter | Values | Source |
|---|---|---|
| `type` | FacilityType enum values | `FacilityType` enum |
| `condition` | FacilityCondition enum values | `FacilityCondition` enum |

Uses the reusable `filter-panel` component.

**Empty state:** compact state with reset filter link when filter is active.

**Card data:** name, type badge, condition badge, location, quantity, summary.

**Pagination:** 12 per page. Query string preserved.

**Ordering:** `sort_order ASC`, `name ASC`, `id ASC`.

### Public Detail

Route: `GET /fasilitas/{facility:slug}` → `facilities.show`
Controller: `PublicFacilityController@show`
View: `resources/views/facilities/show.blade.php`

Inactive and private facilities return 404.

**Data displayed:** name, type, condition, summary, description, location, quantity, breadcrumb, back link.

**Internal inventory fields NOT displayed:** asset number, purchase price, vendor, funding source.

**Safe rendering:** `{!! nl2br(e($facility->description)) !!}`

**SEO:** page title, meta description, canonical URL, Open Graph.

### Test Command

```bash
docker compose exec -T app php artisan test --filter=PublicFacilitiesTest
```

## Achievements

### Public Index

Route: `GET /prestasi` → `achievements.index`
Controller: `PublicAchievementController@index`
View: `resources/views/achievements/index.blade.php`

Only shows achievements with:
- `status = published`
- `published_at` not null and `<= now()`
- `is_public = true`

**Filter:**

| Parameter | Values | Source |
|---|---|---|
| `category` | AchievementCategory enum | Category filter |
| `level` | AchievementLevel enum | Level filter |
| `recipient_type` | AchievementRecipientType enum | Recipient type filter |

Uses the reusable `filter-panel` component.

**Card data:** title, category badge, level badge, recipient type, recipient name (only if `show_recipient_name = true`), achievement date, organizer, summary, featured indicator.

**Privacy:** `recipient_name` is never shown when `show_recipient_name = false`. Not in HTML, metadata, or hidden elements.

**Pagination:** 12 per page. Query string preserved.

**Ordering:** `is_featured DESC`, `achievement_date DESC`, `sort_order ASC`, `id DESC`.

### Public Detail

Route: `GET /prestasi/{achievement:slug}` → `achievements.show`
Controller: `PublicAchievementController@show`
View: `resources/views/achievements/show.blade.php`

Draft, future publication, and private achievements return 404.

**Privacy rule:** `show_recipient_name = false` → `recipient_name` is never rendered in the public HTML.

**Safe rendering:** `{!! nl2br(e($achievement->description)) !!}`

**SEO:** page title, meta description, canonical URL, Open Graph.

### Test Command

```bash
docker compose exec -T app php artisan test --filter=PublicAchievementsTest
```

## Downloads

### Public Index

Route: `GET /unduhan` → `downloads.index`
Controller: `PublicDownloadController@index`
View: `resources/views/downloads/index.blade.php`

Only shows downloads with:
- `status = published`
- `published_at` not null and `<= now()`

**Filter:**

| Parameter | Values | Source |
|---|---|---|
| `category` | DownloadCategory enum | Button group filter |

**Card data:** title, category badge, description summary, file extension, file size, download count, detail link.

**Pagination:** 12 per page. Query string preserved.

**Ordering:** `sort_order ASC`, `published_at DESC`, `title ASC`, `id DESC`.

### Public Detail

Route: `GET /unduhan/{download:slug}` → `downloads.show`
Controller: `PublicDownloadController@show`
View: `resources/views/downloads/show.blade.php`

Draft and future publications return 404.

**Data displayed:** title, category badge, description, original filename (as format label), extension, file size, published date, download count, download button, breadcrumb, back link.

**Safe rendering:** `{!! nl2br(e($download->description)) !!}`

### File Download

Route: `GET /unduhan/{download:slug}/file` → `downloads.file`
Controller: `PublicDownloadController@file`

**Security:**
- File is only delivered through the controller.
- Record must be publicly visible.
- File existence is verified before download.
- Missing file returns 404.
- Download count is incremented atomically only when file exists.
- Internal path (`file_path`, `file_disk`) is never exposed in views.
- Safe filename sanitization before attachment header.

**SEO:** page title, meta description, canonical URL, Open Graph.

### Test Command

```bash
docker compose exec -T app php artisan test --filter=PublicDownloadsTest
```

## Common Behavior

### Privacy

- **Teachers:** No NIK, NIP, personal phone, personal email, home address, birth date, or family data in public response.
- **Achievements:** `recipient_name` hidden when `show_recipient_name = false`.
- **Downloads:** Internal file path and disk name never exposed.

### Safe Rendering

All multiline user-generated content uses:

```blade
{!! nl2br(e($value)) !!}
```

No raw `{!! $value !!}` usage anywhere.

### SEO

- All index pages: page title, meta description, canonical URL, Open Graph title/description/URL.
- All detail pages: page title, meta description, canonical URL, Open Graph title/description/URL.
- No fake Open Graph images.

### Performance

- No queries in Blade views.
- Filters applied at database level.
- Pagination at database level with `withQueryString()`.
- No `get()->filter()`, no `Model::all()`.
- No N+1 queries.
- Site settings use cached service.

### Test Commands

```bash
# Individual
docker compose exec -T app php artisan test --filter=PublicTeachersTest
docker compose exec -T app php artisan test --filter=PublicFacilitiesTest
docker compose exec -T app php artisan test --filter=PublicAchievementsTest
docker compose exec -T app php artisan test --filter=PublicDownloadsTest

# Full suite
docker compose exec -T app php artisan test
```