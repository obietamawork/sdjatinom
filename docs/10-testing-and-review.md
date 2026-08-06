# Testing and Review

## Required Commands

```bash
./vendor/bin/pint --test
php artisan test
npm run build
```

Additional commands:

```bash
php artisan route:list
php artisan migrate:fresh --seed
php artisan migrate:rollback
```

## Test Categories

### Authentication

- Successful login.
- Failed login.
- Inactive account.
- Rate limiting.
- Logout.
- Session regeneration.
- Protected admin route.

### CMS

- Create.
- Update.
- Delete.
- Validation.
- Unique slug.
- Publication.
- Search.
- Filters.
- Pagination.

### Media

- JPG, PNG, WebP input.
- Fake MIME.
- Oversized file.
- Insufficient dimensions.
- WebP conversion.
- Thumbnail generation.
- Cleanup after failure.
- Cleanup after replacement.
- Alt text.
- YouTube URL forms.
- Invalid host.
- Raw iframe rejection.

### PPDB

- Active and inactive period.
- Validation.
- Consent.
- Private uploads.
- Review.
- Final submit.
- Duplicate prevention.
- Status history.
- Print authorization.
- Print filters.

### Complaints

- Anonymous.
- Identified.
- Validation.
- Ticket generation.
- Status changes.
- Follow-up history.
- Private attachments.

### AI

- Success.
- Timeout.
- Provider failure.
- Invalid JSON.
- Invalid schema.
- Invalid action.
- Feature disabled.
- Rate limit.
- Fallback.
- Sensitive logging prevention.

### Public Visual Redesign (Phase 4A.5)

Structural tests in `PublicVisualRedesignTest`:

1. **Navbar grouped menus**: dropdowns for Profil Sekolah, Informasi, Direktori, Galeri present.
2. **All routes accessible**: all 10 public routes return 200.
3. **Profile page route**: published page with slug `profil-sekolah` returns 200.
4. **Brand fallback**: when no settings row, shows "SD Negeri 1 Jatinom" (not "SDNegeri1Jatinom").
5. **Short name**: when set, brand uses short name.
6. **Footer no placeholders**: `Telepon: —`, `Email: —` never appear.
7. **Footer no placeholder text**: "(tautan media sosial akan ditambahkan)" never appears.
8. **Social section shown only with data**: footer "Ikuti Kami" visible only when links exist.
9. **Social section hidden when empty**: "Ikuti Kami" absent when all social URLs null.
10. **No empty sections on homepage**: empty news/announcement/agenda sections hidden.
11. **No fallback highlights**: "Sorotan sekolah akan segera ditambahkan" never appears.
12. **Eight quick links**: all destination labels present.
13. **Highlights with data**: section shown and titled "Prestasi" when achievement exists.
14. **Highlights hidden when empty**: no "Sorotan Sekolah" when all data empty.
15. **Dedicated empty states**: announcements, posts, agendas index show empty state.
16. **Safe rendering**: `<script>` escaped, newlines preserved as `<br>`.
17. **No stock images**: unsplash.com, placeholder.com, picsum.photos not referenced.
18. **Phase 2/3 routes intact**: admin login page and home accessible.
19. **Breadcrumb visible**: Beranda and page label shown on internal pages.

Tests are structural, not visual — CSS class names alone do not prove modern design.

## Manual Accessibility Checks

- Keyboard navigation.
- Focus visible.
- Labels.
- Heading order.
- Alt text.
- Color contrast.
- Zoom.
- Mobile.
- Error messaging.
- Dialog focus.
- Reduced motion.

## Review Severity

### Critical

- Data exposure.
- Authentication bypass.
- Arbitrary file access.
- Unsafe upload.
- Direct AI database control.
- Data loss.
- Broken primary workflow.

### Important

- Incorrect business flow.
- Missing validation.
- Missing fallback.
- Shared-hosting incompatibility.
- Unbounded query or memory issue.
- Significant maintainability problem.

### Minor

- Naming.
- Duplication.
- Small UI inconsistency.
- Missing non-critical documentation.

## Review Output

```text
## Ringkasan

## Temuan Kritis

## Temuan Penting

## Temuan Minor

## Hal yang Sudah Baik

## Rekomendasi Perbaikan

## Keputusan
```

Each finding includes:

- Severity.
- File and line.
- Class or method.
- Problem.
- Impact.
- Concrete fix.

Possible decisions:

- Layak digunakan.
- Layak setelah perbaikan minor.
- Memerlukan perbaikan penting.
- Tidak layak sebelum masalah kritis diperbaiki.
