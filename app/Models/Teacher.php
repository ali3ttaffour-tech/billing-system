<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Teacher extends Model
{

     protected $guarded = [];

      public function enrollments() {
        return $this->hasMany(Enrollment::class);
    }

     public function attendances_teacher() {
        return $this->hasMany(Attendance_Teacher::class);
    }
         public function institute()
    {
        return $this->belongsTo(Institute::class);
    }

    public function invoices_paid()
{
    return $this->hasMany(Invoice_Paid::class);
}


    public function courses()
{
    return $this->belongsToMany(Course::class, 'enrollments_teachers')
                ->withTimestamps();
              
}

     
}
