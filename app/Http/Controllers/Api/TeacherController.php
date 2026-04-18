<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Course;
use App\Models\LiveClass;

class TeacherController extends Controller
{
    public function getCourses(Request $request) {
        $user = $request->user();
        $courseIds = Course::where('instructor_id', $user->id)
            ->orWhereIn('id', \App\Models\Schedule::where('teacher_id', $user->id)->pluck('course_id'))
            ->pluck('id');

        return response()->json(Course::whereIn('id', $courseIds)->get());
    }

    public function dashboard(Request $request) {
        $user = $request->user();
        
        // 1. Fetch Teacher-involved courses (Owned + Scheduled)
        $involvedCourseIds = Course::where('instructor_id', $user->id)
            ->orWhereIn('id', \App\Models\Schedule::where('teacher_id', $user->id)->pluck('course_id'))
            ->pluck('id');

        $courses = Course::whereIn('id', $involvedCourseIds)->limit(5)->get();
        
        $now = now();
        $sevenDaysLater = now()->addDays(7);

        // 2. Fetch Ad-hoc Live Classes
        $liveClasses = collect();
        if ($involvedCourseIds->isNotEmpty()) {
            $liveClasses = \App\Models\LiveClass::whereIn('course_id', $involvedCourseIds)
                ->where('start_time', '>=', $now)
                ->where('start_time', '<=', $sevenDaysLater)
                ->get()
                ->map(function($item) {
                    return [
                        'id' => 'live_' . $item->id,
                        'title' => $item->title,
                        'start_time' => $item->start_time,
                        'type' => 'live_session',
                        'status' => $item->status ?? 'Upcoming',
                    ];
                });
        }

        // 3. Fetch Institutional Schedules (Assigned explicitly by teacher_id)
        $institutionSchedules = \App\Models\Schedule::where('teacher_id', $user->id)
            ->with('course:id,title')
            ->get();

        $scheduleOccurrences = collect();

        foreach ($institutionSchedules as $schedule) {
            // Handle specific dates
            if ($schedule->specific_date) {
                $date = \Carbon\Carbon::parse($schedule->specific_date . ' ' . $schedule->start_time);
                if ($date->between($now, $sevenDaysLater)) {
                    $scheduleOccurrences->push([
                        'id' => 'sch_' . $schedule->id . '_' . $date->format('Ymd'),
                        'title' => ($schedule->course ? $schedule->course->title : 'Untitled') . ' (Timetable)',
                        'start_time' => $date->toDateTimeString(),
                        'type' => 'timetable',
                        'status' => 'Scheduled',
                    ]);
                }
            } else {
                // Handle recurring days
                for ($i = 0; $i < 7; $i++) {
                    $date = now()->addDays($i);
                    if ($date->dayOfWeek == $schedule->day_of_week) {
                        $occurrenceDateTime = \Carbon\Carbon::parse($date->format('Y-m-d') . ' ' . $schedule->start_time);
                        
                        // Ensure it's in the future if it's today
                        if ($occurrenceDateTime->isAfter($now)) {
                            $scheduleOccurrences->push([
                                'id' => 'sch_' . $schedule->id . '_' . $date->format('Ymd'),
                                'title' => ($schedule->course ? $schedule->course->title : 'Untitled') . ' (Timetable)',
                                'start_time' => $occurrenceDateTime->toDateTimeString(),
                                'type' => 'timetable',
                                'status' => 'Scheduled',
                            ]);
                        }
                    }
                }
            }
        }

        // 4. Merge & Sort
        $allClasses = $liveClasses->concat($scheduleOccurrences)
            ->sortBy('start_time')
            ->values()
            ->take(15);
            
        // 5. Gather all unique course IDs for stats
        $allInvolvedCourseIds = $involvedCourseIds->concat($institutionSchedules->pluck('course_id'))
            ->unique()
            ->filter();

        return response()->json([
            'stats' => [
                'total_courses' => $allInvolvedCourseIds->count(),
                'total_students' => \App\Models\Enrollment::whereIn('course_id', $allInvolvedCourseIds)->count(),
                'active_sessions' => $allClasses->count()
            ],
            'courses' => $courses,
            'upcoming_classes' => $allClasses
        ]);
    }

    private function ensureAccessToCourse(Request $request, $courseId) {
        $user = $request->user();
        return Course::where('id', $courseId)
            ->where(function($query) use ($user) {
                $query->where('instructor_id', $user->id)
                    ->orWhereIn('id', \App\Models\Schedule::where('teacher_id', $user->id)->pluck('course_id'));
            })->firstOrFail();
    }

