<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Lesson extends Model
{
    protected $fillable = ['module_id', 'title', 'content_type', 'file_url', 'duration_minutes', 'order'];

    public function module() {
        return $this->belongsTo(Module::class);
    }

    public function materials() {
        return $this->hasMany(CourseMaterial::class);
    }

    public function progress() {
        return $this->hasMany(LessonProgress::class);
    }

    public function isCompletedBy($userId) {
        return $this->progress()->where('user_id', $userId)->where('is_completed', true)->exists();
    }
}
