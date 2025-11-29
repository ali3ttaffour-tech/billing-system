<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\Invoice_Paid;
use App\Models\Payment;
use App\Models\Student;
use App\Models\Teacher;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class InvoiceController extends Controller
{

public function getInvoice($student_id)
{
    try {
        $user = Auth::user();

        $student = Student::with(['institute', 'invoices.payments', 'invoices.enrollment.course'])
            ->findOrFail($student_id);
/** @var \App\Models\User $user */
        if (
            ($user->hasRole('admin') || $user->hasRole('employee')) &&
            $student->institute_id !== $user->institute_id
        ) {
            return response()->json(['message' => 'You are not authorized to view this student.'], 403);
        }

        $invoiceDetails = $student->invoices->map(function ($invoice) {
            $course = optional($invoice->enrollment->course);
            return [
                'invoice_id' => $invoice->id,
                'course_title' => $course->title,
                'course_price' => $course->price,
                'status' => $invoice->status,
                'due_date' => $invoice->due_date,
                'payments' => $invoice->payments->map(function ($payment) {
                    return [
                        'amount' => $payment->amount,
                        'date' => $payment->payment_date,
                        'method' => $payment->method,
                    ];
                }),
            ];
        });

        $unpaidInvoices = $student->invoices->where('status', 'unpaid');
        $totalDueAmount = $unpaidInvoices->sum('amount');
        $nextDueDate = $unpaidInvoices->count() > 0 ? $unpaidInvoices->sortByDesc('due_date')->first()->due_date : null;

        $response = [
            'student' => $student->first_name . ' ' . $student->second_name,
            'institute' => $student->institute->name ?? null,
            'invoices' => $invoiceDetails,
            'total_due_amount' => $totalDueAmount,
            'status' => $student->status,
        ];

        if ($nextDueDate) {
            $response['next_due_date'] = $nextDueDate;
        }

        return response()->json($response);

    } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
        return response()->json(['message' => 'Student not found.'], 404);
    } catch (\Exception $e) {
        return response()->json(['message' => 'Something went wrong.', 'error' => $e->getMessage()], 500);
    }
}





public function getAllStudentInvoices()
{
    try {
        $user = Auth::user();
/** @var \App\Models\User $user */
        if ($user->hasRole('owner')) {
            $students = Student::with(['institute', 'invoices.enrollment.course', 'invoices.payments'])->get();
        } elseif ($user->hasRole('admin') || $user->hasRole('employee')) {
            $students = Student::with(['institute', 'invoices.enrollment.course', 'invoices.payments'])
                ->where('institute_id', $user->institute_id)
                ->get();
        } else {
            return response()->json(['message' => 'Unauthorized access.'], 403);
        }

        $allInvoices = [];

        foreach ($students as $student) {
            foreach ($student->invoices as $invoice) {
                $course = optional($invoice->enrollment->course);

                $allInvoices[] = [
                    'student_name' => $student->first_name . ' ' . $student->second_name,
                    'student_id' => $student->id,
                    'institute' => $student->institute->name ?? null,
                    'invoice_id' => $invoice->id,
                    'course_title' => $course->title,
                    'course_price' => $course->price,
                    'status' => $invoice->status,
                    'due_date' => $invoice->due_date,
                    'total_amount' => $invoice->amount,
                    'payments' => $invoice->payments->map(function ($payment) {
                        return [
                            'amount' => $payment->amount,
                            'date' => $payment->payment_date,
                            'method' => $payment->method,
                        ];
                    }),
                ];
            }
        }

        return response()->json([
            'total_invoices' => count($allInvoices),
            'invoices' => $allInvoices,
        ]);

    } catch (\Exception $e) {
        return response()->json(['message' => 'Something went wrong.', 'error' => $e->getMessage()], 500);
    }
}





public function getTeacherInvoice($teacher_id)
{
    try {
        $user = Auth::user();

        $teacher = Teacher::with(['institute', 'invoices_paid.enrollment_teacher.course'])->findOrFail($teacher_id);
/** @var \App\Models\User $user */
        if (($user->hasRole('admin') || $user->hasRole('employee')) && $teacher->institute_id !== $user->institute_id) {
            return response()->json(['message' => 'The teacher does not belong to your institute.'], 403);
        }

        $invoiceDetails = $teacher->invoices_paid->map(function ($invoice) {
            $course = optional($invoice->enrollment_teacher->course);
            return [
                'invoice_id' => $invoice->id,
                'amount' => $invoice->amount,
                'create_date' => $invoice->create_date,
                'course_title' => $course->title ?? null,
            ];
        });

        return response()->json([
            'teacher' => $teacher->name,
            'institute' => $teacher->institute->name ?? null,
            'total_paid' => $teacher->invoices_paid->sum('amount'),
            'invoice_count' => $teacher->invoices_paid->count(),
            'invoices' => $invoiceDetails,
        ]);

    } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
        return response()->json(['message' => 'Teacher not found.'], 404);
    } catch (\Exception $e) {
        return response()->json(['message' => 'Something went wrong.', 'error' => $e->getMessage()], 500);
    }
}