    public function getClassHistory(Request $request) {
        $user = $request->user();
        $courseIds = Course::where('instructor_id', $user->id)
            ->orWhereIn('id', \App\Models\Schedule::where('teacher_id', $user->id)->pluck('course_id'))
            ->pluck('id');

        $now = now();
        $thirtyDaysAgo = now()->subDays(30);

        // Past Live Classes
        $pastLive = LiveClass::whereIn('course_id', $courseIds)
            ->where('start_time', '<', $now)
            ->where('start_time', '>=', $thirtyDaysAgo)
            ->get()
            ->map(function($item) {
                return [
                    'id' => 'live_' . $item->id,
                    'title' => $item->title,
                    'start_time' => $item->start_time,
                    'type' => 'live_session',
                    'status' => 'Finished',
                ];
            });

        // Past Schedules (Last 30 days)
        $schedules = \App\Models\Schedule::where('teacher_id', $user->id)
            ->with('course:id,title')
            ->get();
            
        $pastOccurrences = collect();
        foreach ($schedules as $sch) {
            for ($i = 1; $i <= 30; $i++) {
                $date = now()->subDays($i);
                if ($date->dayOfWeek == $sch->day_of_week) {
                    $dt = \Carbon\Carbon::parse($date->format('Y-m-d') . ' ' . $sch->start_time);
                    if ($dt->isBefore($now)) {
                        $pastOccurrences->push([
                            'id' => 'sch_hist_' . $sch->id . '_' . $date->format('Ymd'),
                            'title' => ($sch->course ? $sch->course->title : 'Untitled') . ' (Timetable)',
                            'start_time' => $dt->toDateTimeString(),
                            'type' => 'timetable',
                            'status' => 'Completed',
                        ]);
                    }
                }
            }
        }

        $history = $pastLive->concat($pastOccurrences)->sortByDesc('start_time')->values();

        return response()->json($history);
    }

    public function getEnrolledStudents(Request $request) {
        $user = $request->user();
        $courseIds = Course::where('instructor_id', $user->id)
            ->orWhereIn('id', \App\Models\Schedule::where('teacher_id', $user->id)->pluck('course_id'))
            ->pluck('id');

        $enrollments = \App\Models\Enrollment::whereIn('course_id', $courseIds)
            ->with(['user:id,name,email', 'course:id,title'])
            ->get();

        return response()->json($enrollments);
    }

    public function createCourse(Request $request) {
        $data = $request->validate([
            'title' => 'required|string',
            'description' => 'required|string',
            'category' => 'nullable|string',
            'level' => 'nullable|string',
            'status' => 'nullable|string',
            'thumbnail_url' => 'nullable|string'
        ]);
        $data['instructor_id'] = $request->user()->id;
        $course = Course::create($data);
        return response()->json($course, 201);
    }

    public function updateCourse(Request $request, $id) {
        $course = $this->ensureAccessToCourse($request, $id);
        $data = $request->validate([
            'title' => 'required|string',
            'description' => 'required|string',
            'category' => 'nullable|string',
            'level' => 'nullable|string',
            'status' => 'nullable|string',
            'thumbnail_url' => 'nullable|string'
        ]);
        $course->update($data);
        return response()->json($course);
    }

    public function deleteCourse(Request $request, $id) {
        $course = $this->ensureAccessToCourse($request, $id);
        $course->delete();
        return response()->json(['message' => 'Course deleted successfully']);
    }

    public function createSubject(Request $request, $courseId) {
        $course = $this->ensureAccessToCourse($request, $courseId);
        $data = $request->validate([
            'title' => 'required|string',
            'description' => 'nullable|string',
            'order' => 'integer'
        ]);
        $data['course_id'] = $course->id;
        $subject = \App\Models\Subject::create($data);
        return response()->json($subject, 201);
    }

    public function createModule(Request $request, $subjectId) {
        $subject = \App\Models\Subject::findOrFail($subjectId);
        $course = $this->ensureAccessToCourse($request, $subject->course_id);
        
        $data = $request->validate([
            'title' => 'required|string',
            'description' => 'nullable|string',
            'order' => 'integer'
        ]);
        $data['subject_id'] = $subject->id;
        $module = \App\Models\Module::create($data);
        return response()->json($module, 201);
    }

    public function createLesson(Request $request, $moduleId) {
        $module = \App\Models\Module::with('subject')->findOrFail($moduleId);
        $course = $this->ensureAccessToCourse($request, $module->subject->course_id);

        $data = $request->validate([
            'title' => 'required|string',
            'content_type' => 'required|in:file,video,live',
            'file_url' => 'nullable|string',
            'duration_minutes' => 'nullable|integer',
            'order' => 'integer'
        ]);
        $data['module_id'] = $module->id;
        $lesson = \App\Models\Lesson::create($data);
        return response()->json($lesson, 201);
    }

    public function createClass(Request $request, $courseId) {
        $course = $this->ensureAccessToCourse($request, $courseId);
        $data = $request->validate([
            'title' => 'required|string',
            'start_time' => 'nullable|date',
            'duration_minutes' => 'nullable|integer',
            'meeting_link' => 'nullable|string',
            'status' => 'nullable|string',
            'is_recurring' => 'boolean',
            'day_of_week' => 'nullable|integer|min:0|max:6',
            'recording_url' => 'nullable|string'
        ]);
        $data['course_id'] = $course->id;
        $liveClass = LiveClass::create($data);
        return response()->json($liveClass, 201);
    }

    public function createMaterial(Request $request, $courseId) {
        $course = $this->ensureAccessToCourse($request, $courseId);
        $data = $request->validate([
            'title' => 'required|string',
            'type' => 'required|string',
            'file_url' => 'required|string'
        ]);
        $data['course_id'] = $course->id;
        $mat = \App\Models\CourseMaterial::create($data);
        return response()->json($mat, 201);
    }
}
