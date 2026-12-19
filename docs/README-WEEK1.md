# Learning Solutions Portal: Week 1 setup

Needs: PHP 8.2+, Composer, Node 18+, MySQL 8 (or MariaDB 10.6+).
Windows: Laravel Herd (free) gives you PHP + Composer + Node in one install.

## 1. Create the project
    composer create-project laravel/laravel gs-portal
    cd gs-portal
    composer require laravel/breeze --dev
    php artisan breeze:install blade      # answer: no dark mode, PHPUnit

## 2. Create the database and edit .env
    CREATE DATABASE gs_portal CHARACTER SET utf8mb4;

    DB_CONNECTION=mysql
    DB_DATABASE=gs_portal
    DB_USERNAME=root
    DB_PASSWORD=
    MAIL_MAILER=log          # emails are written to storage/logs/laravel.log while testing
    APP_TIMEZONE=UTC

## 3. Copy this zip's files into the project (overwrite when asked)
Keep the folder structure: app/, database/, resources/, routes/.

## 4. Turn off public sign-up (only the coordinator creates logins)
    # Linux/Mac/Git Bash:
    sed -i "/RegisteredUserController/d" routes/auth.php
    # Windows without Git Bash: open routes/auth.php and delete the two
    # Route lines that use RegisteredUserController, plus its "use" line.

## 5. Build and run
    php artisan migrate --seed
    npm install && npm run build
    php artisan serve

Open http://127.0.0.1:8000

Coordinator login: admin@thelearningsolutions.com / ChangeMe123!   (change it!)
Local demo logins: priya@example.com (teacher) and aarav@example.com (student), password: password

## 6. Test checklist
1. Sign in as coordinator, then Students & teachers, then + Add student.
2. Set price per class 13.00, save. Copy the temporary password shown.
3. Open the student, record a manual payment of 130, so 10 classes are added.
4. Try 135: 10 classes plus 5.00 credit kept. Try 5: error (less than one class).
5. Sign out, sign in as the new student: balance 10, own time zone shown.
6. Set a student's balance to 0 (new student with 0 opening classes): red "no classes left" banner.
7. Deactivate a user: they are signed out on their next click.
