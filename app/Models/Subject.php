<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Subject extends Model
{
    protected $fillable = ['course_id', 'title', 'description', 'order'];

    public function course() {
        return $this->belongsTo(Course::class);
    }

    public function modules() {
        return $this->hasMany(Module::class)->orderBy('order');
    }

    public function liveClasses() {
        return $this->hasMany(LiveClass::class);
    }

    public function schedules() {
        return $this->hasMany(Schedule::class);
    }

    public function enrollments() {
        return $this->hasMany(Enrollment::class);
    }
}
