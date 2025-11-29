<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class UserController extends Controller
{
    
public function getUsersForOwner(Request $request)
{
    try {
        
        $authUser = Auth::user();

      /** @var \App\Models\User $user */
        if (!$authUser || !$authUser->hasRole('owner')) {
            return response()->json([
                'error' => true,
                'message' => 'Unauthorized or unauthenticated request.',
            ], 401);
        }


        $users = User::with(['institute', 'roles'])
            ->whereHas('roles', function ($q) {
                $q->whereIn('name', ['admin', 'employee']);
            })
            ->get();

       
        $formattedUsers = $users->map(function ($user) {
            return [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'institute' => $user->institute?->name ?? 'غير مرتبط',
                'role' => $user->getRoleNames()->first(),
            ];
        });

        return response()->json([
            'error' => false,
            'message' => 'Users fetched successfully.',
            'count of users' => $users->count(),
            'data' => $formattedUsers,
        ], 200);

    } catch (\Exception $e) {
        return response()->json([
            'error' => true,
            'message' => 'Something went wrong.',
            'details' => $e->getMessage()
        ], 500);
    }
}





public function searchUsersForOwner(Request $request)
{
    try {
        $authUser = Auth::user();

        // السماح فقط للمالك
        if (!$authUser || !$authUser->hasRole('owner')) {
            return response()->json([
                'error' => true,
                'message' => 'Unauthorized or unauthenticated request.',
            ], 401);
        }

        // التحقق من الإدخال
        $request->validate([
            'query' => 'required|string',
        ]);

        $search = $request->input('query');

        // البحث مع استثناء المستخدم رقم 1
        $users = User::with(['institute', 'roles'])
            ->where('id', '!=', 1)
            ->where(function ($q) use ($search) {
                $q->where('name', 'like', "%$search%");
               
            })
            ->get()
            ->map(function ($user) {
                return [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'phone' => $user->phone,
                    'institute' => $user->institute->name ?? 'غير مرتبط',
                    'role' => $user->getRoleNames()->first(),
                ];
            });

        return response()->json([
            'error' => false,
            'message' => 'Search results for users',
            'count of users' => $users->count(),
            'data' => $users,
        ]);

    } catch (\Exception $e) {
        return response()->json([
            'error' => true,
            'message' => 'Failed to search users',
            'details' => config('app.debug') ? $e->getMessage() : null
        ], 500);
    }
}
}