public function getAllTeacherInvoices()
{
    try {
        $user = Auth::user();
/** @var \App\Models\User $user */
        if ($user->hasRole('owner')) {
            $invoices = Invoice_Paid::with(['teacher.institute', 'enrollment_teacher.course'])->get();
        } elseif ($user->hasRole('admin') || $user->hasRole('employee')) {
            $invoices = Invoice_Paid::whereHas('teacher', function ($query) use ($user) {
                $query->where('institute_id', $user->institute_id);
            })->with(['teacher.institute', 'enrollment_teacher.course'])->get();
        } else {
            return response()->json(['message' => 'Unauthorized access.'], 403);
        }

        $invoiceDetails = $invoices->map(function ($invoice) {
            $teacher = $invoice->teacher;
            $course = optional($invoice->enrollment_teacher->course);

            return [
                'invoice_id' => $invoice->id,
                'teacher_name' => $teacher->name,
                'institute_name' => $teacher->institute->name ?? null,
                'course_title' => $course->title ?? null,
                'amount' => $invoice->amount,
                'create_date' => $invoice->create_date,
            ];
        });

        return response()->json([
            'total_paid' => $invoices->sum('amount'),
            'invoice_count' => $invoices->count(),
            'invoices' => $invoiceDetails
        ]);

    } catch (\Exception $e) {
        return response()->json(['message' => 'Something went wrong.', 'error' => $e->getMessage()], 500);
    }
}





public function getPaidInvoices()
{
    try {
        $user = Auth::user();
/** @var \App\Models\User $user */
        if ($user->hasRole('owner')) {
            $invoices = Invoice::with('student')
                ->where('status', 'paid')
                ->get();
        } elseif ($user->hasRole('admin') || $user->hasRole('employee')) {
            $invoices = Invoice::with('student')
                ->where('status', 'paid')
                ->whereHas('student', function ($query) use ($user) {
                    $query->where('institute_id', $user->institute_id);
                })
                ->get();
        } else {
            return response()->json(['message' => 'Unauthorized access.'], 403);
        }

        $data = $invoices->map(function ($invoice) {
            return [
                'invoice_id' => $invoice->id,
                'amount' => $invoice->amount,
                'issue_date' => $invoice->issue_date,
                'due_date' => $invoice->due_date,
                'status' => $invoice->status,
                'student_name' => $invoice->student->first_name . ' ' . $invoice->student->second_name,
            ];
        });

        return response()->json([
            'status' => 'paid',
            'total_paid_amount' => $invoices->sum('amount'),
            'invoice_count' => $invoices->count(),
            'invoices' => $data
        ]);
    } catch (\Exception $e) {
        return response()->json(['message' => 'Something went wrong.', 'error' => $e->getMessage()], 500);
    }
}





public function getUnpaidInvoices()
{
    try {
        $user = Auth::user();
/** @var \App\Models\User $user */
        if ($user->hasRole('owner')) {
            $invoices = Invoice::with('student')
                ->where('status', 'unpaid')
                ->get();
        } elseif ($user->hasRole('admin') || $user->hasRole('employee')) {
            $invoices = Invoice::with('student')
                ->where('status', 'unpaid')
                ->whereHas('student', function ($query) use ($user) {
                    $query->where('institute_id', $user->institute_id);
                })
                ->get();
        } else {
            return response()->json(['message' => 'Unauthorized access.'], 403);
        }

        $data = $invoices->map(function ($invoice) {
            return [
                'invoice_id' => $invoice->id,
                'amount' => $invoice->amount,
                'issue_date' => $invoice->issue_date,
                'due_date' => $invoice->due_date,
                'status' => $invoice->status,
                'student_name' => $invoice->student->first_name . ' ' . $invoice->student->second_name,
            ];
        });

        return response()->json([
            'status' => 'unpaid',
            'total_unpaid_amount' => $invoices->sum('amount'),
            'invoice_count' => $invoices->count(),
            'invoices' => $data
        ]);
    } catch (\Exception $e) {
        return response()->json(['message' => 'Something went wrong.', 'error' => $e->getMessage()], 500);
    }
}

}



