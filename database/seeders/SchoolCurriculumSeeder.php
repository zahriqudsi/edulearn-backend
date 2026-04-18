<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Course;
use App\Models\Subject;
use App\Models\Module;
use App\Models\Lesson;
use App\Models\User;
use App\Models\Institution;

class SchoolCurriculumSeeder extends Seeder
{
    public function run(): void
    {
        // Dynamically find the first teacher and institution
        $teacher = User::where('role', 'Teacher')->first();
        $institution = Institution::first();

        if (!$teacher || !$institution) {
            return;
        }

        $instructorId = $teacher->id;
        $institutionId = $institution->id;

        // Categories as requested by user
        $curriculumMap = [
            'Advance Level' => ['Combined Maths', 'Biology', 'Physics', 'Chemistry'],
            'Ordinary Level' => ['Mathematics', 'Science', 'History', 'Sinhala'],
            'London A/L' => ['Pure Mathematics', 'Statistics', 'Further Maths'],
            'Grade 5 - 10' => ['English', 'Environmental Studies', 'Health'],
        ];

        foreach ($curriculumMap as $category => $subjectList) {
            // Create a general course for each category
            $course = Course::create([
                'title' => "$category Course Pack",
                'description' => "Complete curriculum resources for students in the $category stream.",
                'category' => $category,
                'level' => 'Standard',
                'instructor_id' => $instructorId,
                'institution_id' => $institutionId,
                'status' => 'Published',
            ]);

            $order = 1;
            foreach ($subjectList as $subjectName) {
                $subject = Subject::create([
                    'course_id' => $course->id,
                    'title' => $subjectName,
                    'description' => "Core $subjectName concepts for $category students.",
                    'order' => $order++
                ]);

                $module = Module::create([
                    'subject_id' => $subject->id,
                    'title' => 'Introduction & Fundamentals',
                    'description' => 'Getting started with the syllabus.',
                    'order' => 1
                ]);

                Lesson::create([
                    'module_id' => $module->id,
                    'title' => "Welcome to $subjectName",
                    'content_type' => "file",
                    'file_url' => "https://example.com/syllabus.pdf",
                    'duration_minutes' => 45,
                    'order' => 1
                ]);
            }
        }
    }
}
