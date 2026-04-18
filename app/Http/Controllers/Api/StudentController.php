<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Enrollment;
use App\Models\LiveClass;
use App\Models\Course;
use App\Models\Institution;
use App\Models\User;
use App\Models\Notification as AppNotification;
use App\Notifications\EnrollmentNotification;

class StudentController extends Controller
{
    public function dashboard(Request $request) {
        $user = $request->user();
        $enrollments = Enrollment::with('course:id,title,thumbnail_url')
            ->where('user_id', $user->id)
            ->get();
        
        $courseIds = $enrollments->pluck('course_id');
        
        $now = now();
        $sevenDaysLater = now()->addDays(7);

        // 1. Fetch Ad-hoc Live Classes
        $liveClasses = LiveClass::whereIn('course_id', $courseIds)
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

        // 2. Fetch Institutional Schedules for Enrolled Courses
        $institutionSchedules = \App\Models\Schedule::whereIn('course_id', $courseIds)
            ->with(['course:id,title', 'teacher:id,name'])
            ->get();

        $scheduleOccurrences = collect();
        foreach ($institutionSchedules as $sch) {
            // Specific one-off date
            if ($sch->specific_date) {
                $date = \Carbon\Carbon::parse($sch->specific_date . ' ' . $sch->start_time);
                if ($date->between($now, $sevenDaysLater)) {
                    $scheduleOccurrences->push([
                        'id' => 'sch_' . $sch->id . '_' . $date->format('Ymd'),
                        'title' => ($sch->course ? $sch->course->title : 'Untitled Class'),
                        'instructor' => ($sch->teacher ? $sch->teacher->name : 'Staff'),
                        'start_time' => $date->toDateTimeString(),
                        'type' => 'timetable',
                        'status' => 'Scheduled',
                        'room' => $sch->room_label
                    ]);
                }
            } else {
                // Recurring weekly routine
                for ($i = 0; $i < 7; $i++) {
                    $date = now()->addDays($i);
                    if ($date->dayOfWeek == $sch->day_of_week) {
                        $occurrenceDateTime = \Carbon\Carbon::parse($date->format('Y-m-d') . ' ' . $sch->start_time);
                        if ($occurrenceDateTime->isAfter($now)) {
                            $scheduleOccurrences->push([
                                'id' => 'sch_' . $sch->id . '_' . $date->format('Ymd'),
                                'title' => ($sch->course ? $sch->course->title : 'Untitled Class'),
                                'instructor' => ($sch->teacher ? $sch->teacher->name : 'Staff'),
                                'start_time' => $occurrenceDateTime->toDateTimeString(),
                                'type' => 'timetable',
                                'status' => 'Scheduled',
                                'room' => $sch->room_label
                            ]);
                        }
                    }
                }
            }
        }

        // 3. Merge & Sort
        $allClasses = $liveClasses->concat($scheduleOccurrences)
            ->sortBy('start_time')
            ->values()
            ->take(15);

        // Calculate Global Progress
        $totalLessons = \App\Models\Lesson::whereIn('module_id', function($query) use ($courseIds) {
            $query->select('id')->from('modules')->whereIn('subject_id', function($q) use ($courseIds) {
                $q->select('id')->from('subjects')->whereIn('course_id', $courseIds);
            });
        })->count();

        $completedLessons = \App\Models\LessonProgress::where('user_id', $user->id)
            ->where('is_completed', true)
            ->whereIn('lesson_id', function($query) use ($courseIds) {
                $query->select('id')->from('lessons')->whereIn('module_id', function($q) use ($courseIds) {
                    $q->select('id')->from('modules')->whereIn('subject_id', function($sbj) use ($courseIds) {
                        $sbj->select('id')->from('subjects')->whereIn('course_id', $courseIds);
                    });
                });
            })->count();

        $stats = [
            'total_courses' => $enrollments->count(),
            'total_lessons' => $totalLessons,
            'completed_lessons' => $completedLessons,
            'overall_progress' => $totalLessons > 0 ? round(($completedLessons / $totalLessons) * 100) : 0,
        ];

        return response()->json([
            'enrollments' => $enrollments,
            'upcoming_classes' => $allClasses,
            'stats' => $stats
        ]);
    }

    public function enroll(Request $request) {
        $request->validate(['course_id' => 'required|exists:courses,id']);
        $enroll = Enrollment::firstOrCreate([
            'user_id' => $request->user()->id,
            'course_id' => $request->course_id
        ]);

        // --- Notification Logic ---
        $course = Course::find($request->course_id);
        $instId = $course->institution_id;
        $student = $request->user();

        if ($instId) {
            $institution = Institution::find($instId);
            $settings = $institution->notification_settings ?? [];

            // 1. Create In-App Notification (always for the student)
            AppNotification::create([
                'user_id' => $student->id,
                'type' => 'enrolment',
                'title' => 'Enrolled Successfully',
                'message' => "You have been enrolled in: " . $course->title,
            ]);

            // 2. Check Settings for Manager Email
            if (!empty($settings['email_on_new_enrolment'])) {
                $managers = User::where('institution_id', $instId)->where('role', 'Manager')->get();
                foreach ($managers as $manager) {
                    $manager->notify(new EnrollmentNotification($enroll));
                }
            }
        }
        // --- End Notification ---

        return response()->json($enroll, 201);
    }

    public function linkInstitution(Request $request) {
        $request->validate([
            'code' => 'required|string|size:6'
        ]);

        $institution = \App\Models\Institution::where('linking_code', $request->code)->first();

        if (!$institution) {
            return response()->json(['message' => 'Invalid institution code.'], 422);
        }

        $user = $request->user();
        $user->institution_id = $institution->id;
        $user->save();

        return response()->json([
            'message' => 'Successfully linked to ' . $institution->name,
            'user' => $user->fresh()
        ]);
    }
}
