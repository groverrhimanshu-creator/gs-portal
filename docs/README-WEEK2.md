# Week 2: Scheduling, Join tracking, Mark completed

## 1. Copy files
Copy everything in this zip into C:\xampp\htdocs\gs-portal (replace when asked):
- app/, database/, resources/, routes/web.php

## 2. Config (2 small edits)
a) config/services.php: add this block inside the returned array (before the final `];`):

        'meet' => [
            'enabled' => env('GOOGLE_MEET_ENABLED', false),
            'fallback_url' => env('MEET_FALLBACK_URL'),
            'organizer_email' => env('GOOGLE_ORGANIZER_EMAIL'),
            'credentials_file' => env('GOOGLE_CREDENTIALS_FILE', 'google-service-account.json'),
        ],

   (If you copied config/services-snippet.php earlier, delete that file.)
b) .env: add
    MEET_FALLBACK_URL=https://meet.google.com/xxx-xxxx-xxx     # a Meet room you own, used until Google Calendar is connected
    GOOGLE_MEET_ENABLED=false

## 3. Install + migrate
    composer require phpoffice/phpspreadsheet        # lets the upload accept .xlsx (CSV works without it)
    php artisan migrate
    php artisan db:seed --class=DemoClassSeeder       # optional: 4 demo classes (one starts in 5 minutes)
    php artisan config:clear
    php artisan view:clear

## 4. Test checklist
Coordinator (admin@thelearningsolutions.com)
 1. Schedule > Add class: pick Aarav, Priya, a time 2+ days ahead. Try 2 hours ahead: it is refused until you tick "override".
 2. Add the same time again: "already has a class at this time" (clash check).
 3. Repeat weekly = 4 creates four classes.
 4. Schedule > Upload Excel: Download template, edit, upload. Preview shows Ready / Problem per row, then Confirm.
 5. Dashboard shows today's classes, late joins, no-shows, and "Not marked completed".
 6. Cancel inside 8 hours shows "Cancel anyway".

Teacher (priya@example.com / password)
 7. Join class button opens 10 minutes before start, logs the join time. After 3 minutes it shows "late" to the coordinator; after 15 minutes without a join it shows "No show".
 8. Mark completed deducts exactly 1 class from the student (clicking twice does nothing).

Student (aarav@example.com / password)
 9. Sees upcoming classes in own time zone, Join works in the window.
10. Set the student to 0 classes (Manage > Class history shows each deduction): Join becomes "Join paused", everything else still works.

## 5. Google Meet (real auto-created rooms)
Needs Google Workspace admin access, done once:
 1. Google Cloud console: create a project, enable "Google Calendar API", create a Service Account, download its JSON key, save it as storage/app/google-service-account.json
 2. Workspace Admin > Security > API controls > Domain-wide delegation: add the service account's Client ID with scope https://www.googleapis.com/auth/calendar.events
 3. composer require google/apiclient
 4. .env:
        GOOGLE_MEET_ENABLED=true
        GOOGLE_ORGANIZER_EMAIL=coordinator@yourdomain.com   (a real Workspace user)
If anything fails, the class still gets the fallback link and the error is written to storage/logs/laravel.log.
