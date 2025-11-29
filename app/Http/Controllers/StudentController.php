<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class StudentController extends Controller
{




    public function index()
{
    try {
        $user = Auth::user();
        /** @var \App\Models\User $user */

        $query = Student::with('institute:id,name');

        if (!$user->hasRole('owner')) {
            $query->where('institute_id', $user->institute_id);
        }

        $students = $query->get();

        $data = $students->map(function ($student) {
            return [
                'id' => $student->id,
                'first_name' => $student->first_name,
                'second_name' => $student->second_name,
                'institute_name' => $student->institute->name ?? null,
            ];
        });

        return response()->json(['data' => $data], 200);
    } catch (\Exception $e) {
        return response()->json([
            'error' => 'Failed to load student information',
            'details' => config('app.debug') ? $e->getMessage() : null,
        ], 500);
    }
}




public function show($id)
{
    try {
        $user = Auth::user();
        /** @var \App\Models\User $user */

        $query = Student::with('institute:id,name')->where('id', $id);

        if (!$user->hasRole('owner')) {
            $query->where('institute_id', $user->institute_id);
        }

        $student = $query->firstOrFail();

        return response()->json([
            'data' => [
                'id' => $student->id,
                'first_name' => $student->first_name,
                'second_name' => $student->second_name,
                'institute_name' => $student->institute->name ?? null,
            ],
        ], 200);
    } catch (\Exception $e) {
        return response()->json([
            'error' => 'The student is not available or not in your institute',
            'details' => config('app.debug') ? $e->getMessage() : null,
        ], 404);
    }
}




    public function store(Request $request)
    {
        try {
             $user = Auth::user();
             
               $instituteId = $this->resolveInstituteId($request);

            $validated = $request->validate([
              
            'first_name' => 'required|string|max:255',
            'second_name' => 'required|string|max:255',
            'email_student' => 'required|email|unique:students,email_student',
            'email_father' => 'required|email|unique:students,email_father',
            'phone' => 'required|string|regex:/^09[0-9]{8}$/',
            'date_of_birth' => 'required|date',
            'address' => 'required|string|max:500',
            'gender' => 'required|in:male,female',
    
            ]);

            $student = Student::create([
             'institute_id' =>  $instituteId,
              'first_name' => $validated['first_name'],
              'second_name' => $validated['second_name'],
                'email_student' => $validated['email_student'],
                'email_father' => $validated['email_father'],
                  'phone' => $validated['phone'],
                    'date_of_birth' => $validated['date_of_birth'],
                     'address' => $validated['address'],
                      'gender' => $validated['gender'],
                


            ]);
            return response()->json(['message' => 'Student created successfully', 'data' => $student], 201);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Failed to create student', 'details' => $e->getMessage()], 500);
        }
    }



    public function update(Request $request, $id)
{
    try {
        $user = Auth::user();
        $student = Student::findOrFail($id);

     
         /** @var \App\Models\User $user */
        if (
            ($user->hasRole('admin') || $user->hasRole('employee')) &&
            $student->institute_id !== $user->institute_id
        ) {
            return response()->json(['error' => 'Unauthorized to update this student'], 403);
        }

        if (! $user->hasRole('owner') && ! $user->hasRole('admin') && ! $user->hasRole('employee')) {
            return response()->json(['error' => 'Access denied'], 403);
        }

      
        $validated = $request->validate([
            'institute_id' => 'sometimes|exists:institutes,id',
            'first_name' => 'sometimes|string|max:255',
            'second_name' => 'sometimes|string|max:255',
            'email_student' => 'sometimes|email|unique:students,email_student,' . $student->id,
            'email_father' => 'sometimes|email|unique:students,email_father,' . $student->id,
            'phone' => 'sometimes|string|regex:/^09[0-9]{8}$/|unique:students,phone,' . $student->id,
            'date_of_birth' => 'sometimes|date',
            'address' => 'sometimes|string|max:500',
            'gender' => 'sometimes|in:male,female',
            'status' => 'sometimes|in:debtor,indebtor'
        ]);

        $student->update($validated);

        return response()->json([
            'message' => 'Student updated successfully',
            'data' => $student
        ], 200);

    } catch (\Exception $e) {
        return response()->json([
            'error' => 'Failed to update student',
            'details' => config('app.debug') ? $e->getMessage() : null
        ], 500);
    }
}


public function searchStudents(Request $request)
{
    try {
        $user = Auth::user();

        $request->validate([
            'query' => 'required|string',
        ]);

        $search = $request->input('query');

       
        $studentsQuery = Student::with('institute')
            ->where(function ($q) use ($search) {
                $q->where('first_name', 'like', "%$search%")
                  ->orWhere('second_name', 'like', "%$search%")
                  ->orWhere('phone', 'like', "%$search%");
            });

         /** @var \App\Models\User $user */
        if ($user->hasRole('admin') || $user->hasRole('employee')) {
            $studentsQuery->where('institute_id', $user->institute_id);
        }

        
        $students = $studentsQuery
            ->select('id', 'first_name', 'second_name', 'phone', 'institute_id')
            ->get()
            ->map(function ($student) {
                return [
                    'id' => $student->id,
                    'first_name' => $student->first_name,
                    'second_name' => $student->second_name,
                    'phone' => $student->phone,
                    'institute_name' => $student->institute->name ?? 'N/A',
                ];
            });

        return response()->json([
            'message' => 'Students search result',
            'data' => $students,
        ]);

    } catch (\Exception $e) {
        Log::error('Student search failed', ['error' => $e->getMessage()]);

        return response()->json([
            'error' => true,
            'message' => 'Failed to search students',
            'details' => config('app.debug') ? $e->getMessage() : null
        ], 500);
    }
}


public function getCourseWithStudents($courseId)
{
    try {
        $user = Auth::user();
        /** @var \App\Models\User $user */

        $course = Course::with('students:id,first_name,second_name')
            ->where('id', $courseId)
            ->when(($user->hasRole('admin') || $user->hasRole('employee')), function ($query) use ($user) {
                $query->where('institute_id', $user->institute_id);
            })
            ->firstOrFail();

        return response()->json([
            'message' => 'Course and enrolled students retrieved successfully.',
            'data' => [
                'course_title' => $course->title,
                'students' => $course->students->map(function ($student) {
                    return $student->first_name . ' ' . $student->second_name;
                }),
            ],
        ]);
    } catch (\Exception $e) {
        Log::error('Failed to get course with students', ['error' => $e->getMessage()]);
        return response()->json([
            'error' => true,
            'message' => 'Failed to retrieve course details',
            'details' => config('app.debug') ? $e->getMessage() : null
        ], 500);
    }
}





public function getStudentDebtStats()
{
    try {
        $user = Auth::user();
        /** @var \App\Models\User $user */

        if ($user->hasRole('owner')) {
           
            $stats = Student::with('institute:id,name')
                ->get()
                ->groupBy('institute.name')
                ->map(function ($students, $instituteName) {
                    $total = $students->count();
                    $debtor = $students->where('status', 'debtor')->count();
                    $indebtor = $students->where('status', 'indebtor')->count();

                    return [
                        'institute' => $instituteName,
                        'total_students' => $total,
                        'debtor' => $debtor,
                        'indebtor' => $indebtor,
                        'debtor_percent' => $total > 0 ? round(($debtor / $total) * 100, 2) : 0,
                        'indebtor_percent' => $total > 0 ? round(($indebtor / $total) * 100, 2) : 0,
                    ];
                })->values();
        } else {
         
            $students = Student::where('institute_id', $user->institute_id)->get();

            $total = $students->count();
            $debtor = $students->where('status', 'debtor')->count();
            $indebtor = $students->where('status', 'indebtor')->count();

            $stats = [
                'institute_id' => $user->institute_id,
                'total_students' => $total,
                'debtor' => $debtor,
                'indebtor' => $indebtor,
                'debtor_percent' => $total > 0 ? round(($debtor / $total) * 100, 2) : 0,
                'indebtor_percent' => $total > 0 ? round(($indebtor / $total) * 100, 2) : 0,
            ];
        }

        return response()->json([
            'message' => 'Student debt statistics retrieved successfully.',
            'data' => $stats
        ]);
    } catch (\Exception $e) {
        return response()->json([
            'error' => 'Failed to retrieve statistics',
            'details' => config('app.debug') ? $e->getMessage() : null,
        ], 500);
    }
}









}
