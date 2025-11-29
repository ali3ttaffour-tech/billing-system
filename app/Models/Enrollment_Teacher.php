<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Enrollment_Teacher extends Model
{

    protected $table = 'enrollments_teachers';
    public function teacher() {
        return $this->belongsTo(Teacher::class);
    }

    public function course() {
        return $this->belongsTo(Course::class);
    }

    public function invoice_paid() {
        return $this->hasOne(Invoice_Paid::class);
    }
}
