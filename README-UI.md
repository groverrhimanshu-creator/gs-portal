# UI update: matches the clickable prototype

Copy these into your project (C:\xampp\htdocs\gs-portal), letting Windows replace files:

- `public/css/portal.css`  (new: all prototype colors, fonts, buttons, cards, tables)
- `resources/views/`       (replaces layouts, auth/login, components and all dashboard/user pages)

Then run:

    php artisan view:clear
    npm run build        (only needed once, Breeze still loads its own CSS/JS)

Hard refresh the browser (Ctrl+F5). No migrations needed.

Notes
- Menu items marked "Soon" are the Week 2+ modules (Schedule, Payments, Homework, Recordings, Billing).
- The three "Local demo logins" buttons on the sign-in page show only when APP_ENV=local.
- The student payment popup shows once per browser session when 2 or fewer classes are left. The card button turns on in Week 3 (Stripe).
- To change the brand later: edit APP_NAME in .env and the colors at the top of public/css/portal.css.
