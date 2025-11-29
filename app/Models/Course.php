<?php

namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Course extends Model
{
    use HasFactory;
       protected $guarded = [];


       public function students()
{
    return $this->belongsToMany(Student::class, 'enrollments', 'course_id', 'student_id');
}

public function teachers()
{
    return $this->belongsToMany(Teacher::class, 'enrollments_teachers', 'course_id', 'teacher_id');
}



    public function institute() {
        return $this->belongsTo(Institute::class);
    }

    public function schedules() {
        return $this->hasMany(CourseSchedule::class);
    }

    public function enrollments() {
        return $this->hasMany(Enrollment::class);
    }
      public function enrollments_teacher() {
        return $this->hasMany(Enrollment_Teacher::class);
    }
}
