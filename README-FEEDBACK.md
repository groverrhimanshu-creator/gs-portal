# Update: Rescheduled label + class feedback

## What is new
1. **"Rescheduled" label.** When the coordinator changes a class's time or teacher, the class gets a purple
   "Rescheduled" tag (with "x2" if it moved twice). It shows for the coordinator (dashboard + schedule),
   the teacher (My classes) and the student (Home, with "was Mon 14 Dec, 10:00" in their own time zone).
   Changing only the subject or length does not add the tag. Classes rescheduled before this update are not tagged.
2. **Class feedback.** After a class is marked completed:
   - the student sees "How was your class?" on Home (5 stars + optional comment, last 14 days),
   - the teacher sees "Rate this class" under Recent completed classes, plus a reminder banner,
   - the coordinator sees everything under **Feedback** in the menu: average per teacher, and every comment
     (filter: from students / from teachers).
3. **Login:** typing `test_student` now works like `test.student` (underscore = dot).

## Install (local, then live)
1. Copy these files over the project (replace when asked).
2. `php artisan migrate`   (adds 2 migrations: reschedule columns, class_feedback table)
3. `php artisan optimize:clear`
No new composer packages.

## Quick test
- Admin: Schedule > Reschedule a class to a new time. The class shows "Rescheduled".
- `php artisan portal:test-users --password=...` makes a completed sample class.
  Log in as test.student: rate it. Log in as test.teacher: rate it. Admin > Feedback shows both.

## Not included: automatic Meet recording
This needs Google Workspace settings (see the chat). Recording links are still pasted by the teacher/coordinator.
