# Public Contact

> **Status:** Phase 4B — Complete
> Covers: public contact information page using Site Settings.

## Data Source

All contact data comes from the `SiteSetting` model (single row with `setting_key = main`).

No separate contact table is created.

**Fields used:**

| Setting Key | Display | Condition |
|---|---|---|
| `school_name` | School identity card | Always available |
| `tagline` | School identity card | Hidden if empty |
| `address` | Address card | Hidden if empty |
| `phone` | Official contact card | Hidden if empty |
| `email` | Official contact card | Hidden if empty |
| `office_hours` | Official contact card | Hidden if empty |
| `maps_url` | "Buka di Google Maps" button | Hidden if empty |
| `facebook_url` | Social media section | Hidden if empty |
| `instagram_url` | Social media section | Hidden if empty |
| `youtube_url` | Social media section | Hidden if empty |

**Rule:** Never show `Telepon: —`, `Email: —`, or placeholder text. If a field is empty, hide its entire row, card, or section.

## Route

| Method | URL | Name | Controller |
|---|---|---|---|
| GET | `/kontak` | `contact.index` | `ContactController@index` |

### Controller

`app/Http/Controllers/ContactController.php`

- Retrieves settings via `SiteSettingService`.
- No database queries in Blade.
- Does not create settings records automatically.
- Does not accept form submissions.

## Contact Page Sections

### School Identity
- School name and tagline.

### Address
- Address text and "Buka di Google Maps" link when `maps_url` is available.

### Official Contact
- Phone, email, and office hours. Each is conditional — hidden when empty.

### Social Media
- Facebook, Instagram, YouTube links with `target="_blank"` and `rel="noopener noreferrer"`.
- Each link uses both icon and visible text label (not icon-only).

## Maps Behavior

- No embedded iframe.
- No third-party requests on initial page load.
- No API key required.
- Only shows a link button when `maps_url` is available.
- No map displayed when URL is not available.

## No Contact Form

A contact form is deliberately not included. Reasons:

- No inbox/email delivery requirement yet.
- No CAPTCHA yet.
- No rate limiting for contact submissions yet.
- Standard Complaints feature (Phase 6) will have its own flow.

## Navigation Integration

- **Navbar:** Contact is a top-level nav item after Galeri dropdown.
- **Footer:** Contact is listed in footer quick links.
- **Homepage CTA:** Contact added to the closing CTA section.
- **Quick actions (homepage grid):** Unchanged, remains 8 items. Contact is not added as a 9th item.

## Security

- Only official contact data from Site Settings is displayed.
- No fallback to personal phone numbers.
- No secrets or server configuration exposed.
- External links use `target="_blank" rel="noopener noreferrer"`.

## SEO

- Page title: "Kontak — SD Negeri 1 Jatinom"
- Meta description
- Canonical URL
- Open Graph title, description, URL

## Test Commands

```bash
docker compose exec -T app php artisan test --filter=ContactTest

# Full suite
docker compose exec -T app php artisan test
```