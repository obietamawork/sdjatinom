# Blade and UI Rules

These rules apply inside `resources/views/`.

- Read `docs/03-design-system.md`.
- UI text is Bahasa Indonesia.
- Use semantic HTML.
- Use Blade components for repeated form patterns.
- Every input has a visible label.
- Every image upload shows format, ideal dimensions, ratio, maximum size, WebP conversion, and crop guidance before selection.
- Important buttons include visible text.
- Font Awesome decorative icons use `aria-hidden="true"`.
- Keep keyboard focus visible.
- Use correct heading order.
- Do not rely on color alone.
- Provide loading, success, error, empty, disabled, and confirmation states.
- Keep chat widgets from covering primary controls.
- Use mobile-first layout.
- Do not place database queries or business logic in Blade.
- Escape untrusted output.
- Use raw HTML only after controlled sanitization.
- Print views exclude normal navigation and interactive components.
