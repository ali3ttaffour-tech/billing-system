<?php

namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Student extends Model
{
     use HasFactory;
        protected $guarded = [];
    

    public function enrollments() {
        return $this->hasMany(Enrollment::class);
    }

    public function user() {
        return $this->hasOne(User::class);
    }

    public function attendances() {
        return $this->hasMany(Attendance::class);
    }
         public function institute()
    {
        return $this->belongsTo(Institute::class);
    }

    public function invoices()
{
    return $this->hasMany(Invoice::class);
}


    public function courses()
{
    return $this->belongsToMany(Course::class, 'enrollments')
                ->withTimestamps()
                ->withPivot('status'); 
}

    
}
