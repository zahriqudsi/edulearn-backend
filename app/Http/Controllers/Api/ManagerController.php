<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\User;
use App\Models\Course;
use App\Models\Schedule;
use App\Models\Enrollment;
use App\Models\Institution;
use App\Models\Notification as AppNotification;
use App\Notifications\EnrollmentNotification;
use App\Notifications\ScheduleChangeNotification;
use Illuminate\Support\Facades\DB;

class ManagerController extends Controller
{
    /**
     * Get institution-specific statistics.
     */
    public function getStats(Request $request) {
        $instId = $request->user()->institution_id;

        if (!$instId) {
            return response()->json(['message' => 'Manager is not assigned to any institution.'], 403);
        }

        return response()->json([
            'total_students' => User::where('institution_id', $instId)->where('role', 'Student')->count(),
            'total_teachers' => User::where('institution_id', $instId)->where('role', 'Teacher')->count(),
            'total_courses' => Course::where('institution_id', $instId)->count(),
            'upcoming_schedules' => Schedule::where('institution_id', $instId)
                ->where('status', 'Active')
                ->count(),
        ]);
    }

    /**
     * Managed Users (Teachers & Students)
     */
    public function getUsers(Request $request) {
        $instId = $request->user()->institution_id;
        $query = User::where('institution_id', $instId);

        if ($request->has('role')) {
            $query->where('role', $request->role);
        }

        if ($request->has('q')) {
            $search = $request->q;
            $query->where(function($q) use ($search) {
                $q->where('name', 'LIKE', "%{$search}%")
                  ->orWhere('email', 'LIKE', "%{$search}%");
            });
        }

        return response()->json($query->paginate($request->limit ?? 20));
    }

    /**
     * Managed Courses
     */
    public function getCourses(Request $request) {
        $instId = $request->user()->institution_id;
        $query = Course::where('institution_id', $instId)->with('instructor:id,name');

        if ($request->has('q')) {
            $search = $request->q;
            $query->where('title', 'LIKE', "%{$search}%");
        }

        return response()->json($query->paginate($request->limit ?? 20));
    }

    /**
     * Timetable / Schedules
     */
    public function getSchedules(Request $request) {
        $instId = $request->user()->institution_id;
        $query = Schedule::where('institution_id', $instId)
            ->with(['course', 'teacher:id,name']);

        return response()->json($query->get());
    }

    public function storeSchedule(Request $request) {
        $instId = $request->user()->institution_id;
        
        $data = $request->validate([
            'course_id' => 'required|exists:courses,id',
            'teacher_id' => 'required|exists:users,id',
            'day_of_week' => 'nullable|integer|min:0|max:6',
            'start_time' => 'required',
            'end_time' => 'required',
            'room_label' => 'nullable|string',
            'specific_date' => 'nullable|date',
        ]);

        // Secondary check: ensure the course and teacher belong to the same institution
        $course = Course::where('id', $data['course_id'])->where('institution_id', $instId)->firstOrFail();
        $teacher = User::where('id', $data['teacher_id'])->where('institution_id', $instId)->firstOrFail();

        $data['institution_id'] = $instId;
        $schedule = Schedule::create($data);

        // --- Notification Logic ---
        $institution = Institution::find($instId);
        $settings = $institution->notification_settings ?? [];
        
        if (!empty($settings['email_on_schedule_change'])) {
            // 1. Notify teacher (Email)
            $teacher->notify(new ScheduleChangeNotification($schedule));
            
            // 2. Notify enrolled students (Email)
            $enrolledUsers = User::whereIn('id', function($q) use ($data) {
                $q->select('user_id')->from('enrollments')->where('course_id', $data['course_id']);
            })->get();
            
            foreach ($enrolledUsers as $student) {
                $student->notify(new ScheduleChangeNotification($schedule));
            }
        }

        // --- In-App Notifications (Always created for visibility) ---
        // Notify Teacher
        AppNotification::create([
            'user_id' => $teacher->id,
            'type' => 'schedule',
            'title' => 'New Schedule Assigned',
            'message' => "You have a new session for: " . $course->title,
        ]);

        // Notify Students
        $enrolledStudents = User::whereIn('id', function($q) use ($data) {
            $q->select('user_id')->from('enrollments')->where('course_id', $data['course_id']);
        })->get();

        foreach ($enrolledStudents as $student) {
            AppNotification::create([
                'user_id' => $student->id,
                'type' => 'schedule',
                'title' => 'Class Schedule Added',
                'message' => "A new session has been scheduled for: " . $course->title,
            ]);
        }
        // --- End Notification ---

        return response()->json($schedule, 201);
    }

