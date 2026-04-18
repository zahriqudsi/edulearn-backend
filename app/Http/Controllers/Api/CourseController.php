<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Course;
use App\Models\LiveClass;
use App\Models\CourseMaterial;

class CourseController extends Controller
{
    public function index(Request $request) {
        $query = Course::with('instructor:id,name')->where('status', 'Published');

        if ($request->has('search')) {
            $query->where('title', 'like', '%' . $request->search . '%');
        }

        if ($request->has('category')) {
            $query->where('category', $request->category);
        }

        if ($request->has('level')) {
            $query->where('level', $request->level);
        }

        return response()->json($query->get());
    }

    public function getCategories() {
        $defaults = ['Academic', 'Vocational', 'Language', 'Arts', 'Technology', 'Science', 'Mathematics'];
        $existing = Course::where('status', 'Published')
            ->distinct()
            ->pluck('category')
            ->toArray();
        return response()->json(array_values(array_unique(array_merge($defaults, $existing))));
    }

    public function getLevels() {
        $defaults = [
            'Standard 1', 'Standard 2', 'Standard 3', 'Standard 4', 'Standard 5',
            'Grade 1', 'Grade 2', 'Grade 3', 'Grade 4', 'Grade 5', 
            'Grade 6', 'Grade 7', 'Grade 8', 'Grade 9', 'Grade 10', 
            'Grade 11', 'Grade 12',
            'Beginner', 'Intermediate', 'Advanced', 'Professional'
        ];
        $existing = Course::where('status', 'Published')
            ->distinct()
            ->pluck('level')
            ->toArray();
        return response()->json(array_values(array_unique(array_merge($defaults, $existing))));
    }

    public function show(Request $request, $id) {
        $user = $request->user();
        $course = Course::with([
            'materials',
            'liveClasses',
            'subjects.modules.lessons.progress' => function ($query) use ($user) {
                if ($user) {
                    $query->where('user_id', $user->id);
                }
            }
        ])->findOrFail($id);

        // Map the results to flatten progress status for easy frontend consumption
        $course->subjects->each(function ($subject) {
            $subject->modules->each(function ($module) {
                $module->lessons->each(function ($lesson) {
                    $prog = $lesson->progress->first();
                    $lesson->is_completed = $prog ? (bool)$prog->is_completed : false;
                    unset($lesson->progress); // Remove raw progress relation
                });
            });
        });
        
        return response()->json($course);
    }

    public function toggleLessonCompletion(Request $request, $lessonId) {
        $user = $request->user();
        $lesson = \App\Models\Lesson::findOrFail($lessonId);
        
        $progress = \App\Models\LessonProgress::updateOrCreate(
            ['user_id' => $user->id, 'lesson_id' => $lesson->id],
            ['is_completed' => $request->is_completed, 'completed_at' => $request->is_completed ? now() : null]
        );

        return response()->json($progress);
    }
}
