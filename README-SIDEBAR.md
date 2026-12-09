# Sidebar update (dark panel, groups, collapse toggle)

Copy into C:\xampp\htdocs\gs-portal (replace when asked): public/, resources/
Then:  php artisan view:clear   and hard refresh (Ctrl+F5). No migration, no packages.

What you get
- Light, airy sidebar with the logo on top and a solid green pill on the current page.
- Expandable groups with sub-items: People (Students, Teachers), Classes (Schedule, Add class, Upload schedule), and for teachers Homework (All homework, Assign homework). The group holding the current page opens by itself.
- The button at the top-left of every page collapses the sidebar to an icon rail (and expands it again). It remembers your choice. Clicking a group icon in the rail widens the sidebar and opens that group.
- On phones the same button slides the menu in over the page.

Client logo
Save the logo as public/images/logo.png (create the images folder if needed). It replaces the letter mark in the sidebar and on the login page automatically. A transparent or white-background PNG about 300 px wide works best.

Colours
Top of the "SIDEBAR v5" block in public/css/portal.css: --side-on is the active pill colour (for example #0B3B73 for navy).