    public function destroySchedule($id) {
        $instId = auth()->user()->institution_id;
        $schedule = Schedule::where('id', $id)->where('institution_id', $instId)->firstOrFail();
        $schedule->delete();
        return response()->json(['message' => 'Schedule entry deleted.']);
    }

    /**
     * User CRUD (Teachers & Students)
     */
    public function storeUser(Request $request) {
        $instId = $request->user()->institution_id;
        
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:8',
            'role' => 'required|in:Teacher,Student',
            'status' => 'nullable|in:Active,Suspended,Pending'
        ]);

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => bcrypt($data['password']),
            'role' => $data['role'],
            'institution_id' => $instId,
            'status' => $data['status'] ?? 'Active',
            'email_verified_at' => now(), // Auto-verify for manager-created users
        ]);

        return response()->json([
            'message' => ucfirst($user->role) . ' created successfully.',
            'user' => $user
        ], 201);
    }

    public function updateUser(Request $request, $id) {
        $instId = $request->user()->institution_id;
        $user = User::where('id', $id)->where('institution_id', $instId)->firstOrFail();
        
        $data = $request->validate([
            'name' => 'sometimes|required|string|max:255',
            'email' => 'sometimes|required|string|email|max:255|unique:users,email,' . $id,
            'role' => 'sometimes|required|in:Teacher,Student',
            'status' => 'sometimes|required|in:Active,Suspended,Pending'
        ]);

        if ($request->has('password')) {
            $data['password'] = bcrypt($request->password);
        }

        $user->update($data);

        return response()->json([
            'message' => 'User updated successfully.',
            'user' => $user
        ]);
    }

    public function destroyUser($id) {
        $instId = auth()->user()->institution_id;
        $user = User::where('id', $id)->where('institution_id', $instId)->firstOrFail();
        
        // Prevent deleting self
        if (auth()->id() == $user->id) {
            return response()->json(['message' => 'Cannot delete your own account.'], 403);
        }

        $user->delete();
        return response()->json(['message' => 'User deleted successfully.']);
    }

    /**
     * Course CRUD
     */
    public function storeCourse(Request $request) {
        $instId = $request->user()->institution_id;
        
        $data = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'required|string',
            'category' => 'required|string',
            'instructor_id' => 'required|exists:users,id',
            'price' => 'nullable|numeric|min:0',
            'level' => 'nullable|string',
        ]);

        // Verify instructor belongs to this institution
        User::where('id', $data['instructor_id'])
            ->where('institution_id', $instId)
            ->where('role', 'Teacher')
            ->firstOrFail();

        $data['institution_id'] = $instId;
        $data['status'] = 'Active';
        
        $course = Course::create($data);

        return response()->json([
            'message' => 'Course created successfully.',
            'course' => $course->load('instructor:id,name')
        ], 201);
    }

    public function updateCourse(Request $request, $id) {
        $instId = $request->user()->institution_id;
        $course = Course::where('id', $id)->where('institution_id', $instId)->firstOrFail();

        $data = $request->validate([
            'title' => 'sometimes|required|string|max:255',
            'description' => 'sometimes|required|string',
            'category' => 'sometimes|required|string',
            'instructor_id' => 'sometimes|required|exists:users,id',
            'status' => 'sometimes|required|in:Active,Archived',
            'price' => 'nullable|numeric|min:0',
            'level' => 'nullable|string',
        ]);

        if (isset($data['instructor_id'])) {
            User::where('id', $data['instructor_id'])
                ->where('institution_id', $instId)
                ->where('role', 'Teacher')
                ->firstOrFail();
        }

        $course->update($data);

        return response()->json([
            'message' => 'Course updated successfully.',
            'course' => $course->load('instructor:id,name')
        ]);
    }

    public function destroyCourse($id) {
        $instId = auth()->user()->institution_id;
        $course = Course::where('id', $id)->where('institution_id', $instId)->firstOrFail();
        
        // Check for enrollments before deleting
        if ($course->enrollments()->count() > 0) {
            return response()->json(['message' => 'Cannot delete course with active enrollments.'], 422);
        }

        $course->delete();
        return response()->json(['message' => 'Course deleted successfully.']);
    }

    /**
     * Enrolment Management
     */
    public function getEnrollments(Request $request) {
        $instId = $request->user()->institution_id;
        
        $query = Enrollment::whereHas('course', function($q) use ($instId) {
            $q->where('institution_id', $instId);
        })->with(['user:id,name,email', 'course:id,title']);

        return response()->json($query->paginate($request->limit ?? 20));
    }

    public function storeEnrollment(Request $request) {
        $instId = $request->user()->institution_id;
        
        $data = $request->validate([
            'user_id' => 'required|exists:users,id',
            'course_id' => 'required|exists:courses,id',
        ]);

        // Verify student and course belong to this institution
        User::where('id', $data['user_id'])->where('institution_id', $instId)->where('role', 'Student')->firstOrFail();
        Course::where('id', $data['course_id'])->where('institution_id', $instId)->firstOrFail();

        // Check if already enrolled
        $exists = Enrollment::where('user_id', $data['user_id'])->where('course_id', $data['course_id'])->exists();
        if ($exists) {
            return response()->json(['message' => 'Student is already enrolled in this course.'], 422);
        }

        $enrollment = Enrollment::create([
            'user_id' => $data['user_id'],
            'course_id' => $data['course_id'],
            'enrolled_at' => now(),
            'status' => 'Active'
        ]);

        // --- Notification Logic ---
        $institution = Institution::find($instId);
        $settings = $institution->notification_settings ?? [];
        $student = User::find($data['user_id']);
        $course = Course::find($data['course_id']);

        // 1. Create In-App Notification (always for the student)
        AppNotification::create([
            'user_id' => $student->id,
            'type' => 'enrolment',
            'title' => 'Enrolled Successfully',
            'message' => "You have been enrolled in: " . $course->title,
        ]);

        // 2. Check Settings for Manager Email
        if (!empty($settings['email_on_new_enrolment'])) {
            // Try to find the Manager users for this institution
            $managers = User::where('institution_id', $instId)->where('role', 'Manager')->get();
            foreach ($managers as $manager) {
                $manager->notify(new EnrollmentNotification($enrollment));
            }
            
            // Also notify the institution's public contact email if it exists and wasn't reached via managers
            if ($institution->contact_email && $managers->isEmpty()) {
                // Fallback for institutions without assigned managers
                \Illuminate\Support\Facades\Mail::to($institution->contact_email)
                    ->send(new \App\Mail\GenericNotificationMail(
                        'New Enrolment: ' . $course->title, 
                        $student->name . " has enrolled in " . $course->title
                    ));
            }
        }
        // --- End Notification ---

        return response()->json([
            'message' => 'Student enrolled successfully.',
            'enrollment' => $enrollment->load(['user:id,name', 'course:id,title'])
        ], 201);
    }

    public function destroyEnrollment($id) {
        $instId = auth()->user()->institution_id;
        
        $enrollment = Enrollment::where('id', $id)
            ->whereHas('course', function($q) use ($instId) {
                $q->where('institution_id', $instId);
            })->firstOrFail();

        $enrollment->delete();
        return response()->json(['message' => 'Enrollment removed successfully.']);
    }

    /**
     * Institution Settings
     */
    public function getInstitution(Request $request) {
        $instId = $request->user()->institution_id;
        $institution = \App\Models\Institution::findOrFail($instId);
        return response()->json($institution);
    }

    public function updateInstitution(Request $request) {
        $instId = $request->user()->institution_id;
        $institution = \App\Models\Institution::findOrFail($instId);

        $data = $request->validate([
            'name' => 'sometimes|required|string|max:255',
            'address' => 'nullable|string',
            'phone' => 'nullable|string|max:20',
            'contact_email' => 'nullable|email|max:255',
            'description' => 'nullable|string',
            'notification_settings' => 'nullable|array',
        ]);

        $institution->update($data);

        return response()->json([
            'message' => 'Institution settings updated successfully.',
            'institution' => $institution
        ]);
    }
}
