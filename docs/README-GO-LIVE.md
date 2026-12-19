# Going live: update steps + users

## Seeder: run NONE on live
DatabaseSeeder creates admin@thelearningsolutions.com / ChangeMe123! (public password).
Demo users only appear when APP_ENV=local. On live use the command instead:

    php artisan portal:create-admin you@yourclient.com "Ritika" --timezone=Asia/Kolkata

It asks for a password (hidden). Run it again to reset that admin's password.
Then log in, go to Students & teachers > Add, and create teachers/students there
(login details are emailed, so SMTP must work first).

## Update the server (SSH, inside the project folder)
1. Upload/extract the zips in order: ui, week2, week3, week4, week5, login-fix, final, ui-v3, sidebar, this one (overwrite).
   Do not upload .env, vendor, node_modules or storage.
2. composer install --no-dev --optimize-autoloader
   composer require stripe/stripe-php phpoffice/phpspreadsheet   (once; add google/apiclient only if using Meet API)
3. .env: APP_ENV=production, APP_DEBUG=false, APP_URL=https://portal.<domain>,
   DB_*, MAIL_* (real SMTP), STRIPE_SECRET (live sk_live_), STRIPE_WEBHOOK_SECRET, MEET_FALLBACK_URL
4. bootstrap/app.php: add  $middleware->validateCsrfTokens(except: ['stripe/webhook']);
5. config/services.php: stripe + meet blocks (see earlier READMEs)
6. php artisan migrate --force        (NOT migrate:fresh)
7. php artisan portal:create-admin ...
8. php artisan storage:link
9. npm ci && npm run build  (or build locally and upload public/build)
10. php artisan config:cache && php artisan route:cache && php artisan view:cache
11. chown -R www-data:www-data storage bootstrap/cache
12. Cron:  * * * * * cd /var/www/portal && php artisan schedule:run >> /dev/null 2>&1
13. Stripe dashboard > Webhooks > https://portal.<domain>/stripe/webhook with events
    checkout.session.completed, checkout.session.async_payment_succeeded, checkout.session.expired
14. Test: login, add a test student, pay a small real amount, then refund it.
