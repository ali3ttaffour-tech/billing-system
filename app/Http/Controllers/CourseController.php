<?php

namespace App\Http\Controllers;
use App\Models\User;
use App\Models\Course;
use Illuminate\Http\Request;


use Illuminate\Validation\ValidationException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;

class CourseController extends Controller
{
   


public function index(Request $request)
{

     /** @var \App\Models\User $user */
    $user = Auth::user();

    if ($user->hasRole('owner')) {
       
        $courses = Course::all();
    } else {
        
        $courses = Course::where('institute_id', $user->institute_id)->get();
    }

    return response()->json([
        'error' => false,
        'data' => $courses,
    ]);
}


public function show($id)
{

     /** @var \App\Models\User $user */
    $user = Auth::user();

    if ($user->hasRole('owner')) {
      
        $course = Course::find($id);
    } else {
        
        $course = Course::where('id', $id)
                        ->where('institute_id', $user->institute_id)
                        ->first();
    }

    if (!$course) {
        return response()->json([
            'error' => true,
            'message' => 'Course not found or unauthorized.',
            'error_code' => 'COURSE_NOT_FOUND',
        ], 404);
    }

    return response()->json([
        'error' => false,
        'data' => $course,
    ]);
}

    



    public function store(Request $request)
    {
         try {
         $user = Auth::user();
        
            $instituteId = $this->resolveInstituteId($request);

        $validated = $request->validate([
            'title' => 'required|string|max:255|unique:courses,title',
            'description' => 'nullable|string',
            'price' => 'required|numeric|min:0',
        ]);

        
        $course = Course::create([
            'institute_id' =>  $instituteId,
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'price' => $validated['price'],
        ]);

        return response()->json([
            'error' => false,
            'message' => 'Course created successfully.',
            'data' => $course,
        ], 201);

    } catch (ValidationException $e) {
        return response()->json([
            'error' => true,
            'message' => 'Failed to create course.',
            'error_code' => 'COURSE_CREATE_ERROR',
            'details' => $e->getMessage(),
        ], 422);
    }
    }

public function update(Request $request, $id)
{
    try {
        $user = Auth::user();

        $course = Course::find($id);

        if (!$course) {
            return response()->json([
                'error' => true,
                'message' => 'Course not found.',
                'error_code' => 'COURSE_NOT_FOUND',
            ], 404);
        }

        /** @var \App\Models\User $user */
        if (!$user->hasRole('owner') && $course->institute_id !== $user->institute_id) {
            return response()->json([
                'error' => true,
                'message' => 'You are not authorized to update this course.',
                'error_code' => 'UNAUTHORIZED_ACCESS',
            ], 403);
        }

       
        $validated = $request->validate([
            'title' => 'sometimes|required|string|max:255|unique:courses,title,' . $course->id,
            'description' => 'nullable|string',
            'price' => 'sometimes|required|numeric|min:0',
        ]);

       
        $course->update($validated);

        return response()->json([
            'error' => false,
            'message' => 'Course updated successfully.',
            'data' => $course,
        ]);
    } catch (ValidationException $e) {
        return response()->json([
            'error' => true,
            'message' => 'Validation failed.',
            'error_code' => 'COURSE_UPDATE_ERROR',
            'details' => $e->getMessage(),
        ], 422);
    } catch (\Exception $e) {
        return response()->json([
            'error' => true,
            'message' => 'Unexpected error occurred.',
            'error_code' => 'SERVER_ERROR',
            'details' => $e->getMessage(),
        ], 500);
    }
}

 


public function destroy($id)
{
    try {
        $user = Auth::user();
        $course = Course::find($id);

        if (!$course) {
            return response()->json([
                'error' => true,
                'message' => 'Course not found.',
                'error_code' => 'COURSE_NOT_FOUND',
            ], 404);
        }
 /** @var \App\Models\User $user */
        if (!$user->hasRole('owner') && $course->institute_id !== $user->institute_id) {
            return response()->json([
                'error' => true,
                'message' => 'You are not authorized to delete this course.',
                'error_code' => 'UNAUTHORIZED_ACCESS',
            ], 403);
        }

        
        $course->schedules()->delete();

        
        $course->delete();

        return response()->json([
            'error' => false,
            'message' => 'Course deleted successfully (and schedules only).',
        ]);
    } catch (\Exception $e) {
        Log::error('Delete course failed', ['error' => $e->getMessage()]);
        return response()->json([
            'error' => true,
            'message' => 'Failed to delete course.',
            'error_code' => 'COURSE_DELETE_ERROR',
            'details' => config('app.debug') ? $e->getMessage() : null,
        ], 500);
    }
}



public function search(Request $request)
{
    try {
        $user = Auth::user();

        $request->validate([
            'title' => 'required|string',
        ]);
          /** @var \App\Models\User $user */
        if ($user->hasRole('owner')) {
           
            $courses = Course::where('title', 'like', '%' . $request->title . '%')->get();
        } else {
          
            $courses = Course::where('institute_id', $user->institute_id)
                ->where('title', 'like', '%' . $request->title . '%')
                ->get();
        }

        return response()->json([
            'message' => 'Search completed.',
            'data' => $courses,
        ]);
    } catch (\Exception $e) {
        Log::error('Course search failed', ['error' => $e->getMessage()]);
        return response()->json([
            'error' => true,
            'message' => 'Failed to search courses.',
            'error_code' => 'COURSE_SEARCH_ERROR',
            'details' => config('app.debug') ? $e->getMessage() : null,
        ], 500);
    }
}





public function sortByPriceAsc()
{
    try {
        $user = Auth::user();

     
        Log::info('User ID: ' . $user->id);
        Log::info('User Institute ID: ' . ($user->institute_id ?? 'null'));

         /** @var \App\Models\User $user */
        if ($user->hasRole('owner'))
         {
         
            $courses = Course::orderBy('price', 'asc')->get();

        }
         elseif ($user->institute_id)
          {
       
            $courses = Course::where('institute_id', $user->institute_id)
                ->orderBy('price', 'asc')
                ->get();
        } else {
         
            return response()->json([
                'error' => true,
                'message' => 'You are not assigned to any institute.',
                'error_code' => 'INSTITUTE_ACCESS_DENIED',
            ], 403);
        }

        if ($courses->isEmpty()) {
            return response()->json([
                'message' => 'No courses found.',
                'data' => [],
            ]);
        }

        return response()->json([
            'message' => 'Courses sorted by price (low to high).',
            'data' => $courses,
        ]);
    } catch (\Exception $e) {
        Log::error('Failed to sort courses by price', ['error' => $e->getMessage()]);

        return response()->json([
            'error' => true,
            'message' => 'Failed to sort courses by price.',
            'error_code' => 'COURSES_SORT_ERROR',
            'details' => config('app.debug') ? $e->getMessage() : null,
        ], 500);
    }
}
}