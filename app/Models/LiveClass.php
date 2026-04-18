<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LiveClass extends Model
{
    protected $fillable = ['course_id', 'subject_id', 'title', 'start_time', 'duration_minutes', 'meeting_link', 'recording_url', 'status', 'is_recurring', 'day_of_week'];

    public function course() {
        return $this->belongsTo(Course::class);
    }

    public function subject() {
        return $this->belongsTo(Subject::class);
    }
}
