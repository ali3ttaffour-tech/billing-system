<?php

namespace App\Http\Controllers;

use App\Models\Teacher;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;

class TeacherController extends Controller
{




    public function index()
{
    try {
        $user = Auth::user();

        $query = Teacher::with('institute:id,name');
        
         /** @var \App\Models\User $user */
        if (!$user->hasRole('owner')) {
            $query->where('institute_id', $user->institute_id);
        }

        $teachers = $query->get();

        $data = $teachers->map(function ($teacher) {
            return [
                'id' => $teacher->id,
                'name' => $teacher->name,
                'email' => $teacher->email,
                'phone' => $teacher->phone,
                'material' => $teacher->material,
                'enrollments_date' => $teacher->enrollments_date,
                'institute_name' => $teacher->institute->name ?? null,
            ];
        });

        return response()->json(['data' => $data], 200);
    } catch (\Exception $e) {
        return response()->json([
            'error' => 'Failed to load teacher information',
            'details' => config('app.debug') ? $e->getMessage() : null,
        ], 500);
    }
}





public function show($id)
{
    try {
        $user = Auth::user();

        $query = Teacher::with('institute:id,name')->where('id', $id);

         /** @var \App\Models\User $user */
        if (!$user->hasRole('owner')) {
            $query->where('institute_id', $user->institute_id);
        }

        $teacher = $query->firstOrFail();

        return response()->json([
            'data' => [
                'id' => $teacher->id,
                'name' => $teacher->name,
                'email' => $teacher->email,
                'phone' => $teacher->phone,
                'material' => $teacher->material,
                'enrollments_date' => $teacher->enrollments_date,
                'institute_name' => $teacher->institute->name ?? null,
            ],
        ], 200);
    } catch (\Exception $e) {
        return response()->json([
            'error' => 'The teacher is not available or not in your institute',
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
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:teachers,email',
            'phone' => 'nullable|string|regex:/^09[0-9]{8}$/',
            'material' => 'nullable|string|max:255',
            
        ]);

        $teacher = Teacher::create([
            'institute_id' => $instituteId,
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'material' => $validated['material'] ?? null,
            'enrollments_date' => now(), 
        ]);

        return response()->json(['message' => 'Teacher created successfully', 'data' => $teacher], 201);
    } catch (\Exception $e) {
        return response()->json(['error' => 'Failed to create teacher', 'details' => $e->getMessage()], 500);
    }
}



public function update(Request $request, $id)
{
    try {
        $user = Auth::user();
        $teacher = Teacher::findOrFail($id);
            
        
         /** @var \App\Models\User $user */


        if (
            ($user->hasRole('admin') || $user->hasRole('employee')) &&
            $teacher->institute_id !== $user->institute_id
        ) {
            return response()->json(['error' => 'Unauthorized to update this teacher'], 403);
        }

        $validated = $request->validate([
            'name' => 'sometimes|string|max:255',
            'email' => 'sometimes|email|unique:teachers,email,' . $teacher->id,
            'phone' => 'nullable|string|regex:/^09[0-9]{8}$/|unique:teachers,phone,' . $teacher->id,
            'material' => 'nullable|string|max:255',
            'enrollments_date' => 'sometimes|date',
            'institute_id' => 'sometimes|exists:institutes,id',
        ]);

        $teacher->update($validated);

        return response()->json([
            'message' => 'Teacher updated successfully',
            'data' => $teacher
        ]);
    } catch (\Exception $e) {
        return response()->json([
            'error' => 'Failed to update teacher',
            'details' => config('app.debug') ? $e->getMessage() : null,
        ], 500);
    }
}





public function searchTeachers(Request $request)
{
    try {
        $user = Auth::user();

        $request->validate([
            'query' => 'required|string',
        ]);

        $search = $request->input('query');

        $query = Teacher::with('institute')
            ->where(function ($q) use ($search) {
                $q->where('name', 'like', "%$search%")
                  ->orWhere('email', 'like', "%$search%")
                  ->orWhere('phone', 'like', "%$search%");
            });
             
         /** @var \App\Models\User $user */
        if ($user->hasRole('admin') || $user->hasRole('employee')) {
            $query->where('institute_id', $user->institute_id);
        }

        $teachers = $query->get()->map(function ($teacher) {
            return [
                'id' => $teacher->id,
                'name' => $teacher->name,
                'email' => $teacher->email,
                'phone' => $teacher->phone,
                'material' => $teacher->material,
                'institute_name' => $teacher->institute->name ?? 'N/A',
            ];
        });

        return response()->json([
            'message' => 'Teachers search result',
            'data' => $teachers
        ]);

    } catch (\Exception $e) {
        return response()->json([
            'error' => true,
            'message' => 'Failed to search teachers',
            'details' => config('app.debug') ? $e->getMessage() : null
        ], 500);
    }
}



public function getTeachersWithStudents()
{
    try {
        $user = Auth::user();
 /** @var \App\Models\User $user */
        $teachers = Teacher::with(['courses.students'])
        
       
            ->when(!$user->hasRole('owner'), function ($query) use ($user) {
                $query->where('institute_id', $user->institute_id);
            })
            ->get();

        $data = $teachers->map(function ($teacher) {
            return [
                'teacher_name' => $teacher->name,
                'email' => $teacher->email,
                'courses' => $teacher->courses->map(function ($course) {
                    return [
                        'course_title' => $course->title,
                        'students' => $course->students->map(function ($student) {
                            return [
                                'id' => $student->id,
                                'name' => $student->first_name . ' ' . $student->second_name,
                            ];
                        }),
                    ];
                }),
            ];
        });

        return response()->json([
            'message' => 'Teachers with their students retrieved successfully.',
            'data' => $data,
        ]);

    } catch (\Exception $e) {
        return response()->json([
            'error' => true,
            'message' => 'Failed to retrieve data.',
            'details' => config('app.debug') ? $e->getMessage() : null
        ], 500);
    }
}
    



public function getTeacherWithofStudents($teacherId)
{
    try {
        $user = Auth::user();


        $teacherQuery = Teacher::with(['courses.students']);
         
         /** @var \App\Models\User $user */
        if (!$user->hasRole('owner')) {
           
            $teacherQuery->where('institute_id', $user->institute_id);
        }

        $teacher = $teacherQuery->findOrFail($teacherId);

      
        $data = [
            'teacher_name' => $teacher->name,
            'email' => $teacher->email,
            'courses' => $teacher->courses->map(function ($course) {
                return [
                    'course_title' => $course->title,
                    'students' => $course->students->map(function ($student) {
                        return [
                            'id' => $student->id,
                            'name' => $student->first_name . ' ' . $student->second_name,
                        ];
                    }),
                ];
            }),
        ];

        return response()->json([
            'message' => 'Teacher with students retrieved successfully.',
            'data' => $data,
        ]);

    } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
        return response()->json([
            'error' => 'The teacher is not available or not in your institute',
            'details' => config('app.debug') ? $e->getMessage() : null,
        ], 404);
    } catch (\Exception $e) {
        return response()->json([
            'error' => 'Failed to retrieve teacher data.',
            'details' => config('app.debug') ? $e->getMessage() : null,
        ], 500);
    }
}









}
