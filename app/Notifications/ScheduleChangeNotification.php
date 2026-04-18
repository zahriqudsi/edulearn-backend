<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use App\Models\Schedule;

class ScheduleChangeNotification extends Notification implements ShouldQueue
{
    use Queueable;

    protected $schedule;

    /**
     * Create a new notification instance.
     */
    public function __construct(Schedule $schedule)
    {
        $this->schedule = $schedule->load(['course', 'teacher']);
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        $courseTitle = $this->schedule->course->title;
        $dayOfWeek = $this->getDayName($this->schedule->day_of_week);
        $time = $this->schedule->start_time . ' - ' . $this->schedule->end_time;

        return (new MailMessage)
                    ->subject('Schedule Update: ' . $courseTitle)
                    ->line('There has been an update to the class schedule for: ' . $courseTitle)
                    ->line('The new slot is: ' . $dayOfWeek . ' at ' . $time)
                    ->line('Location/Room: ' . ($this->schedule->room_label ?? 'N/A'))
                    ->action('View My Timetable', url('/timetable'))
                    ->line('Please update your calendar accordingly.');
    }

    protected function getDayName($day) {
        $days = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
        return $days[$day] ?? 'Unknown';
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'schedule_id' => $this->schedule->id,
            'course_title' => $this->schedule->course->title,
        ];
    }
}
