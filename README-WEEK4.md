# Week 4: Homework + Recordings

## 1. Copy files
Copy everything in this zip into C:\xampp\htdocs\gs-portal (replace when asked):
app/, database/, resources/, routes/web.php

## 2. Migrate (no new packages)
    php artisan migrate
    php artisan view:clear
    php artisan route:clear

This adds the `homeworks` table and a `recording_url` column on classes.

## 3. Test checklist
Teacher (priya@example.com / password)
 1. Homework > Assign homework: pick Aarav, a title, due date, attach a PDF. (A student appears in the list when they are assigned to the teacher or have a class with them.)
 2. Dashboard > "Recent completed classes": paste a recording link, Save. (A class appears there after you press Mark completed.)

Student (aarav@example.com / password)
 3. Homework: the new item is under "To do". Download the teacher's file, upload an answer file + note, Submit. It moves to "Handed in".
 4. "Upload your school homework": add a title + file. It shows as "Sent to teacher".
 5. Recordings: completed classes with a link show a Watch button.

Teacher again
 6. Homework > "To review": open the item, download the answer, write feedback, "Save and mark reviewed".

Student again
 7. The feedback shows under "Handed in".

Coordinator (admin@thelearningsolutions.com)
 8. Homework (new menu item): see every item with file links.
 9. Schedule: completed classes have a recording-link box too.

## Notes
- Files are stored privately in storage/app/private/homework and only the student, their teacher and the coordinator can download them.
- Allowed: pdf, doc/docx, ppt/pptx, xls/xlsx, jpg/png, txt, zip, up to 10 MB. If larger files fail, raise upload_max_filesize and post_max_size in C:\xampp\php\php.ini.
- School homework goes to the student's assigned teacher. If a student has no assigned teacher, only the coordinator sees it. Assign a teacher in Students & teachers > Manage.
