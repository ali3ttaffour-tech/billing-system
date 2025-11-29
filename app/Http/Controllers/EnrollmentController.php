<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Invoice;
use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class EnrollmentController extends Controller
{
  


public function enrollStudentInCourse(Request $request, $student_id)
{
    $request->validate([
        'course_id' => 'required|exists:courses,id',
        'status' => 'required|in:active,inactive'
    ]);

    $user = Auth::user();
    $course = Course::findOrFail($request->course_id);
    $student = Student::findOrFail($student_id);
 /** @var \App\Models\User $user */
    // تحقق من المعهد
    if ($user->hasRole('owner')) {
        if ($student->institute_id !== $course->institute_id) {
            return response()->json(['message' => 'Owner can only enroll students from the same institute.'], 403);
        }
    } elseif ($user->hasRole('admin') || $user->hasRole('employee')) {
        if ($student->institute_id !== $user->institute_id || $course->institute_id !== $user->institute_id) {
            return response()->json(['message' => 'You can only enroll students from your institute.'], 403);
        }
    } else {
        return response()->json(['message' => 'Unauthorized.'], 403);
    }

    // تحقق من وجود مدرس مسجل لهذا الكورس
    $enrolledTeachers = DB::table('enrollments_teachers')
        ->where('course_id', $course->id)
        ->get();

    if ($enrolledTeachers->isEmpty()) {
        return response()->json(['message' => 'Cannot enroll student. No teacher assigned to this course yet.'], 422);
    }

    // تحقق من عدم تسجيل الطالب سابقًا
    if (DB::table('enrollments')
        ->where('student_id', $student->id)
        ->where('course_id', $course->id)
        ->exists()) {
        return response()->json(['message' => 'Student already enrolled in this course.'], 200);
    }

    // تسجيل الطالب
    $status = $request->input('status');
    $enrollmentId = DB::table('enrollments')->insertGetId([
        'student_id' => $student->id,
        'course_id' => $course->id,
        'status' => $status,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    // إنشاء فاتورة الطالب
    DB::table('invoices')->insert([
        'student_id' => $student->id,
        'enrollment_id' => $enrollmentId,
        'amount' => $course->price,
        'status' => $status === 'active' ? 'paid' : 'unpaid',
        'issue_date' => now()->toDateString(),
        'due_date' => now()->addDays(7)->toDateString(),
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    // حساب 30% للمدرسين المرتبطين
    $teacherShare = $course->price * 0.3;

    foreach ($enrolledTeachers as $enrollTeacher) {
        DB::table('invoices_paid')->where('enrollment_teacher_id', $enrollTeacher->id)->increment('amount', $teacherShare);
        DB::table('invoices_paid')->where('enrollment_teacher_id', $enrollTeacher->id)->update([
            'updated_at' => now(),
        ]);
    }

    if ($status === 'active') {
    $student->update([
        'status' => 'indebtor'
    ]);
}

    return response()->json(['message' => 'Student enrolled and invoices updated.'], 201);
}



}













