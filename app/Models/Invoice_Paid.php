<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Invoice_Paid extends Model
{
      protected $guarded = [];
      protected $table = 'invoices_paid';
    
    public function enrollment_teacher() {
        return $this->belongsTo(Enrollment_Teacher::class, 'enrollment_teacher_id');
    }
     public function payments_upfront() {
        return $this->hasMany(Payment_Upfront::class);
    }
      public function teacher()
{
    return $this->belongsTo(Teacher::class);
}
}
