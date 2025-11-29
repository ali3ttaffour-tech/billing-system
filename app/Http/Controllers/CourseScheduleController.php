<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\CourseSchedule;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class CourseScheduleController extends Controller
{ 


    public function create(Request $request)
{
    try {
        $user = Auth::user();

        $request->validate([
            'course_id' => 'required|exists:courses,id',
            'day_of_week' => 'required|string',
            'start_time' => 'required|date_format:H:i',
            'end_time' => 'required|date_format:H:i|after:start_time',
        ]);

        $course = Course::findOrFail($request->course_id);

        if (! $this->userCanAccessCourse($user, $course)) {
            return response()->json(['message' => 'Unauthorized to access this course.'], 403);
        }

        $schedule = $course->schedules()->create([
            'day_of_week' => $request->day_of_week,
            'start_time' => $request->start_time,
            'end_time' => $request->end_time,
        ]);

        return response()->json([
            'message' => 'Course schedule created successfully.',
            'data' => $schedule,
        ]);
    } catch (\Exception $e) {
        Log::error('Create course schedule failed', ['error' => $e->getMessage()]);
        return response()->json([
            'error' => true,
            'message' => 'Failed to create course schedule.',
            'details' => config('app.debug') ? $e->getMessage() : null
        ], 500);
    }
}





public function update(Request $request, $id)
{
    try {
        $user = Auth::user();

        $request->validate([
            'day_of_week' => 'sometimes|string',
            'start_time' => 'sometimes|date_format:H:i',
            'end_time' => 'sometimes|date_format:H:i|after:start_time',
        ]);

        $schedule = CourseSchedule::findOrFail($id);
        $course = $schedule->course;

        if (! $this->userCanAccessCourse($user, $course)) {
            return response()->json(['message' => 'Unauthorized to update this course.'], 403);
        }

        $schedule->update($request->only('day_of_week', 'start_time', 'end_time'));

        return response()->json([
            'message' => 'Course schedule updated.',
            'data' => $schedule,
        ]);
    } catch (\Exception $e) {
        Log::error('Update course schedule failed', ['error' => $e->getMessage()]);
        return response()->json([
            'error' => true,
            'message' => 'Failed to update course schedule.',
            'details' => config('app.debug') ? $e->getMessage() : null
        ], 500);
    }
}



public function delete($id)
{
    try {
        $user = Auth::user();

        $schedule = CourseSchedule::findOrFail($id);
        $course = $schedule->course;

        if (! $this->userCanAccessCourse($user, $course)) {
            return response()->json(['message' => 'Unauthorized to delete this course schedule.'], 403);
        }

        $schedule->delete();

        return response()->json([
            'message' => 'Course schedule deleted.',
        ]);
    } catch (\Exception $e) {
        Log::error('Delete course schedule failed', ['error' => $e->getMessage()]);
        return response()->json([
            'error' => true,
            'message' => 'Failed to delete course schedule.',
            'details' => config('app.debug') ? $e->getMessage() : null
        ], 500);
    }
}


//دالة لجلب الكورسات حسب وقت البداية      
// public function getCoursesByStartTime(Request $request)
// {
//     try {
//         $user = Auth::user();

//         $request->validate([
//             'start_time' => 'required|date_format:H:i',
//         ]);

//         $startTime = $request->start_time;

//         $query = Course::whereHas('schedules', function ($q) use ($startTime) {
//             $q->where('start_time', $startTime);
//         });

        
//          /** @var \App\Models\User $user */

//         if ($user->hasRole('admin') || $user->hasRole('employee')) {
//             $query->where('institute_id', $user->institute_id);
//         }

     
//         $courses = $query->with(['schedules' => function ($q) use ($startTime) {
//             $q->where('start_time', $startTime);
//         }])->get();

//         return response()->json([
//             'message' => 'Courses fetched successfully.',
//             'data' => $courses,
//         ]);
//     } catch (\Exception $e) {
//         Log::error('Fetching courses by start time failed', ['error' => $e->getMessage()]);

//         return response()->json([
//             'error' => true,
//             'message' => 'Failed to fetch courses.',
//             'details' => config('app.debug') ? $e->getMessage() : null
//         ], 500);
//     }
// }

public function searchCoursesByStartTime(Request $request)
{
    try {
        $request->validate([
            'start_time' => 'required|date_format:H:i',
        ]);

        $user = Auth::user();
        $startTime = $request->start_time;

        
         /** @var \App\Models\User $user */
        if ($user->hasRole('owner')) {
            $institutes = \App\Models\Institute::whereHas('courses.schedules', function ($query) use ($startTime) {
                $query->where('start_time', $startTime);
            })
            ->with(['courses' => function ($query) use ($startTime) {
                $query->whereHas('schedules', function ($q) use ($startTime) {
                    $q->where('start_time', $startTime);
                })
                ->with(['schedules' => function ($q) use ($startTime) {
                    $q->where('start_time', $startTime)
                      ->select('id', 'course_id', 'day_of_week', 'start_time', 'end_time');
                }])
                ->select('id', 'institute_id', 'title', 'description', 'price');
            }])
            ->get(['id', 'name']);

            return response()->json([
                'message' => 'Courses grouped by institutes (owner access)',
                'data' => $institutes,
            ]);
        }

      
        if ($user->hasRole('admin') || $user->hasRole('employee')) {
            $courses = \App\Models\Course::where('institute_id', $user->institute_id)
                ->whereHas('schedules', function ($query) use ($startTime) {
                    $query->where('start_time', $startTime);
                })
                ->with(['schedules' => function ($q) use ($startTime) {
                    $q->where('start_time', $startTime)
                      ->select('id', 'course_id', 'day_of_week', 'start_time', 'end_time');
                }])
                ->select('id', 'title', 'description', 'price')
                ->get();

            return response()->json([
                'message' => 'Courses at this time (admin/employee access)',
                'data' => $courses,
            ]);
        }

        return response()->json([
            'message' => 'Unauthorized user',
        ], 403);

    } catch (\Exception $e) {
        Log::error('Search course by time failed', ['error' => $e->getMessage()]);
        return response()->json([
            'error' => true,
            'message' => 'Failed to search for courses by start time',
            'details' => config('app.debug') ? $e->getMessage() : null
        ], 500);
    }
}
public function getCoursesByStartTime()
{
    try {
        $user = Auth::user();

         /** @var \App\Models\User $user */
        if ($user->hasRole('owner')) {
            $courses = Course::whereHas('schedules')
                ->with([
                    'institute:id,name',
                    'schedules' => function ($q) {
                        $q->select('id', 'course_id', 'start_time', 'end_time');
                    }
                ])
                ->get(['id', 'institute_id', 'title']);

            $result = [];

            foreach ($courses as $course) {
                foreach ($course->schedules as $schedule) {
                    $result[] = [
                        'course_title' => $course->title,
                        'institute_name' => $course->institute->name,
                        'start_time' => $schedule->start_time,
                        'end_time' => $schedule->end_time,
                    ];
                }
            }

           
            usort($result, fn($a, $b) => strtotime($a['start_time']) <=> strtotime($b['start_time']));

            return response()->json([
                'message' => 'All courses with times (owner access)',
                'data' => $result,
            ]);
        }

        if ($user->hasRole('admin') || $user->hasRole('employee')) {
            $courses = Course::where('institute_id', $user->institute_id)
                ->whereHas('schedules')
                ->with(['schedules' => function ($q) {
                    $q->select('id', 'course_id', 'start_time', 'end_time');
                }])
                ->get(['id', 'title']);

            $result = [];

            foreach ($courses as $course) {
                foreach ($course->schedules as $schedule) {
                    $result[] = [
                        'course_title' => $course->title,
                        'start_time' => $schedule->start_time,
                        'end_time' => $schedule->end_time,
                    ];
                }
            }

            // ✅ ترتيب زمني حقيقي
            usort($result, fn($a, $b) => strtotime($a['start_time']) <=> strtotime($b['start_time']));

            return response()->json([
                'message' => 'Courses in institute ordered by start time (admin/employee)',
                'data' => $result,
            ]);
        }

        return response()->json([
            'message' => 'Unauthorized user',
        ], 403);
    } catch (\Exception $e) {
        Log::error('Fetching courses by start time failed', ['error' => $e->getMessage()]);
        return response()->json([
            'error' => true,
            'message' => 'Failed to fetch courses by start time',
            'details' => config('app.debug') ? $e->getMessage() : null
        ], 500);
    }
}















}
