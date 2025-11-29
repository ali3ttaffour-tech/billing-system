<?php

namespace App\Http\Controllers;

use App\Models\Institute;
use App\Models\Invoice;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;

class PaymentController extends Controller
{



    public function recordPayment(Request $request)
{
    try {
        $request->validate([
            'invoice_id' => 'required|exists:invoices,id',
            'amount' => 'required|numeric|min:0.01',
            'method' => 'nullable|string',
        ]);

        $user = Auth::user();

        // Load invoice with related student and institute
        $invoice = Invoice::with(['payments', 'student.institute'])->findOrFail($request->invoice_id);
        $student = $invoice->student;

            
         /** @var \App\Models\User $user */

        // Check permissions based on user role
        if (
            ($user->hasRole('admin') || $user->hasRole('employee')) &&
            $student->institute_id !== $user->institute_id
        ) {
            return response()->json([
                'message' => 'You are not authorized to record a payment for this student.',
            ], 403);
        }

        // If invoice is already fully paid
        if ($invoice->status === 'paid') {
            return response()->json([
                'message' => 'This invoice has already been fully paid.',
                'student' => $student->first_name . ' ' . $student->second_name,
                'institute' => $student->institute->name ?? null,
            ], 400);
        }

        $totalPaid = $invoice->payments->sum('amount');
        $remaining = $invoice->amount - $totalPaid;

        if ($request->amount > $remaining) {
            return response()->json([
                'message' => "The amount exceeds the remaining balance of this invoice ($remaining). Consider applying it to another invoice.",
                'student' => $student->first_name . ' ' . $student->second_name,
                'institute' => $student->institute->name ?? null,
            ], 400);
        }

        // Create payment
        $payment = Payment::create([
            'invoice_id' => $invoice->id,
            'amount' => $request->amount,
            'payment_date' => Carbon::now()->toDateString(),
            'method' => $request->method,
        ]);

        // Check if invoice is now fully paid
        $newTotalPaid = $invoice->payments()->sum('amount');
        if ($newTotalPaid >= $invoice->amount) {
            $invoice->update(['status' => 'paid']);

            // If all student invoices are paid, update status
            $hasUnpaid = $student->invoices()
                ->where('status', '!=', 'paid')
                ->exists();

            if (!$hasUnpaid) {
                $student->update(['status' => 'indebtor']);
            }
        }

        return response()->json([
            'message' => 'Payment recorded successfully.',
            'student' => $student->first_name . ' ' . $student->second_name,
            'institute' => $student->institute->name ?? null,
            'payment' => $payment
        ], 201);

    } catch (\Exception $e) {
        return response()->json([
            'error' => 'Failed to record payment.',
            'details' => config('app.debug') ? $e->getMessage() : null,
        ], 500);
    }
}



public function get_Monthly_Income(Request $request)
{
    $request->validate([
        'month' => 'required|string'
    ]);

    $monthName = strtolower($request->month);

    try {
        $monthNumber = Carbon::parse("01 $monthName")->month;
    } catch (\Exception $e) {
        return response()->json([
            'error' => 'Invalid month format. Please use a valid month name (e.g., "June").'
        ], 400);
    }

    /** @var \App\Models\User $user */
    $user = Auth::user();

    if ($user->hasRole('owner')) {
        // Get all institutes
        $institutes = Institute::all();

        // Get all payments in the given month
        $payments = Payment::whereMonth('payment_date', $monthNumber)
            ->whereHas('invoice.student.institute')
            ->with('invoice.student.institute')
            ->get();

        // Group payments by institute_id
        $grouped = $payments->groupBy(function ($payment) {
            return $payment->invoice->student->institute->id;
        });

        // Total income for all institutes
        $totalIncome = $payments->sum('amount');

        // Map institute data
        $instituteData = $institutes->map(function ($institute) use ($grouped, $totalIncome) {
            $group = $grouped->get($institute->id, collect());
            $amount = $group->sum('amount');
            return [
                'institute_name' => $institute->name,
                'total_income' => $amount,
                'percentage' => $totalIncome > 0 ? round(($amount / $totalIncome) * 100, 2) : 0
            ];
        });

        return response()->json([
            'month' => ucfirst($monthName),
            'total_income' => $totalIncome,
            'institutes' => $instituteData
        ]);

    } else {
        // Employee or admin: restrict to their institute
        $instituteId = $user->institute_id;

        $payments = Payment::whereMonth('payment_date', $monthNumber)
            ->whereHas('invoice.student', function ($query) use ($instituteId) {
                $query->where('institute_id', $instituteId);
            })
            ->with('invoice.student')
            ->get();

        $totalIncome = $payments->sum('amount');

        return response()->json([
            'month' => ucfirst($monthName),
            'total_income' => $totalIncome,
            'payment_count' => $payments->count(),
            'payments' => $payments->map(function ($p) {
                return [
                    'amount' => $p->amount,
                    'date' => $p->payment_date,
                    'method' => $p->method
                ];
            })
        ]);
    }
}







public function get_Annual_Income(Request $request)
{
    $request->validate([
        'year' => 'required|digits:4',
        'institute_id' => 'nullable|exists:institutes,id' // Only for owner
    ]);

    $year = (int) $request->year;
    $user = Auth::user();

    
         /** @var \App\Models\User $user */
    if ($user->hasRole('owner')) {

      
        if ($request->filled('institute_id')) {
            $instituteId = $request->institute_id;

            $payments = Payment::whereYear('payment_date', $year)
                ->whereHas('invoice.student', function ($query) use ($instituteId) {
                    $query->where('institute_id', $instituteId);
                })
                ->get();

            $totalAnnual = $payments->sum('amount');

            $monthlyIncome = collect(range(1, 12))->map(function ($month) use ($payments, $totalAnnual) {
                $filtered = $payments->filter(function ($p) use ($month) {
                    return Carbon::parse($p->payment_date)->month === $month;
                });

                $amount = $filtered->sum('amount');

                return [
                    'month' => Carbon::create()->month($month)->format('F'),
                    'income' => $amount,
                    'percentage' => $totalAnnual > 0 ? round(($amount / $totalAnnual) * 100, 2) : 0
                ];
            });

            return response()->json([
                'year' => $year,
                'institute_id' => $instituteId,
                'institute_name' => Institute::find($instituteId)?->name,
                'total_annual_income' => $totalAnnual,
                'monthly_breakdown' => $monthlyIncome
            ]);
        }

       
        $institutes = Institute::all();

        $payments = Payment::whereYear('payment_date', $year)
            ->whereHas('invoice.student.institute')
            ->with('invoice.student.institute')
            ->get();

        $grouped = $payments->groupBy(function ($payment) {
            return $payment->invoice->student->institute->id;
        });

        $totalAnnual = $payments->sum('amount');

        $instituteData = $institutes->map(function ($institute) use ($grouped, $totalAnnual) {
            $group = $grouped->get($institute->id, collect());
            $amount = $group->sum('amount');

            return [
                'institute_name' => $institute->name,
                'annual_income' => $amount,
                'percentage' => $totalAnnual > 0 ? round(($amount / $totalAnnual) * 100, 2) : 0
            ];
        });

        return response()->json([
            'year' => $year,
            'total_annual_income' => $totalAnnual,
            'institutes' => $instituteData
        ]);
    }

  
    $instituteId = $user->institute_id;

    $payments = Payment::whereYear('payment_date', $year)
        ->whereHas('invoice.student', function ($query) use ($instituteId) {
            $query->where('institute_id', $instituteId);
        })
        ->get();

    $totalAnnual = $payments->sum('amount');

    $monthlyIncome = collect(range(1, 12))->map(function ($month) use ($payments, $totalAnnual) {
        $filtered = $payments->filter(function ($p) use ($month) {
            return Carbon::parse($p->payment_date)->month === $month;
        });

        $amount = $filtered->sum('amount');

        return [
            'month' => Carbon::create()->month($month)->format('F'),
            'income' => $amount,
            'percentage' => $totalAnnual > 0 ? round(($amount / $totalAnnual) * 100, 2) : 0
        ];
    });

    return response()->json([
        'year' => $year,
        'institute_name' => optional($user->institute)->name,
        'total_annual_income' => $totalAnnual,
        'monthly_breakdown' => $monthlyIncome
    ]);
}





}
