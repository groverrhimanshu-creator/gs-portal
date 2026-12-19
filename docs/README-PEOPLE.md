# People update: usernames, head coordinator, bulk import

## What changed
- **Login by name.** Teachers and students sign in with a Login ID (e.g. `neha.parihar`). Typing "Neha Parihar" also works. Email still works too. Email is now optional.
- **Temporary passwords.** Every new login (single add, bulk import, reset) gets a random password and must choose a new one at first sign-in.
- **Head coordinator (Ritika).** Only she can: record payments / "Mark as paid", import people, add/reset/deactivate coordinators (new "Coordinators" page). Divya (coordinator) can do everything else: schedule, add/edit students and teachers, reset their passwords, homework, reports.
- **Bulk import** of the client's two lists (UI: People > Import list, or the artisan command below).
- Schedule upload: the `student` / `teacher` column may now be a Login ID, Student ID, email or exact name.
- All emails (reminders, receipts, class changes, Meet invites, Stripe) skip people with no email instead of failing.

## Install (inside the project folder)
1. Extract this zip over the project (overwrite). It replaces routes/web.php, the sidebar layout, user screens, login.
2. `php artisan migrate --force`   (adds username, is_head, must_change_password, student_code; email becomes optional)
3. Head + coordinator accounts (run both; passwords are prompted):
   ```
   php artisan portal:create-admin ritika@thegeniussquad.com "Ritika" --head
   php artisan portal:create-admin divya@thegeniussquad.com "Divya"
   ```
   Re-running on an existing admin just updates it (and --head promotes it).
4. `php artisan optimize:clear` (then on live `php artisan config:cache && php artisan route:cache && php artisan view:cache`)

## Import the client's lists
Use the two *_import_review.xlsx files (cleaned versions of the client's sheets), after the client has confirmed the orange cells. The original client files also work.

Option A, UI (as Ritika): People > Students > **Import list** > choose Teachers or Students > upload > check preview > Create. Download the login list on the last page (shown once).

Option B, command (best for the first 120, no browser timeout):
```
php artisan portal:import-people teachers_import_review.xlsx --role=teacher            # dry run
php artisan portal:import-people teachers_import_review.xlsx --role=teacher --commit
php artisan portal:import-people students_import_review.xlsx --role=student
php artisan portal:import-people students_import_review.xlsx --role=student --commit
```
The commit writes `storage/app/private/logins-*.csv` with the temporary passwords. Download it, hand the logins out, then delete the file from the server.

Safe to run again: anyone who already exists (same Student ID, or same name) is skipped.

## Adding a new student later
People > Students > Add student. Login ID is made from the name if left empty; the temporary password is shown on screen after saving (and emailed only if an email was entered). For many at once use Import list.

## Still to be filled in (not in the client sheets)
- Price per class for each student (needed before they can pay). Currency was set from country: Canada CAD, USA USD, Australia USD (confirm).
- Which teacher teaches which student.
- Time zones marked "assumed" (56 students, all 12 teachers).
