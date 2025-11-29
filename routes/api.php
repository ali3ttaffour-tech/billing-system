<?php

use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Controller;
use App\Http\Controllers\CourseController;
use App\Http\Controllers\CourseScheduleController;
use App\Http\Controllers\Enrollment_Teacher;
use App\Http\Controllers\EnrollmentController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\InstituteController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\Payment_Upfront;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\TeacherController;
use App\Http\Controllers\UserController;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');


Route::controller(AuthController::class)->group(function(){

    Route::post('register','register')->middleware('auth:sanctum'); 
    Route::post('login','login');
    Route::post('logout','logout'); 
    Route::post('loginWithBarcode','loginWithBarcode');
    Route::post('loginWithBarcodeImage','loginWithBarcodeImage');
    Route::post('sendPassword','sendPasswordResetCode');
     Route::post('resetPassword','resetPasswordWithOtp');
});



Route::controller(UserController::class)->group(function(){

    Route::get('getUsersForOwner','getUsersForOwner')->middleware('auth:sanctum'); 
      Route::get('searchUsersForOwner','searchUsersForOwner')->middleware('auth:sanctum'); 
});


 

    Route::prefix('courses')->middleware('auth:sanctum')->group(function () {
    Route::get('/search', [CourseController::class, 'search'])->middleware('can:manage courses');
    Route::get('/sort_by_price', [CourseController::class, 'sortByPriceAsc'])->middleware('can:manage courses');
    Route::get('/', [CourseController::class, 'index'])->middleware('can:manage courses');
    Route::get('/{id}', [CourseController::class, 'show'])->middleware('can:manage courses');
    Route::post('/', [CourseController::class, 'store'])->middleware('can:manage courses');
    Route::put('/{id}', [CourseController::class, 'update'])->middleware('can:manage admin');
    Route::delete('/{id}', [CourseController::class, 'destroy'])->middleware('can:manage admin');
   
});



Route::prefix('course-schedules')->middleware('auth:sanctum')->group(function () {

    Route::get('search_Courses_By_StartTime', [CourseScheduleController::class, 'searchCoursesByStartTime'])->middleware('can:manage courses schedule');
    Route::post('create', [CourseScheduleController::class, 'create'])->middleware('can:manage courses schedule');
    Route::put('update/{id}', [CourseScheduleController::class, 'update'])->middleware('can:manage courses schedule');
    Route::delete('delete/{id}', [CourseScheduleController::class, 'delete'])->middleware('can:manage courses schedule');
    Route::get('getCoursesByStartTime', [CourseScheduleController::class, 'getCoursesByStartTime'])->middleware('can:manage courses schedule');
});


Route::prefix('students')->middleware('auth:sanctum')->controller(StudentController::class)->group(function () {
   
    Route::get('/search_of_Students','searchStudents')->middleware('can:manage students');
    Route::get('/', 'index')->middleware('can:manage students');
    Route::get('/{id}','show')->middleware('can:manage students');
    Route::post('/', 'store')->middleware('can:manage students');
    Route::put('/{id}', 'update')->middleware('can:manage students');
    Route::get('/get_Course_With_Students/{course_id}', 'getCourseWithStudents')->middleware('can:manage students');
    Route::get('/get/Debtors_and_inDebtor','getStudentDebtStats')->middleware('can:manage admin');
  
});


    Route::prefix('enrollments')->middleware('auth:sanctum')->controller(EnrollmentController::class)->group(function () {
   
    Route::post('/students/{student_id}/enroll', 'enrollStudentInCourse')->middleware('can:manage students');
});


Route::prefix('payment')->middleware('auth:sanctum')->controller(PaymentController::class)->group(function () {
   
    Route::post('/record_Payment', 'recordPayment')->middleware('can:manage students');
    Route::get('/get_Monthly_Income', 'get_Monthly_Income')->middleware('can:manage admin');
     Route::get('/get_Annual_Income', 'get_Annual_Income')->middleware('can:manage admin');
});


Route::prefix('invoices')->middleware('auth:sanctum')->controller(InvoiceController::class)->group(function () {
   
  Route::get('/students/{student_id}/invoice', [InvoiceController::class, 'getInvoice'])->middleware('can:manage invoices');
Route::get('/invoices_all_student', [InvoiceController::class, 'getAllStudentInvoices'])->middleware('can:manage invoices');
 Route::get('/get_Paid_Invoices', [InvoiceController::class, 'getPaidInvoices'])->middleware('can:manage invoices');
  Route::get('/get_Unpaid_Invoices', [InvoiceController::class, 'getUnpaidInvoices'])->middleware('can:manage invoices');
});




Route::prefix('teacher')->middleware('auth:sanctum')->controller(TeacherController::class)->group(function () {
    
    Route::get('/search_Teachers', 'searchTeachers')->middleware('can:manage teacher');
     Route::get('/getTeachersWithStudents','getTeachersWithStudents')->middleware('can:manage teacher');
      Route::get('/getTeachersWithStudents/{teacherId}','getTeacherWithofStudents')->middleware('can:manage teacher');
    Route::post('/','store')->middleware('can:manage admin');
    Route::put('/{id}', 'update')->middleware('can:manage admin');
    Route::get('/', 'index')->middleware('can:manage teacher');
    Route::get('/{id}','show')->middleware('can:manage teacher');
   
});


Route::prefix('enrollments_teacher')->middleware('auth:sanctum')->controller(Enrollment_Teacher::class)->group(function () {
   
    Route::post('/teacher/{teacher_id}/enroll', 'assignTeacherToCourse')->middleware('can:manage admin');
});



Route::prefix('payment_upfront')->middleware('auth:sanctum')->controller(Payment_Upfront::class)->group(function () {
   
    Route::post('/record_upfront', 'payTeacherInstallment')->middleware('can:manage payment upfront');
  Route::get('/get_Monthly_Revenue', 'getMonthlyRevenue')->middleware('can:manage payment upfront');
  Route::get('/get_Annual_Revenue/{year}', 'getAnnualRevenue')->middleware('can:manage payment upfront');
});
   





Route::prefix('invoices')->middleware('auth:sanctum')->controller(InvoiceController::class)->group(function () {
   
  Route::get('/teacher_invoice_paid', [InvoiceController::class, 'getAllTeacherInvoices'])->middleware('can:manage invoices');
 Route::get('/teacher/{teacher_id}/invoice', [InvoiceController::class, 'getTeacherInvoice'])->middleware('can:manage invoices');
});


Route::prefix('attendance')->middleware('auth:sanctum')->controller(AttendanceController::class)->group(function () {
   
    Route::post('/record_Attendance', 'recordAttendance')->middleware('can:manage attendance');
 
});