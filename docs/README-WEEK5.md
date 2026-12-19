# Week 5: Automatic emails, Reports, Teacher performance

## 1. Copy files
Copy everything in this zip into C:\xampp\htdocs\gs-portal (replace when asked):
app/, database/, resources/, routes/web.php, routes/console.php
(routes/console.php replaces the default one; it keeps the "inspire" command.)

## 2. Migrate
    php artisan migrate
    php artisan view:clear
    php artisan route:clear

## 3. Email settings (.env)
For testing keep:  MAIL_MAILER=log
Emails are then written to storage/logs/laravel.log instead of being sent. Open the log to read them.
For real sending later (Google Workspace SMTP or any provider), set MAIL_MAILER=smtp, MAIL_HOST, MAIL_PORT, MAIL_USERNAME, MAIL_PASSWORD, MAIL_FROM_ADDRESS, MAIL_FROM_NAME.

## 4. What is automatic now (students only, no parent emails)
- Class reminder: 24 hours before (student) and 1 hour before (student and teacher).
- Payment reminder: once when a student reaches 2 or fewer classes, then daily while at 0 until they pay.
- Payment receipt: sent right after a Stripe or manual payment is saved.
- No-show alert: email to every coordinator when a teacher has not joined 15 minutes after start.

## 5. Test it now (without waiting)
Run these by hand:
    php artisan classes:send-reminders
    php artisan payments:send-reminders
    php artisan classes:check-no-shows
Then open storage/logs/laravel.log. Tips:
 - Demo seeder class "starts in 5 min" -> run classes:send-reminders: 1-hour reminder to Aarav and Priya.
 - Demo class "started 20 min ago" -> run classes:check-no-shows: alert to the coordinator.
 - Set Aarav to 2 or fewer classes -> run payments:send-reminders (second run sends nothing: once only).
 - Record a manual payment for Aarav -> receipt appears in the log.
To run the schedule continuously while developing (keep this window open):
    php artisan schedule:work

## 6. Reports (coordinator > Reports)
Pick a date range: classes per day chart, completed/cancelled counts, late joins, no-join list, teacher on-time rates, student attendance, money received per currency (card vs manual), and everyone with low balance. "Download CSV" opens in Excel.

## 7. Teacher > Performance
Classes taught this month, on-time rate, late joins, homework waiting for review.

## Later, at deployment (not needed now)
- Add one cron line on the server: * * * * * cd /var/www/portal && php artisan schedule:run >> /dev/null 2>&1
- Real SMTP settings, APP_ENV=production, APP_DEBUG=false, live Stripe keys and webhook.
