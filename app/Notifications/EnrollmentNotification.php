<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use App\Models\Enrollment;

class EnrollmentNotification extends Notification implements ShouldQueue
{
    use Queueable;

    protected $enrollment;

    /**
     * Create a new notification instance.
     */
    public function __construct(Enrollment $enrollment)
    {
        $this->enrollment = $enrollment->load(['user', 'course']);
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
        $studentName = $this->enrollment->user->name;
        $courseTitle = $this->enrollment->course->title;

        return (new MailMessage)
                    ->subject('New Student Enrolment: ' . $courseTitle)
                    ->line($studentName . ' has just enrolled in your course: ' . $courseTitle)
                    ->action('View Course', url('/admin/courses/' . $this->enrollment->course_id))
                    ->line('Thank you for using EduLearn Management System.');
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'enrollment_id' => $this->enrollment->id,
            'student_name' => $this->enrollment->user->name,
            'course_title' => $this->enrollment->course->title,
        ];
    }
}
