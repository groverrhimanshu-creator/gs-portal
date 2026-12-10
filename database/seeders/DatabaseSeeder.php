<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Coordinator login. CHANGE THIS PASSWORD after the first login.
        User::updateOrCreate(['email' => 'admin@thelearningsolutions.com'], [
            'name' => 'Ritika',
            'username' => 'ritika',
            'is_head' => true,
            'password' => 'ChangeMe123!',
            'role' => User::ROLE_ADMIN,
            'timezone' => 'Asia/Kolkata',
            'country' => 'IN',
            'email_verified_at' => now(),
            'is_active' => true,
        ]);

        // Demo data for local testing only.
        if (app()->environment('local')) {
            $teacher = User::updateOrCreate(['email' => 'priya@example.com'], [
                'name' => 'Priya Sharma', 'password' => 'password', 'role' => User::ROLE_TEACHER,
                'timezone' => 'Asia/Kolkata', 'country' => 'IN', 'subjects' => 'Maths, English',
                'email_verified_at' => now(), 'is_active' => true,
            ]);

            User::updateOrCreate(['email' => 'aarav@example.com'], [
                'name' => 'Aarav Mehta', 'password' => 'password', 'role' => User::ROLE_STUDENT,
                'timezone' => 'America/Toronto', 'country' => 'CA', 'grade' => 'Grade 7',
                'currency' => 'USD', 'price_per_class' => 12.75, 'teacher_id' => $teacher->id,
                'classes_balance' => 3, 'email_verified_at' => now(), 'is_active' => true,
            ]);
        }
    }
}
