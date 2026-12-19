# Learning Solutions Portal: complete source

This is every file of the portal, merged in the right order (all weeks, UI, people import, e-Transfer, fixes).
It contains ONLY portal code, nothing from the rental/stock project. It is the source on top of a fresh
Laravel + Breeze install, because Laravel's own files (vendor/, framework, bootstrap) come from Composer.

Needs: PHP 8.3+ (you have 8.4), Composer, Node 18+, MariaDB/MySQL running.

## A. Make a clean project on your laptop (PowerShell, XAMPP)
1. Keep the old folder as a backup (it still has your .env and the rental files):
       cd C:\xampp\htdocs
       Rename-Item gs-portal gs-portal-old
2. New Laravel + Breeze:
       composer create-project laravel/laravel gs-portal
       cd gs-portal
       composer require laravel/breeze --dev
       php artisan breeze:install blade        # answers: no dark mode, PHPUnit
3. Extract this zip INTO C:\xampp\htdocs\gs-portal, choose "replace all".
   (You should now have app\, config\portal.php, database\, public\, resources\, routes\, setup\, docs\.)
4. The three small edits to Laravel's own files (bootstrap/app.php, config/services.php, routes/auth.php):
       php setup/apply-skeleton-edits.php
   It prints "ok" for each, or "TODO" with the exact lines to paste by hand.
5. Libraries:
       composer require stripe/stripe-php phpoffice/phpspreadsheet
6. .env: copy the DB_* values from C:\xampp\htdocs\gs-portal-old\.env (or use .env.portal.example), then add
   the other lines from .env.portal.example.
7. Database: make sure MySQL is running and gs_portal exists, then
       php artisan migrate:fresh --seed
       npm install
       npm run build
       php artisan serve
   Open http://127.0.0.1:8000  (open it in Chrome; sign in: admin@thelearningsolutions.com / ChangeMe123!, local only)
8. Real accounts and the client's lists (docs\README-PEOPLE.md has the details):
       php artisan portal:create-admin ritika@thegeniussquad.com "Ritika" --head
       php artisan portal:create-admin divya@thegeniussquad.com "Divya"
       php artisan portal:import-people teachers_import_review.xlsx --role=teacher --commit
       php artisan portal:import-people students_import_review.xlsx --role=student --commit
   For client testing:  php artisan portal:test-users --password="your-test-password"

## B. Put the clean project into git (replaces the rental files in your repo)
       Copy-Item ..\gs-portal-old\.git .\.git -Recurse
       git status                 # old rental files show as "deleted", portal files as new/modified
       git add -A
       git commit -m "Clean project: portal only, with e-Transfer, people import and fixes"
       git push
Check `git status` first: nothing from the rental system should be listed as added.

## C. Updating the LIVE server (do NOT replace its folder)
Live keeps its own vendor/, .env and storage/. Update it with the code only:
  * git:  git pull, then (PHP 8.4 alias)  composer install --no-dev --optimize-autoloader
  * or:   extract this zip over the live app folder (skip .env, vendor, storage), then composer install as above
then:
       php artisan migrate:status          # read it first, only portal migrations should be pending
       php artisan migrate --force
       php artisan optimize:clear
       php artisan config:cache && php artisan route:cache && php artisan view:cache
       chmod -R 775 storage bootstrap/cache
If you see a 500 error, read the last lines of storage/logs/laravel.log.

## What is in docs\
The earlier per-week guides (features, test checklists, Stripe, Google Meet, go-live).
