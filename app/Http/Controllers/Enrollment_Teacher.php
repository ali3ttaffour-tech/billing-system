<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\Teacher;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class Enrollment_Teacher extends Controller
{


    public function assignTeacherToCourse(Request $request, $teacher_id)
{
    $request->validate([
        'course_id' => 'required|exists:courses,id',
    ]);

    $user = Auth::user();
    $course = Course::findOrFail($request->course_id);
    $teacher = Teacher::findOrFail($teacher_id);

     /** @var \App\Models\User $user */
    if ($user->hasRole('admin') || $user->hasRole('employee')) {
        if ($teacher->institute_id !== $user->institute_id || $course->institute_id !== $user->institute_id) {
            return response()->json(['message' => 'Unauthorized access.'], 403);
        }
    }

    if (DB::table('enrollments_teachers')->where([
        'teacher_id' => $teacher->id,
        'course_id' => $course->id
    ])->exists()) {
        return response()->json(['message' => 'Teacher already assigned to this course.'], 200);
    }

    
    $enrollmentTeacherId = DB::table('enrollments_teachers')->insertGetId([
        'teacher_id' => $teacher->id,
        'course_id' => $course->id,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

   
    DB::table('invoices_paid')->insert([
        'teacher_id' => $teacher->id,
        'enrollment_teacher_id' => $enrollmentTeacherId,
        'amount' => 0,
        'create_date' => now()->toDateString(),
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    return response()->json(['message' => 'Teacher assigned and invoice created successfully.'], 201);
}

}
