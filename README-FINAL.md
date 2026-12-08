# Final changes before going live

## 1. Copy files
Copy into C:\xampp\htdocs\gs-portal (replace when asked): app/, resources/, routes/web.php
No migration needed. Then:
    php artisan route:clear
    php artisan view:clear

## 2. What is new
- Coordinator can RESCHEDULE a class (Schedule > Reschedule): new date/time/teacher, same rules (8-hour lock with override, clash checks), a fresh Meet link, and an email to the student and teacher(s). Cancelling a class now emails them too.
- Profile page: people can change their password only. Name, email and time zone are managed by the coordinator, and nobody can delete their own account.

## 3. Test
 1. Schedule > Reschedule on a class 2+ days ahead: move it by a day. Check storage/logs/laravel.log for the "Class rescheduled" email (MAIL_MAILER=log).
 2. Try to move it onto another class's time: refused (clash).
 3. Cancel a class: both people get a "Class cancelled" email.
 4. Profile (click your name, bottom left): only the password form is there.
