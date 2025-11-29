<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

abstract class Controller
{
   
    protected function resolveInstituteId(Request $request)
    {
        $user = Auth::user();
              /** @var \App\Models\User $user */
        if ($user->hasRole('owner')) {
            $request->validate([
                'institute_id' => 'required|exists:institutes,id',
            ]);
            return $request->input('institute_id');
        }

        return $user->institute_id;
    }


    protected function userCanAccessCourse(User $user, Course $course): bool
{
    if ($user->hasRole('owner')) {
        
        return true;
    }

    if ($user->hasRole('admin') || $user->hasRole('employee')) {
  
        return $course->institute_id === $user->institute_id;
    }

    return false;
}






}