<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Institution extends Model
{
    protected $fillable = [
        'name', 
        'address',
        'phone',
        'contact_email',
        'description',
        'notification_settings',
        'status', 
        'active_students_count', 
        'linking_code', 
        'subscription_plan_id'
    ];

    protected $casts = [
        'notification_settings' => 'array',
    ];

    public function users() {
        return $this->hasMany(User::class);
    }

    public function subscriptionPlan()
    {
        return $this->belongsTo(SubscriptionPlan::class);
    }

    public function courses() {
        return $this->hasMany(Course::class);
    }
}
