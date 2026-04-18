<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Course;
use App\Models\Subject;
use App\Models\Module;
use App\Models\Lesson;

class AdminCourseController extends Controller
{
    // --- Course Management ---
    public function index(Request $request) {
        $query = Course::with(['instructor:id,name', 'institution:id,name'])
            ->withCount(['subjects', 'instructor']);

        if ($request->has('q')) {
            $search = $request->q;
            $query->where('title', 'LIKE', "%{$search}%");
        }

        if ($request->has('institution_id')) {
            $query->where('institution_id', $request->institution_id);
        }

        return response()->json($query->paginate($request->limit ?? 20));
    }

    public function store(Request $request) {
        $data = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'required|string',
            'category' => 'nullable|string',
            'level' => 'nullable|string',
            'instructor_id' => 'required|exists:users,id',
            'institution_id' => 'nullable|exists:institutions,id',
            'status' => 'required|in:Draft,Published,Archived',
            'thumbnail_url' => 'nullable|string'
        ]);

        $course = Course::create($data);
        return response()->json($course, 201);
    }

    public function show($id) {
        $course = Course::with(['subjects.modules.lessons', 'instructor', 'institution'])->findOrFail($id);
        return response()->json($course);
    }

    public function update(Request $request, $id) {
        $course = Course::findOrFail($id);
        $data = $request->validate([
            'title' => 'sometimes|required|string|max:255',
            'description' => 'sometimes|required|string',
            'category' => 'nullable|string',
            'level' => 'nullable|string',
            'instructor_id' => 'sometimes|required|exists:users,id',
            'institution_id' => 'nullable|exists:institutions,id',
            'status' => 'sometimes|required|in:Draft,Published,Archived',
            'thumbnail_url' => 'nullable|string'
        ]);

        $course->update($data);
        return response()->json($course);
    }

    public function destroy($id) {
        $course = Course::findOrFail($id);
        $course->delete();
        return response()->json(['message' => 'Course deleted successfully.']);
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
