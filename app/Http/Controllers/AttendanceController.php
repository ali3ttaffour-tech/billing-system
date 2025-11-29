<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class AttendanceController extends Controller
{
//     public function recordAttendance(Request $request)
// {
//     $request->validate([
//         'schedule_id' => 'required|exists:course_schedules,id',
//         'students' => 'required|array',
//         'students.*.id' => 'required|exists:students,id',
//         'students.*.status' => 'required|in:present,absent,late',
//         'teacher_id' => 'required|exists:teachers,id',
//         'teacher_status' => 'required|in:present,absent,late',
//     ]);

//     $schedule = DB::table('course_schedules')->where('id', $request->schedule_id)->first();
//     $course = DB::table('courses')->where('id', $schedule->course_id)->first();

//     // الطلاب
//     foreach ($request->students as $student) {
//         DB::table('attendances')->insert([
//             'student_id' => $student['id'],
//             'schedule_id' => $request->schedule_id,
//             'status' => $student['status'],
//             'created_at' => now(),
//             'updated_at' => now(),
//         ]);

//         if ($student['status'] === 'absent') {
//             $studentData = DB::table('students')->where('id', $student['id'])->first();
            
//             // إرسال الإيميل
//             Mail::raw("Dear Parent, your child {$studentData->first_name} {$studentData->second_name} was absent for the course '{$course->title}' on {$schedule->day_of_week} at {$schedule->start_time}.", function ($message) use ($studentData) {
//                 $message->to($studentData->email_father)
//                         ->subject('Absence Notification');
//             });
//         }
//     }

//     // المدرس
//     DB::table('attendances_teachers')->insert([
//         'teacher_id' => $request->teacher_id,
//         'schedule_id' => $request->schedule_id,
//         'status' => $request->teacher_status,
//         'created_at' => now(),
//         'updated_at' => now(),
//     ]);

//     if ($request->teacher_status === 'absent') {
//         // خصم من فاتورة المدرس
//       $teacherInvoice = DB::table('invoices_paid')
//     ->join('enrollments_teachers', 'invoices_paid.enrollment_teacher_id', '=', 'enrollments_teachers.id')
//     ->where('enrollments_teachers.teacher_id', $request->teacher_id) // ← حدد الجدول هنا
//     ->where('enrollments_teachers.course_id', $schedule->course_id)
//     ->select('invoices_paid.*')
//     ->first();

//         if ($teacherInvoice) {
//             // حساب عدد المواعيد لهذا الكورس
//             $scheduleCount = DB::table('course_schedules')
//                 ->where('course_id', $schedule->course_id)
//                 ->count();

//             $deductAmount = ($course->price * 0.3) / $scheduleCount;

//             // تعديل الفاتورة (خصم القيمة)
//             DB::table('invoices_paid')
//                 ->where('id', $teacherInvoice->id)
//                 ->update([
//                     'amount' => DB::raw("amount - {$deductAmount}"),
//                     'updated_at' => now(),
//                 ]);
//         }
//     }

//     return response()->json([
//         'message' => 'Attendance recorded successfully.',
//     ]);
// }



public function recordAttendance(Request $request)
{
    $user = Auth::user();

     /** @var \App\Models\User $user */
    if (!$user->hasRole('employee') && !$user->hasRole('admin')) {
        return response()->json(['message' => 'Unauthorized. Only employees can record attendance.'], 403);
    }

   
    $request->validate([
        'schedule_id' => 'required|exists:course_schedules,id',
        'students' => 'required|array',
        'students.*.id' => 'required|exists:students,id',
        'students.*.status' => 'required|in:present,absent,late',
        'teacher_id' => 'required|exists:teachers,id',
        'teacher_status' => 'required|in:present,absent,late',
    ]);

    $schedule = DB::table('course_schedules')->where('id', $request->schedule_id)->first();
    $course = DB::table('courses')->where('id', $schedule->course_id)->first();

    // ✅ تسجيل حضور الطلاب
    foreach ($request->students as $student) {
        $studentData = DB::table('students')->where('id', $student['id'])->first();

        // ⚠️ تأكد أن الطالب من نفس المعهد
        if ($studentData->institute_id != $user->institute_id) {
            continue; // تجاهل هذا الطالب
        }

        DB::table('attendances')->insert([
            'student_id' => $student['id'],
            'schedule_id' => $request->schedule_id,
            'status' => $student['status'],
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        if ($student['status'] === 'absent') {
            Mail::raw("Dear Parent, your child {$studentData->first_name} {$studentData->second_name} was absent for the course '{$course->title}' on {$schedule->day_of_week} at {$schedule->start_time}.", function ($message) use ($studentData) {
                $message->to($studentData->email_father)->subject('Absence Notification');
            });
        }
    }

    // ✅ حضور المدرس
    $teacher = DB::table('teachers')->where('id', $request->teacher_id)->first();

    // ⚠️ تحقق من أنه تابع لنفس المعهد
    if ($teacher->institute_id != $user->institute_id) {
        return response()->json(['message' => 'This teacher does not belong to your institute.'], 403);
    }

    DB::table('attendances_teachers')->insert([
        'teacher_id' => $request->teacher_id,
        'schedule_id' => $request->schedule_id,
        'status' => $request->teacher_status,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    if ($request->teacher_status === 'absent') {
        $teacherInvoice = DB::table('invoices_paid')
            ->join('enrollments_teachers', 'invoices_paid.enrollment_teacher_id', '=', 'enrollments_teachers.id')
            ->where('enrollments_teachers.teacher_id', $request->teacher_id)
            ->where('enrollments_teachers.course_id', $schedule->course_id)
            ->select('invoices_paid.*')
            ->first();

        if ($teacherInvoice) {
            $scheduleCount = DB::table('course_schedules')
                ->where('course_id', $schedule->course_id)
                ->count();

            $deductAmount = ($course->price * 0.3) / $scheduleCount;

            DB::table('invoices_paid')
                ->where('id', $teacherInvoice->id)
                ->update([
                    'amount' => DB::raw("amount - {$deductAmount}"),
                    'updated_at' => now(),
                ]);
        }
    }

    return response()->json([
        'message' => 'Attendance recorded successfully.',
    ]);
}

}
