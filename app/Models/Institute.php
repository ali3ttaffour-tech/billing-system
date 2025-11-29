<?php

namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Institute extends Model
{
     use HasFactory;
        protected $guarded = [];

    public function users() {
        return $this->hasMany(User::class);
    }

    public function courses() {
        return $this->hasMany(Course::class);
    }

      
    public function students()
    {
        return $this->hasMany(Student::class);
    }
      public function teachers()
    {
        return $this->hasMany(Teacher::class);
    }
}
