<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Attributes\Fillable;

#[Fillable(['name', 'price', 'max_students', 'description', 'features'])]
class SubscriptionPlan extends Model
{
    use HasFactory;

    protected $casts = [
        'features' => 'json',
        'price' => 'decimal:2',
    ];

    public function institutions()
    {
        return $this->hasMany(Institution::class);
    }
}
