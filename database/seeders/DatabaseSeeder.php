<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Institution;
use App\Models\SubscriptionPlan;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // 1. Initial Subscription Plan
        $plan = SubscriptionPlan::create([
            'name' => 'Premium Plan',
            'price' => 99.99,
            'max_students' => 1000,
            'description' => 'Unlimited access for large schools',
            'features' => ['live_classes', 'automated_grading', 'analytics']
        ]);

        // 2. Initial Super Admin Account
        User::create([
            'name' => 'Super Admin',
            'email' => 'admin@edulearn.com',
            'password' => Hash::make('password'),
            'role' => 'Admin',
            'status' => 'Active'
        ]);

        // 3. Initial Institution
        $institution = Institution::create([
            'name' => 'EduLearn High School',
            'linking_code' => 'SCH123',
            'contact_email' => 'contact@edulearnhigh.com',
            'address' => '123 Education St, Colombo',
            'subscription_plan_id' => $plan->id,
            'status' => 'Active'
        ]);

        // 4. Initial Institution Admin (Manager)
        $manager = User::create([
            'name' => 'Zahri Ahamed',
            'email' => 'manager@novixtech.lk',
            'password' => Hash::make('password'),
            'role' => 'Manager',
            'institution_id' => $institution->id,
            'status' => 'Active'
        ]);

        // 5. Initial Teacher
        $teacher = User::create([
            'name' => 'Zahri Ahamed',
            'email' => 'zahriahamed4@gmail.com',
            'password' => Hash::make('password'),
            'role' => 'Teacher',
            'institution_id' => $institution->id,
            'status' => 'Active'
        ]);

        // 6. Initial Student
        User::create([
            'name' => 'Ahamed',
            'email' => 'zahriqudsi11@gmail.com',
            'password' => Hash::make('password'),
            'role' => 'Student',
            'institution_id' => $institution->id,
            'status' => 'Active'
        ]);

        // 7. Call Curriculum Seeder (We'll adjust it to use the new IDs)
        $this->call(SchoolCurriculumSeeder::class);
    }
}
