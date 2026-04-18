<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Schedule;
use App\Models\Notification;
use App\Models\Enrollment;
use Carbon\Carbon;

class CheckTimetableSchedules extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:check-timetable-schedules';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Scan timetables and notify users of upcoming classes within 15 minutes';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $now = Carbon::now();
        $dayOfWeek = $now->dayOfWeek; // 0 (Sunday) to 6 (Saturday) in Carbon
        
        // Target time window: 15 minutes from now
        $targetStartTime = $now->copy()->addMinutes(15)->format('H:i') . ':00';
        $currentDate = $now->toDateString();

        $this->info("Checking schedules for day: $dayOfWeek, target start time: $targetStartTime");

        // Find schedules starting exactly in 15 minutes (or within a small window if cron intervals vary)
        // For simplicity and logic robustness, we'll check for start_time matching the H:i window.
        $schedules = Schedule::where('day_of_week', $dayOfWeek)
            ->where('start_time', '>=', $now->format('H:i') . ':00')
            ->where('start_time', '<=', $now->copy()->addMinutes(15)->format('H:i') . ':00')
            ->get();

        foreach ($schedules as $schedule) {
            $course = $schedule->course;
            $teacher = $schedule->teacher;

            if (!$course) continue;

            // 1. Notify Teacher
            $this->notifyUser($teacher->id, $schedule, $course, "You have a class starting soon!");

            // 2. Notify Enrolled Students
            $enrollments = Enrollment::where('course_id', $course->id)->get();
            foreach ($enrollments as $enrollment) {
                $this->notifyUser($enrollment->student_id, $schedule, $course, "Your class '{$course->title}' starts at {$schedule->start_time}.");
            }
        }

        $this->info('Finished schedule check.');
    }

    protected function notifyUser($userId, $schedule, $course, $message)
    {
        $currentDate = Carbon::now()->toDateString();
        $type = 'class_reminder';
        
        // Check if we already notified this user for this specific schedule item today
        $alreadyNotified = Notification::where('user_id', $userId)
            ->where('type', $type)
            ->where('title', 'LIKE', "%{$course->title}%")
            ->whereDate('created_at', $currentDate)
            ->exists();

        if ($alreadyNotified) {
            return;
        }

        Notification::create([
            'user_id' => $userId,
            'type' => $type,
            'title' => "Upcoming Class: {$course->title}",
            'message' => $message . ($schedule->room_label ? " Room: {$schedule->room_label}" : ""),
        ]);
    }
}
