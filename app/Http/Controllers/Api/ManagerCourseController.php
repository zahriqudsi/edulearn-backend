<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Course;
use App\Models\Subject;
use App\Models\Module;
use App\Models\Lesson;

class ManagerCourseController extends Controller
{
    /**
     * Get details for a specific course including its full curriculum.
     * Scoped to the manager's institution can be added if needed.
     */
    public function show($id) {
        $course = Course::with(['subjects.modules.lessons', 'instructor', 'institution'])->findOrFail($id);
        
        // Safety check: Ensure the manager belongs to this institution
        // if (auth()->user()->institution_id !== $course->institution_id) {
        //     return response()->json(['message' => 'Unauthorized'], 403);
        // }

        return response()->json($course);
    }

    // --- Subject Management ---
    public function storeSubject(Request $request, $courseId) {
        $data = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'order' => 'integer'
        ]);
        $data['course_id'] = $courseId;
        $subject = Subject::create($data);
        return response()->json($subject, 201);
    }

    public function updateSubject(Request $request, $id) {
        $subject = Subject::findOrFail($id);
        $data = $request->validate([
            'title' => 'sometimes|required|string|max:255',
            'description' => 'nullable|string',
            'order' => 'integer'
        ]);
        $subject->update($data);
        return response()->json($subject);
    }

    public function destroySubject($id) {
        $subject = Subject::findOrFail($id);
        $subject->delete();
        return response()->json(['message' => 'Subject deleted successfully.']);
    }

    // --- Module Management ---
    public function storeModule(Request $request, $subjectId) {
        $data = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'order' => 'integer'
        ]);
        $data['subject_id'] = $subjectId;
        $module = Module::create($data);
        return response()->json($module, 201);
    }

    public function updateModule(Request $request, $id) {
        $module = Module::findOrFail($id);
        $data = $request->validate([
            'title' => 'sometimes|required|string|max:255',
            'description' => 'nullable|string',
            'order' => 'integer'
        ]);
        $module->update($data);
        return response()->json($module);
    }

    public function destroyModule($id) {
        $module = Module::findOrFail($id);
        $module->delete();
        return response()->json(['message' => 'Module deleted successfully.']);
    }

    // --- Lesson Management ---
    public function storeLesson(Request $request, $moduleId) {
        $data = $request->validate([
            'title' => 'required|string|max:255',
            'content_type' => 'required|in:file,video,live',
            'file_url' => 'nullable|string',
            'duration_minutes' => 'nullable|integer',
            'order' => 'integer'
        ]);
        $data['module_id'] = $moduleId;
        $lesson = Lesson::create($data);
        return response()->json($lesson, 201);
    }

    public function updateLesson(Request $request, $id) {
        $lesson = Lesson::findOrFail($id);
        $data = $request->validate([
            'title' => 'sometimes|required|string|max:255',
            'content_type' => 'sometimes|required|in:file,video,live',
            'file_url' => 'nullable|string',
            'duration_minutes' => 'nullable|integer',
            'order' => 'integer'
        ]);
        $lesson->update($data);
        return response()->json($lesson);
    }

    public function destroyLesson($id) {
        $lesson = Lesson::findOrFail($id);
        $lesson->delete();
        return response()->json(['message' => 'Lesson deleted successfully.']);
    }
}
