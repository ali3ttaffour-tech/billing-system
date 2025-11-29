<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class Payment_Upfront extends Controller
{

public function payTeacherInstallment(Request $request)
{
    $request->validate([
        'invoice_paid_id' => 'required|exists:invoices_paid,id',
        'amount' => 'required|numeric|min:0.01',
    ]);

    $user = Auth::user();

    $invoice = DB::table('invoices_paid')->where('id', $request->invoice_paid_id)->first();

    if (!$invoice) {
        return response()->json(['message' => 'Invoice not found.'], 404);
    }

    // جلب بيانات المدرس للتحقق من المعهد
    $teacher = DB::table('teachers')->where('id', $invoice->teacher_id)->first();

    if (!$teacher) {
        return response()->json(['message' => 'Teacher not found.'], 404);
    }
 /** @var \App\Models\User $user */
    // التحقق من صلاحية المعهد للمدير أو الموظف
    if ($user->hasRole('admin') || $user->hasRole('employee')) {
        if ($teacher->institute_id != $user->institute_id) {
            return response()->json(['message' => 'Unauthorized: You can only manage teachers from your institute.'], 403);
        }
    }

    // حساب المبلغ المتبقي
    $totalPaid = DB::table('payments_upfronts')
        ->where('invoice_paid_id', $invoice->id)
        ->sum('amount');

    $remaining = $invoice->amount - $totalPaid;

    if ($request->amount > $remaining) {
        return response()->json([
            'message' => 'Cannot pay more than the remaining invoice amount.',
            'remaining_amount' => $remaining,
            'requested_amount' => $request->amount
        ], 422);
    }

    // تسجيل الدفعة
    DB::table('payments_upfronts')->insert([
        'invoice_paid_id' => $invoice->id,
        'amount' => $request->amount,
        'payment_date' => now()->toDateString(),
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $newTotalPaid = $totalPaid + $request->amount;
    $newRemaining = $invoice->amount - $newTotalPaid;

    return response()->json([
        'message' => 'Payment recorded successfully.',
        'total_paid_so_far' => $newTotalPaid,
        'remaining_amount' => $newRemaining,
    ], 201);
}





public function getMonthlyRevenue(Request $request)
{
    $request->validate([
        'month' => 'required|date_format:Y-m'
    ]);

    $user = Auth::user();
    $month = $request->month;

    $startDate = Carbon::createFromFormat('Y-m', $month)->startOfMonth()->toDateString();
    $endDate = Carbon::createFromFormat('Y-m', $month)->endOfMonth()->toDateString();

   
    $studentIncomeQuery = DB::table('payments')
        ->join('invoices', 'payments.invoice_id', '=', 'invoices.id')
        ->join('students', 'invoices.student_id', '=', 'students.id')
        ->whereBetween('payments.payment_date', [$startDate, $endDate]);

   
    $teacherPayoutQuery = DB::table('payments_upfronts')
        ->join('invoices_paid', 'payments_upfronts.invoice_paid_id', '=', 'invoices_paid.id')
        ->join('teachers', 'invoices_paid.teacher_id', '=', 'teachers.id')
        ->whereBetween('payments_upfronts.payment_date', [$startDate, $endDate]);

  
         /** @var \App\Models\User $user */
    if ($user->hasRole('admin') || $user->hasRole('employee')) {
        $instituteId = $user->institute_id;

        $studentIncomeQuery->where('students.institute_id', $instituteId);
        $teacherPayoutQuery->where('teachers.institute_id', $instituteId);
    }

    $studentIncome = $studentIncomeQuery->sum('payments.amount');
    $teacherPayout = $teacherPayoutQuery->sum('payments_upfronts.amount');

    $monthlyProfit = $studentIncome - $teacherPayout;

    return response()->json([
        'message' => 'Monthly revenue calculated successfully.',
        'month' => $month,
        'student_income' => $studentIncome,
        'teacher_payouts' => $teacherPayout,
        'net_revenue' => $monthlyProfit,
    ]);
}




public function getAnnualRevenue(Request $request, $year)
{
    $user = Auth::user();

   
    if (!preg_match('/^\d{4}$/', $year)) {
        return response()->json(['message' => 'Invalid year format.'], 422);
    }

    /** @var \App\Models\User $user */
    $studentPayments = DB::table('payments')
        ->join('invoices', 'payments.invoice_id', '=', 'invoices.id')
        ->when($user->hasRole('admin') || $user->hasRole('employee'), function ($query) use ($user) {
            return $query->join('students', 'invoices.student_id', '=', 'students.id')
                         ->where('students.institute_id', $user->institute_id);
        })
        ->whereYear('payments.payment_date', $year)
        ->sum('payments.amount');

    
    $teacherPayouts = DB::table('payments_upfronts')
        ->join('invoices_paid', 'payments_upfronts.invoice_paid_id', '=', 'invoices_paid.id')
        ->when($user->hasRole('admin') || $user->hasRole('employee'), function ($query) use ($user) {
            return $query->join('teachers', 'invoices_paid.teacher_id', '=', 'teachers.id')
                         ->where('teachers.institute_id', $user->institute_id);
        })
        ->whereYear('payments_upfronts.payment_date', $year)
        ->sum('payments_upfronts.amount');

    $netRevenue = $studentPayments - $teacherPayouts;

    return response()->json([
        'message' => 'Annual revenue calculated successfully.',
        'year' => $year,
        'student_income' => number_format($studentPayments, 2),
        'teacher_payouts' => number_format($teacherPayouts, 2),
        'net_revenue' => $netRevenue,
    ]);
}


}
