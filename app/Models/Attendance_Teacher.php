<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Attendance_Teacher extends Model
{
     public function teacher() {
        return $this->belongsTo(Teacher::class);
    }

    public function schedule() {
        return $this->belongsTo(CourseSchedule::class);
    }
}
