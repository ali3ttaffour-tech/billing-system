<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
 

    
     use HasApiTokens, HasFactory, Notifiable,HasRoles;
     
    protected $guarded=[];
    protected $fillable = [
           'name',
    'email',
    'password',
    'phone',
    'institute_id',
'barcode',

       
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
    ];
    

    


   
   
   public function institute() {
        return $this->belongsTo(Institute::class);
    }
   
}