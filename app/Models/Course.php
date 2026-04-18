<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Course extends Model
{
    protected $fillable = ['title', 'description', 'category', 'level', 'instructor_id', 'institution_id', 'status', 'thumbnail_url'];

    public function subjects() {
        return $this->hasMany(Subject::class)->orderBy('order');
    }

    public function instructor() {
        return $this->belongsTo(User::class, 'instructor_id');
    }

    public function institution() {
        return $this->belongsTo(Institution::class);
    }

    public function enrollments() {
        return $this->hasMany(Enrollment::class);
    }

    public function materials() {
        return $this->hasMany(CourseMaterial::class);
    }

    public function liveClasses() {
        return $this->hasMany(LiveClass::class);
    }
}
