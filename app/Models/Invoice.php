<?php

namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Invoice extends Model
{
     use HasFactory;
        protected $guarded = [];
    public function enrollment() {
        return $this->belongsTo(Enrollment::class);
    }

    public function payments() {
        return $this->hasMany(Payment::class);
    }

    public function discounts() {
        return $this->hasMany(Discount::class);

    }
    public function student()
{
    return $this->belongsTo(Student::class);
}


}