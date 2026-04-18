<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CourseMaterial extends Model
{
    protected $fillable = ['course_id', 'lesson_id', 'title', 'type', 'file_url'];

    public function lesson() {
        return $this->belongsTo(Lesson::class);
    }
}
