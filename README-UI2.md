# UI polish (v3)

Copy into C:\xampp\htdocs\gs-portal (replace when asked): public/, resources/
Then:  php artisan view:clear   and hard refresh (Ctrl+F5).
No migration, no new packages.

What changed
- Brand mark (initials from APP_NAME, so it updates when you rebrand), refined sidebar with an active-page accent.
- Sticky blurred top bar, softer card shadows, hover lift on stat cards, cleaner tables, better focus rings.
- Mobile: the sidebar is now a slide-in menu (hamburger button) instead of stacking above the page; stat cards become a compact 2-column grid.
- Buttons show a spinner and lock after a click, so payments and uploads cannot be double-submitted.
- Empty states have an icon. Login page has a new hero panel. Favicon added.
